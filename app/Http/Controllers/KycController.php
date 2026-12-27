<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\OltZone;
use App\Models\Subscriber;
use App\Models\SubscriberKyc;
use App\Models\Plan;
use App\Models\Ticket;
use App\Models\User;
use App\Support\InputValidator;
use Illuminate\Support\Str;

class KycController extends Controller
{
    protected function getSubscriberQuery()
    {
        $query = Subscriber::query();
        $user = auth()->user();
        if ($user && !$user->is_admin && strtolower($user->role) !== 'admin') {
            if ($user->role === 'reseller') {
                $lcoIds = \App\Models\Lco::where('reseller_id', $user->id)->pluck('user_id')->toArray();
                $lcoIds[] = $user->id; // Include the reseller's own ID
                $query->whereIn('user_id', $lcoIds);
            } else {
                $query->where('user_id', $user->id);
            }
        }
        return $query;
    }

    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));

        $query = $this->getSubscriberQuery()->with('kyc');

        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $cleanDigits = preg_replace('/[^0-9]/', '', $search);

                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('pppoe_username', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('national_id', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  ->orWhere('building', 'like', "%{$search}%")
                  ->orWhere('district', 'like', "%{$search}%")
                  ->orWhere('state', 'like', "%{$search}%")
                  ->orWhereHas('kyc', function($kycQ) use ($search) {
                      $kycQ->where('id_proof_number', 'like', "%{$search}%")
                           ->orWhere('address_proof_number', 'like', "%{$search}%")
                           ->orWhere('kyc_status', 'like', "%{$search}%")
                           ->orWhere('id_proof_type', 'like', "%{$search}%")
                           ->orWhere('address_proof_type', 'like', "%{$search}%");
                  });

                if (!empty($cleanDigits) && strlen($cleanDigits) >= 4) {
                    $q->orWhere('phone', 'like', "%{$cleanDigits}%");
                }
            });
        }

        $kycSubscribers = $query->orderBy('id', 'desc')->get();
        $plans = Plan::all();
        return view('kyc.index', compact('kycSubscribers', 'plans', 'search'));
    }

    public function create()
    {
        $plans = Plan::all();
        $zones = OltZone::orderBy('name')->get();
        $engineers = User::where('is_active', true)->orderBy('username')->get();
        return view('kyc.create', compact('plans', 'zones', 'engineers'));
    }

    protected function resolveZone(?int $zoneId, ?string $area): ?OltZone
    {
        if ($zoneId) {
            $zone = OltZone::find($zoneId);
            if ($zone) {
                return $zone;
            }
        }
        $area = trim((string) $area);
        if ($area === '') {
            return null;
        }
        $lower = strtolower($area);
        return OltZone::whereRaw('LOWER(name) = ?', [$lower])
            ->orWhereRaw('LOWER(code) = ?', [$lower])
            ->orWhereRaw('LOWER(city) = ?', [$lower])
            ->orWhere('name', 'like', "%{$area}%")
            ->first();
    }

    protected function pickEngineerForZone(?int $zoneId, ?int $explicitEngineerId = null): ?int
    {
        if ($explicitEngineerId) {
            return $explicitEngineerId;
        }
        if (!$zoneId) {
            return null;
        }
        $engineer = User::where('is_active', true)
            ->where('is_admin', false)
            ->whereHas('zones', fn ($q) => $q->where('olt_zones.id', $zoneId))
            ->withCount(['assignedTickets' => fn ($q) => $q->whereIn('status', ['Open', 'Pending'])])
            ->orderBy('assigned_tickets_count')
            ->orderBy('id')
            ->first();
        return $engineer?->id;
    }

    public function store(Request $request)
    {
        try {
            // Validate essential fields
            $request->validate([
                'full_name' => 'required',
                'phone' => 'required',
                'national_id' => 'required',
            ]);

            if ($kycErr = InputValidator::validateKycFields($request->all(), true, true)) {
                return response()->json(['success' => false, 'message' => $kycErr], 422);
            }
            $normalizedPhone = InputValidator::normalizePhone($request->phone) ?: trim((string) $request->phone);
            $normalizedNationalId = InputValidator::normalizeIdentity($request->national_id, $request->input('identity_proof_type', 'Aadhaar'));

            // Create base Subscriber first
            $subscriber = new Subscriber();
            
            // Assign to reseller if provided
            if ($request->has('reseller')) {
                $subscriber->user_id = $request->input('reseller');
            } elseif (auth()->check()) {
                $user = auth()->user();
                if (!$user->is_admin && strtolower($user->role) !== 'admin') {
                    $subscriber->user_id = $user->id;
                }
            }
            
            $subscriber->full_name = $request->full_name;
            $subscriber->fathers_name = $request->fathers_name;
            $subscriber->phone = $normalizedPhone;
            $subscriber->email = $request->email;
            $subscriber->national_id = $normalizedNationalId;
            
            $subscriber->building = $request->building;
            $subscriber->area = $request->area;
            $subscriber->district = $request->district;
            $subscriber->state = $request->state;
            $subscriber->address = $request->address;

            $zone = $this->resolveZone($request->filled('zone_id') ? (int) $request->zone_id : null, $request->area);
            if ($zone) {
                $subscriber->zone_id = $zone->id;
                if (empty($subscriber->area)) {
                    $subscriber->area = $zone->name;
                }
            }
            $assignedEngineerId = $this->pickEngineerForZone(
                $subscriber->zone_id,
                $request->filled('assigned_engineer_id') ? (int) $request->assigned_engineer_id : null
            );
            $subscriber->assigned_engineer_id = $assignedEngineerId;
            $subscriber->kyc_submitted_at = now();
            $subscriber->happy_code = (string) random_int(100000, 999999);

            $subscriber->connection_type = $request->connection_type ?: 'Optical Fiber';
            $subscriber->plan_id = $request->plan_id;
            $subscriber->notes = $request->notes;
            
            $subscriber->status = 'Not Activated';
            $subscriber->username = $request->phone; 
            $subscriber->password = bcrypt(Str::random(10));
            $subscriber->save();

            // Handle file uploads
            $uploadPaths = [];
            $files = ['identity_proof_front', 'identity_proof_back', 'address_proof_document'];
            foreach ($files as $fileKey) {
                if ($request->hasFile($fileKey)) {
                    $path = $request->file($fileKey)->store('kyc_documents', 'public');
                    $uploadPaths[$fileKey] = $path;
                }
            }

            // Handle Cropped Customer Photo (Base64)
            if ($request->filled('customer_photo_cropped')) {
                $imgData = $request->customer_photo_cropped;
                $imgData = str_replace('data:image/jpeg;base64,', '', $imgData);
                $imgData = str_replace(' ', '+', $imgData);
                $imgName = 'kyc_documents/photo_' . time() . '.jpg';
                \Illuminate\Support\Facades\Storage::disk('public')->put($imgName, base64_decode($imgData));
                $uploadPaths['customer_photo'] = $imgName;
            } else if ($request->hasFile('customer_photo')) {
                $path = $request->file('customer_photo')->store('kyc_documents', 'public');
                $uploadPaths['customer_photo'] = $path;
            }

            // Create KYC Record
            $kyc = new SubscriberKyc($request->except(['_token', 'identity_proof_front', 'identity_proof_back', 'address_proof_document', 'customer_photo', 'customer_photo_cropped', 'reseller']));
            $kyc->subscriber_id = $subscriber->id;
            if ($subscriber->user_id) {
                $kyc->user_id = $subscriber->user_id;
            }
            $kyc->caf_number = 'CAF-' . strtoupper(Str::random(6)) . '-' . rand(1000, 9999);
            
            // Assign file paths
            foreach ($uploadPaths as $key => $path) {
                $kyc->{$key} = $path;
            }

            $kyc->save();

            // Auto-create installation dispatch job for the area field engineer
            Ticket::create([
                'subscriber_id' => $subscriber->id,
                'assigned_to' => $subscriber->assigned_engineer_id,
                'zone_id' => $subscriber->zone_id,
                'subject' => 'New ' . ($subscriber->connection_type ?: 'FTTH') . ' Installation - ' . $subscriber->full_name,
                'category' => 'installation',
                'description' => trim(
                    'CAF: ' . $kyc->caf_number . "\n" .
                    'Customer: ' . $subscriber->full_name . ' (' . $subscriber->phone . ")\n" .
                    'Address: ' . ($subscriber->address ?: $subscriber->area ?: 'N/A') . "\n" .
                    'Requested Connection: ' . ($subscriber->connection_type ?: 'Optical Fiber')
                ),
                'priority' => 'High',
                'status' => 'Open',
                'happy_code' => $subscriber->happy_code,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Customer registered successfully and queued for field installation.',
                'subscriber_id' => $subscriber->id,
                'caf_number' => $kyc->caf_number,
                'zone_id' => $subscriber->zone_id,
                'assigned_engineer_id' => $subscriber->assigned_engineer_id,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function show($id)
    {
        $subscriber = $this->getSubscriberQuery()->findOrFail($id);
        $kyc = SubscriberKyc::where('subscriber_id', $id)->first();
        return view('kyc.show', compact('subscriber', 'kyc'));
    }

    public function edit($id)
    {
        $subscriber = $this->getSubscriberQuery()->findOrFail($id);
        $kyc = SubscriberKyc::where('subscriber_id', $id)->first() ?? new SubscriberKyc(['subscriber_id' => $id]);
        $plans = Plan::all();
        $zones = OltZone::orderBy('name')->get();
        $engineers = User::where('is_active', true)->orderBy('username')->get();
        return view('kyc.edit', compact('subscriber', 'kyc', 'plans', 'zones', 'engineers'));
    }

    public function update(Request $request, $id)
    {
        try {
            $request->validate([
                'full_name' => 'required',
                'phone' => 'required',
                'national_id' => 'required',
            ]);

            if ($kycErr = InputValidator::validateKycFields($request->all(), true, true)) {
                return back()->withError($kycErr)->withInput();
            }

            $subscriber = $this->getSubscriberQuery()->findOrFail($id);
            $subData = $request->only([
                'full_name', 'fathers_name', 'phone', 'email', 'national_id',
                'building', 'area', 'zone_id', 'assigned_engineer_id', 'district', 'state', 'address',
                'connection_type', 'plan_id', 'notes'
            ]);
            if (!empty($subData['phone'])) {
                $subData['phone'] = InputValidator::normalizePhone($subData['phone']) ?: trim((string) $subData['phone']);
            }
            if (!empty($subData['national_id'])) {
                $subData['national_id'] = InputValidator::normalizeIdentity($subData['national_id'], $request->input('identity_proof_type', 'Aadhaar'));
            }
            if (empty($subData['zone_id']) && !empty($subData['area'])) {
                $matchedZone = $this->resolveZone(null, $subData['area']);
                if ($matchedZone) {
                    $subData['zone_id'] = $matchedZone->id;
                }
            }
            $subscriber->update($subData);

            $kyc = SubscriberKyc::where('subscriber_id', $id)->first();
            if (!$kyc) {
                $kyc = new SubscriberKyc();
                $kyc->subscriber_id = $subscriber->id;
                $kyc->caf_number = 'CAF-' . strtoupper(Str::random(6)) . '-' . rand(1000, 9999);
                if ($subscriber->user_id) {
                    $kyc->user_id = $subscriber->user_id;
                }
                $kyc->save();
            }
            if ($kyc) {
                $kycData = $request->except(['_token', '_method', 'full_name', 'fathers_name', 'phone', 'email', 'national_id', 'building', 'area', 'zone_id', 'assigned_engineer_id', 'district', 'state', 'address', 'connection_type', 'plan_id', 'notes', 'identity_proof_front', 'identity_proof_back', 'address_proof_document', 'customer_photo', 'customer_photo_cropped', 'reseller']);
                
                // Handle file uploads
                $files = ['identity_proof_front', 'identity_proof_back', 'address_proof_document'];
                foreach ($files as $fileKey) {
                    if ($request->hasFile($fileKey)) {
                        $kycData[$fileKey] = $request->file($fileKey)->store('kyc_documents', 'public');
                    }
                }

                // Handle Cropped Customer Photo (Base64)
                if ($request->filled('customer_photo_cropped')) {
                    $imgData = $request->customer_photo_cropped;
                    $imgData = str_replace('data:image/jpeg;base64,', '', $imgData);
                    $imgData = str_replace(' ', '+', $imgData);
                    $imgName = 'kyc_documents/photo_' . time() . '.jpg';
                    \Illuminate\Support\Facades\Storage::disk('public')->put($imgName, base64_decode($imgData));
                    $kycData['customer_photo'] = $imgName;
                } else if ($request->hasFile('customer_photo')) {
                    $kycData['customer_photo'] = $request->file('customer_photo')->store('kyc_documents', 'public');
                }

                $kyc->update($kycData);
            }

            return redirect()->route('kyc.index')->with('success', 'KYC data updated successfully.');
        } catch (\Exception $e) {
            return back()->withError($e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        $subscriber = $this->getSubscriberQuery()->findOrFail($id);
        // Also delete associated KYC record and files if needed
        $subscriber->delete();
        return redirect()->route('kyc.index')->with('success', 'KYC record deleted successfully.');
    }

    public function printPdf($id)
    {
        $subscriber = $this->getSubscriberQuery()->findOrFail($id);
        $kyc = SubscriberKyc::where('subscriber_id', $id)->first();
        // Return a PDF view, for now just load a simple view or use a PDF package
        return view('kyc.pdf', compact('subscriber', 'kyc'));
    }

    public function importTemplate()
    {
        $fields = [
            'full_name',
            'phone',
            'email',
            'fathers_name',
            'national_id',
            'building',
            'area',
            'district',
            'state',
            'address',
            'connection_type',
            'plan_name',
            'notes',
            'dob',
            'gender',
            'nationality',
            'alternate_mobile',
            'occupation',
            'company_name',
            'landmark',
            'village_city',
            'pin_code',
            'gps_coordinates',
            'identity_proof_type',
            'identity_proof_number',
            'address_proof_type',
            'address_proof_number',
            'billing_name',
            'gst_number',
            'billing_address',
            'security_deposit',
            'installation_charges',
            'emergency_contact_name',
            'emergency_contact_mobile'
        ];
        
        $header = implode(',', $fields);
        $sample = implode(',', array_map(function($f) {
            $samples = [
                'full_name' => 'Jane Doe',
                'phone' => '9876543210',
                'email' => 'jane@example.com',
                'fathers_name' => 'John Doe Sr',
                'national_id' => '123456789012',
                'building' => 'Apartment 4B',
                'area' => 'Green Fields',
                'district' => 'Central',
                'state' => 'State Name',
                'address' => '123 Green Fields, Central',
                'connection_type' => 'PPPoE',
                'plan_name' => 'Basic 10Mbps',
                'notes' => 'New connection',
                'dob' => '1990-01-01',
                'gender' => 'Female',
                'nationality' => 'Indian',
                'alternate_mobile' => '9876543211',
                'occupation' => 'Business',
                'company_name' => 'JD Corp',
                'landmark' => 'Near Central Park',
                'village_city' => 'City Name',
                'pin_code' => '110001',
                'gps_coordinates' => '28.6139, 77.2090',
                'identity_proof_type' => 'Aadhaar',
                'identity_proof_number' => '123456789012',
                'address_proof_type' => 'Aadhaar',
                'address_proof_number' => '123456789012',
                'billing_name' => 'Jane Doe',
                'gst_number' => '',
                'billing_address' => '123 Green Fields, Central',
                'security_deposit' => '0',
                'installation_charges' => '0',
                'emergency_contact_name' => 'John Doe',
                'emergency_contact_mobile' => '9876543211'
            ];
            return '"' . str_replace('"', '""', $samples[$f] ?? '') . '"';
        }, $fields));

        $csv = $header . "\n" . $sample . "\n";
        
        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="kyc_import_template.csv"');
    }

    public function import(Request $request)
    {
        set_time_limit(0);
        
        if (!$request->hasFile('file')) {
            return response()->json(['success' => false, 'message' => 'No file uploaded'], 400);
        }

        $file = $request->file('file');
        $handle = fopen($file->getRealPath(), "r");
        if ($handle !== FALSE) {
            $header = fgetcsv($handle, 1000, ",");
            if (!$header) {
                return response()->json(['success' => false, 'message' => 'Invalid CSV format'], 400);
            }
            
            $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);
            
            $imported = 0;
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if (count($header) !== count($data)) {
                    continue; // Skip invalid rows
                }
                $row = array_combine($header, $data);
                
                if (empty($row['full_name']) || empty($row['phone'])) {
                    continue; // Skip rows missing required fields
                }

                try {
                    \Illuminate\Support\Facades\DB::transaction(function() use ($row, &$imported) {
                        // Check if subscriber already exists by phone or username
                        $subscriber = \App\Models\Subscriber::where('username', $row['phone'])
                            ->orWhere('phone', $row['phone'])
                            ->first();
                        
                        if (!$subscriber) {
                            $subscriber = new Subscriber();
                            $subscriber->username = $row['phone'];
                            $subscriber->password = bcrypt(\Illuminate\Support\Str::random(10));
                            $subscriber->status = 'Not Activated';
                        }
                        
                        $user = auth()->user();
                        if ($user && !$user->is_admin && strtolower($user->role) !== 'admin') {
                            $subscriber->user_id = $user->id;
                        }

                        $subscriber->full_name = $row['full_name'];
                        $subscriber->fathers_name = $row['fathers_name'] ?? null;
                        $subscriber->phone = $row['phone'];
                        $subscriber->email = $row['email'] ?? null;
                        $subscriber->national_id = !empty($row['national_id']) ? $row['national_id'] : 'indian';
                        $subscriber->building = $row['building'] ?? null;
                        $subscriber->area = $row['area'] ?? null;
                        $subscriber->district = $row['district'] ?? null;
                        $subscriber->state = $row['state'] ?? null;
                        $subscriber->address = $row['address'] ?? null;
                        $subscriber->connection_type = $row['connection_type'] ?? 'PPPoE';
                        
                        // Plan lookup
                        if (!empty($row['plan_name'])) {
                            $plan = \App\Models\Plan::where('plan_name', $row['plan_name'])->first();
                            if ($plan) {
                                $subscriber->plan_id = $plan->id;
                            }
                        }
                        
                        $subscriber->notes = $row['notes'] ?? null;
                        $subscriber->save();

                        // Check if KYC Record already exists
                        $kyc = \App\Models\SubscriberKyc::where('subscriber_id', $subscriber->id)->first();
                        if (!$kyc) {
                            $kyc = new SubscriberKyc();
                            $kyc->subscriber_id = $subscriber->id;
                            $kyc->caf_number = 'CAF-' . strtoupper(\Illuminate\Support\Str::random(6)) . '-' . rand(1000, 9999);
                        }

                        if ($subscriber->user_id) {
                            $kyc->user_id = $subscriber->user_id;
                        }
                        
                        // Populate KYC fields if present in CSV
                        $kycFields = [
                            'dob', 'gender', 'nationality', 'alternate_mobile', 'occupation', 'company_name',
                            'landmark', 'village_city', 'pin_code', 'gps_coordinates',
                            'identity_proof_type', 'identity_proof_number',
                            'address_proof_type', 'address_proof_number',
                            'billing_name', 'gst_number', 'billing_address',
                            'security_deposit', 'installation_charges',
                            'emergency_contact_name', 'emergency_contact_mobile'
                        ];
                        
                        foreach ($kycFields as $kf) {
                            if (isset($row[$kf]) && $row[$kf] !== '') {
                                $kyc->$kf = $row[$kf];
                            }
                        }
                        
                        $kyc->save();
                        $imported++;
                    });
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("KYC Import failed for row: " . json_encode($row) . " Error: " . $e->getMessage());
                    continue;
                }
            }
            fclose($handle);
            
            return response()->json(['success' => true, 'imported' => $imported, 'message' => "$imported KYC records successfully imported."]);
        }
        
        return response()->json(['success' => false, 'message' => 'Failed to read file'], 500);
    }

    public function export(Request $request)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="kyc_export_' . date('Ymd_His') . '.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $subscribers = $this->getSubscriberQuery()->whereIn('id', function($query) {
            $query->select('subscriber_id')->from('subscriber_kycs');
        })->with(['kyc', 'plan'])->orderBy('id', 'desc')->get();

        $fields = [
            'full_name',
            'phone',
            'email',
            'fathers_name',
            'national_id',
            'building',
            'area',
            'district',
            'state',
            'address',
            'connection_type',
            'plan_name',
            'notes',
            'caf_number',
            'dob',
            'gender',
            'nationality',
            'alternate_mobile',
            'occupation',
            'company_name',
            'landmark',
            'village_city',
            'pin_code',
            'gps_coordinates',
            'identity_proof_type',
            'identity_proof_number',
            'address_proof_type',
            'address_proof_number',
            'billing_name',
            'gst_number',
            'billing_address',
            'security_deposit',
            'installation_charges',
            'emergency_contact_name',
            'emergency_contact_mobile'
        ];

        $callback = function() use ($subscribers, $fields) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $fields);

            foreach ($subscribers as $sub) {
                $kyc = $sub->kyc;
                $row = [];
                foreach ($fields as $f) {
                    if ($f === 'plan_name') {
                        $row[] = $sub->plan ? $sub->plan->plan_name : '';
                    } elseif (in_array($f, ['full_name', 'phone', 'email', 'fathers_name', 'national_id', 'building', 'area', 'district', 'state', 'address', 'connection_type', 'notes'])) {
                        $row[] = $sub->$f;
                    } else {
                        $row[] = $kyc ? $kyc->$f : '';
                    }
                }
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
