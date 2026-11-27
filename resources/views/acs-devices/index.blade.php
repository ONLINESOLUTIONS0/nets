@extends('layouts.app')
@section('content')
<div class="header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h1 style="font-size: 28px; font-weight: 700; color: var(--text-color, #f8fafc); margin: 0;">ACS Devices</h1>
        <p style="color: var(--text-muted, #94a3b8); margin-top: 5px; font-size: 14px;">Manage TR-069 CPE Devices (Auto Configuration Server)</p>
    </div>
    <div style="display: flex; gap: 12px;">
        <form action="{{ route('acs-devices.sync') }}" method="POST" style="margin: 0;">
            @csrf
            <button type="submit" class="btn btn-secondary" style="background: rgba(255,255,255,0.1); color: white; border: 1px solid rgba(255,255,255,0.2); padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease;">
                <i class="fas fa-sync-alt"></i> Sync from ACS
            </button>
        </form>
        <a href="{{ route('acs-devices.create') }}" class="btn btn-primary" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3); transition: all 0.3s ease;">
            <i class="fas fa-plus"></i> Add Device
        </a>
    </div>
</div>

@if(session('success'))
<div style="background: rgba(34, 197, 94, 0.1); border-left: 4px solid #22c55e; padding: 16px 20px; border-radius: 8px; color: #22c55e; margin-bottom: 24px; font-weight: 500; display: flex; align-items: center; gap: 12px;">
    <i class="fas fa-check-circle" style="font-size: 20px;"></i> {{ session('success') }}
</div>
@endif

@if(session('error'))
<div style="background: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; padding: 16px 20px; border-radius: 8px; color: #f87171; margin-bottom: 24px; font-weight: 500; display: flex; align-items: center; gap: 12px;">
    <i class="fas fa-exclamation-triangle" style="font-size: 20px;"></i> {{ session('error') }}
</div>
@endif

<div class="glass-card" style="background: rgba(30, 41, 59, 0.7); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);">
    <div style="padding: 20px 24px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <h3 style="margin: 0; font-size: 16px; font-weight: 600; color: #f1f5f9;">All Devices</h3>
            <span class="badge" style="background: rgba(99, 102, 241, 0.15); color: #818cf8; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 700;">{{ $items->total() }} Records</span>
        </div>
        <form action="{{ route('acs-devices.index') }}" method="GET" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search serial, MAC, IP, customer..." style="padding: 8px 12px; background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #f8fafc; font-size: 13px; min-width: 220px;">
            <select name="status" style="padding: 8px 12px; background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #f8fafc; font-size: 13px;">
                <option value="">All Status</option>
                <option value="online" {{ request('status') === 'online' ? 'selected' : '' }}>Online</option>
                <option value="offline" {{ request('status') === 'offline' ? 'selected' : '' }}>Offline</option>
            </select>
            <button type="submit" style="padding: 8px 14px; background: rgba(99,102,241,0.2); color: #818cf8; border: 1px solid rgba(99,102,241,0.3); border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 600;">Filter</button>
            @if(request('search') || request('status'))
                <a href="{{ route('acs-devices.index') }}" style="padding: 8px 12px; color: #94a3b8; font-size: 13px; text-decoration: none;">Reset</a>
            @endif
        </form>
    </div>
    
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="padding: 16px 24px; text-align: left; border-bottom: 1px solid rgba(255, 255, 255, 0.05); color: #94a3b8; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Device Details</th>
                    <th style="padding: 16px 24px; text-align: left; border-bottom: 1px solid rgba(255, 255, 255, 0.05); color: #94a3b8; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Customer</th>
                    <th style="padding: 16px 24px; text-align: left; border-bottom: 1px solid rgba(255, 255, 255, 0.05); color: #94a3b8; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Network</th>
                    <th style="padding: 16px 24px; text-align: left; border-bottom: 1px solid rgba(255, 255, 255, 0.05); color: #94a3b8; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Status</th>
                    <th style="padding: 16px 24px; text-align: left; border-bottom: 1px solid rgba(255, 255, 255, 0.05); color: #94a3b8; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Last Inform</th>
                    <th style="padding: 16px 24px; text-align: right; border-bottom: 1px solid rgba(255, 255, 255, 0.05); color: #94a3b8; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.05); transition: background 0.2s ease;" onmouseover="this.style.background='rgba(255,255,255,0.02)'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 16px 24px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 40px; height: 40px; border-radius: 8px; background: rgba(99, 102, 241, 0.1); display: flex; align-items: center; justify-content: center; color: #818cf8;">
                                <i class="fas fa-router" style="font-size: 18px;"></i>
                            </div>
                            <div>
                                <div style="font-weight: 600; color: #f8fafc; font-size: 14px;">{{ $item->serial_number }}</div>
                                <div style="color: #94a3b8; font-size: 12px; margin-top: 4px;">{{ $item->manufacturer ?? 'Unknown' }} • {{ $item->model_name ?? 'Unknown Model' }}</div>
                            </div>
                        </div>
                    </td>
                    <td style="padding: 16px 24px;">
                        @if($item->subscriber)
                            <div style="font-weight: 600; color: #f8fafc; font-size: 14px;">
                                <i class="fas fa-user-circle" style="color: #64748b; margin-right: 4px;"></i> {{ $item->subscriber->full_name }}
                            </div>
                            <div style="color: #38bdf8; font-size: 12px; margin-top: 4px; display: flex; align-items: center; gap: 6px;">
                                {{ $item->subscriber->username }}
                                <a href="{{ route('subscribers.view', $item->subscriber->id) }}" style="color: #818cf8; font-size: 11px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; background: rgba(99,102,241,0.1); padding: 2px 6px; border-radius: 4px; transition: all 0.2s;" onmouseover="this.style.background='rgba(99,102,241,0.2)'" onmouseout="this.style.background='rgba(99,102,241,0.1)'" title="View Profile">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                        @else
                            <span style="color: #64748b; font-size: 13px; font-style: italic;">Unassigned</span>
                        @endif
                    </td>
                    <td style="padding: 16px 24px;">
                        <div style="color: #f1f5f9; font-size: 14px; font-family: monospace;">{{ $item->ip_address ?? 'N/A' }}</div>
                        <div style="color: #94a3b8; font-size: 12px; margin-top: 4px; font-family: monospace;">{{ $item->mac_address ?? 'N/A' }}</div>
                    </td>
                    <td style="padding: 16px 24px;">
                        @if(strtolower($item->status) === 'online')
                            <span style="background: rgba(34, 197, 94, 0.15); color: #4ade80; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                                <span style="width: 6px; height: 6px; border-radius: 50%; background: #4ade80; box-shadow: 0 0 8px #4ade80;"></span> Online
                            </span>
                        @elseif(strtolower($item->status) === 'rebooting')
                            <span style="background: rgba(234, 179, 8, 0.15); color: #facc15; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                                <i class="fas fa-sync fa-spin"></i> Rebooting
                            </span>
                        @else
                            <span style="background: rgba(239, 68, 68, 0.15); color: #f87171; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                                <span style="width: 6px; height: 6px; border-radius: 50%; background: #f87171;"></span> Offline
                            </span>
                        @endif
                    </td>
                    <td style="padding: 16px 24px; color: #cbd5e1; font-size: 14px;">
                        @if($item->last_inform)
                            {{ $item->last_inform->diffForHumans() }}
                            <div style="font-size: 11px; color: #64748b; margin-top: 4px;">{{ $item->last_inform->format('M d, Y H:i:s') }}</div>
                        @else
                            <span style="color: #64748b; font-style: italic;">Never</span>
                        @endif
                    </td>
                    <td style="padding: 16px 24px; text-align: right;">
                        <div style="display: flex; gap: 8px; justify-content: flex-end;">
                            <a href="{{ route('acs-devices.show', $item) }}" class="btn" style="padding: 8px 14px; background: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2); border-radius: 8px; font-size: 13px; transition: all 0.2s;" title="Dashboard"><i class="fas fa-chart-line"></i> Dashboard</a>
                            
                            <a href="{{ route('acs-devices.edit', $item) }}" class="btn" style="padding: 8px 12px; background: rgba(148, 163, 184, 0.1); color: #cbd5e1; border: 1px solid rgba(148, 163, 184, 0.2); border-radius: 8px; transition: all 0.2s;" title="Edit"><i class="fas fa-pen"></i></a>
                            
                            <form action="{{ route('acs-devices.destroy', $item) }}" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this ACS device?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn" style="padding: 8px 12px; background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 8px; cursor: pointer; transition: all 0.2s;" title="Delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="padding: 60px 20px; text-align: center; color: #64748b;">
                        <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.02); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                            <i class="fas fa-satellite-dish" style="font-size: 32px; color: #475569;"></i>
                        </div>
                        <h4 style="color: #cbd5e1; font-size: 16px; font-weight: 500; margin-bottom: 8px;">No ACS Devices Found</h4>
                        <p style="font-size: 14px; max-width: 300px; margin: 0 auto;">There are currently no TR-069 devices provisioned in the system.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if($items->hasPages())
    <div style="padding: 16px 24px; border-top: 1px solid rgba(255, 255, 255, 0.05);">
        {{ $items->withQueryString()->links() }}
    </div>
    @endif
</div>
@endsection