@extends('layouts.app')
@section('title', 'Vendor Payment Report')

@section('content')
<div class="content-header" style="margin-bottom: 25px;">
    <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary);">Vendor Directory & Payments</h2>
    <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Track all supplier relationships and total expenditure per vendor</p>
</div>

<div class="glass-card" style="padding: 20px;">
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
            <thead>
                <tr style="text-align: left; color: var(--text-secondary); border-bottom: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.2);">
                    <th style="padding: 15px 10px;">Vendor Name</th>
                    <th style="padding: 15px 10px;">Contact Person</th>
                    <th style="padding: 15px 10px;">Phone / Email</th>
                    <th style="padding: 15px 10px;">GST Number</th>
                    <th style="padding: 15px 10px; text-align: center;">Transactions</th>
                    <th style="padding: 15px 10px; text-align: right;">Total Paid to Vendor</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vendors as $vendor)
                <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); transition: background 0.3s;" onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 15px 10px; color: var(--text-primary); font-weight: 600;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 35px; height: 35px; background: rgba(56,189,248,0.1); color: var(--accent-blue); border-radius: 8px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-truck"></i></div>
                            {{ $vendor->name }}
                        </div>
                    </td>
                    <td style="padding: 15px 10px; color: var(--text-primary);">{{ $vendor->contact_person ?? 'N/A' }}</td>
                    <td style="padding: 15px 10px; color: var(--text-muted);">
                        @if($vendor->phone)<div style="margin-bottom: 3px;"><i class="fas fa-phone fa-xs" style="margin-right: 5px;"></i>{{ $vendor->phone }}</div>@endif
                        @if($vendor->email)<div><i class="fas fa-envelope fa-xs" style="margin-right: 5px;"></i>{{ $vendor->email }}</div>@endif
                    </td>
                    <td style="padding: 15px 10px; color: var(--text-muted); font-family: monospace;">{{ $vendor->gst_number ?? 'Unregistered' }}</td>
                    <td style="padding: 15px 10px; text-align: center;">
                        <span style="background: rgba(255,255,255,0.1); padding: 4px 12px; border-radius: 20px; font-weight: 600; font-size: 0.8rem;">{{ $vendor->expenses->count() }}</span>
                    </td>
                    <td style="padding: 15px 10px; text-align: right; color: var(--accent-red); font-weight: 700; font-size: 1.05rem;">
                        ₹{{ number_format($vendor->expenses->sum('total_amount'), 2) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-secondary);">No vendors found in the database.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
