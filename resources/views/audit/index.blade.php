@extends('layouts.app')
@section('title', $title)

@section('content')
<div class="content-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
    <div>
        <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary);"><i class="fas fa-clipboard-check" style="color: var(--accent-blue); margin-right: 8px;"></i> {{ $title }}</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Traceability and accountability records for {{ $module }}</p>
    </div>
    <div>
        <a href="{{ url()->current() . '?' . http_build_query(array_merge(request()->all(), ['export' => 'csv'])) }}" class="btn" style="padding: 10px 18px; background: rgba(16, 185, 129, 0.14); color: var(--accent-green); border: 1px solid rgba(16, 185, 129, 0.35); border-radius: 8px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;">
            <i class="fas fa-file-csv"></i> Export CSV
        </a>
    </div>
</div>

<div class="glass-card" style="padding: 20px; margin-bottom: 25px;">
    <form method="GET" action="{{ url()->current() }}" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search action, user, etc..." class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px; min-width: 200px;">
        </div>
        @if($module === 'All Modules')
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">Module</label>
            <select name="module" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px; min-width: 140px;">
                <option value="All" {{ request('module') === 'All' ? 'selected' : '' }}>All Modules</option>
                <option value="Billing" {{ request('module') === 'Billing' ? 'selected' : '' }}>Billing</option>
                <option value="Customer" {{ request('module') === 'Customer' ? 'selected' : '' }}>Customer</option>
                <option value="Network" {{ request('module') === 'Network' ? 'selected' : '' }}>Network</option>
                <option value="Financial" {{ request('module') === 'Financial' ? 'selected' : '' }}>Financial</option>
                <option value="Roles" {{ request('module') === 'Roles' ? 'selected' : '' }}>Roles</option>
                <option value="System" {{ request('module') === 'System' ? 'selected' : '' }}>System</option>
            </select>
        </div>
        @endif
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">Start Date</label>
            <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
        </div>
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">End Date</label>
            <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
        </div>
        <div style="margin-left: auto;">
            <button type="submit" class="btn btn-primary" style="padding: 9px 20px; background: var(--accent-blue); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;"><i class="fas fa-filter"></i> Apply Filters</button>
        </div>
    </form>
</div>

<div class="glass-card" style="padding: 20px;">
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
            <thead>
                <tr style="text-align: left; color: var(--text-secondary); border-bottom: 1px solid var(--border-color); background: var(--surface-subtle);">
                    <th style="padding: 12px 10px;">Date & Time</th>
                    <th style="padding: 12px 10px;">User</th>
                    @if($module === 'All Modules')
                    <th style="padding: 12px 10px;">Module</th>
                    @endif
                    <th style="padding: 12px 10px;">Action</th>
                    <th style="padding: 12px 10px;">Description</th>
                    <th style="padding: 12px 10px;">IP Address</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr style="border-bottom: 1px solid var(--border-color); transition: background 0.3s;" onmouseover="this.style.background='var(--card-bg-hover)'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 12px 10px; color: var(--text-primary); white-space: nowrap;">{{ $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : 'N/A' }}</td>
                    <td style="padding: 12px 10px; color: var(--accent-blue); font-weight: 600;">{{ $log->user->username ?? 'System' }}</td>
                    @if($module === 'All Modules')
                    <td style="padding: 12px 10px; color: var(--text-primary);">
                        <span style="background: var(--surface-subtle); padding: 3px 8px; border-radius: 4px; font-size: 0.75rem;">{{ $log->module }}</span>
                    </td>
                    @endif
                    <td style="padding: 12px 10px; color: var(--text-primary);">
                        @php
                            $color = 'var(--text-primary)';
                            if(str_contains(strtolower($log->action), 'create')) $color = 'var(--accent-green)';
                            if(str_contains(strtolower($log->action), 'delete')) $color = 'var(--accent-red)';
                            if(str_contains(strtolower($log->action), 'update')) $color = '#f59e0b';
                        @endphp
                        <span style="color: {{ $color }}; font-weight: 600;">{{ $log->action }}</span>
                    </td>
                    <td style="padding: 12px 10px; color: var(--text-muted); max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $log->description }}">
                        {{ $log->description }}
                    </td>
                    <td style="padding: 12px 10px; color: var(--text-secondary); font-family: monospace;">{{ $log->ip_address ?? 'N/A' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ $module === 'All Modules' ? 6 : 5 }}" style="text-align: center; padding: 30px; color: var(--text-secondary);">No audit logs found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <div style="margin-top: 20px;">
        {{ $logs->links() }}
    </div>
</div>
@endsection
