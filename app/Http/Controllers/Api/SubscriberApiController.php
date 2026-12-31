<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use App\Models\SubscriberSession;
use App\Models\MikrotikRouter;
use App\Services\MikrotikService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SubscriberApiController extends Controller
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
        $query = $this->getSubscriberQuery();

        // Optional filtering by search or status
        // support both `q` and `search` from frontend
        if ($request->has('q') || $request->has('search')) {
            $q = $request->input('q') ?? $request->input('search');
            $query->where(function($qBuilder) use ($q) {
                $qBuilder->where('username', 'like', "%{$q}%")
                         ->orWhere('full_name', 'like', "%{$q}%")
                         ->orWhere('phone', 'like', "%{$q}%")
                         ->orWhere('mac_address', 'like', "%{$q}%")
                         ->orWhere('static_ip', 'like', "%{$q}%")
                         ->orWhere('public_ip', 'like', "%{$q}%");
            });
        }
        
        if ($request->filled('status') && $request->input('status') !== 'All') {
            $status = $request->input('status');
            $now = \Carbon\Carbon::now();
            $threeMonthsAgo = $now->copy()->subMonths(3)->format('Y-m-d');
            
            if ($status === 'ExpireThisMonth') {
                $query->whereBetween('expiry_date', [
                    $now->copy()->startOfMonth()->format('Y-m-d'),
                    $now->copy()->endOfMonth()->format('Y-m-d')
                ])->where(function($q) use ($now) {
                    $q->whereIn('status', ['Expired', 'Suspended'])
                      ->orWhere('expiry_date', '<', $now->format('Y-m-d'));
                });
            } elseif ($status === 'ExpiredToday') {
                $yesterday = $now->copy()->subDay()->format('Y-m-d');
                $query->where(function($q) use ($yesterday) {
                    $q->where(function($subQ) use ($yesterday) {
                        $subQ->whereIn('status', ['Expired', 'Suspended'])
                             ->where('expiry_date', 'like', $yesterday . '%');
                    })
                    ->orWhere(function($subQ) use ($yesterday) {
                        $subQ->where('status', 'Active')
                             ->whereNotNull('expiry_date')
                             ->where('expiry_date', 'like', $yesterday . '%');
                    });
                });
            } elseif ($status === 'ExpiringToday') {
                $query->where('status', 'Active')
                      ->whereNotNull('expiry_date')
                      ->where('expiry_date', 'like', $now->format('Y-m-d') . '%');
            } elseif ($status === 'Expiring') {
                $query->where('status', 'Active')
                      ->whereNotNull('expiry_date')
                      ->whereBetween('expiry_date', [
                          $now->format('Y-m-d'), 
                          $now->copy()->addDays(7)->format('Y-m-d')
                      ]);
            } elseif ($status === 'Suspended') {
                $query->where(function($q) use ($threeMonthsAgo) {
                    $q->whereIn('status', ['Active', 'Expired', 'Suspended'])
                      ->whereNotNull('expiry_date')
                      ->where('expiry_date', '<=', $threeMonthsAgo);
                });
            } elseif ($status === 'Expired') {
                $query->where(function($q) use ($now, $threeMonthsAgo) {
                    $q->where(function($subQ) use ($threeMonthsAgo) {
                        $subQ->whereIn('status', ['Expired', 'Suspended'])
                             ->where(function($subQ2) use ($threeMonthsAgo) {
                                 $subQ2->whereNull('expiry_date')
                                       ->orWhere('expiry_date', '>', $threeMonthsAgo);
                             });
                    })
                    ->orWhere(function($subQ) use ($now, $threeMonthsAgo) {
                        $subQ->where('status', 'Active')
                             ->whereNotNull('expiry_date')
                             ->where('expiry_date', '<', $now->format('Y-m-d'))
                             ->where('expiry_date', '>', $threeMonthsAgo);
                    });
                });
            } elseif ($status === 'Active') {
                $query->where('status', 'Active')
                      ->where(function($q) use ($now) {
                          $q->whereNull('expiry_date')
                            ->orWhere('expiry_date', '>=', $now->format('Y-m-d'));
                      });
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->filled('package')) {
            $query->where('package', $request->input('package'));
        }
        
        if ($request->filled('connection_type')) {
            $query->where('connection_type', $request->input('connection_type'));
        }
        
        if ($request->filled('router_id')) {
            $query->where('mikrotik_id', $request->input('router_id'));
        }

        $subscribers = $query->with(['acsDevice', 'dataUsages' => function($q) {
            $q->where('date', date('Y-m-d'));
        }])->orderBy('id', 'desc')->get();
        
        $subIds = $subscribers->pluck('id')->all();
        $openSessionMap = !empty($subIds)
            ? SubscriberSession::whereNull('end_time')
                ->whereIn('subscriber_id', $subIds)
                ->orderByDesc('start_time')
                ->get(['subscriber_id', 'start_time'])
                ->unique('subscriber_id')
                ->keyBy('subscriber_id')
            : collect();

        $activeRouters = MikrotikRouter::where('is_active', true)->orderBy('id')->get();
        $defaultRouterId = $activeRouters->first()?->id;
        $snapshotsByRouter = [];
        foreach ($activeRouters as $routerItem) {
            $snapshotsByRouter[$routerItem->id] = MikrotikService::getCachedBulkSnapshot($routerItem);
        }

        $nowDate = \Carbon\Carbon::now()->format('Y-m-d');
        $threeMonthsAgoStr = \Carbon\Carbon::now()->subMonths(3)->format('Y-m-d');
        
        $subscribers->transform(function($sub) use ($nowDate, $threeMonthsAgoStr, $openSessionMap, $snapshotsByRouter, $defaultRouterId) {
            $todayUsage = $sub->dataUsages->first();
            $sub->downloaded_gb = $todayUsage ? number_format($todayUsage->download_bytes / 1073741824, 2, '.', '') : '0.00';
            $sub->uploaded_gb = $todayUsage ? number_format($todayUsage->upload_bytes / 1073741824, 2, '.', '') : '0.00';
            
            if (in_array($sub->status, ['Active', 'Expired', 'Suspended'])) {
                if (!empty($sub->expiry_date)) {
                    $expDate = substr($sub->expiry_date, 0, 10);
                    if ($expDate <= $threeMonthsAgoStr) {
                        $sub->status = 'Suspended';
                    } elseif ($expDate < $nowDate) {
                        $sub->status = 'Expired';
                    } elseif ($sub->status !== 'Active') {
                        $sub->status = 'Active';
                    }
                } elseif ($sub->status === 'Suspended') {
                    $sub->status = 'Expired';
                }
            }

            $rid = $sub->mikrotik_id ?: $defaultRouterId;
            $snap = $rid ? ($snapshotsByRouter[$rid] ?? null) : null;
            $openSession = $openSessionMap->get($sub->id);
            $isOnline = MikrotikService::isSubscriberOnlineFromBulk($sub, $snap, $openSession, false);
            $tr = $snap ? MikrotikService::resolveSubscriberTrafficEntry($sub, $snap['traffic'] ?? []) : null;

            $sub->is_online = $isOnline;
            $sub->live_dl = ($isOnline && $tr) ? round(((int) ($tr['tx'] ?? 0)) / 1048576, 2) : 0.0;
            $sub->live_ul = ($isOnline && $tr) ? round(((int) ($tr['rx'] ?? 0)) / 1048576, 2) : 0.0;
            
            return $sub;
        });
        
        $now = \Carbon\Carbon::now();
        $threeMonthsAgo = $now->copy()->subMonths(3)->format('Y-m-d');
        $statsRaw = $this->getSubscriberQuery()->selectRaw("
            COUNT(*) as `total`,
            SUM(CASE WHEN status = 'Active' AND (expiry_date IS NULL OR expiry_date >= ?) THEN 1 ELSE 0 END) as `active`,
            SUM(CASE WHEN (status = 'Active' OR status = 'Expired' OR status = 'Suspended') AND expiry_date IS NOT NULL AND expiry_date <= ? THEN 1 ELSE 0 END) as `suspended`,
            SUM(CASE WHEN status = 'Terminated' THEN 1 ELSE 0 END) as `terminated`,
            SUM(CASE WHEN status = 'Not Activated' THEN 1 ELSE 0 END) as `not_activated`,
            SUM(CASE WHEN ((status = 'Expired' OR status = 'Suspended') AND (expiry_date IS NULL OR expiry_date > ?)) OR (status = 'Active' AND expiry_date IS NOT NULL AND expiry_date < ? AND expiry_date > ?) THEN 1 ELSE 0 END) as `expired`,
            SUM(CASE WHEN (status = 'Active' OR status = 'Expired' OR status = 'Suspended') AND expiry_date IS NOT NULL AND expiry_date LIKE ? THEN 1 ELSE 0 END) as `expired_today`,
            SUM(CASE WHEN status = 'Active' AND expiry_date IS NOT NULL AND expiry_date LIKE ? THEN 1 ELSE 0 END) as `expiring_today`,
            SUM(CASE WHEN status = 'Active' AND expiry_date IS NOT NULL AND expiry_date BETWEEN ? AND ? THEN 1 ELSE 0 END) as `expiring_soon`,
            SUM(CASE WHEN expiry_date BETWEEN ? AND ? AND (status = 'Expired' OR status = 'Suspended' OR expiry_date < ?) THEN 1 ELSE 0 END) as `expire_this_month`
        ", [
            $now->format('Y-m-d'), // active
            $threeMonthsAgo, // suspended
            $threeMonthsAgo, $now->format('Y-m-d'), $threeMonthsAgo, // expired
            $now->copy()->subDay()->format('Y-m-d') . '%', // expired_today
            $now->format('Y-m-d') . '%', // expiring_today
            $now->format('Y-m-d'), $now->copy()->addDays(7)->format('Y-m-d'), // expiring_soon
            $now->copy()->startOfMonth()->format('Y-m-d'), $now->copy()->endOfMonth()->format('Y-m-d'), $now->format('Y-m-d') // expire_this_month
        ])->first();

        $onlineCount = $this->getSubscriberQuery()
            ->where('status', 'Active')
            ->where(function($q) use ($now) {
                $q->whereNull('expiry_date')
                  ->orWhere('expiry_date', '>=', $now->format('Y-m-d'));
            })
            ->whereHas('sessions', function ($sq) {
                $sq->whereNull('end_time');
            })
            ->count();

        $stats = [
            'total' => (int) ($statsRaw->total ?? 0),
            'active' => (int) ($statsRaw->active ?? 0),
            'suspended' => (int) ($statsRaw->suspended ?? 0),
            'terminated' => (int) ($statsRaw->terminated ?? 0),
            'not_activated' => (int) ($statsRaw->not_activated ?? 0),
            'expired' => (int) ($statsRaw->expired ?? 0),
            'expired_today' => (int) ($statsRaw->expired_today ?? 0),
            'expiring_today' => (int) ($statsRaw->expiring_today ?? 0),
            'expiring_soon' => (int) ($statsRaw->expiring_soon ?? 0),
            'expire_this_month' => (int) ($statsRaw->expire_this_month ?? 0),
            'online' => (int) $onlineCount
        ];
        
        $packages = $this->getSubscriberQuery()->whereNotNull('package')->distinct()->pluck('package');

        return response()->json([
            'subscribers' => $subscribers,
            'stats' => $stats,
            'packages' => $packages
        ]);
    }

    public function show($id)
    {
        $sub = $this->getSubscriberQuery()->find($id);
        if (!$sub) {
            return response()->json(['error' => 'Not found'], 404);
        }
        return response()->json($sub);
    }

    public function store(Request $request)
    {
        Log::info('Subscriber store called', ['payload' => $request->all()]);
        try {
            $validated = $request->validate([
                'full_name' => 'required|string|max:255'
            ]);

            $data = $request->all();

            if ($request->has('mac_bind') || $request->has('mac_address')) {
                $macBind = $request->input('mac_bind');
                $macAddress = trim((string)$request->input('mac_address', ''));

                if ($macBind === 'yes' && empty($macAddress)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'MAC Address is required when MAC Bind is enabled.'
                    ], 422);
                }

                if ($macBind === 'no') {
                    $data['mac_address'] = '';
                } elseif (!empty($macAddress)) {
                    $cleanMac = strtoupper(str_replace('-', ':', $macAddress));
                    if (!preg_match('/^([0-9A-FA-F]{2}:){5}[0-9A-FA-F]{2}$/', $cleanMac)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Invalid MAC Address format. Example: AA:BB:CC:DD:EE:FF'
                        ], 422);
                    }
                    $data['mac_address'] = $cleanMac;
                } else {
                    $data['mac_address'] = '';
                }
            }
            unset($data['mac_bind']);

            // Ensure DB-required fields exist (migration requires username & password)
            if (empty($data['username'])) {
                $data['username'] = !empty($data['phone']) ? trim($data['phone']) : ('sub' . time() . rand(100,999));
            }
            if (empty($data['password'])) {
                try {
                    $data['password'] = bin2hex(random_bytes(8));
                } catch (\Exception $e) {
                    $data['password'] = substr(md5(uniqid('', true)), 0, 16);
                }
            }
            // Auto-generate PPPoE credentials for MikroTik sync if not provided
            if (empty($data['pppoe_username'])) {
                $data['pppoe_username'] = 'pppoe_' . substr(md5(uniqid('', true)), 0, 8);
            }
            if (empty($data['pppoe_password'])) {
                try {
                    $data['pppoe_password'] = bin2hex(random_bytes(8));
                } catch (\Exception $e) {
                    $data['pppoe_password'] = substr(md5(uniqid('', true)), 0, 16);
                }
            }

            if (!isset($data['user_id'])) {
                $user = auth()->user();
                if ($user) {
                    $data['user_id'] = $user->id;
                }
            }

            $sub = Subscriber::create($data);
            Log::info('Subscriber created', ['id' => $sub->id]);
            
            \App\Models\BillingAccount::create([
                'subscriber_id' => $sub->id,
                'name' => $sub->full_name,
                'type' => 'subscriber',
                'currency' => 'INR',
                'balance' => $sub->balance ?? 0,
                'status' => 'active',
                'description' => 'Ledger for subscriber ' . $sub->full_name
            ]);

            $synced = $this->performSync($sub);
            $msg = 'Subscriber created successfully.';
            if ($synced) {
                $msg .= ' Synced to MikroTik Router.';
            } elseif ($sub->mikrotik_id) {
                $msg .= ' Warning: MikroTik router sync was unsuccessful or router unreachable.';
            }

            return response()->json(['success' => true, 'id' => $sub->id, 'message' => $msg]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::warning('Subscriber validation failed', ['errors' => $e->validator->errors()->toArray()]);
            return response()->json(['success' => false, 'message' => $e->validator->errors()->first()], 422);
        } catch (\Exception $e) {
            Log::error('Subscriber create error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        Log::info('Subscriber update called', ['id' => $id, 'payload' => $request->all()]);
        try {
            $sub = $this->getSubscriberQuery()->find($id);
            if (!$sub) {
                Log::warning('Subscriber not found', ['id' => $id]);
                return response()->json(['success' => false, 'message' => 'Not found'], 404);
            }
            $validated = $request->validate([
                'full_name' => 'sometimes|required|string|max:255'
            ]);
            
            $data = $request->all();

            if ($request->has('mac_bind') || $request->has('mac_address')) {
                $macBind = $request->input('mac_bind');
                $macAddress = trim((string)$request->input('mac_address', ''));

                if ($macBind === 'yes' && empty($macAddress)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'MAC Address is required when MAC Bind is enabled.'
                    ], 422);
                }

                if ($macBind === 'no') {
                    $data['mac_address'] = '';
                } elseif (!empty($macAddress)) {
                    $cleanMac = strtoupper(str_replace('-', ':', $macAddress));
                    if (!preg_match('/^([0-9A-FA-F]{2}:){5}[0-9A-FA-F]{2}$/', $cleanMac)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Invalid MAC Address format. Example: AA:BB:CC:DD:EE:FF'
                        ], 422);
                    }
                    $data['mac_address'] = $cleanMac;
                } else {
                    $data['mac_address'] = '';
                }
            } else {
                unset($data['mac_address']);
            }
            unset($data['mac_bind']);
            if (empty($data['password'])) {
                unset($data['password']);
            } else {
                $data['password'] = bcrypt($data['password']);
            }

            // Auto-populate PPPoE credentials if missing
            if (empty($data['pppoe_username'])) {
                $data['pppoe_username'] = !empty($sub->pppoe_username) ? $sub->pppoe_username : (!empty($sub->username) ? $sub->username : ('pppoe_' . $sub->id));
            }
            if (empty($data['pppoe_password'])) {
                if (!empty($sub->pppoe_password)) {
                    unset($data['pppoe_password']);
                } else {
                    $data['pppoe_password'] = substr(md5($sub->id . 'pppoe_secret_key'), 0, 10);
                }
            }

            // Auto-sync status & expires_at when expiry_date is changed
            if (array_key_exists('expiry_date', $data) && !empty($data['expiry_date'])) {
                try {
                    $expDate = \Carbon\Carbon::parse($data['expiry_date'])->startOfDay();
                    $data['expires_at'] = $expDate->copy()->endOfDay();
                    $today = \Carbon\Carbon::today();
                    $currentStatus = $data['status'] ?? $sub->status;

                    if ($expDate->lt($today) && !in_array($currentStatus, ['Terminated', 'Deactivated', 'Not Activated'])) {
                        $data['status'] = 'Suspended';
                    } elseif ($expDate->gte($today) && in_array($sub->status, ['Suspended', 'Expired']) && !$request->filled('status')) {
                        $data['status'] = 'Active';
                    }
                } catch (\Exception $e) {
                    // Ignore invalid date parse here; validation/DB handles it
                }
            }

            $sub->update($data);
            $sub->refresh();
            Log::info('Subscriber updated', ['id' => $sub->id, 'pppoe_username' => $sub->pppoe_username, 'conn_type' => $sub->connection_type]);
            
            $msg = 'Subscriber updated successfully.';
            if ($sub->status !== 'Not Activated') {
                $synced = $this->performSync($sub);
                if ($synced) {
                    $msg .= ' Synced to MikroTik Router.';
                } elseif ($sub->mikrotik_id) {
                    $msg .= ' (MikroTik router sync failed or router unreachable)';
                }
            }

            return response()->json(['success' => true, 'message' => $msg]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::warning('Subscriber update validation failed', ['errors' => $e->validator->errors()->toArray()]);
            return response()->json(['success' => false, 'message' => $e->validator->errors()->first()], 422);
        } catch (\Exception $e) {
            Log::error('Subscriber update error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        $sub = $this->getSubscriberQuery()->find($id);
        if ($sub) {
            if ($sub->mikrotik_id) {
                try {
                    $router = \App\Models\MikrotikRouter::find($sub->mikrotik_id);
                    if ($router && $router->is_active) {
                        $service = new \App\Services\MikrotikService($router);
                        $service->removeSubscriber($sub);
                    }
                } catch (\Exception $e) { 
                    \Illuminate\Support\Facades\Log::error("Failed to clean up MikroTik for deleted user {$sub->username}: " . $e->getMessage());
                }
            }
            $sub->delete();
        }
        return response()->json(['success' => true]);
    }

    public function bulkDestroy(Request $request)
    {
        $ids = $request->input('ids', []);
        if (empty($ids) || !is_array($ids)) {
            return response()->json(['success' => false, 'error' => 'No IDs provided']);
        }
        
        $deleted = 0;
        foreach ($ids as $id) {
            $sub = $this->getSubscriberQuery()->find($id);
            if ($sub) {
                if ($sub->mikrotik_id) {
                    try {
                        $router = \App\Models\MikrotikRouter::find($sub->mikrotik_id);
                        if ($router && $router->is_active) {
                            $service = new \App\Services\MikrotikService($router);
                            $service->removeSubscriber($sub);
                        }
                    } catch (\Exception $e) { 
                        \Illuminate\Support\Facades\Log::error("Failed to clean up MikroTik for deleted user {$sub->username}: " . $e->getMessage());
                    }
                }
                $sub->delete();
                $deleted++;
            }
        }
        
        return response()->json(['success' => true, 'deleted' => $deleted]);
    }

    protected function performSync($sub, ?MikrotikService $service = null)
    {
        try {
            if (!$service || !$service->isConnected()) {
                $router = MikrotikRouter::getActiveOnlineRouter($sub->mikrotik_id);
                if (!$router) {
                    Log::warning("Cannot sync subscriber {$sub->username}: No online active MikroTik router found.");
                    return false;
                }
                if ($sub->mikrotik_id !== $router->id) {
                    $sub->mikrotik_id = $router->id;
                    try { $sub->saveQuietly(); } catch (\Exception $e) {}
                }
                $service = new MikrotikService($router);
            }

            return $service->syncSubscriberToRouter($sub);
        } catch (\Exception $e) {
            Log::error('Auto-sync failed', ['id' => $sub->id, 'error' => $e->getMessage()]);
            return false;
        }
    }

    public function status(Request $request, $id)
    {
        $sub = $this->getSubscriberQuery()->find($id);
        if ($sub) {
            $status = $request->input('status');
            $sub->status = $status;
            $sub->save();

            // Trigger Mikrotik suspension or activation
            if ($sub->mikrotik_id) {
                try {
                    $mikrotikService = app(\App\Services\MikrotikService::class);
                    if ($status === 'Suspended' || $status === 'Terminated' || $status === 'Deactivated') {
                        $mikrotikService->suspendPppoeUser($sub);
                    } elseif ($status === 'Active') {
                        $mikrotikService->activatePppoeUser($sub);
                    }
                } catch (\Exception $e) {
                    Log::error("Failed to update status on Mikrotik for subscriber {$id}: " . $e->getMessage());
                }
            }
        }
        return response()->json(['success' => true]);
    }

    public function payments($id)
    {
        $payments = \App\Models\Payment::where('subscriber_id', $id)
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function($p) {
                return [
                    'id' => $p->id,
                    'date' => $p->date,
                    'amount' => $p->amount,
                    'method' => $p->payment_method,
                    'reference' => $p->reference_number ?? $p->receipt_number
                ];
            });
        
        return response()->json($payments);
    }

    public function addPayment(Request $request, $id)
    {
        try {
            $sub = clone $this->getSubscriberQuery()->find($id);
            if (!$sub) {
                return response()->json(['success' => false, 'message' => 'Subscriber not found'], 404);
            }

            $validated = $request->validate([
                'amount' => 'required|numeric|min:0.01',
                'payment_date' => 'required|date',
                'payment_method' => 'nullable|string',
                'receipt_number' => 'nullable|string',
                'notes' => 'nullable|string',
            ]);

            $amount = (float) $validated['amount'];
            $user = auth()->user();

            // Validate wallet balance for Reseller/LCO
            if ($user && in_array(strtolower($user->role), ['reseller', 'lco'])) {
                if ((float) $user->wallet_balance < $amount) {
                    return response()->json([
                        'success' => false, 
                        'message' => 'Insufficient wallet balance. You need at least ₹' . number_format($amount, 2) . ' to record this payment.'
                    ], 400);
                }
                
                // Deduct balance and log transaction using User model helper
                try {
                    $user->debitWallet(
                        $amount, 
                        'Recorded payment for subscriber: ' . ($sub->username ?? $sub->full_name),
                        'PAY-' . strtoupper(uniqid())
                    );
                } catch (\Exception $e) {
                    return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
                }
            }

            // Create Payment Record
            \App\Models\Payment::create([
                'subscriber_id' => $sub->id,
                'receipt_number' => $validated['receipt_number'] ?? ('REC-' . strtoupper(uniqid())),
                'amount' => $amount,
                'payment_method' => $validated['payment_method'] ?? 'Cash',
                'date' => $validated['payment_date'],
                'notes' => $validated['notes'] ?? '',
            ]);

            // Reconcile invoices and update subscriber balance
            $sub->reconcileInvoicesAndPayments();

            return response()->json(['success' => true, 'message' => 'Payment recorded successfully.']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'message' => $e->validator->errors()->first()], 422);
        } catch (\Exception $e) {
            \Log::error('Add Payment Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to record payment.'], 500);
        }
    }

    public function deletePayment($id, $pid)
    {
        try {
            $payment = \App\Models\Payment::where('subscriber_id', $id)->find($pid);
            if (!$payment) {
                return response()->json(['success' => false, 'message' => 'Payment not found'], 404);
            }

            $amount = $payment->amount;
            
            // Refund the reseller/LCO
            $user = auth()->user();
            if ($user && in_array(strtolower($user->role), ['reseller', 'lco'])) {
                $user->creditWallet(
                    $amount,
                    'Refund for deleted payment of subscriber: ' . $id,
                    'REF-' . strtoupper(uniqid())
                );
            }

            // Restore subscriber balance
            $sub = \App\Models\Subscriber::find($id);
            if ($sub) {
                $sub->balance = floatval($sub->balance ?? 0) + $amount;
                $sub->save();
            }

            $payment->delete();

            return response()->json(['success' => true, 'message' => 'Payment deleted successfully.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to delete payment.'], 500);
        }
    }

    public function renew(Request $request, $id)
    {
        try {
            $sub = $this->getSubscriberQuery()->find($id);
            if (!$sub) {
                return response()->json(['success' => false, 'message' => 'Subscriber not found'], 404);
            }

            $durationMonths = 1;
            if ($sub->plan_id) {
                $plan = \App\Models\Plan::find($sub->plan_id);
                if ($plan && $plan->duration_months > 0) {
                    $durationMonths = $plan->duration_months;
                }
            }

            $now = \Carbon\Carbon::now();
            $currentExpiry = $sub->expiry_date ? \Carbon\Carbon::parse($sub->expiry_date) : null;

            $paymentStatus = $request->input('payment_status', 'received');
            $amount = floatval($sub->monthly_price ?? 0);
            
            // Handle Payment or Balance Update
            $user = auth()->user();
            
            // Check if user is Reseller/LCO and deduct balance for both paid and unpaid renewals
            // (Because in both cases they are extending the plan on behalf of the admin)
            if ($user && in_array(strtolower($user->role), ['reseller', 'lco']) && $amount > 0) {
                if ((float) $user->wallet_balance < $amount) {
                    return response()->json(['success' => false, 'message' => 'Insufficient wallet balance. You need at least ₹' . number_format($amount, 2) . ' to renew this subscriber.'], 400);
                }
                
                // Deduct balance and log transaction using helper
                try {
                    $user->debitWallet(
                        $amount,
                        'Renewed subscriber: ' . ($sub->username ?? $sub->full_name),
                        'RNW-' . strtoupper(uniqid())
                    );
                } catch (\Exception $e) {
                    return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
                }
            }

            if ($paymentStatus === 'unpaid') {
                if ($amount > 0) {
                    $tax = \App\Models\Tax::where('is_active', true)->where('name', 'GST')->first();
                    $taxRate = $tax ? $tax->rate_percent : 18;
                    $taxAmount = round($amount * ($taxRate / 100), 2);
                    $total = $amount + $taxAmount;

                    $issueDate = date('Y-m-d');
                    $dueDate = \App\Models\Invoice::calculateDueDate($issueDate);

                    $invoice = \App\Models\Invoice::create([
                        'subscriber_id' => $sub->id,
                        'invoice_number' => \App\Models\Invoice::generateNextInvoiceNumber($issueDate),
                        'issue_date' => $issueDate,
                        'due_date' => $dueDate,
                        'subtotal' => $amount,
                        'tax_amount' => $taxAmount,
                        'total_amount' => $total,
                        'status' => 'Unpaid',
                        'related_month' => date('Y-m'),
                    ]);

                    $invoice->items()->create([
                        'description' => 'Plan Renewal - ' . ($sub->plan_name ?? $sub->package ?? 'Custom Plan'),
                        'quantity' => 1,
                        'unit_price' => $amount,
                        'total' => $amount,
                    ]);
                }
            } elseif ($paymentStatus === 'received' && $amount > 0) {
                $receiptNumber = 'REC-' . strtoupper(uniqid());
                
                $tax = \App\Models\Tax::where('is_active', true)->where('name', 'GST')->first();
                $taxRate = $tax ? $tax->rate_percent : 18;
                $taxAmount = round($amount * ($taxRate / 100), 2);
                $total = $amount + $taxAmount;

                $issueDate = date('Y-m-d');
                $dueDate = \App\Models\Invoice::calculateDueDate($issueDate);

                $invoice = \App\Models\Invoice::create([
                    'subscriber_id' => $sub->id,
                    'invoice_number' => \App\Models\Invoice::generateNextInvoiceNumber($issueDate),
                    'issue_date' => $issueDate,
                    'due_date' => $dueDate,
                    'subtotal' => $amount,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $total,
                    'status' => 'Paid',
                    'related_month' => date('Y-m'),
                ]);

                $invoice->items()->create([
                    'description' => 'Plan Renewal - ' . ($sub->plan_name ?? $sub->package ?? 'Custom Plan'),
                    'quantity' => 1,
                    'unit_price' => $amount,
                    'total' => $amount,
                ]);
                
                $payment = \App\Models\Payment::create([
                    'subscriber_id' => $sub->id,
                    'invoice_id' => $invoice->id,
                    'amount' => $amount,
                    'payment_method' => 'Cash',
                    'date' => now()->format('Y-m-d'),
                    'receipt_number' => $receiptNumber,
                    'notes' => 'Renewal Payment'
                ]);
                
                // --- Add to Billing Accounts ---
                $billingAccount = \App\Models\BillingAccount::where('status', 'active')->first();
                if (!$billingAccount) {
                    $billingAccount = \App\Models\BillingAccount::create([
                        'name' => 'Main Cash Register',
                        'type' => 'Cash',
                        'balance' => 0,
                        'currency' => 'INR',
                        'status' => 'active',
                        'description' => 'Default auto-created cash register for system payments.'
                    ]);
                }
                
                \App\Models\Transaction::create([
                    'billing_account_id' => $billingAccount->id,
                    'type' => 'credit',
                    'amount' => $amount,
                    'balance_after' => $billingAccount->balance + $amount,
                    'description' => 'Subscriber Renewal: ' . $sub->full_name . ' - ' . $receiptNumber,
                    'reference_type' => 'App\Models\Payment',
                    'reference_id' => $payment->id
                ]);
                
                $billingAccount->balance += $amount;
                $billingAccount->save();
            }

            $baseDate = (!$currentExpiry || $currentExpiry->isPast()) ? $now->copy() : $currentExpiry->copy();
            $newExpiry = $baseDate->addMonths($durationMonths);
            $sub->expiry_date = $newExpiry->format('Y-m-d');
            $sub->status = 'Active';
            $sub->save();
            $sub->reconcileInvoicesAndPayments();
            $this->performSync($sub);
            
            $msg = 'Subscriber renewed successfully until ' . $sub->expiry_date;
            if ($paymentStatus === 'received') $msg .= ' and receipt generated.';
            if ($paymentStatus === 'unpaid') $msg .= ' and plan price added to balance.';

            return response()->json([
                'success' => true,
                'message' => $msg,
                'invoice_id' => isset($invoice) ? $invoice->id : null
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Subscriber renew error', ['message' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Renewal failed: ' . $e->getMessage()], 500);
        }
    }

    public function deleteFuturePlan($id, $planId)
    {
        try {
            $plan = \App\Models\FuturePlan::where('subscriber_id', $id)->find($planId);
            if (!$plan) {
                return response()->json(['success' => false, 'message' => 'Plan not found'], 404);
            }
            $plan->delete();
            return response()->json(['success' => true, 'message' => 'Future plan deleted successfully']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Delete future plan error', ['message' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Delete failed: ' . $e->getMessage()], 500);
        }
    }

    public function traffic($id)
    {
        try {
            $sub = $this->getSubscriberQuery()->find($id);
            if (!$sub) {
                return response()->json(['success' => false, 'message' => 'Not found'], 404);
            }
            if (!$sub->mikrotik_id) {
                return response()->json(['success' => false, 'message' => 'No Mikrotik router assigned', 'rx' => 0, 'tx' => 0]);
            }

            $service = app(\App\Services\MikrotikService::class);
            $result = $service->getSubscriberTraffic($sub);

            if (empty($result['success'])) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Not online',
                    'rx' => 0,
                    'tx' => 0
                ]);
            }

            \App\Models\SubscriberSession::ensureUsageTrackingReady();

            // Only open a new session when real uptime, genuine CPE upload, or Netwatch UP is present (never downstream probes)
            $openSession = \App\Models\SubscriberSession::where('subscriber_id', $sub->id)
                ->whereNull('end_time')
                ->latest('start_time')
                ->first();

            $hasGenuineUpload = (($result['tx'] ?? 0) > 0) || !empty($result['cpe_upload_active']);
            $hasActiveTunnel = !empty($result['uptime']);
            $netwatchExplicitlyUp = ($result['netwatch_up'] ?? null) === true;

            if (!$openSession && ($hasActiveTunnel || $hasGenuineUpload || $netwatchExplicitlyUp)) {
                $uptimeSecs = $hasActiveTunnel
                    ? \App\Services\MikrotikService::parseRouterOsUptimeSec((string) $result['uptime'])
                    : 0;
                $startAt = $uptimeSecs > 0
                    ? now()->subSeconds($uptimeSecs)
                    : (!empty($result['netwatch_since_ts']) && (int) $result['netwatch_since_ts'] <= time()
                        ? \Carbon\Carbon::createFromTimestamp((int) $result['netwatch_since_ts'])
                        : now());

                $lastEnded = \App\Models\SubscriberSession::where('subscriber_id', $sub->id)
                    ->whereNotNull('end_time')
                    ->max('end_time');
                if ($lastEnded) {
                    $lastEndC = \Carbon\Carbon::parse($lastEnded);
                    if ($startAt->lte($lastEndC)) {
                        $startAt = ($lastEndC->diffInSeconds($startAt, false) >= -5)
                            ? (now()->gt($lastEndC) ? $lastEndC->copy()->addSecond() : now())
                            : now();
                    }
                }

                $openSession = \App\Models\SubscriberSession::create([
                    'subscriber_id' => $sub->id,
                    'start_time' => $startAt,
                    'ip_address' => $sub->static_ip ?: ($sub->public_ip ?: null),
                    'mac_address' => $sub->mac_address ?: null,
                ]);
            }

            $dlBytes = (int) ($result['total_download_bytes'] ?? 0);
            $ulBytes = (int) ($result['total_upload_bytes'] ?? 0);
            $counterSource = !empty($result['counter_source']) ? (string) $result['counter_source'] : null;
            $maxPlanMbps = \App\Models\SubscriberDataUsage::subscriberPlanMaxMbps($sub);
            if ($openSession && ($dlBytes > 0 || $ulBytes > 0)) {
                $isPerSess = !empty($result['per_session_counter']);
                $baseline = (!$isPerSess && $openSession->last_counter_dl === null)
                    ? \App\Models\SubscriberSession::latestBaselineForSubscriber($sub->id, 600)
                    : null;
                \App\Models\SubscriberSession::recordSessionCounter(
                    $openSession,
                    $dlBytes,
                    $ulBytes,
                    $isPerSess,
                    true,
                    $baseline['dl'] ?? null,
                    $baseline['ul'] ?? null,
                    $counterSource,
                    $maxPlanMbps
                );
            }

            $todayUsage = null;
            if ($dlBytes > 0 || $ulBytes > 0) {
                $todayUsage = \App\Models\SubscriberDataUsage::recordRouterCounter(
                    $sub->id,
                    now()->toDateString(),
                    $dlBytes,
                    $ulBytes,
                    15,
                    $counterSource,
                    $maxPlanMbps
                );
            }

            $uptime = $result['uptime'] ?? null;
            if (empty($uptime) && $openSession) {
                $secs = (int) max(0, round(\Carbon\Carbon::parse($openSession->start_time, 'UTC')->diffInSeconds(now('UTC'))));
                $d = intdiv($secs, 86400);
                $h = intdiv($secs % 86400, 3600);
                $m = intdiv($secs % 3600, 60);
                $s = $secs % 60;
                $uptime = ($d > 0 ? "{$d}d" : '') . ($h > 0 ? "{$h}h" : '') . "{$m}m{$s}s";
            }

            return response()->json([
                'success' => true,
                'rx' => $result['rx'] ?? 0,
                'tx' => $result['tx'] ?? 0,
                'total_download_bytes' => $todayUsage ? (int) $todayUsage->download_bytes : $dlBytes,
                'total_upload_bytes' => $todayUsage ? (int) $todayUsage->upload_bytes : $ulBytes,
                'session_download_bytes' => $openSession ? (int) ($openSession->download_bytes ?? 0) : 0,
                'session_upload_bytes' => $openSession ? (int) ($openSession->upload_bytes ?? 0) : 0,
                'session_total_bytes' => $openSession ? (int) ($openSession->total_bytes ?? 0) : 0,
                'today_date' => now()->toDateString(),
                'session_start' => $openSession ? \Carbon\Carbon::parse($openSession->start_time, 'UTC')->timezone('Asia/Kolkata')->format('Y-m-d h:i:s A') : null,
                'uptime' => $uptime,
                'timestamp' => now()->toIso8601String()
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Subscriber traffic error', ['message' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'rx' => 0, 'tx' => 0], 200);
        }
    }

    public function trafficBulk(Request $request)
    {
        $routerId = $request->query('router_id');
        if (!$routerId || $routerId === 'default') {
            $router = \App\Models\MikrotikRouter::getActiveOnlineRouter();
        } else {
            $router = \App\Models\MikrotikRouter::find($routerId);
        }

        if (!$router || !$router->is_active) {
            return response()->json(['success' => false, 'message' => 'No active router found']);
        }

        $port = (int) ($router->port ?: 8728);
        $liveCacheKey = MikrotikService::bulkLiveCacheKey((string) $router->ip_address, $port);
        $result = (!app()->runningUnitTests() && !$request->boolean('fresh')) ? Cache::get($liveCacheKey) : null;

        if (!is_array($result) || empty($result['success'])) {
            $service = app(\App\Services\MikrotikService::class);
            $result = $service->getTrafficBulk($router->ip_address, $router->username, $router->password, $port);
        }

        if ($result && isset($result['success']) && $result['success']) {
            $defaultRouterId = MikrotikRouter::where('is_active', true)->orderBy('id')->value('id');
            $todayDate = now()->format('Y-m-d');
            $routerSubsQuery = $this->getSubscriberQuery()
                ->where('status', 'Active')
                ->where(function ($q) use ($todayDate) {
                    $q->whereNull('expiry_date')
                        ->orWhere('expiry_date', '>=', $todayDate);
                })
                ->where(function ($q) use ($router, $defaultRouterId) {
                    $q->where('mikrotik_id', $router->id);
                    if ($defaultRouterId !== null && (int) $router->id === (int) $defaultRouterId) {
                        $q->orWhereNull('mikrotik_id');
                    }
                });
            $routerSubs = $routerSubsQuery->get();
            $subIds = $routerSubs->pluck('id')->all();
            $openSessions = !empty($subIds)
                ? SubscriberSession::whereNull('end_time')
                    ->whereIn('subscriber_id', $subIds)
                    ->orderByDesc('start_time')
                    ->get(['subscriber_id', 'start_time'])
                    ->unique('subscriber_id')
                    ->keyBy('subscriber_id')
                : collect();

            $onlineSubscriberIds = [];
            foreach ($routerSubs as $rSub) {
                $openSess = $openSessions->get($rSub->id);
                if (MikrotikService::isSubscriberOnlineFromBulk($rSub, $result, $openSess, true)) {
                    $onlineSubscriberIds[] = (int) $rSub->id;
                }
            }

            return response()->json([
                'success' => true,
                'router_id' => (int) $router->id,
                'traffic' => $result['traffic'] ?? [],
                'online' => $result['online'] ?? [],
                'online_subscriber_ids' => $onlineSubscriberIds,
                'timestamp' => now()->toIso8601String(),
                'sample_interval_ms' => 5000,
            ]);
        }

        return response()->json([
            'success' => false,
            'router_id' => (int) $router->id,
            'message' => $result['message'] ?? 'Failed to fetch traffic from router'
        ], 200);
    }

    // Import CSV
    public function import(Request $request)
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');
        
        $file = $request->file('file') ?? $request->file('csv_file');
        if (!$file) {
            return response()->json(['success' => false, 'message' => 'No CSV file uploaded'], 400);
        }

        $handle = fopen($file->getRealPath(), "r");
        if ($handle === FALSE) {
            return response()->json(['success' => false, 'message' => 'Failed to open uploaded CSV file'], 500);
        }

        $header = fgetcsv($handle, 0, ",");
        if (!$header) {
            fclose($handle);
            return response()->json(['success' => false, 'message' => 'Invalid or empty CSV file'], 400);
        }
        
        // Clean BOM from first column if present
        $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', trim($header[0]));
        $header = array_map(function($h) { return trim(strtolower($h)); }, $header);
        
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $rowNum = 1; // Header line

        while (($data = fgetcsv($handle, 0, ",")) !== FALSE) {
            $rowNum++;

            // Skip completely empty rows
            if (empty($data) || (count($data) === 1 && trim((string)$data[0]) === '')) {
                continue;
            }

            // Adjust data array length to match header count (never skip rows due to column count mismatch!)
            if (count($data) < count($header)) {
                $data = array_pad($data, count($header), '');
            } elseif (count($data) > count($header)) {
                $data = array_slice($data, 0, count($header));
            }

            $row = array_combine($header, $data);

            // Clean up row keys and values
            $cleanRow = [];
            foreach ($row as $k => $v) {
                $cleanRow[trim((string)$k)] = trim((string)$v);
            }
            $row = $cleanRow;

            // Find existing subscriber by ID, Username, PPPoE Username, or Phone (ignoring empty strings!)
            $existingSub = null;
            if (!empty($row['id']) && is_numeric($row['id']) && (int)$row['id'] > 0) {
                $existingSub = Subscriber::find((int)$row['id']);
            }
            if (!$existingSub && isset($row['username']) && trim((string)$row['username']) !== '') {
                $existingSub = Subscriber::where('username', trim((string)$row['username']))->first();
            }
            if (!$existingSub && isset($row['pppoe_username']) && trim((string)$row['pppoe_username']) !== '') {
                $existingSub = Subscriber::where('pppoe_username', trim((string)$row['pppoe_username']))->first();
            }
            if (!$existingSub && isset($row['phone']) && trim((string)$row['phone']) !== '') {
                $existingSub = Subscriber::where('phone', trim((string)$row['phone']))->first();
            }

            $subscriber = $existingSub ?? new Subscriber();
            $fillable = $subscriber->getFillable();
            
            foreach ($row as $key => $value) {
                if ($key !== 'id' && in_array($key, $fillable) && $value !== '') {
                    $subscriber->$key = $value;
                }
            }
            
            // Plan matching by plan_name
            if (!empty($row['plan_name'])) {
                $planNameStr = trim($row['plan_name']);
                $plan = \App\Models\Plan::where('plan_name', $planNameStr)->first();
                if ($plan) {
                    $subscriber->plan_id = $plan->id;
                    $subscriber->plan_name = $plan->plan_name;
                    $subscriber->package = $plan->plan_name;
                    if (empty($subscriber->monthly_price) || floatval($subscriber->monthly_price) == 0) {
                        $subscriber->monthly_price = $plan->price ?? 0;
                    }
                } else {
                    $subscriber->plan_name = $planNameStr;
                    $subscriber->package = $planNameStr;
                }
            }

            // Fallbacks and normalization for status
            if (empty($subscriber->status)) {
                $subscriber->status = 'Active';
            } else {
                $subscriber->status = ucfirst(strtolower(trim($subscriber->status)));
                if (in_array($subscriber->status, ['Deactive', 'Deactivated', 'Inactive'])) {
                    $subscriber->status = 'Suspended';
                }
            }
            
            if (empty($subscriber->connection_type)) $subscriber->connection_type = 'PPPoE';

            // Username fallback & collision prevention
            if (empty($subscriber->username)) {
                if (!empty($subscriber->pppoe_username)) {
                    $subscriber->username = $subscriber->pppoe_username;
                } else {
                    $subscriber->username = 'sub_' . uniqid() . '_' . rand(1000, 9999);
                }
            }

            // Prevent username collision with OTHER subscribers
            $userCheck = Subscriber::where('username', $subscriber->username);
            if ($subscriber->exists) {
                $userCheck->where('id', '!=', $subscriber->id);
            }
            if ($userCheck->count() > 0) {
                $subscriber->username = $subscriber->username . '_' . rand(100, 999);
            }

            if (empty($subscriber->password)) {
                $subscriber->password = !empty($subscriber->pppoe_password) ? $subscriber->pppoe_password : substr(md5(uniqid('', true)), 0, 16);
            }
            if (empty($subscriber->pppoe_username)) {
                $subscriber->pppoe_username = $subscriber->username;
            }

            // Prevent pppoe_username collision with OTHER subscribers
            if (!empty($subscriber->pppoe_username)) {
                $pppoeCheck = Subscriber::where('pppoe_username', $subscriber->pppoe_username);
                if ($subscriber->exists) {
                    $pppoeCheck->where('id', '!=', $subscriber->id);
                }
                if ($pppoeCheck->count() > 0) {
                    $subscriber->pppoe_username = $subscriber->pppoe_username . '_' . rand(100, 999);
                }
            }

            if (empty($subscriber->pppoe_password)) {
                $subscriber->pppoe_password = $subscriber->password;
            }
            
            // Normalize dates from CSV safely
            if (!empty($subscriber->expiry_date)) {
                $parsedExp = strtotime($subscriber->expiry_date);
                if ($parsedExp && $parsedExp > 0) {
                    $subscriber->expiry_date = date('Y-m-d H:i:s', $parsedExp);
                } else {
                    $subscriber->expiry_date = null;
                }
            }
            if (!empty($subscriber->installation_date)) {
                $parsedInst = strtotime($subscriber->installation_date);
                if ($parsedInst && $parsedInst > 0) {
                    $subscriber->installation_date = date('Y-m-d H:i:s', $parsedInst);
                } else {
                    $subscriber->installation_date = null;
                }
            }

            // Numeric field safety
            if (isset($subscriber->monthly_price)) $subscriber->monthly_price = floatval($subscriber->monthly_price);
            if (isset($subscriber->balance)) $subscriber->balance = floatval($subscriber->balance);
            if (isset($subscriber->due_day)) $subscriber->due_day = intval($subscriber->due_day);

            try {
                $isNew = !$subscriber->exists;
                $subscriber->save();
                if ($isNew) $imported++; else $updated++;
            } catch (\Exception $e) {
                $skipped++;
                $errors[] = "Row {$rowNum}: " . $e->getMessage();
                Log::error("Import failed for row {$rowNum}: " . json_encode($row) . " Error: " . $e->getMessage());
                continue;
            }
        }
        fclose($handle);
        
        $msg = "CSV Import complete. {$imported} new subscribers added, {$updated} updated.";
        if ($skipped > 0) {
            $msg .= " ({$skipped} rows skipped due to errors).";
        }

        return response()->json([
            'success' => true, 
            'imported' => $imported,
            'updated' => $updated, 
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 50),
            'message' => $msg
        ]);
    }

    public function importTemplate()
    {
        $fields = [
            'id',
            'username',
            'password',
            'full_name',
            'phone',
            'email',
            'national_id',
            'address',
            'area',
            'building',
            'fathers_name',
            'district',
            'state',
            'status',
            'mikrotik_id',
            'connection_type',
            'isp_route',
            'nat_out_interface',
            'pppoe_username',
            'pppoe_password',
            'mikrotik_profile',
            'mikrotik_queue',
            'static_ip',
            'public_ip',
            'mac_address',
            'installation_date',
            'expiry_date',
            'plan_name',
            'monthly_price',
            'due_day',
            'balance',
            'notes'
        ];
        
        $header = implode(',', $fields);
        $samples = [
            'id' => '',
            'username' => 'john_doe',
            'password' => 'pass1234',
            'full_name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'national_id' => '123456789012',
            'address' => '123 Main St',
            'area' => 'Downtown',
            'building' => 'Tower A',
            'fathers_name' => 'Robert Doe',
            'district' => 'Central',
            'state' => 'State Name',
            'status' => 'Active',
            'mikrotik_id' => '1',
            'connection_type' => 'PPPoE',
            'isp_route' => 'Auto',
            'nat_out_interface' => '',
            'pppoe_username' => 'john_pppoe',
            'pppoe_password' => 'secret123',
            'mikrotik_profile' => 'default',
            'mikrotik_queue' => 'default',
            'static_ip' => '192.168.1.100',
            'public_ip' => '',
            'mac_address' => '00:11:22:33:44:55',
            'installation_date' => date('Y-m-d'),
            'expiry_date' => date('Y-m-d', strtotime('+30 days')),
            'plan_name' => 'Basic 10Mbps',
            'monthly_price' => '500',
            'due_day' => '1',
            'balance' => '0',
            'notes' => 'Imported via CSV'
        ];
        
        $sample = implode(',', array_map(function($f) use ($samples) {
            return '"' . str_replace('"', '""', $samples[$f] ?? '') . '"';
        }, $fields));

        $csv = $header . "\n" . $sample . "\n";
        
        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="subscribers_sample.csv"'
        ]);
    }

    public function export(Request $request)
    {
        $query = $this->getSubscriberQuery();

        if ($request->filled('search')) {
            $q = $request->input('search');
            $query->where(function($qBuilder) use ($q) {
                $qBuilder->where('username', 'like', "%{$q}%")
                         ->orWhere('full_name', 'like', "%{$q}%")
                         ->orWhere('phone', 'like', "%{$q}%")
                         ->orWhere('pppoe_username', 'like', "%{$q}%");
            });
        }
        if ($request->filled('status') && $request->input('status') !== 'All') {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('package')) {
            $query->where(function($qBuilder) use ($request) {
                $qBuilder->where('plan_name', $request->input('package'))
                         ->orWhere('package', $request->input('package'));
            });
        }
        if ($request->filled('connection_type')) {
            $query->where('connection_type', $request->input('connection_type'));
        }
        if ($request->filled('router_id')) {
            $query->where('mikrotik_id', $request->input('router_id'));
        }

        $subs = $query->limit(5000)->get();

        $fields = [
            'id',
            'username',
            'password',
            'full_name',
            'phone',
            'email',
            'national_id',
            'address',
            'area',
            'building',
            'fathers_name',
            'district',
            'state',
            'status',
            'mikrotik_id',
            'connection_type',
            'isp_route',
            'nat_out_interface',
            'pppoe_username',
            'pppoe_password',
            'mikrotik_profile',
            'mikrotik_queue',
            'static_ip',
            'public_ip',
            'mac_address',
            'installation_date',
            'expiry_date',
            'plan_name',
            'monthly_price',
            'due_day',
            'balance',
            'notes'
        ];

        $lines = [implode(',', $fields)];

        foreach ($subs as $s) {
            $row = [];
            foreach ($fields as $field) {
                $val = $s->$field ?? '';
                $row[] = '"' . str_replace('"', '""', (string)$val) . '"';
            }
            $lines[] = implode(',', $row);
        }

        $csv = implode("\n", $lines);
        $fileName = 'subscribers_export_' . date('Y-m-d') . '.csv';
        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\""
        ]);
    }

    public function discoverMac(Request $request)
    {
        $ip = trim($request->input('ip', ''));
        $pppoe = trim($request->input('pppoe', ''));
        $routerId = $request->input('router_id');

        $router = MikrotikRouter::getActiveOnlineRouter($routerId ? (int)$routerId : null);
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'No active online MikroTik router found.']);
        }

        $service = new MikrotikService($router);
        $mac = $service->discoverSubscriberMac($ip, $pppoe);

        if ($mac) {
            return response()->json(['success' => true, 'mac' => $mac]);
        }

        return response()->json(['success' => false, 'message' => 'MAC address not found on active router.']);
    }

    public function syncAll(Request $request)
    {
        @set_time_limit(600);
        @ini_set('max_execution_time', '600');

        $routerId = $request->input('router_id');
        $activeOnly = $request->boolean('active_only', false);
        $offset = (int) $request->input('offset', 0);
        $limit = (int) $request->input('limit', 0);

        $query = $this->getSubscriberQuery();
        
        if ($activeOnly) {
            $query->where('status', 'Active');
        }

        if (!empty($routerId) && $routerId !== 'all') {
            $query->where('mikrotik_id', $routerId);
        }

        $totalCount = $query->count();

        if ($limit > 0) {
            $query->offset($offset)->limit($limit);
        }

        $subscribers = $query->get();

        $synced = 0;
        $failed = 0;
        $skipped = 0;
        $errors = [];

        $primaryRouter = MikrotikRouter::getActiveOnlineRouter(!empty($routerId) && $routerId !== 'all' ? (int)$routerId : null);
        $primaryService = null;
        if ($primaryRouter) {
            $primaryService = new MikrotikService($primaryRouter);
            if ($primaryService->isConnected()) {
                $primaryService->preloadRouterCache();
            } else {
                $primaryService = null;
            }
        }

        foreach ($subscribers as $sub) {
            try {
                $res = $this->performSync($sub, $primaryService);
                if ($res) {
                    $synced++;
                } else {
                    $failed++;
                    $errors[] = "Subscriber {$sub->username} failed sync";
                }
            } catch (\Exception $e) {
                $failed++;
                $errors[] = "Subscriber {$sub->username}: " . $e->getMessage();
            }
        }

        return response()->json([
            'success' => true,
            'total' => $totalCount,
            'chunk_total' => count($subscribers),
            'synced' => $synced,
            'failed' => $failed,
            'skipped' => $skipped,
            'errors' => array_values(array_unique($errors)),
            'message' => "Synced {$synced} subscribers. Failed: {$failed}, Skipped: {$skipped}."
        ]);
    }

    public function syncOne($id)
    {
        // Sync a specific subscriber to MikroTik
        try {
            $sub = $this->getSubscriberQuery()->find($id);
            if (!$sub) {
                Log::warning('Subscriber not found for sync', ['subscriber_id' => $id]);
                return response()->json(['success' => false, 'message' => 'Subscriber not found'], 404);
            }

            // Get router details
            $routerId = $sub->mikrotik_id ?? null;
            if (!$routerId) {
                $defaultActiveRouter = MikrotikRouter::where('is_active', true)->first();
                if ($defaultActiveRouter) {
                    $sub->mikrotik_id = $defaultActiveRouter->id;
                    try { $sub->saveQuietly(); } catch (\Exception $e) {}
                    $routerId = $defaultActiveRouter->id;
                }
            }

            if (!$routerId) {
                Log::warning('Subscriber has no MikroTik router assigned', ['subscriber_id' => $id]);
                return response()->json(['success' => false, 'message' => 'No active MikroTik router available for subscriber'], 400);
            }

            $router = MikrotikRouter::find($routerId);
            if (!$router || !$router->is_active) {
                Log::warning('MikroTik router not found or inactive', ['router_id' => $routerId]);
                return response()->json(['success' => false, 'message' => 'MikroTik router not found or inactive'], 400);
            }

            // Validate subscriber has PPPoE credentials
            $pppoeUsername = $sub->pppoe_username;
            $pppoePassword = $sub->pppoe_password;
            
            // Auto-generate if missing
            if (!$pppoeUsername) {
                $pppoeUsername = 'pppoe_' . substr(md5(uniqid('', true)), 0, 8);
                $sub->pppoe_username = $pppoeUsername;
                Log::info('Auto-generated PPPoE username for subscriber', ['subscriber_id' => $id, 'pppoe_username' => $pppoeUsername]);
            }
            if (!$pppoePassword) {
                try {
                    $pppoePassword = bin2hex(random_bytes(8));
                } catch (\Exception $e) {
                    $pppoePassword = substr(md5(uniqid('', true)), 0, 16);
                }
                $sub->pppoe_password = $pppoePassword;
                Log::info('Auto-generated PPPoE password for subscriber', ['subscriber_id' => $id]);
            }
            
            // Save if we generated credentials
            if (!$sub->wasRecentlyCreated && ($sub->isDirty('pppoe_username') || $sub->isDirty('pppoe_password'))) {
                $sub->save();
                Log::info('Saved auto-generated PPPoE credentials for subscriber', ['subscriber_id' => $id]);
            }

            // Sync to MikroTik
            $service = new MikrotikService($router);
            $profile = $sub->mikrotik_profile ?? 'default';
            
            Log::info('Starting MikroTik sync', [
                'subscriber_id' => $id,
                'router_id' => $routerId,
                'pppoe_username' => $pppoeUsername,
                'profile' => $profile
            ]);

            $syncSuccess = $this->performSync($sub);

            if ($syncSuccess) {
                Log::info('MikroTik sync successful', [
                    'subscriber_id' => $id,
                    'router_id' => $routerId
                ]);
                return response()->json([
                    'success' => true,
                    'message' => "Subscriber '{$sub->full_name}' ({$pppoeUsername}) synced to MikroTik router '{$router->name}' successfully.",
                    'details' => [
                        'subscriber_id' => $sub->id,
                        'full_name' => $sub->full_name,
                        'router_name' => $router->name,
                        'router_ip' => $router->ip_address,
                        'pppoe_username' => $pppoeUsername,
                        'profile' => $profile,
                        'sync_timestamp' => now()->toIso8601String()
                    ]
                ]);
            } else {
                Log::error('MikroTik sync failed', [
                    'subscriber_id' => $id,
                    'router_id' => $routerId
                ]);
                return response()->json([
                    'success' => false,
                    'message' => "Failed to sync subscriber to MikroTik."
                ], 500);
            }
        } catch (\Exception $e) {
            Log::error('MikroTik sync exception', [
                'subscriber_id' => $id,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Sync error: ' . $e->getMessage()
            ], 500);
        }
    }
    public function activate($id)
    {
        try {
            $sub = $this->getSubscriberQuery()->find($id);
            if (!$sub) {
                return response()->json(['success' => false, 'message' => 'Subscriber not found'], 404);
            }

            if ($sub->status !== 'Not Activated') {
                return response()->json(['success' => false, 'message' => 'Subscriber is already activated'], 400);
            }

            $sub->status = 'Active';
            $sub->save();

            $this->performSync($sub);

            return response()->json(['success' => true, 'message' => 'Subscriber activated successfully']);
        } catch (\Exception $e) {
            Log::error('Subscriber activation error', ['message' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function releaseMac($id)
    {
        try {
            $sub = $this->getSubscriberQuery()->find($id);
            if (!$sub) {
                return response()->json(['success' => false, 'message' => 'Subscriber not found'], 404);
            }

            $sub->mac_address = '';
            $sub->save();

            $msg = 'MAC Address released successfully.';

            if ($sub->mikrotik_id) {
                try {
                    $router = MikrotikRouter::getActiveOnlineRouter($sub->mikrotik_id);
                    if ($router) {
                        $service = new MikrotikService($router);
                        // Sync subscriber to clear caller-id / mac binding on router
                        $service->syncSubscriberToRouter($sub);
                        // Kick active PPPoE session so subscriber can reconnect with new MAC
                        $username = $sub->pppoe_username ?? $sub->username;
                        if (!empty($username)) {
                            $service->kickActiveSession($username);
                        }
                        $msg .= ' Removed MAC binding on MikroTik router & reset active session.';
                    } else {
                        $msg .= ' (MikroTik router is offline or unreachable)';
                    }
                } catch (\Exception $e) {
                    Log::error("Failed to release MAC on MikroTik for subscriber {$id}: " . $e->getMessage());
                    $msg .= ' (Warning: Failed to remove MAC from router: ' . $e->getMessage() . ')';
                }
            }

            return response()->json(['success' => true, 'message' => $msg]);
        } catch (\Exception $e) {
            Log::error('Release MAC error', ['message' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}

