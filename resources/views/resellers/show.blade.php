@extends('layouts.app')
@section('title', 'Reseller Profile')

@section('content')
<div class="container-fluid" style="padding: 20px;">
    <!-- Header Section -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <div>
            <h1 style="margin:0; font-size:2rem; color:var(--text-primary);"><i class="fas fa-briefcase" style="color:var(--accent-blue); margin-right:10px;"></i>{{ $reseller->company_name }}</h1>
            <p style="margin:5px 0 0; color:var(--text-secondary); font-size:0.95rem;">Reseller Profile & Dashboard ({{ $reseller->user ? $reseller->user->username : 'N/A' }})</p>
        </div>
        <div>
            <a href="{{ route('resellers.index') }}" class="btn" style="padding:8px 16px; border-radius:8px; border:1px solid var(--border-color); color:var(--text-secondary); text-decoration:none;"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
    </div>

    <!-- KPIs -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:16px; margin-bottom:24px;">
        <div style="background:rgba(16,185,129,0.05); border:1px solid rgba(16,185,129,0.2); padding:20px; border-radius:12px; border-left:4px solid #10b981;">
            <div style="font-size:0.85rem; color:var(--text-secondary); text-transform:uppercase; margin-bottom:8px;"><i class="fas fa-wallet" style="margin-right:6px;"></i>Wallet Balance</div>
            <div style="font-size:1.8rem; font-weight:700; color:#10b981;">Rs {{ number_format($reseller->user ? $reseller->user->wallet_balance : 0, 2) }}</div>
        </div>
        <div style="background:rgba(59,130,246,0.05); border:1px solid rgba(59,130,246,0.2); padding:20px; border-radius:12px; border-left:4px solid #3b82f6;">
            <div style="font-size:0.85rem; color:var(--text-secondary); text-transform:uppercase; margin-bottom:8px;"><i class="fas fa-percentage" style="margin-right:6px;"></i>Commission</div>
            <div style="font-size:1.8rem; font-weight:700; color:#3b82f6;">{{ $reseller->commission_percent }}%</div>
        </div>
        <div style="background:rgba(245,158,11,0.05); border:1px solid rgba(245,158,11,0.2); padding:20px; border-radius:12px; border-left:4px solid #f59e0b;">
            <div style="font-size:0.85rem; color:var(--text-secondary); text-transform:uppercase; margin-bottom:8px;"><i class="fas fa-network-wired" style="margin-right:6px;"></i>Total LCOs</div>
            <div style="font-size:1.8rem; font-weight:700; color:#f59e0b;">{{ count($lcos) }}</div>
        </div>
        <div style="background:rgba(139,92,246,0.05); border:1px solid rgba(139,92,246,0.2); padding:20px; border-radius:12px; border-left:4px solid #8b5cf6;">
            <div style="font-size:0.85rem; color:var(--text-secondary); text-transform:uppercase; margin-bottom:8px;"><i class="fas fa-users" style="margin-right:6px;"></i>Total Subscribers</div>
            <div style="font-size:1.8rem; font-weight:700; color:#8b5cf6;">{{ count($subscribers) }}</div>
        </div>
    </div>

    <!-- Main Content Layout -->
    <div style="display:flex; flex-direction:column; gap:24px;">
        
        <!-- Profile Info -->
        <div class="glass-card" style="padding:24px; border-radius:12px; border:1px solid var(--border-color);">
            <h3 style="margin-top:0; color:var(--text-primary); font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:12px; margin-bottom:16px;"><i class="fas fa-info-circle" style="color:var(--accent-blue); margin-right:8px;"></i>Reseller Details</h3>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(250px, 1fr)); gap:16px; font-size:0.95rem;">
                <div><span style="color:var(--text-muted); display:block; font-size:0.8rem; margin-bottom:4px;">Phone</span><span style="color:var(--text-primary);">{{ $reseller->phone ?? 'N/A' }}</span></div>
                <div>
                    <span style="color:var(--text-muted); display:block; font-size:0.8rem; margin-bottom:4px;">Status</span>
                    <span style="padding:4px 8px; border-radius:4px; font-size:0.85rem; {{ $reseller->status == 'Active' ? 'background: rgba(16,185,129,0.2); color: #10b981;' : 'background: rgba(239,68,68,0.2); color: #ef4444;' }}">
                        {{ $reseller->status }}
                    </span>
                </div>
                <div>
                    <span style="color:var(--text-muted); display:block; font-size:0.8rem; margin-bottom:4px;">Agreement File</span>
                    @if($reseller->agreement_file)
                        <a href="{{ asset('uploads/' . $reseller->agreement_file) }}" target="_blank" style="color: #3b82f6; text-decoration: none;"><i class="fas fa-file-pdf"></i> View Document</a>
                    @else
                        <span style="color:var(--text-secondary);">No file uploaded</span>
                    @endif
                </div>
                <div><span style="color:var(--text-muted); display:block; font-size:0.8rem; margin-bottom:4px;">Registered On</span><span style="color:var(--text-primary);">{{ $reseller->created_at->format('Y-m-d H:i') }}</span></div>
            </div>
        </div>

        <!-- LCOs Table -->
        <div class="glass-card" style="padding:24px; border-radius:12px; border:1px solid var(--border-color);">
            <h3 style="margin-top:0; color:var(--text-primary); font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:12px; margin-bottom:16px;"><i class="fas fa-network-wired" style="color:var(--accent-blue); margin-right:8px;"></i>Assigned LCOs</h3>
            <div style="overflow-x:auto; max-height: 300px;">
                <table style="width:100%; border-collapse:collapse; text-align:left;">
                    <thead>
                        <tr style="border-bottom:1px solid var(--border-color);">
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">LCO Name</th>
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Username</th>
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Phone</th>
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Commission</th>
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lcos as $lco)
                        <tr style="border-bottom:1px solid rgba(255,255,255,0.05);">
                            <td style="padding:12px; color:var(--text-primary);">{{ $lco->lco_name }}</td>
                            <td style="padding:12px; color:var(--text-primary);">{{ $lco->user ? $lco->user->username : 'N/A' }}</td>
                            <td style="padding:12px; color:var(--text-primary);">{{ $lco->phone ?? 'N/A' }}</td>
                            <td style="padding:12px; color:var(--accent-blue); font-weight:bold;">{{ $lco->commission_percent }}%</td>
                            <td style="padding:12px;">
                                <span style="font-size:0.8rem; padding:3px 8px; border-radius:4px; {{ $lco->status == 'Active' ? 'background:rgba(16,185,129,0.2); color:#10b981;' : 'background:rgba(239,68,68,0.2); color:#ef4444;' }}">
                                    {{ $lco->status }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" style="padding:20px; text-align:center; color:var(--text-muted);">No LCOs assigned to this reseller.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Subscribers Table -->
        <div class="glass-card" style="padding:24px; border-radius:12px; border:1px solid var(--border-color);">
            <h3 style="margin-top:0; color:var(--text-primary); font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:12px; margin-bottom:16px;"><i class="fas fa-users" style="color:var(--accent-blue); margin-right:8px;"></i>Assigned Subscribers</h3>
            <div style="overflow-x:auto; max-height: 300px;">
                <table style="width:100%; border-collapse:collapse; text-align:left;">
                    <thead>
                        <tr style="border-bottom:1px solid var(--border-color);">
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Username</th>
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Full Name</th>
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Plan</th>
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Expiry Date</th>
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subscribers as $sub)
                        <tr style="border-bottom:1px solid rgba(255,255,255,0.05);">
                            <td style="padding:12px; color:var(--text-primary);"><a href="{{ route('subscribers.view', $sub->id) }}" style="color:var(--accent-blue); text-decoration:none;">{{ $sub->username }}</a></td>
                            <td style="padding:12px; color:var(--text-primary);">{{ $sub->full_name }}</td>
                            <td style="padding:12px; color:var(--text-primary);">{{ $sub->plan_name ?? 'N/A' }}</td>
                            <td style="padding:12px; color:var(--text-primary);">{{ $sub->expiry_date ?? 'N/A' }}</td>
                            <td style="padding:12px;">
                                <span style="font-size:0.8rem; padding:3px 8px; border-radius:4px; {{ $sub->status == 'Active' ? 'background:rgba(16,185,129,0.2); color:#10b981;' : ($sub->status == 'Suspended' ? 'background:rgba(245,158,11,0.2); color:#f59e0b;' : 'background:rgba(239,68,68,0.2); color:#ef4444;') }}">
                                    {{ $sub->status }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" style="padding:20px; text-align:center; color:var(--text-muted);">No subscribers assigned.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Wallet Ledger Table -->
        <div class="glass-card" style="padding:24px; border-radius:12px; border:1px solid var(--border-color);">
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:12px; margin-bottom:16px;">
                <h3 style="margin:0; color:var(--text-primary); font-size:1.1rem;"><i class="fas fa-list-alt" style="color:var(--accent-blue); margin-right:8px;"></i>Recent Wallet Transactions</h3>
                <span style="font-size:0.8rem; color:var(--text-muted);">Showing last 50 transactions</span>
            </div>
            
            <div style="overflow-x:auto; max-height: 300px;">
                <table style="width:100%; border-collapse:collapse; text-align:left;">
                    <thead>
                        <tr style="border-bottom:1px solid var(--border-color);">
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Date</th>
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Credit</th>
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Debit</th>
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Description</th>
                            <th style="padding:12px; color:var(--text-secondary); font-weight:600; position:sticky; top:0; background:var(--bg-dark);">Ref ID</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($walletTransactions as $txn)
                        <tr style="border-bottom:1px solid rgba(255,255,255,0.05);">
                            <td style="padding:12px; color:var(--text-primary);">{{ $txn->created_at->format('Y-m-d H:i') }}</td>
                            <td style="padding:12px; font-weight:bold; color:#10b981;">
                                {{ $txn->type === 'credit' ? '+ Rs ' . number_format($txn->amount, 2) : '-' }}
                            </td>
                            <td style="padding:12px; font-weight:bold; color:#ef4444;">
                                {{ $txn->type === 'debit' ? '- Rs ' . number_format($txn->amount, 2) : '-' }}
                            </td>
                            <td style="padding:12px; color:var(--text-primary);">{{ $txn->description ?? '-' }}</td>
                            <td style="padding:12px; color:var(--text-muted); font-size:0.9rem;">{{ $txn->reference_id ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" style="padding:20px; text-align:center; color:var(--text-muted);">No wallet transactions found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
@endsection
