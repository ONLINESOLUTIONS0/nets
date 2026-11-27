@extends('layouts.app')

@section('title', 'OLT Fleet Manager — NOC Pro')

@section('content')
<div class="header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
    <div>
        <h1 style="font-size: 1.8rem; font-weight: 700; color: #f8fafc; margin: 0; background: linear-gradient(135deg, #fff 0%, #38bdf8 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
            <i class="fas fa-sitemap" style="margin-right: 10px; color: var(--accent-blue);"></i> Optical Line Terminals (OLT Fleet)
        </h1>
        <p style="color: #94a3b8; margin: 4px 0 0 0; font-size: 0.9rem;">Real-time management, PON optics, and ONU provisioning for GPON/EPON Chassis Fleet</p>
    </div>
    <div style="display: flex; gap: 10px; align-items: center;">
        <a href="{{ route('olts.create') }}" class="btn btn-primary" style="background: linear-gradient(135deg, #38bdf8 0%, #2563eb 100%); padding: 10px 20px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; font-weight: 600; font-size: 0.9rem; box-shadow: 0 4px 15px rgba(56, 189, 248, 0.3);">
            <i class="fas fa-plus-circle"></i> Add New OLT
        </a>
    </div>
</div>

@if(session('success'))
<div style="background: rgba(34, 197, 94, 0.12); border-left: 4px solid #22c55e; padding: 14px 18px; border-radius: 8px; color: #4ade80; margin-bottom: 24px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 10px;">
    <i class="fas fa-check-circle" style="font-size: 1.1rem;"></i> {{ session('success') }}
</div>
@endif

@if(session('error'))
<div style="background: rgba(239, 68, 68, 0.12); border-left: 4px solid #ef4444; padding: 14px 18px; border-radius: 8px; color: #f87171; margin-bottom: 24px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 10px;">
    <i class="fas fa-exclamation-circle" style="font-size: 1.1rem;"></i> {{ session('error') }}
</div>
@endif

@if(session('warning'))
<div style="background: rgba(251, 191, 36, 0.12); border-left: 4px solid #fbbf24; padding: 14px 18px; border-radius: 8px; color: #fbbf24; margin-bottom: 24px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 10px;">
    <i class="fas fa-exclamation-triangle" style="font-size: 1.1rem;"></i> {{ session('warning') }}
</div>
@endif

<!-- Fleet NOC Summary Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div style="background: rgba(30, 41, 59, 0.6); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px; padding: 18px; text-align: center; backdrop-filter: blur(10px);">
        <div style="font-size: 0.78rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">Total OLT Fleet</div>
        <div style="font-size: 1.8rem; font-weight: 800; color: #38bdf8; margin-top: 4px;">{{ $items->total() }}</div>
    </div>
    <div style="background: rgba(30, 41, 59, 0.6); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px; padding: 18px; text-align: center; backdrop-filter: blur(10px);">
        <div style="font-size: 0.78rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">Online OLTs</div>
        <div style="font-size: 1.8rem; font-weight: 800; color: #4ade80; margin-top: 4px;">{{ $onlineOltsCount ?? 0 }}</div>
    </div>
    <div style="background: rgba(30, 41, 59, 0.6); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px; padding: 18px; text-align: center; backdrop-filter: blur(10px);">
        <div style="font-size: 0.78rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">Active Fleet ONUs</div>
        <div style="font-size: 1.8rem; font-weight: 800; color: #f1f5f9; margin-top: 4px;">{{ $totalFleetOnus ?? 0 }}</div>
    </div>
    <div style="background: rgba(30, 41, 59, 0.6); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px; padding: 18px; text-align: center; backdrop-filter: blur(10px);">
        <div style="font-size: 0.78rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">Pending Auth ONUs</div>
        <div style="font-size: 1.8rem; font-weight: 800; color: #fbbf24; margin-top: 4px;">{{ $totalPendingOnus ?? 0 }}</div>
    </div>
    <div style="background: rgba(30, 41, 59, 0.6); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px; padding: 18px; text-align: center; backdrop-filter: blur(10px);">
        <div style="font-size: 0.78rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">Total GPON Ports</div>
        <div style="font-size: 1.8rem; font-weight: 800; color: #c084fc; margin-top: 4px;">{{ $totalPonPorts ?? 0 }}</div>
    </div>
</div>

<div class="glass-card" style="padding: 0; overflow: hidden; border-radius: 12px; background: rgba(30, 41, 59, 0.7); border: 1px solid rgba(255, 255, 255, 0.05);">
    <div style="padding: 16px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); display: flex; justify-content: space-between; align-items: center; background: rgba(15, 23, 42, 0.4);">
        <h3 style="margin: 0; font-size: 0.95rem; font-weight: 600; color: #fff; display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-server" style="color: #38bdf8;"></i> Registered OLT Network Devices
        </h3>
        <span style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; font-weight: 600; padding: 4px 12px; border-radius: 20px; font-size: 0.78rem;">
            {{ $items->total() }} OLT Units
        </span>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.88rem;">
            <thead>
                <tr style="background: rgba(15, 23, 42, 0.6); color: #94a3b8; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.06em;">
                    <th style="padding: 14px 20px; font-weight: 600;">OLT Name & ID</th>
                    <th style="padding: 14px 20px; font-weight: 600;">IP & Port</th>
                    <th style="padding: 14px 20px; font-weight: 600;">Hardware / Vendor</th>
                    <th style="padding: 14px 20px; font-weight: 600;">Active ONUs</th>
                    <th style="padding: 14px 20px; font-weight: 600;">Latency / Status</th>
                    <th style="padding: 14px 20px; font-weight: 600; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                @php $isOnline = strtolower($item->status) === 'online'; @endphp
                <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.05); transition: all 0.2s;" onmouseover="this.style.background='rgba(255, 255, 255, 0.02)'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 16px 20px;">
                        <div style="font-weight: 600; color: #f1f5f9; font-size: 0.95rem;">{{ $item->name }}</div>
                        <div style="font-size: 0.78rem; color: #64748b; font-family: monospace; margin-top: 2px;">#OLT-{{ str_pad($item->id, 3, '0', STR_PAD_LEFT) }}</div>
                    </td>
                    <td style="padding: 16px 20px;">
                        <div style="color: #38bdf8; font-family: monospace; font-size: 0.9rem; font-weight: 600;">{{ $item->ip_address }}</div>
                        <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">SSH Port: {{ $item->port ?? 22 }}</div>
                    </td>
                    <td style="padding: 16px 20px;">
                        <div style="color: #cbd5e1; font-weight: 600; font-size: 0.9rem;">{{ $item->vendor }}</div>
                        <div style="font-size: 0.78rem; color: #94a3b8; margin-top: 2px;">{{ $item->hardware_model ?? 'Nokia 7362 ISAM' }}</div>
                    </td>
                    <td style="padding: 16px 20px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="background: rgba(34, 197, 94, 0.12); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.25); padding: 2px 8px; border-radius: 6px; font-weight: 600; font-size: 0.8rem; font-family: monospace;">
                                {{ $item->active_onus_count ?? 0 }} Active
                            </span>
                            @if(($item->pending_onus_count ?? 0) > 0)
                                <span style="background: rgba(251, 191, 36, 0.15); color: #fbbf24; border: 1px solid rgba(251, 191, 36, 0.25); padding: 2px 8px; border-radius: 6px; font-weight: 600; font-size: 0.78rem; font-family: monospace;">
                                    +{{ $item->pending_onus_count }} Pending
                                </span>
                            @endif
                        </div>
                    </td>
                    <td style="padding: 16px 20px;">
                        <div style="display: flex; flex-direction: column; gap: 4px;">
                            @if($isOnline)
                                <span style="background: rgba(34, 197, 94, 0.15); color: #4ade80; padding: 4px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; width: fit-content;">
                                    <span style="width: 6px; height: 6px; border-radius: 50%; background: #4ade80; box-shadow: 0 0 8px #4ade80;"></span> ONLINE
                                </span>
                                @if(isset($item->ping_latency))
                                    <span style="font-size: 0.75rem; color: #38bdf8; font-family: monospace;"><i class="fas fa-bolt" style="font-size: 0.7rem;"></i> {{ $item->ping_latency }} ms</span>
                                @endif
                            @else
                                <span style="background: rgba(239, 68, 68, 0.15); color: #f87171; padding: 4px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; width: fit-content;">
                                    <span style="width: 6px; height: 6px; border-radius: 50%; background: #f87171;"></span> OFFLINE
                                </span>
                            @endif
                        </div>
                    </td>
                    <td style="padding: 16px 20px; text-align: right;">
                        <div style="display: flex; gap: 8px; justify-content: flex-end; align-items: center; flex-wrap: nowrap;">
                            
                            <!-- Sync Button -->
                            <form action="{{ route('olts.sync', $item->id) }}" method="POST" style="display: inline;">
                                @csrf
                                <button type="submit" class="btn" style="padding: 6px 12px; background: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25); border-radius: 6px; cursor: pointer; transition: 0.2s; font-size: 0.8rem; font-weight: 500;" title="Sync OLT ONUs & Parameters">
                                    <i class="fas fa-sync-alt"></i> Sync
                                </button>
                            </form>
                            
                            <!-- Manage Button -->
                            <a href="{{ route('olts.show', $item->id) }}" class="btn" style="padding: 6px 14px; background: rgba(34, 197, 94, 0.12); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.25); border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; font-size: 0.8rem; font-weight: 600;">
                                <i class="fas fa-sliders-h"></i> Manage OLT
                            </a>

                            <!-- Edit Button -->
                            <a href="{{ route('olts.edit', $item->id) }}" class="btn" style="padding: 6px 10px; background: rgba(255, 255, 255, 0.05); color: #cbd5e1; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 6px; text-decoration: none; display: inline-block; transition: 0.2s; font-size: 0.8rem;" title="Edit Settings">
                                <i class="fas fa-edit"></i>
                            </a>
                            
                            <!-- Delete Button -->
                            <form action="{{ route('olts.destroy', $item->id) }}" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this OLT?');">
                                @csrf @method('DELETE')
                                <button type="submit" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171; padding: 6px 10px; border-radius: 6px; cursor: pointer; transition: 0.2s; font-size: 0.8rem;" title="Delete OLT">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>

                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="padding: 40px; text-align: center; color: #64748b;">
                        <i class="fas fa-sitemap" style="font-size: 40px; margin-bottom: 12px; opacity: 0.5;"></i>
                        <p style="margin: 0; font-size: 0.9rem;">No OLT line terminal devices registered yet.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection