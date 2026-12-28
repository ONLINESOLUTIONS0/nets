@extends('layouts.app')
@section('title','Subscriber Profile')

@section('head')
<style>
/* Responsive Mobile View */
.sub-profile-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 10px;
}
.sub-profile-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
    gap: 5px;
    max-width: 100%;
}
.sub-profile-actions .btn {
    height: 26px;
    min-height: 26px;
    padding: 0 9px !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    font-size: 0.74rem;
    font-weight: 600;
    border-radius: 7px;
    white-space: nowrap;
    box-sizing: border-box;
    text-decoration: none;
    cursor: pointer;
    flex-shrink: 0;
    transition: transform .12s ease, filter .15s ease, box-shadow .15s ease;
}
.sub-profile-actions .btn:hover:not(:disabled) {
    filter: brightness(1.06);
    transform: translateY(-1px);
}
.sub-info-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
    margin-bottom: 10px;
}
.sub-info-tile {
    padding: 8px 10px;
    border-radius: 8px;
    min-width: 0;
    overflow-wrap: anywhere;
}
.sub-info-lbl {
    font-size: 0.68rem;
    color: var(--text-secondary);
    text-transform: uppercase;
    margin-bottom: 2px;
    font-weight: 600;
}
.sub-info-val {
    font-size: 0.9rem;
    font-weight: 600;
    line-height: 1.25;
}
.sub-sec-card {
    background: var(--card-bg);
    border: 1px solid var(--glass-border);
    border-radius: 10px;
    padding: 10px 12px;
    margin-top: 8px;
}
.sub-sec-title {
    margin: 0 0 8px;
    font-size: 0.78rem;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.06em;
    font-weight: 700;
}
.sub-details-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px 14px;
    font-size: 0.84rem;
}
.sub-details-grid > div {
    min-width: 0;
    overflow-wrap: anywhere;
}
.sub-table-scroll {
    max-height: 210px;
    overflow: auto;
    -webkit-overflow-scrolling: touch;
}
.sub-table-scroll table {
    border-collapse: separate;
    border-spacing: 0;
}
.sub-table-scroll table thead th {
    position: sticky;
    top: 0;
    z-index: 3;
    background: var(--card-bg) !important;
    box-shadow: inset 0 -1px 0 var(--border-color);
}
.sub-table-scroll table tbody td {
    border-bottom: 1px solid var(--border-color);
}
.sub-table-scroll table tbody tr:last-child td {
    border-bottom: none;
}
.sub-table-scroll table th,
.sub-table-scroll table td {
    padding: 5px 6px !important;
    font-size: 0.78rem !important;
    white-space: nowrap;
}
.sub-speed-wrap {
    height: 175px;
    width: 100%;
    position: relative;
}
.subview-modal-backdrop {
    display: none;
    position: fixed;
    z-index: 10000;
    inset: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    align-items: center;
    justify-content: center;
    padding: 12px;
    box-sizing: border-box;
}
.subview-modal-card {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 12px;
    padding: 16px;
    max-width: 100%;
    max-height: 92dvh;
    overflow-y: auto;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    box-sizing: border-box;
}
@media (max-width: 768px) {
    .sub-profile-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 6px;
        margin-bottom: 8px;
    }
    .sub-profile-header h2 {
        font-size: 1.04rem !important;
    }
    .sub-profile-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-start;
        width: 100%;
        gap: 4px;
    }
    .sub-profile-actions .btn {
        flex: 0 1 auto;
        height: 26px;
        min-height: 26px;
        padding: 0 8px !important;
        font-size: 0.71rem;
        white-space: nowrap;
        text-align: center;
    }
    .sub-info-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 6px !important;
        margin-bottom: 8px !important;
    }
    .sub-info-tile {
        padding: 6px 8px;
    }
    .sub-info-lbl {
        font-size: 0.62rem;
    }
    .sub-info-val {
        font-size: 0.82rem;
    }
    .sub-sec-card {
        padding: 8px 10px;
        margin-top: 8px;
    }
    .sub-details-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 6px 8px !important;
        font-size: 0.76rem;
    }
    .sub-speed-wrap {
        height: 155px;
    }
    #sessionDetails {
        gap: 8px !important;
        margin-top: 8px !important;
        padding-top: 8px !important;
        font-size: 0.76rem !important;
        flex-wrap: wrap;
    }
    #paymentModal [style*="grid-template-columns"],
    #renewModal [style*="grid-template-columns"],
    #changePlanModal [style*="grid-template-columns"] {
        grid-template-columns: 1fr !important;
        gap: 8px !important;
    }
    #dataUsageModal .subview-modal-card,
    #renewModal .subview-modal-card,
    #paymentModal .subview-modal-card,
    #changePlanModal .subview-modal-card {
        width: calc(100vw - 20px) !important;
        max-width: calc(100vw - 20px) !important;
        padding: 12px 14px !important;
    }
}
</style>
@endsection

@section('content')
<div class="glass-card">
    <div class="sub-profile-header">
        <h2 style="margin:0;">Subscriber Profile</h2>
        <div class="sub-profile-actions">
            @if($sub->status !== 'Deactivated' && $sub->status !== 'Terminated' && $sub->status !== 'Suspended')
            <button data-name="{{ $sub->full_name }}" onclick="deactivateSubscriber({{ $sub->id }}, this.dataset.name)" class="btn" style="background:#ef4444; color:#fff; border:none; border-radius:8px; padding:8px 16px; cursor:pointer;">
                <i class="fas fa-user-times"></i> Deactivate
            </button>
            @else
            <button data-name="{{ $sub->full_name }}" onclick="resumeSubscriber({{ $sub->id }}, this.dataset.name)" class="btn" style="background:#3b82f6; color:#fff; border:none; border-radius:8px; padding:8px 16px; cursor:pointer;">
                <i class="fas fa-user-check"></i> Resume
            </button>
            @endif
            @php
                $canRenew = true;
                $user = auth()->user();
                $monthlyPrice = floatval($sub->monthly_price ?? 0);
                if (in_array(strtolower($user->role), ['reseller', 'lco']) && $monthlyPrice > 0) {
                    if (floatval($user->wallet_balance) < $monthlyPrice) {
                        $canRenew = false;
                    }
                }
            @endphp
            
            @if($canRenew)
            <button data-name="{{ $sub->full_name }}" onclick="renewSubscriber({{ $sub->id }}, this.dataset.name)" class="btn" style="background:#22c55e; color:#fff; border:none; border-radius:8px; padding:8px 16px; cursor:pointer;">
                <i class="fas fa-redo"></i> Renew
            </button>
            @else
            <button disabled class="btn" style="background:rgba(34, 197, 94, 0.3); color:rgba(255,255,255,0.5); border:none; border-radius:8px; padding:8px 16px; cursor:not-allowed;" title="Insufficient wallet balance (Requires ₹{{ number_format($monthlyPrice, 2) }})">
                <i class="fas fa-redo"></i> Renew
            </button>
            @endif

            <button onclick="openPaymentModal()" class="btn" style="background:linear-gradient(135deg, #10b981, #059669); color:#fff; border:none; border-radius:8px; padding:8px 16px; cursor:pointer;">
                <i class="fas fa-hand-holding-usd"></i> Payment Received
            </button>

        @if(auth()->user()->is_admin || strtolower(auth()->user()->role) === 'admin')
            <button data-name="{{ $sub->full_name }}" onclick="syncToMikrotik({{ $sub->id }}, this.dataset.name, this)" class="btn" style="background:#14b8a6; color:#fff; border:none; border-radius:8px; padding:8px 16px; cursor:pointer;">
                <i class="fas fa-sync"></i> Sync to MikroTik
            </button>
        @endif
            <button onclick="openDataUsageModal()" class="btn" style="background:var(--accent-purple); color:#fff; border:none; border-radius:8px; padding:8px 16px; cursor:pointer;">
                <i class="fas fa-chart-bar"></i> Data Usage
            </button>
            
            @php $acsDevice = \App\Models\AcsDevice::where('subscriber_id', $sub->id)->first(); @endphp
            @if($acsDevice)
            <a href="{{ route('acs-devices.show', $acsDevice->id) }}" class="btn" style="background:linear-gradient(135deg, #6366f1, #4f46e5); color:#fff; border:none; border-radius:8px; padding:8px 16px; text-decoration:none; box-shadow: 0 2px 8px rgba(99, 102, 241, 0.3);">
                <i class="fas fa-satellite-dish"></i> View ACS Device
            </a>
            @endif

            <button type="button" onclick="document.getElementById('ontRecoveryModal').style.display='flex'" class="btn" style="background:linear-gradient(135deg, #f59e0b, #d97706); color:#fff; border:none; border-radius:8px; padding:8px 16px; cursor:pointer;">
                <i class="fas fa-undo-alt"></i> Request ONT Recovery
            </button>

            <a href="{{ route('subscribers.index', ['action' => 'edit', 'id' => $sub->id]) }}" class="btn" style="background:var(--accent-blue); color:#fff; border:none; border-radius:8px; padding:8px 16px; text-decoration:none;">
                <i class="fas fa-edit"></i> Edit Subscriber
            </a>
            <a href="{{ route('subscribers.index') }}" class="btn btn-export">← Back to list</a>
        </div>
    </div>

    <div class="sub-info-grid">
        <div class="sub-info-tile" style="background:rgba(56,189,248,.1); border-left:3px solid var(--accent-blue);">
            <div class="sub-info-lbl"><i class="fas fa-user" style="margin-right:4px;"></i>Full Name</div>
            <div class="sub-info-val">{{ $sub->full_name }}</div>
        </div>
        <div class="sub-info-tile" style="background:rgba(34,197,94,.1); border-left:3px solid #22c55e;">
            <div class="sub-info-lbl"><i class="fas fa-phone" style="margin-right:4px;"></i>Phone</div>
            <div class="sub-info-val">{{ $sub->phone ?? '—' }}</div>
        </div>
        <div class="sub-info-tile" style="background:rgba(139,92,246,.1); border-left:3px solid #8b5cf6;">
            <div class="sub-info-lbl"><i class="fas fa-envelope" style="margin-right:4px;"></i>Email</div>
            <div class="sub-info-val">{{ $sub->email ?? '—' }}</div>
        </div>
        <div class="sub-info-tile" style="background:rgba(245,158,11,.1); border-left:3px solid #f59e0b;">
            <div class="sub-info-lbl"><i class="fas fa-toggle-on" style="margin-right:4px;"></i>Status</div>
            <div class="sub-info-val">
                @if($sub->status === 'Active')
                    <span style="color:#22c55e;">{{ $sub->status }}</span>
                @elseif($sub->status === 'Suspended')
                    <span style="color:#f59e0b;">{{ $sub->status }}</span>
                @else
                    <span style="color:#ef4444;">{{ $sub->status }}</span>
                @endif
            </div>
        </div>
        <div class="sub-info-tile" style="background:rgba(20,184,166,.1); border-left:3px solid #14b8a6;">
            <div class="sub-info-lbl"><i class="fas fa-key" style="margin-right:4px;"></i>PPPoE User</div>
            <div class="sub-info-val" style="font-family:monospace;">{{ $sub->pppoe_username ?? '—' }}</div>
        </div>
        <div class="sub-info-tile" style="background:rgba(56,189,248,.1); border-left:3px solid #38bdf8;">
            <div class="sub-info-lbl"><i class="fas fa-network-wired" style="margin-right:4px;"></i>Static IP</div>
            <div class="sub-info-val" style="font-family:monospace;">{{ $sub->static_ip ?? '—' }}</div>
        </div>
    </div>

    <div class="sub-sec-card">
        <h3 class="sub-sec-title"><i class="fas fa-map-pin" style="margin-right:4px;"></i>Address</h3>
        <div style="color:var(--text-primary); font-size:0.86rem;">{{ $sub->address ?? '—' }}</div>
        <div style="color:var(--text-secondary); font-size:.78rem; margin-top:4px; display:flex; flex-wrap:wrap; gap:10px;">
            <span><i class="fas fa-city" style="margin-right:4px;"></i>{{ $sub->area ?? '—' }}</span>
            <span><i class="fas fa-map" style="margin-right:4px;"></i>{{ $sub->district ?? '—' }}</span>
            <span><i class="fas fa-flag" style="margin-right:4px;"></i>{{ $sub->state ?? '—' }}</span>
        </div>
    </div>

    <div class="sub-sec-card">
        <h3 class="sub-sec-title"><i class="fas fa-info-circle" style="margin-right:4px;"></i>Details</h3>
        <div class="sub-details-grid">
            <div><strong>Plan Name:</strong><div>{{ $sub->plan_name ?? ($sub->package ?? '—') }} <button onclick="openChangePlanModal()" style="margin-left:4px; font-size:.68rem; padding:2px 7px; border-radius:10px; border:1px solid var(--border-color); background:var(--surface-subtle); color:var(--text-secondary); cursor:pointer;"><i class="fas fa-exchange-alt"></i> Change</button></div></div>
            <div><strong>Plan Price:</strong><div>₹{{ number_format($sub->monthly_price ?? 0, 2) }}</div></div>
            <div><strong>Connection Type:</strong><div>{{ $sub->connection_type ?? '—' }}</div></div>
            <div><strong>Router:</strong><div>{{ $sub->mikrotikRouter ? ($sub->mikrotikRouter->name . ' (' . $sub->mikrotikRouter->ip_address . ')') : ($sub->mikrotik_id ?? '—') }}</div></div>
            <div><strong>Installation Date:</strong><div>{{ $sub->installation_date ?? '—' }}</div></div>
            <div><strong>Expiry Date:</strong><div>{{ $sub->expiry_date ?? '—' }}</div></div>
            <div><strong>Balance:</strong><div style="color:{{ $sub->balance > 0 ? '#ef4444' : '#22c55e' }};">₹{{ number_format($sub->balance ?? 0, 2) }}</div></div>
            @php
                $subGps = $sub->kyc?->gps_coordinates ?: (($sub->latitude && $sub->longitude) ? (number_format((float)$sub->latitude, 6) . ', ' . number_format((float)$sub->longitude, 6)) : null);
                $subMapQ = ($sub->latitude && $sub->longitude) ? ($sub->latitude . ',' . $sub->longitude) : ($subGps ? preg_replace('/\s+/', '', $subGps) : null);
            @endphp
            <div><strong>Google GPS Location:</strong><div>@if($subMapQ)<a href="https://maps.google.com/?q={{ $subMapQ }}" target="_blank" style="color:var(--accent-blue);font-family:monospace;text-decoration:none;"><i class="fas fa-location-crosshairs"></i> {{ $subGps }}</a>@if($sub->gps_accuracy_m) <span style="font-size:.72rem;color:var(--accent-green);">(&plusmn;{{ number_format((float)$sub->gps_accuracy_m, 1) }}m)</span>@endif@else — @endif</div></div>
        </div>
    </div>

    @if($sub->futurePlans && count($sub->futurePlans) > 0)
    <div class="sub-sec-card">
        <h3 class="sub-sec-title"><i class="fas fa-calendar-alt" style="margin-right:4px;"></i>Future Plans (Scheduled Renewals)</h3>
        <div class="sub-table-scroll">
        <table style="width:100%; border-collapse:collapse; text-align:left;">
            <thead>
                <tr style="border-bottom:1px solid var(--border-color); color:var(--text-secondary);">
                    <th style="padding:8px 0;">Plan Name</th>
                    <th style="padding:8px 0;">Start Date</th>
                    <th style="padding:8px 0;">End Date</th>
                    <th style="padding:8px 0;">Price</th>
                    <th style="padding:8px 0;">Status</th>
                    <th style="padding:8px 0;">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sub->futurePlans as $fp)
                <tr style="border-bottom:1px solid var(--border-color);">
                    <td style="padding:10px 0;">{{ $fp->plan_name }}</td>
                    <td style="padding:10px 0;">{{ $fp->start_date }}</td>
                    <td style="padding:10px 0;">{{ $fp->end_date }}</td>
                    <td style="padding:10px 0;">₹{{ number_format($fp->monthly_price, 2) }}</td>
                    <td style="padding:10px 0;">
                        <span style="font-size:0.75rem; padding:2px 6px; border-radius:12px; background:{{ $fp->status == 'Pending' ? 'rgba(245,158,11,0.2)' : 'var(--surface-subtle)' }}; color:{{ $fp->status == 'Pending' ? '#b45309' : 'var(--text-primary)' }};">{{ $fp->status }}</span>
                    </td>
                    <td style="padding:10px 0;">
                        <button onclick="deleteFuturePlan({{ $sub->id }}, {{ $fp->id }})" style="background:none; border:none; color:#ef4444; cursor:pointer; font-size:.9rem;" title="Delete scheduled plan"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </div>
    @endif

    <div class="sub-sec-card">
        <h3 class="sub-sec-title"><i class="fas fa-receipt" style="margin-right:4px;"></i>Recharge History</h3>
        <div class="sub-table-scroll">
            <table style="width:100%; border-collapse:collapse; text-align:left;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border-color); color:var(--text-secondary);">
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Date</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Plan</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Months</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Amount</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Reference</th>
                    </tr>
                </thead>
                <tbody>
                    @if(isset($sub->recharges) && count($sub->recharges) > 0)
                        @foreach($sub->recharges as $recharge)
                        <tr style="border-bottom:1px solid var(--border-color);">
                            <td style="padding:8px 0;">{{ \Carbon\Carbon::parse($recharge->created_at, 'UTC')->timezone('Asia/Kolkata')->format('Y-m-d h:i A') }}</td>
                            <td style="padding:8px 0;">{{ $recharge->plan_name }}</td>
                            <td style="padding:8px 0;">{{ $recharge->months }}</td>
                            <td style="padding:8px 0; color:#22c55e;">₹{{ number_format($recharge->amount, 2) }}</td>
                            <td style="padding:8px 0; font-family:monospace; color:var(--text-muted);">{{ $recharge->reference }}</td>
                        </tr>
                        @endforeach
                    @else
                        <tr><td colspan="5" style="padding:16px; text-align:center; color:var(--text-muted);">No recharge history available</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <div class="sub-sec-card">
        <h3 class="sub-sec-title"><i class="fas fa-file-invoice" style="margin-right:4px;"></i>Invoices</h3>
        <div class="sub-table-scroll">
            <table style="width:100%; border-collapse:collapse; text-align:left;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border-color); color:var(--text-secondary);">
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Invoice #</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Issue Date</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Subtotal</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Tax</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Total</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg); text-align:center;">Status</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg); text-align:center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @if(isset($sub->invoices) && count($sub->invoices) > 0)
                        @foreach($sub->invoices as $inv)
                        <tr style="border-bottom:1px solid var(--border-color);">
                            <td style="padding:8px 0; font-family:monospace; color:var(--accent-blue);">{{ $inv->invoice_number }}</td>
                            <td style="padding:8px 0;">{{ \Carbon\Carbon::parse($inv->issue_date)->format('Y-m-d') }}</td>
                            <td style="padding:8px 0;">₹{{ number_format($inv->subtotal, 2) }}</td>
                            <td style="padding:8px 0; color:#f59e0b;">₹{{ number_format($inv->tax_amount, 2) }}</td>
                            <td style="padding:8px 0; font-weight: 600;">₹{{ number_format($inv->total_amount, 2) }}</td>
                            <td style="padding:8px 0; text-align:center;">
                                @if($inv->status === 'Paid')
                                    <span style="background:rgba(34,197,94,0.1); color:#22c55e; padding:2px 6px; border-radius:4px; font-size:0.75rem;">Paid</span>
                                @elseif($inv->status === 'Unpaid')
                                    <span style="background:rgba(239,68,68,0.1); color:#ef4444; padding:2px 6px; border-radius:4px; font-size:0.75rem;">Unpaid</span>
                                @else
                                    <span style="background:rgba(100,116,139,0.1); color:var(--text-muted); padding:2px 6px; border-radius:4px; font-size:0.75rem;">{{ $inv->status }}</span>
                                @endif
                            </td>
                            <td style="padding:8px 0; text-align:center;">
                                <a href="{{ route('invoices.print', $inv->id) }}" target="_blank" style="color:var(--text-secondary); margin-right:8px;" title="Print Invoice"><i class="fas fa-print"></i></a>
                                <a href="{{ route('invoices.show', $inv->id) }}" style="color:var(--accent-blue);" title="View Invoice"><i class="fas fa-eye"></i></a>
                            </td>
                        </tr>
                        @endforeach
                    @else
                        <tr><td colspan="7" style="padding:16px; text-align:center; color:var(--text-muted);">No invoices available</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <div class="sub-sec-card">
        <h3 class="sub-sec-title"><i class="fas fa-money-bill-wave" style="margin-right:4px;"></i>Payment History</h3>
        <div class="sub-table-scroll">
            <table style="width:100%; border-collapse:collapse; text-align:left;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border-color); color:var(--text-secondary);">
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Date</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Amount</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Method</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Receipt #</th>
                        <th style="padding:8px 0; position:sticky; top:0; background:var(--card-bg);">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @if(isset($sub->payments) && count($sub->payments) > 0)
                        @foreach($sub->payments as $payment)
                        <tr style="border-bottom:1px solid var(--border-color);">
                            <td style="padding:8px 0;">{{ \Carbon\Carbon::parse($payment->date)->format('Y-m-d') }}</td>
                            <td style="padding:8px 0; color:#22c55e;">₹{{ number_format($payment->amount, 2) }}</td>
                            <td style="padding:8px 0;">{{ $payment->payment_method ?? 'Cash' }}</td>
                            <td style="padding:8px 0; font-family:monospace; color:var(--text-muted);">{{ $payment->receipt_number }}</td>
                            <td style="padding:8px 0; color:var(--text-muted);">{{ $payment->notes ?? '-' }}</td>
                        </tr>
                        @endforeach
                    @else
                        <tr><td colspan="5" style="padding:16px; text-align:center; color:var(--text-muted);">No payment history available</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <div class="sub-sec-card">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
              <h3 class="sub-sec-title" style="margin:0;"><i class="fas fa-chart-line" style="margin-right:4px;"></i>Speed Graphs</h3>
              <div style="display:flex; flex-wrap:wrap; gap:5px; max-width:100%;">
                  <button id="tabSpeedLive" onclick="switchSpeedGraph('live')" style="background:var(--accent-purple); color:#fff; border:none; border-radius:6px; padding:4px 9px; font-size:.74rem; cursor:pointer;">Live</button>
                  <button id="tabSpeedDaily" onclick="switchSpeedGraph('daily')" style="background:var(--surface-subtle); color:var(--text-primary); border:none; border-radius:6px; padding:4px 9px; font-size:.74rem; cursor:pointer;">Daily</button>
                  <button id="tabSpeedWeekly" onclick="switchSpeedGraph('weekly')" style="background:var(--surface-subtle); color:var(--text-primary); border:none; border-radius:6px; padding:4px 9px; font-size:.74rem; cursor:pointer;">Weekly</button>
                  <button id="tabSpeedMonthly" onclick="switchSpeedGraph('monthly')" style="background:var(--surface-subtle); color:var(--text-primary); border:none; border-radius:6px; padding:4px 9px; font-size:.74rem; cursor:pointer;">Monthly</button>
                  <button id="tabSpeedYearly" onclick="switchSpeedGraph('yearly')" style="background:var(--surface-subtle); color:var(--text-primary); border:none; border-radius:6px; padding:4px 9px; font-size:.74rem; cursor:pointer;">Yearly</button>
              </div>
          </div>
          
          <div id="containerSpeedLive">
              <div style="display:flex; justify-content:flex-end; margin-bottom:4px;">
                  <span id="trafficStatus" style="font-size:0.74rem; padding:2px 8px; border-radius:12px; background:var(--surface-subtle); color:var(--text-muted);">Connecting...</span>
              </div>
              <div class="sub-speed-wrap">
                  <canvas id="trafficChart"></canvas>
              </div>
              <div style="display:flex; justify-content:center; gap:18px; margin-top:8px; font-size:0.8rem;">
                  <div style="color:var(--accent-blue);"><i class="fas fa-arrow-down"></i> Download: <span id="lblDownload" style="font-weight:bold;">0 Mbps</span></div>
                  <div style="color:var(--accent-purple);"><i class="fas fa-arrow-up"></i> Upload: <span id="lblUpload" style="font-weight:bold;">0 Mbps</span></div>
              </div>
              <div id="sessionDetails" style="display:none; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-top:8px; font-size:0.8rem; border-top:1px solid var(--border-color); padding-top:8px; text-align:center;">
                  <div style="color:var(--text-secondary); flex:1; min-width:90px;"><i class="fas fa-clock"></i> Start Time<br><span id="lblSessionStart" style="color:var(--text-primary); font-weight:600;">—</span></div>
                  <div style="color:var(--text-secondary); flex:1; min-width:75px;"><i class="fas fa-stopwatch"></i> Uptime<br><span id="lblSessionUptime" style="color:var(--text-primary); font-weight:600;">—</span></div>
                  <div style="color:var(--text-secondary); flex:1; min-width:75px;"><i class="fas fa-power-off"></i> End Time<br><span style="color:#22c55e; font-weight:600;">Active Now</span></div>
                  <div style="color:var(--text-secondary); flex:1; min-width:85px;"><i class="fas fa-database"></i> Data Used<br><span id="lblSessionDataUsed" style="color:var(--accent-blue); font-weight:700;">—</span></div>
              </div>
          </div>

          <div id="containerSpeedHistory" style="display:none; text-align:center;">
              <img id="imgSpeedHistory" src="" style="width:100%; height:auto; border-radius:8px; border:1px solid var(--border-color); display:block; min-height:200px; object-fit:fill;" />
              <div style="color:var(--text-muted); font-size:0.8rem; margin-top:8px;">(Historical bandwidth provided by MikroTik Graphing)</div>
          </div>
      </div>
      
      @php
          $fmtSubBytes = function($bytes) {
              $b = max(0, (float) $bytes);
              if ($b >= 1073741824) return number_format($b / 1073741824, 2) . ' GB';
              if ($b >= 1048576) return number_format($b / 1048576, 2) . ' MB';
              if ($b >= 1024) return number_format($b / 1024, 1) . ' KB';
              return (int) $b . ' B';
          };
      @endphp
      <div class="sub-sec-card">
        <h3 class="sub-sec-title"><i class="fas fa-history" style="margin-right:4px;"></i>Session History</h3>
        <div class="sub-table-scroll">
          <table style="width:100%; text-align:left;">
            <thead>
              <tr style="color:var(--text-secondary);">
                <th style="padding:8px 6px;">Start Time (IST)</th>
                <th style="padding:8px 6px;">End Time (IST)</th>
                <th style="padding:8px 6px;">Duration</th>
                <th style="padding:8px 6px;">Data Used</th>
              </tr>
            </thead>
            <tbody id="sessionHistoryBody">
              @if(isset($sub->sessions) && $sub->sessions->count() > 0)
                  @foreach($sub->sessions as $sess)
                  @php
                      $startC = \Carbon\Carbon::parse($sess->start_time, 'UTC')->timezone('Asia/Kolkata');
                      $endC = $sess->end_time ? \Carbon\Carbon::parse($sess->end_time, 'UTC')->timezone('Asia/Kolkata') : now('Asia/Kolkata');
                      $secs = (int) max(0, round($startC->diffInSeconds($endC)));
                      $d = intdiv($secs, 86400);
                      $h = intdiv($secs % 86400, 3600);
                      $m = intdiv($secs % 3600, 60);
                      $s = $secs % 60;
                      $durText = ($d > 0 ? "{$d}d " : '') . ($h > 0 || $d > 0 ? "{$h}h " : '') . "{$m}m" . ($d === 0 && $h === 0 ? " {$s}s" : '');
                      $hasTrackedBytes = !$sess->end_time || $sess->last_counter_dl !== null || (int) ($sess->total_bytes ?? 0) > 0;
                  @endphp
                  <tr style="border-bottom:1px solid var(--border-color);" @if(!$sess->end_time) data-active-session="1" @endif>
                    <td style="padding:8px 6px; color:var(--text-primary);" class="sess-start-cell">{{ $startC->format('Y-m-d h:i:s A') }}</td>
                    <td style="padding:8px 6px;">
                        @if($sess->end_time)
                            <span style="color:var(--text-secondary);">{{ $endC->format('Y-m-d h:i:s A') }}</span>
                        @else
                            <span style="background:rgba(34,197,94,0.14); color:#22c55e; padding:2px 8px; border-radius:999px; font-size:0.75rem; font-weight:700;">Active Now</span>
                        @endif
                    </td>
                    <td style="padding:8px 6px; font-weight:600; color:var(--text-primary);" @if(!$sess->end_time) id="activeSessionDurationCell" @endif>{{ $durText }}</td>
                    <td style="padding:8px 6px; font-family:monospace; color:var(--text-primary); white-space:nowrap;" @if(!$sess->end_time) id="activeSessionDataCell" @endif>
                        @if($hasTrackedBytes)
                            <div style="font-weight:700;">{{ $fmtSubBytes($sess->total_bytes ?? 0) }}</div>
                            <div style="font-size:0.68rem; color:var(--text-secondary);">&#8595; {{ $fmtSubBytes($sess->download_bytes ?? 0) }} &middot; &#8593; {{ $fmtSubBytes($sess->upload_bytes ?? 0) }}</div>
                        @else
                            <span style="color:var(--text-muted);">&mdash;</span>
                        @endif
                    </td>
                  </tr>
                  @endforeach
              @else
                  <tr id="emptySessionRow"><td colspan="4" style="padding:16px; text-align:center; color:var(--text-secondary);">No session history available</td></tr>
              @endif
            </tbody>
          </table>
        </div>
      </div>

      <div class="sub-sec-card">
        <h3 class="sub-sec-title"><i class="fas fa-database" style="margin-right:4px;"></i>Data Usage History (Daily)</h3>
        <div class="sub-table-scroll">
          <table style="width:100%; border-collapse:collapse; text-align:left;">
            <thead>
              <tr style="border-bottom:1px solid var(--border-color); color:var(--text-secondary);">
                <th style="padding:8px 6px; position:sticky; top:0; background:var(--card-bg);">Date</th>
                <th style="padding:8px 6px; position:sticky; top:0; background:var(--card-bg);">Downloaded</th>
                <th style="padding:8px 6px; position:sticky; top:0; background:var(--card-bg);">Uploaded</th>
                <th style="padding:8px 6px; position:sticky; top:0; background:var(--card-bg);">Total Usage</th>
              </tr>
            </thead>
            <tbody id="dailyDataUsageBody">
              @if(isset($sub->dataUsages) && $sub->dataUsages->count() > 0)
                  @foreach($sub->dataUsages as $usage)
                  <tr style="border-bottom:1px solid var(--border-color);" data-usage-date="{{ $usage->date }}">
                    <td style="padding:8px 6px; color:var(--text-primary); font-weight:600;">{{ $usage->date }}</td>
                    <td style="padding:8px 6px; color:var(--accent-blue); font-family:monospace;" class="usage-dl">{{ $fmtSubBytes($usage->download_bytes) }}</td>
                    <td style="padding:8px 6px; color:#10b981; font-family:monospace;" class="usage-ul">{{ $fmtSubBytes($usage->upload_bytes) }}</td>
                    <td style="padding:8px 6px; font-weight:700; color:var(--text-primary); font-family:monospace;" class="usage-tot">{{ $fmtSubBytes($usage->total_bytes) }}</td>
                  </tr>
                  @endforeach
              @else
                  <tr id="emptyUsageRow"><td colspan="4" style="padding:16px; text-align:center; color:var(--text-secondary);">No data usage history available</td></tr>
              @endif
            </tbody>
          </table>
        </div>
      </div>

</div>

<!-- Renew Modal -->
<div id="renewModal" class="subview-modal-backdrop">
  <div class="subview-modal-card" style="width:400px;">
    <h3 style="margin-top:0; color:var(--text-primary); font-size:1.1rem;"><i class="fas fa-sync" style="color:var(--accent-blue); margin-right:8px;"></i>Renew Subscriber</h3>
    <p style="color:var(--text-secondary); font-size:0.85rem; margin-bottom:14px;">Has the payment been received for this renewal?</p>
    
    <div style="display:flex; flex-direction:column; gap:8px;">
        <button onclick="submitRenew('received')" style="width:100%; padding:10px; border-radius:8px; border:none; background:var(--accent-green); color:#fff; cursor:pointer; font-weight:600; font-size:0.85rem;"><i class="fas fa-check-circle"></i> Yes, Payment Received (Generate Receipt)</button>
        <button onclick="submitRenew('unpaid')" style="width:100%; padding:10px; border-radius:8px; border:none; background:var(--accent-red); color:#fff; cursor:pointer; font-weight:600; font-size:0.85rem;"><i class="fas fa-clock"></i> No, Add to Balance</button>
        <button onclick="closeRenewModal()" style="width:100%; padding:9px; border-radius:8px; border:1px solid var(--border-color); background:transparent; color:var(--text-secondary); cursor:pointer; font-weight:600; font-size:0.85rem;">Cancel</button>
    </div>
  </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal" class="subview-modal-backdrop">
  <div class="subview-modal-card" style="width:450px;">
    <h3 style="margin-top:0; color:var(--text-primary); font-size:1.12rem;"><i class="fas fa-file-invoice-dollar" style="color:#10b981; margin-right:8px;"></i>Record Payment — {{ $sub->full_name }}</h3>
    
    <div style="display:flex; flex-direction:column; gap:10px; margin-top:12px;">
        <div style="display:flex; flex-direction:column; gap:4px;">
            <label style="color:var(--text-secondary); font-size:0.8rem; font-weight:600;">Amount (₹) *</label>
            <input type="number" id="payAmount" min="0" step="0.01" value="" style="background:var(--input-bg, var(--card-bg)); border:1px solid var(--border-color); border-radius:8px; padding:8px 10px; color:var(--text-primary); font-size:0.9rem; width:100%; box-sizing:border-box;" required>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
            <div style="display:flex; flex-direction:column; gap:4px;">
                <label style="color:var(--text-secondary); font-size:0.8rem; font-weight:600;">Payment Date *</label>
                <input type="date" id="payDate" value="{{ date('Y-m-d') }}" style="background:var(--input-bg, var(--card-bg)); border:1px solid var(--border-color); border-radius:8px; padding:8px 10px; color:var(--text-primary); font-size:0.9rem; width:100%; box-sizing:border-box;">
            </div>
            <div style="display:flex; flex-direction:column; gap:4px;">
                <label style="color:var(--text-secondary); font-size:0.8rem; font-weight:600;">Payment Method *</label>
                <select id="payMethod" style="background:var(--card-bg); border:1px solid var(--border-color); border-radius:8px; padding:8px 10px; color:var(--text-primary); font-size:0.9rem; outline:none; width:100%; box-sizing:border-box;">
                    <option>Cash</option>
                    <option>Bank Transfer</option>
                    <option>UPI</option>
                    <option>Online</option>
                    <option>Cheque</option>
                    <option>Other</option>
                </select>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
            <div style="display:flex; flex-direction:column; gap:4px;">
                <label style="color:var(--text-secondary); font-size:0.8rem; font-weight:600;">Receipt Number</label>
                <input type="text" id="payReceipt" placeholder="Optional" style="background:var(--input-bg, var(--card-bg)); border:1px solid var(--border-color); border-radius:8px; padding:8px 10px; color:var(--text-primary); font-size:0.9rem; width:100%; box-sizing:border-box;">
            </div>
            <div style="display:flex; flex-direction:column; gap:4px;">
                <label style="color:var(--text-secondary); font-size:0.8rem; font-weight:600;">Notes</label>
                <input type="text" id="payNotes" placeholder="Optional" style="background:var(--input-bg, var(--card-bg)); border:1px solid var(--border-color); border-radius:8px; padding:8px 10px; color:var(--text-primary); font-size:0.9rem; width:100%; box-sizing:border-box;">
            </div>
        </div>

        <div style="display:flex; gap:8px; margin-top:8px;">
            <button onclick="closePaymentModal()" style="flex:1; padding:9px; border-radius:8px; border:1px solid var(--border-color); background:transparent; color:var(--text-secondary); cursor:pointer; font-weight:600;">Cancel</button>
            <button id="submitPayBtn" onclick="submitPayment()" style="flex:2; padding:9px; border-radius:8px; border:none; background:linear-gradient(135deg, #10b981, #059669); color:#fff; cursor:pointer; font-weight:600;"><i class="fas fa-check"></i> Save Payment</button>
        </div>
    </div>
  </div>
</div>

<!-- Change Plan Modal -->
<div id="changePlanModal" class="subview-modal-backdrop">
  <div class="subview-modal-card" style="width:400px;">
    <h3 style="margin-top:0; color:var(--text-primary); font-size:1.1rem;"><i class="fas fa-exchange-alt" style="color:var(--accent-blue); margin-right:8px;"></i>Change Plan</h3>
    <div style="margin-bottom:10px;">
        <label style="display:block; font-size:.8rem; color:var(--text-secondary); margin-bottom:4px;">Select New Plan</label>
        <select id="newPlanSelect" style="width:100%; padding:8px 10px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:.86rem; outline:none; box-sizing:border-box;" onchange="updateNewPrice()">
            <option value="">- Select Plan -</option>
            @foreach($plans as $p)
                <option value="{{ $p->id }}" data-price="{{ $p->monthly_price }}" data-name="{{ $p->plan_name }}">{{ $p->plan_name }} (₹{{ $p->monthly_price }})</option>
            @endforeach
        </select>
    </div>
    <div style="margin-bottom:14px;">
        <label style="display:block; font-size:.8rem; color:var(--text-secondary); margin-bottom:4px;">New Plan Price (₹)</label>
        <input type="number" id="newPlanPrice" style="width:100%; padding:8px 10px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:.86rem; outline:none; box-sizing:border-box;" step="0.01" />
    </div>
    <div style="display:flex; gap:8px;">
        <button onclick="closeChangePlanModal()" style="flex:1; padding:8px; border-radius:8px; border:1px solid var(--border-color); background:transparent; color:var(--text-secondary); cursor:pointer; font-weight:600;">Cancel</button>
        <button id="savePlanBtn" onclick="saveNewPlan()" style="flex:1; padding:8px; border-radius:8px; border:none; background:var(--accent-blue); color:#fff; cursor:pointer; font-weight:600;">Save Changes</button>
    </div>
  </div>
</div>

<!-- Data Usage Modal -->
<div id="dataUsageModal" class="subview-modal-backdrop">
  <div class="subview-modal-card" style="width:min(800px, calc(100vw - 24px));">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
        <h3 style="margin:0; color:var(--text-primary); font-size:1.12rem;"><i class="fas fa-chart-area" style="color:var(--accent-purple); margin-right:6px;"></i>Data Usage Analytics</h3>
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:5px; max-width:100%;">
            <button onclick="fetchDataUsage('day')" class="btn" style="background:var(--surface-subtle); border:none; border-radius:6px; padding:5px 10px; font-size:0.78rem; color:var(--text-primary); cursor:pointer;">Daily</button>
            <button onclick="fetchDataUsage('week')" class="btn" style="background:var(--surface-subtle); border:none; border-radius:6px; padding:5px 10px; font-size:0.78rem; color:var(--text-primary); cursor:pointer;">Weekly</button>
            <button onclick="fetchDataUsage('month')" class="btn" style="background:var(--surface-subtle); border:none; border-radius:6px; padding:5px 10px; font-size:0.78rem; color:var(--text-primary); cursor:pointer;">Monthly</button>
            <button onclick="fetchDataUsage('year')" class="btn" style="background:var(--surface-subtle); border:none; border-radius:6px; padding:5px 10px; font-size:0.78rem; color:var(--text-primary); cursor:pointer;">Yearly</button>
            <button onclick="closeDataUsageModal()" style="background:none; border:none; color:var(--text-secondary); cursor:pointer; font-size:1.15rem; margin-left:6px;"><i class="fas fa-times"></i></button>
        </div>
    </div>
    
    <div style="height:220px; width:100%; margin-bottom:12px; position:relative;">
        <canvas id="dailyUsageChart"></canvas>
    </div>
    
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; text-align:left; font-size:.9rem;">
            <thead>
                <tr style="border-bottom:1px solid var(--border-color); color:var(--text-secondary);">
                    <th style="padding:10px;">Date</th>
                    <th style="padding:10px; text-align:right;">Download (GB)</th>
                    <th style="padding:10px; text-align:right;">Upload (GB)</th>
                    <th style="padding:10px; text-align:right;">Total (GB)</th>
                </tr>
            </thead>
            <tbody id="dataUsageTableBody">
                <tr><td colspan="4" style="text-align:center; padding:20px;">Loading data...</td></tr>
            </tbody>
        </table>
    </div>
  </div>
</div>

<!-- ONT Recovery Dispatch Modal -->
<div id="ontRecoveryModal" class="subview-modal-backdrop">
  <div class="subview-modal-card" style="width:min(500px, calc(100vw - 24px));">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h3 style="margin:0; color:var(--text-primary); font-size:1.05rem;"><i class="fas fa-undo-alt" style="color:#f59e0b; margin-right:6px;"></i>Request ONT Hardware Recovery</h3>
        <button type="button" onclick="document.getElementById('ontRecoveryModal').style.display='none'" style="background:none; border:none; color:var(--text-secondary); cursor:pointer; font-size:1.15rem;"><i class="fas fa-times"></i></button>
    </div>
    <form action="{{ route('ont-recoveries.store') }}" method="POST">
        @csrf
        <input type="hidden" name="subscriber_id" value="{{ $sub->id }}">
        <div style="font-size:0.82rem; color:var(--text-secondary); margin-bottom:10px;">
            Customer: <strong style="color:var(--text-primary);">{{ $sub->full_name }}</strong> ({{ $sub->phone ?: 'No phone' }})
        </div>
        <div style="margin-bottom:10px;">
            <label style="display:block; font-size:0.76rem; font-weight:700; margin-bottom:4px;">Assign Field Engineer</label>
            <select name="assigned_to" style="width:100%; padding:8px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary);">
                <option value="">Auto ({{ $sub->assignedEngineer?->full_name ?: 'Area Field Engineer' }})</option>
                @foreach(\App\Models\User::where('is_active', true)->orderBy('full_name')->orderBy('username')->get(['id','username','full_name','role']) as $eng)
                    <option value="{{ $eng->id }}" {{ (int)$sub->assigned_engineer_id === (int)$eng->id ? 'selected' : '' }}>{{ $eng->full_name ?: $eng->username }} ({{ $eng->role }})</option>
                @endforeach
            </select>
        </div>
        <div style="margin-bottom:10px; padding:10px; border-radius:8px; border:1px solid var(--border-color); background:var(--surface-subtle);">
            <div style="font-size:0.76rem; font-weight:700; margin-bottom:6px;">Equipment &amp; Accessories to Collect:</div>
            <div style="display:flex; flex-wrap:wrap; gap:10px; font-size:0.82rem;">
                <label><input type="checkbox" name="recover_ont" value="1" checked> ONT Device</label>
                <label><input type="checkbox" name="recover_adapter" value="1" checked> Power Adapter</label>
                <label><input type="checkbox" name="recover_patch_cord" value="1" checked> Patch Cord / Drop Wire</label>
                <label><input type="checkbox" name="recover_router" value="1"> Wi-Fi Router</label>
            </div>
            <input type="text" name="other_accessories" placeholder="Extra accessories (drop cable, bracket, splitter...)" style="width:100%; margin-top:8px; padding:7px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary); font-size:0.82rem;">
        </div>
        <div style="margin-bottom:10px;">
            <label style="display:block; font-size:0.76rem; font-weight:700; margin-bottom:4px;">Reason</label>
            <input type="text" name="reason" value="Disconnected / Hardware Recovery" style="width:100%; padding:8px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary);">
        </div>
        <div style="margin-bottom:12px;">
            <label style="display:block; font-size:0.76rem; font-weight:700; margin-bottom:4px;">Notes for Engineer</label>
            <textarea name="notes" rows="2" placeholder="Optional pickup notes..." style="width:100%; padding:8px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary);"></textarea>
        </div>
        <div style="display:flex; justify-content:flex-end; gap:8px;">
            <button type="button" onclick="document.getElementById('ontRecoveryModal').style.display='none'" class="btn secondary">Cancel</button>
            <button type="submit" class="btn primary"><i class="fas fa-paper-plane"></i> Send Recovery Request</button>
        </div>
    </form>
  </div>
</div>

@endsection

@section('scripts')
<script>
function toast(msg, isError = false) {
    const container = document.getElementById('toast-container');
    if (!container) return;
    const t = document.createElement('div');
    t.className = `toast ${isError ? 'error' : 'success'}`;
    t.innerHTML = `
        <i class="fas ${isError ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i>
        <span>${msg}</span>
    `;
    container.appendChild(t);
    setTimeout(() => {
        t.style.animation = 'fadeOut 0.3s ease-in forwards';
        setTimeout(() => t.remove(), 300);
    }, 4000);
}
var renewSubscriberId = null;

function renewSubscriber(id, name) {
    renewSubscriberId = id;
    document.getElementById('renewModal').style.display = 'flex';
}

function closeRenewModal() {
    document.getElementById('renewModal').style.display = 'none';
    renewSubscriberId = null;
}

async function deactivateSubscriber(id, name) {
    if(!confirm(`Are you sure you want to deactivate ${name}? This will suspend their internet access and drop their traffic.`)) return;
    
    try {
        const res = await fetch(`{{ url('/api/subscribers') }}/${id}/status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ status: 'Deactivated' })
        });
        
        if (res.ok) {
            toast('Subscriber deactivated successfully');
            setTimeout(() => window.location.reload(), 800);
        } else {
            const errData = await res.json().catch(() => ({}));
            toast(errData.message || 'Failed to deactivate subscriber.', true);
        }
    } catch(e) {
        console.error(e);
        toast('Network error while deactivating subscriber.', true);
    }
}

async function resumeSubscriber(id, name) {
    if(!confirm(`Are you sure you want to resume ${name}? This will reactivate their internet access and remove any drop rules.`)) return;
    
    try {
        const res = await fetch(`{{ url('/api/subscribers') }}/${id}/status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ status: 'Active' })
        });
        
        if (res.ok) {
            toast('Subscriber resumed successfully');
            setTimeout(() => window.location.reload(), 800);
        } else {
            const errData = await res.json().catch(() => ({}));
            toast(errData.message || 'Failed to resume subscriber.', true);
        }
    } catch(e) {
        console.error(e);
        toast('Network error while resuming subscriber.', true);
    }
}

function openChangePlanModal() { document.getElementById('changePlanModal').style.display='flex'; }
function closeChangePlanModal() { document.getElementById('changePlanModal').style.display='none'; }

function openDataUsageModal() {
    document.getElementById('dataUsageModal').style.display = 'flex';
    fetchDataUsage('day');
}
function closeDataUsageModal() {
    document.getElementById('dataUsageModal').style.display = 'none';
}
if (!window.__subViewEscBound) {
    window.__subViewEscBound = true;
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            ['renewModal', 'paymentModal', 'changePlanModal', 'dataUsageModal'].forEach(function(id) {
                var el = document.getElementById(id);
                if (el && el.style.display === 'flex') el.style.display = 'none';
            });
        }
    });
}

var dailyChartInstance = null;

async function fetchDataUsage(filter = 'day') {
    try {
        const res = await fetch(`{{ route('subscribers.data-usage', $sub->id) }}?filter=${filter}`);
        const data = await res.json();
        const tableBody = document.getElementById('dataUsageTableBody');
        const canvas = document.getElementById('dailyUsageChart');
        if (!tableBody || !canvas) return;
        
        const labels = [];
        const dlData = [];
        const ulData = [];
        let html = '';
        
        if (data.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:20px; color:var(--text-secondary);">No data usage recorded yet.</td></tr>';
            
            const ctx = canvas.getContext('2d');
            if (dailyChartInstance) dailyChartInstance.destroy();
            dailyChartInstance = new Chart(ctx, {
                type: 'bar',
                data: { labels: [], datasets: [] },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: { display: true, text: 'No Data Available', color: 'rgba(255,255,255,0.5)', font: { size: 16 } }
                    }
                }
            });
            return;
        }

        data.forEach(item => {
            let dateLabel = item.date;
            if (filter === 'day') {
                dateLabel = new Date(item.date + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            } else if (filter === 'month') {
                dateLabel = new Date(item.date + '-01T00:00:00').toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
            } else {
                dateLabel = item.date; // Year or Week
            }
            labels.push(dateLabel);
            
            const dlGB = (item.download_bytes / (1024*1024*1024)).toFixed(2);
            const ulGB = (item.upload_bytes / (1024*1024*1024)).toFixed(2);
            const totalGB = (item.total_bytes / (1024*1024*1024)).toFixed(2);
            
            dlData.push(dlGB);
            ulData.push(ulGB);
            
            html += `
            <tr style="border-bottom:1px solid var(--border-color);">
                <td style="padding:10px; color:var(--text-primary);">${dateLabel}</td>
                <td style="padding:10px; text-align:right; color:var(--accent-blue); font-family:monospace;">${dlGB} GB</td>
                <td style="padding:10px; text-align:right; color:var(--accent-purple); font-family:monospace;">${ulGB} GB</td>
                <td style="padding:10px; text-align:right; color:#22c55e; font-weight:bold; font-family:monospace;">${totalGB} GB</td>
            </tr>`;
        });
        
        if (!document.getElementById('dataUsageTableBody') || !document.getElementById('dailyUsageChart')) return;
        tableBody.innerHTML = html;
        
        const ctx = canvas.getContext('2d');
        if (dailyChartInstance) dailyChartInstance.destroy();

        const modalStyles = getComputedStyle(document.documentElement);
        const modalTextCol = modalStyles.getPropertyValue('--text-secondary').trim() || '#94a3b8';
        const modalGridCol = modalStyles.getPropertyValue('--border-color').trim() || 'rgba(128,128,128,0.12)';
        
        dailyChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Download (GB)',
                        data: dlData,
                        backgroundColor: '#38bdf8',
                        borderRadius: 4
                    },
                    {
                        label: 'Upload (GB)',
                        data: ulData,
                        backgroundColor: '#c084fc',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: { color: modalTextCol }
                    }
                },
                scales: {
                    x: {
                        stacked: false,
                        grid: { color: modalGridCol },
                        ticks: { color: modalTextCol }
                    },
                    y: {
                        stacked: false,
                        beginAtZero: true,
                        grid: { color: modalGridCol },
                        ticks: { color: modalTextCol }
                    }
                }
            }
        });
        
    } catch(e) {
        console.error("Error fetching data usage", e);
        document.getElementById('dataUsageTableBody').innerHTML = '<tr><td colspan="4" style="text-align:center; padding:20px; color:#ef4444;">Failed to load data.</td></tr>';
    }
}

async function submitRenew(paymentStatus) {
    if (!renewSubscriberId) return;
    
    // Capture the ID before closeRenewModal resets it to null
    const idToRenew = renewSubscriberId;
    closeRenewModal();
    
    toast('Processing renewal...');
    
    try {
        const res = await fetch(`{{ url('/api') }}/subscribers/${idToRenew}/renew`, { 
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ payment_status: paymentStatus })
        });
        const data = await res.json();
        if (data.success) {
            toast(data.message || 'Subscriber renewed successfully');
            if (data.invoice_id) {
                let msg = paymentStatus === 'received' 
                    ? 'Payment received and invoice generated. Do you want to print the receipt now?' 
                    : 'Invoice generated for unpaid renewal. Do you want to print the invoice now?';
                if (confirm(msg)) {
                    window.open('/invoices/' + data.invoice_id + '/print', '_blank');
                }
            }
            setTimeout(() => window.location.reload(), 1500);
        } else {
            toast(data.message || 'Renewal failed', true);
        }
    } catch(e) {
        toast('Network error during renewal', true);
    }
}

async function syncToMikrotik(id, name, btn = null) {
    if (!confirm(`Sync "${name}" to MikroTik router? This will add/update the subscriber connection.`)) return;
    const targetBtn = btn || (typeof event !== 'undefined' ? event.currentTarget : null);
    const oldHtml = targetBtn ? targetBtn.innerHTML : '';
    if (targetBtn) {
        targetBtn.disabled = true;
        targetBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Syncing...';
    }
    try {
        const res = await fetch(`{{ url('/api') }}/subscribers/${id}/sync`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });
        const data = await res.json();
        if (data.success) {
            toast(data.message || 'Subscriber synced to MikroTik');
        } else {
            toast(data.message || 'Sync failed', true);
        }
    } catch(e) {
        toast('Network error during sync', true);
    } finally {
        if (targetBtn) {
            targetBtn.disabled = false;
            targetBtn.innerHTML = oldHtml;
        }
    }
}

function openChangePlanModal() {
    document.getElementById('changePlanModal').style.display = 'flex';
}

function updateNewPrice() {
    const sel = document.getElementById('newPlanSelect');
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.dataset.price) {
        document.getElementById('newPlanPrice').value = opt.dataset.price;
    }
}

async function saveNewPlan() {
    const sel = document.getElementById('newPlanSelect');
    const opt = sel.options[sel.selectedIndex];
    const planId = sel.value;
    const price = document.getElementById('newPlanPrice').value;
    if (!planId) {
        toast('Please select a plan', true);
        return;
    }
    
    const btn = document.getElementById('savePlanBtn');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    btn.disabled = true;
    
    try {
        const res = await fetch(`{{ url('/api/subscribers/'.$sub->id) }}`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                plan_id: planId,
                plan_name: opt.dataset.name,
                package: opt.dataset.name,
                monthly_price: price,
                mikrotik_profile: opt.dataset.name
            })
        });
        const data = await res.json();
        if (data.success) {
            toast('Plan updated successfully');
            setTimeout(() => window.location.reload(), 800);
        } else {
            toast(data.message || 'Failed to update plan', true);
        }
    } catch(e) {
        toast('Network error', true);
    } finally {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}

async function deleteFuturePlan(subscriberId, planId) {
    if (!confirm('Are you sure you want to delete this scheduled plan?')) return;
    try {
        const res = await fetch(`{{ url('/api') }}/subscribers/${subscriberId}/future-plans/${planId}`, { 
            method: 'DELETE',
            headers: {'Content-Type': 'application/json'}
        });
        const data = await res.json();
        if (data.success) {
            toast('Future plan deleted successfully');
            setTimeout(() => window.location.reload(), 800);
        } else {
            toast(data.message || 'Failed to delete plan', true);
        }
    } catch(e) {
        toast('Network error during deletion', true);
    }
}

function openPaymentModal() {
    document.getElementById('paymentModal').style.display = 'flex';
}

function closePaymentModal() {
    document.getElementById('paymentModal').style.display = 'none';
}

async function submitPayment() {
    const btn = document.getElementById('submitPayBtn');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

    const payload = {
        amount: document.getElementById('payAmount').value,
        payment_date: document.getElementById('payDate').value,
        payment_method: document.getElementById('payMethod').value,
        receipt_number: document.getElementById('payReceipt').value,
        notes: document.getElementById('payNotes').value
    };

    try {
        const res = await fetch(`{{ url('/api') }}/subscribers/{{ $sub->id }}/payments`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.success) {
            toast('Payment recorded successfully');
            closePaymentModal();
            setTimeout(() => window.location.reload(), 800);
        } else {
            toast(data.message || 'Failed to save payment', true);
        }
    } catch(e) {
        toast('Network error during payment record', true);
    } finally {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('trafficChart');
    if (!ctx || typeof Chart === 'undefined') return;

    const styles = getComputedStyle(document.documentElement);
    const gridCol = styles.getPropertyValue('--border-color').trim() || 'rgba(128,128,128,0.12)';
    const textCol = styles.getPropertyValue('--text-secondary').trim() || '#94a3b8';
    
    const trafficChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [
                {
                    label: 'Download (Mbps)',
                    data: [],
                    borderColor: '#38bdf8',
                    backgroundColor: 'rgba(56, 189, 248, 0.1)',
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true,
                    pointRadius: 0
                },
                {
                    label: 'Upload (Mbps)',
                    data: [],
                    borderColor: '#c084fc',
                    backgroundColor: 'rgba(192, 132, 252, 0.1)',
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true,
                    pointRadius: 0
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: { 
                    display: false 
                },
                y: {
                    beginAtZero: true,
                    grid: { color: gridCol },
                    ticks: { color: textCol }
                }
            }
        }
    });

    const maxDataPoints = 30;
    let isTrafficPollingPaused = false;
    let isPolling = false;

    const fmtLiveBytes = (bytes) => {
        const b = Math.max(0, Number(bytes) || 0);
        if (b >= 1073741824) return (b / 1073741824).toFixed(2) + ' GB';
        if (b >= 1048576) return (b / 1048576).toFixed(2) + ' MB';
        if (b >= 1024) return (b / 1024).toFixed(1) + ' KB';
        return Math.round(b) + ' B';
    };

    window.switchSpeedGraph = function(type) {
        const tabs = ['Live', 'Daily', 'Weekly', 'Monthly', 'Yearly'];
        tabs.forEach(t => {
            const el = document.getElementById('tabSpeed' + t);
            if(el) el.style.background = 'rgba(128,128,128,0.18)';
        });
        
        let activeTabId = 'tabSpeed' + type.charAt(0).toUpperCase() + type.slice(1);
        if(document.getElementById(activeTabId)) {
            document.getElementById(activeTabId).style.background = 'var(--accent-purple)';
        }

        if (type === 'live') {
            document.getElementById('containerSpeedLive').style.display = 'block';
            document.getElementById('containerSpeedHistory').style.display = 'none';
            isTrafficPollingPaused = false;
        } else {
            document.getElementById('containerSpeedLive').style.display = 'none';
            document.getElementById('containerSpeedHistory').style.display = 'block';
            isTrafficPollingPaused = true;
            
            const img = document.getElementById('imgSpeedHistory');
            img.src = `{{ url('/subscribers/'.$sub->id.'/speed-graph') }}/${type}?t=${new Date().getTime()}`;
        }
    };

    async function pollTraffic() {
        if (isTrafficPollingPaused || isPolling || document.hidden || !document.getElementById('trafficChart')) return;
        isPolling = true;
        try {
            const res = await fetch(`{{ url('/api/subscribers/'.$sub->id.'/traffic') }}`);
            const data = await res.json();
            const statusEl = document.getElementById('trafficStatus');
            const lblDl = document.getElementById('lblDownload');
            const lblUl = document.getElementById('lblUpload');
            if (!statusEl || !lblDl || !lblUl) return;

            if (data.success) {
                statusEl.textContent = 'Live';
                statusEl.style.color = '#4ade80';
                statusEl.style.background = 'rgba(74, 222, 128, 0.1)';

                const dlMbps = (data.rx / 1024 / 1024).toFixed(2);
                const ulMbps = (data.tx / 1024 / 1024).toFixed(2);

                lblDl.textContent = `${dlMbps} Mbps`;
                lblUl.textContent = `${ulMbps} Mbps`;

                // Sync today's row in Data Usage History (Daily)
                if (data.today_date && ((data.total_download_bytes || 0) > 0 || (data.total_upload_bytes || 0) > 0)) {
                    const dlB = Number(data.total_download_bytes || 0);
                    const ulB = Number(data.total_upload_bytes || 0);
                    const usageBody = document.getElementById('dailyDataUsageBody');
                    if (usageBody) {
                        const emptyRow = document.getElementById('emptyUsageRow');
                        if (emptyRow) emptyRow.remove();
                        let row = usageBody.querySelector(`tr[data-usage-date="${data.today_date}"]`);
                        if (!row) {
                            row = document.createElement('tr');
                            row.style.borderBottom = '1px solid var(--border-color)';
                            row.setAttribute('data-usage-date', data.today_date);
                            row.innerHTML = `<td style="padding:8px 6px; color:var(--text-primary); font-weight:600;">${data.today_date}</td><td style="padding:8px 6px; color:var(--accent-blue); font-family:monospace;" class="usage-dl"></td><td style="padding:8px 6px; color:#10b981; font-family:monospace;" class="usage-ul"></td><td style="padding:8px 6px; font-weight:700; color:var(--text-primary); font-family:monospace;" class="usage-tot"></td>`;
                            usageBody.prepend(row);
                        }
                        row.querySelector('.usage-dl').textContent = fmtLiveBytes(dlB);
                        row.querySelector('.usage-ul').textContent = fmtLiveBytes(ulB);
                        row.querySelector('.usage-tot').textContent = fmtLiveBytes(dlB + ulB);
                    }
                }

                // Update active session duration & data used / create active row if none existed
                const sDlB = Number(data.session_download_bytes || 0);
                const sUlB = Number(data.session_upload_bytes || 0);
                const sTotB = Number(data.session_total_bytes || (sDlB + sUlB));
                const sUsageHtml = `<div style="font-weight:700;">${fmtLiveBytes(sTotB)}</div><div style="font-size:0.68rem; color:var(--text-secondary);">&#8595; ${fmtLiveBytes(sDlB)} &middot; &#8593; ${fmtLiveBytes(sUlB)}</div>`;

                if (data.session_start) {
                    const sessBody = document.getElementById('sessionHistoryBody');
                    if (sessBody) {
                        const emptySess = document.getElementById('emptySessionRow');
                        if (emptySess) emptySess.remove();
                        let activeRow = sessBody.querySelector('tr[data-active-session="1"]');
                        if (!activeRow) {
                            activeRow = document.createElement('tr');
                            activeRow.style.borderBottom = '1px solid var(--border-color)';
                            activeRow.setAttribute('data-active-session', '1');
                            activeRow.innerHTML = `<td style="padding:8px 6px; color:var(--text-primary);" class="sess-start-cell">${data.session_start}</td><td style="padding:8px 6px;"><span style="background:rgba(34,197,94,0.14); color:#22c55e; padding:2px 8px; border-radius:999px; font-size:0.75rem; font-weight:700;">Active Now</span></td><td style="padding:8px 6px; font-weight:600; color:var(--text-primary);" id="activeSessionDurationCell">${data.uptime || 'Just now'}</td><td style="padding:8px 6px; font-family:monospace; color:var(--text-primary); white-space:nowrap;" id="activeSessionDataCell">${sUsageHtml}</td>`;
                            sessBody.prepend(activeRow);
                        } else {
                            const startCell = activeRow.querySelector('.sess-start-cell');
                            if (startCell && data.session_start) startCell.textContent = data.session_start;
                            if (data.uptime) {
                                const durCell = document.getElementById('activeSessionDurationCell');
                                if (durCell) durCell.textContent = data.uptime;
                            }
                            const dataCell = document.getElementById('activeSessionDataCell');
                            if (dataCell && data.session_total_bytes !== undefined) dataCell.innerHTML = sUsageHtml;
                        }
                    }
                }
                
                const sessionDetails = document.getElementById('sessionDetails');
                if (data.uptime) {
                    sessionDetails.style.display = 'flex';
                    document.getElementById('lblSessionUptime').textContent = data.uptime;
                    const lblSessData = document.getElementById('lblSessionDataUsed');
                    if (lblSessData) lblSessData.textContent = fmtLiveBytes(sTotB);
                    
                    let totalSeconds = 0;
                    const wMatch = data.uptime.match(/(\d+)w/);
                    const dMatch = data.uptime.match(/(\d+)d/);
                    const hMatch = data.uptime.match(/(\d+)h/);
                    const mMatch = data.uptime.match(/(\d+)m/);
                    const sMatch = data.uptime.match(/(\d+)s/);
                    if (wMatch) totalSeconds += parseInt(wMatch[1]) * 604800;
                    if (dMatch) totalSeconds += parseInt(dMatch[1]) * 86400;
                    if (hMatch) totalSeconds += parseInt(hMatch[1]) * 3600;
                    if (mMatch) totalSeconds += parseInt(mMatch[1]) * 60;
                    if (sMatch) totalSeconds += parseInt(sMatch[1]);
                    
                    if (data.session_start) {
                        document.getElementById('lblSessionStart').textContent = data.session_start;
                    } else if (totalSeconds > 0) {
                        const startTime = new Date(Date.now() - (totalSeconds * 1000));
                        document.getElementById('lblSessionStart').textContent = startTime.toLocaleString('en-IN', { timeZone: 'Asia/Kolkata' });
                    } else {
                        document.getElementById('lblSessionStart').textContent = 'Just now';
                    }
                } else {
                    sessionDetails.style.display = 'none';
                }

                const now = new Date();
                const timeLabel = now.getHours() + ':' + now.getMinutes() + ':' + now.getSeconds();

                trafficChart.data.labels.push(timeLabel);
                trafficChart.data.datasets[0].data.push(parseFloat(dlMbps));
                trafficChart.data.datasets[1].data.push(parseFloat(ulMbps));

                if (trafficChart.data.labels.length > maxDataPoints) {
                    trafficChart.data.labels.shift();
                    trafficChart.data.datasets[0].data.shift();
                    trafficChart.data.datasets[1].data.shift();
                }

                trafficChart.update();
            } else {
                statusEl.textContent = 'Offline';
                statusEl.style.color = '#ef4444';
                statusEl.style.background = 'rgba(239, 68, 68, 0.1)';
                lblDl.textContent = `0 Mbps`;
                lblUl.textContent = `0 Mbps`;
                const sd = document.getElementById('sessionDetails');
                if (sd) sd.style.display = 'none';
                const activeRow = document.querySelector('#sessionHistoryBody tr[data-active-session="1"]');
                if (activeRow) {
                    activeRow.removeAttribute('data-active-session');
                    const badgeCell = activeRow.children[1];
                    if (badgeCell) {
                        badgeCell.innerHTML = '<span style="color:var(--text-secondary);">Offline</span>';
                    }
                    const durCell = document.getElementById('activeSessionDurationCell');
                    if (durCell) durCell.removeAttribute('id');
                    const dataCell = document.getElementById('activeSessionDataCell');
                    if (dataCell) dataCell.removeAttribute('id');
                }
            }
        } catch(e) {
            console.error('Traffic poll error', e);
        } finally {
            isPolling = false;
        }
    }

    pollTraffic();
    if (window.__subTrafficTimer) clearInterval(window.__subTrafficTimer);
    window.__subTrafficTimer = setInterval(pollTraffic, 3000);
    document.addEventListener('spa:before-navigate', () => {
        if (window.__subTrafficTimer) {
            clearInterval(window.__subTrafficTimer);
            window.__subTrafficTimer = null;
        }
    }, { once: true });
});
</script>
@endsection

