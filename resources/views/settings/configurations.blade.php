@extends('layouts.app')

@section('content')
<div class="header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h1 style="margin: 0; font-size: 24px; color: var(--text-primary);">Router Configurations Backup</h1>
        <p style="margin: 4px 0 0; color: var(--text-secondary); font-size: 14px;">Backup and restore your MikroTik router configurations</p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success" style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #10b981; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;">
        <i class="fas fa-check-circle" style="margin-right: 8px;"></i> {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #ef4444; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;">
        <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> {{ session('error') }}
    </div>
@endif

<div class="glass-card" style="margin-bottom: 24px; padding: 24px;">
    <h3 style="margin-top: 0; margin-bottom: 16px; font-size: 18px; color: var(--text-primary);"><i class="fas fa-download"></i> Take New Backup</h3>
    <form action="{{ route('settings.configurations.backup') }}" method="POST" style="display: flex; gap: 16px; align-items: flex-end;" onsubmit="document.getElementById('backupBtn').disabled=true; document.getElementById('backupBtn').innerHTML='<i class=\'fas fa-spinner fa-spin\'></i> Backing up...';">
        @csrf
        <div style="flex: 1;">
            <label style="display: block; margin-bottom: 8px; font-size: 14px; color: var(--text-secondary);">Select Router</label>
            <select name="mikrotik_router_id" class="form-control" style="width: 100%;" required>
                <option value="">-- Choose a Router --</option>
                @foreach($routers as $router)
                    <option value="{{ $router->id }}">{{ $router->name }} ({{ $router->ip_address }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <button type="submit" id="backupBtn" class="btn btn-primary" style="padding: 10px 24px;">
                <i class="fas fa-save"></i> Take Backup
            </button>
        </div>
    </form>
</div>

<div class="glass-card" style="padding: 0; overflow: hidden;">
    <div style="padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="margin: 0; font-size: 16px; font-weight: 600;"><i class="fas fa-history"></i> Backup History</h3>
    </div>
    
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Date</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Router Name</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Router IP</th>
                    <th style="padding: 15px 20px; text-align: right; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($backups as $backup)
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding: 15px 20px; color: var(--text-primary);">
                        <div style="font-weight: 500;">{{ $backup->created_at->format('M d, Y') }}</div>
                        <div style="font-size: 12px; color: var(--text-muted);">{{ $backup->created_at->format('h:i A') }}</div>
                    </td>
                    <td style="padding: 15px 20px; color: var(--text-primary); font-weight: 500;">
                        {{ $backup->router_name }}
                    </td>
                    <td style="padding: 15px 20px; color: var(--text-secondary);">
                        {{ $backup->router_ip }}
                    </td>
                    <td style="padding: 15px 20px; text-align: right;">
                        <div style="display: flex; gap: 8px; justify-content: flex-end;">
                            <a href="{{ route('settings.configurations.download', $backup->id) }}" class="btn" style="padding: 6px 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 6px; text-decoration: none;" title="Download Backup">
                                <i class="fas fa-download"></i> Download .rsc
                            </a>
                            <form action="{{ route('settings.configurations.destroy', $backup->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this backup file? This action cannot be undone.');" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn" style="padding: 6px 12px; background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 6px; text-decoration: none; cursor: pointer;" title="Delete Backup">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" style="padding: 40px; text-align: center; color: var(--text-muted);">
                        <i class="fas fa-server" style="font-size: 32px; margin-bottom: 15px; opacity: 0.5;"></i>
                        <p>No configuration backups found.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
