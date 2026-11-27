@extends('layouts.app')
@section('content')
<div class="header">
    <div>
        <h1>Subscribers</h1>
        <p style="color: var(--text-muted); margin-top: 5px;">Manage PPPoE and Hotspot users</p>
    </div>
    <a href="{{ route('subscribers.create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Subscriber</a>
</div>

<div class="glass-card" style="padding: 0; overflow: hidden;">
    <div style="padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="margin: 0; font-size: 16px; font-weight: 600;">All Subscribers</h3>
        <span class="badge" style="background: rgba(99, 102, 241, 0.1); color: var(--primary);">{{ $subscribers->count() }} Total Users</span>
    </div>
    
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">ID</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Full Name</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Contact Info</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Package</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Status</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($subscribers as $sub)
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding: 15px 20px; color: var(--text-muted);">#{{ str_pad($sub->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td style="padding: 15px 20px;">
                        <div style="font-weight: 500; color: var(--text-primary);">{{ $sub->full_name }}</div>
                        <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;"><i class="fas fa-id-card"></i> {{ $sub->national_id ?? 'N/A' }}</div>
                    </td>
                    <td style="padding: 15px 20px;">
                        <div style="font-size: 13px; color: var(--text-secondary);"><i class="fas fa-phone"></i> {{ $sub->phone ?? 'No Phone' }}</div>
                        <div style="font-size: 13px; color: var(--text-secondary); margin-top: 4px;"><i class="fas fa-envelope"></i> {{ $sub->email ?? 'No Email' }}</div>
                    </td>
                    <td style="padding: 15px 20px;">
                        <span style="background: rgba(255,255,255,0.05); border: 1px solid var(--border); padding: 4px 10px; border-radius: 6px; font-size: 12px;">{{ $sub->package ?? 'Default' }}</span>
                    </td>
                    <td style="padding: 15px 20px;">
                        @if(strtolower($sub->status) == 'active')
                            <span class="badge badge-online">Active</span>
                        @elseif(strtolower($sub->status) == 'suspended')
                            <span class="badge badge-offline">Suspended</span>
                        @else
                            <span class="badge" style="background: rgba(255,255,255,0.05); border: 1px solid var(--border);">{{ $sub->status ?? 'Unknown' }}</span>
                        @endif
                        @if($sub->expires_at || $sub->expiry_date)
                            <div style="font-size: 12px; color: var(--text-muted); margin-top: 6px;" title="Expiry Date">
                                <i class="fas fa-calendar-times"></i> {{ \Carbon\Carbon::parse($sub->expiry_date ?? $sub->expires_at)->format('M d, Y') }}
                            </div>
                        @endif
                    </td>
                    <td style="padding: 15px 20px;">
                        <div style="display: flex; gap: 8px;">
                            @php $acsDevice = \App\Models\AcsDevice::where('subscriber_id', $sub->id)->first(); @endphp
                            @if($acsDevice)
                            <a href="{{ route('acs-devices.show', $acsDevice->id) }}" class="btn" style="padding: 6px 12px; background: rgba(99, 102, 241, 0.1); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.2); border-radius: 6px; text-decoration: none; font-size: 13px;" title="View ACS Device">
                                <i class="fas fa-satellite-dish"></i> ACS
                            </a>
                            @endif
                            <a href="{{ route('subscribers.view', $sub->id) }}" class="btn" style="padding: 6px 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 6px; text-decoration: none; font-size: 13px;" title="View Profile">
                                <i class="fas fa-eye"></i> View Profile
                            </a>
                            <a href="{{ route('subscribers.index', ['action' => 'edit', 'id' => $sub->id]) }}" class="btn" style="padding: 6px 12px; background: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2); border-radius: 6px; text-decoration: none;" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="{{ route('subscribers.destroy', $sub->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this subscriber?');" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn" style="padding: 6px 12px; background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 6px; text-decoration: none; cursor: pointer;" title="Delete Subscriber">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="padding: 40px; text-align: center; color: var(--text-muted);">
                        <i class="fas fa-users" style="font-size: 32px; margin-bottom: 15px; opacity: 0.5;"></i>
                        <p>No subscribers found in database.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
