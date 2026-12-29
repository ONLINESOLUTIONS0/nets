<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Subscriber extends Authenticatable
{
    use Notifiable;
    
    protected $fillable = [
        'username', 'password', 'router_id', 'plan_name', 'status', 'expires_at', 'full_name', 'phone', 'email', 'address', 'national_id', 'package', 'acs_device_id', 'notes', 'installation_notes', 'happy_code', 'plan_id', 'pppoe_username', 'pppoe_password', 'connection_type', 'wireless_ap_id', 'wireless_cpe_mac', 'wireless_cpe_ip', 'wireless_signal', 'static_ip', 'mac_address', 'mikrotik_profile', 'mikrotik_queue', 'installation_date', 'expiry_date', 'monthly_price', 'due_day', 'balance', 'area', 'zone_id', 'assigned_engineer_id', 'installed_by', 'building', 'mikrotik_id', 'isp_route', 'public_ip', 'nat_out_interface', 'fathers_name', 'district', 'state', 'latitude', 'longitude', 'gps_accuracy_m', 'gps_locked_at', 'gps_locked_by', 'user_id', 'kyc_submitted_at', 'installed_at'
    ];

    protected $casts = [
        'kyc_submitted_at' => 'datetime',
        'installed_at' => 'datetime',
        'gps_locked_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
        'gps_accuracy_m' => 'float',
    ];

    protected static function boot()
    {
        parent::boot();

        // When a subscriber is deleted, queue the ONT(s) linked to it for removal from the OLT.
        static::deleted(function ($subscriber) {
            try {
                app(\App\Services\OltOnuRemoval::class)->queueForDeletedSubscriber($subscriber);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Queueing ONT removal for deleted subscriber failed: ' . $e->getMessage());
            }
        });

        static::saving(function ($subscriber) {
            if (!empty($subscriber->phone)) {
                $cleanPhone = preg_replace('/[^0-9+]/', '', trim($subscriber->phone));
                if (!empty($cleanPhone) && (empty($subscriber->username) || str_starts_with($subscriber->username, 'sub_'))) {
                    $subscriber->username = $cleanPhone;
                }
            }
        });

        static::saved(function ($subscriber) {
            if (empty($subscriber->mac_address) || (!$subscriber->wasRecentlyCreated && !$subscriber->wasChanged('mac_address'))) {
                return;
            }
            try {
                app(\App\Services\OltService::class)->assignUnassignedOnusForSubscriber($subscriber);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Auto-assigning OLT ONUs for subscriber MAC failed: ' . $e->getMessage());
            }
        });
    }

    public function mikrotikRouter()
    {
        return $this->belongsTo(MikrotikRouter::class, 'mikrotik_id');
    }

    public function billingAccount()
    {
        return $this->hasOne(BillingAccount::class);
    }

    public function acsDevice()
    {
        return $this->hasOne(AcsDevice::class, 'subscriber_id');
    }

    public function oltOnus()
    {
        return $this->hasMany(OltDiscoveredOnu::class, 'subscriber_id');
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function futurePlans()
    {
        return $this->hasMany(FuturePlan::class);
    }

    public function dataUsages()
    {
        return $this->hasMany(SubscriberDataUsage::class);
    }

    public function sessions()
    {
        return $this->hasMany(SubscriberSession::class);
    }

    public function recharges()
    {
        return $this->hasMany(Recharge::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function kyc()
    {
        return $this->hasOne(SubscriberKyc::class);
    }

    public function zone()
    {
        return $this->belongsTo(OltZone::class, 'zone_id');
    }

    public function assignedEngineer()
    {
        return $this->belongsTo(User::class, 'assigned_engineer_id');
    }

    public function installer()
    {
        return $this->belongsTo(User::class, 'installed_by');
    }

    public function wirelessAp()
    {
        return $this->belongsTo(Device::class, 'wireless_ap_id');
    }

    public function reconcileInvoicesAndPayments()
    {
        \Illuminate\Support\Facades\DB::transaction(function() {
            // 1. Get all invoices ordered by issue_date ASC, id ASC
            $invoices = $this->invoices()
                ->orderBy('issue_date', 'asc')
                ->orderBy('id', 'asc')
                ->get();
                
            // Reset all invoice statuses to Unpaid first
            foreach ($invoices as $invoice) {
                $invoice->status = 'Unpaid';
                $invoice->save();
            }

            // Clear all invoice associations for payments first
            $payments = $this->payments()
                ->orderBy('date', 'asc')
                ->orderBy('id', 'asc')
                ->get();
            foreach ($payments as $payment) {
                $payment->invoice_id = null;
                $payment->save();
            }

            // 2. Distribute payments using the split-and-allocate algorithm
            foreach ($invoices as $invoice) {
                $needed = floatval($invoice->total_amount);
                $originallyNeeded = $needed;
                
                // Fetch fresh list of payments for the subscriber that are not linked to any invoice
                $unlinkedPayments = $this->payments()
                    ->whereNull('invoice_id')
                    ->orderBy('date', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();
                
                $pIndex = 0;
                while ($needed > 0 && $pIndex < count($unlinkedPayments)) {
                    $payment = $unlinkedPayments[$pIndex];
                    $available = floatval($payment->amount);
                    
                    if ($available <= 0) {
                        $pIndex++;
                        continue;
                    }
                    
                    if ($available > $needed + 0.001) {
                        // Split payment: Update current payment to match the needed amount
                        $remainder = $available - $needed;
                        
                        $payment->amount = $needed;
                        $payment->invoice_id = $invoice->id;
                        $payment->save();
                        
                        // Create a new payment record for the remainder
                        \App\Models\Payment::create([
                            'subscriber_id' => $this->id,
                            'invoice_id' => null,
                            'receipt_number' => $payment->receipt_number . '-SPLIT',
                            'amount' => $remainder,
                            'payment_method' => $payment->payment_method,
                            'reference_number' => $payment->reference_number,
                            'date' => $payment->date,
                            'notes' => $payment->notes ? ($payment->notes . ' (Remainder)') : 'Split remainder',
                        ]);
                        
                        $needed = 0;
                    } else {
                        // Allocate whole payment to this invoice
                        $payment->invoice_id = $invoice->id;
                        $payment->save();
                        
                        $needed -= $available;
                        $pIndex++;
                    }
                }
                
                if ($needed <= 0.001) {
                    $invoice->status = 'Paid';
                } elseif ($needed < $originallyNeeded) {
                    $invoice->status = 'Partial';
                } else {
                    $invoice->status = 'Unpaid';
                }
                $invoice->save();
            }
            
            // Recalculate true subscriber balance: Total Invoices - Total Payments
            $totalInvoiced = $this->invoices()->sum('total_amount');
            $totalPaid = $this->payments()->sum('amount');
            $this->balance = floatval($totalInvoiced) - floatval($totalPaid);
            $this->save();
        });
    }
}
