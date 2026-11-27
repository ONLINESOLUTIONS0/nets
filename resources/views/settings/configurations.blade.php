@extends('layouts.app')
@section('title', 'Router Configurations Backup – NetMon Pro')

@section('content')
<div class="header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">
    <div>
        <h1 style="margin: 0; font-size: 24px; color: var(--text-primary);">
            <i class="fas fa-server" style="color: var(--accent-blue); margin-right: 8px;"></i>Router Configurations Backup
        </h1>
        <p style="margin: 4px 0 0; color: var(--text-secondary); font-size: 14px;">Backup, preview, and download MikroTik router `.rsc` configurations</p>
    </div>
</div>

@if(session('success'))
    <div style="background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.3); color: #10b981; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;">
        <i class="fas fa-check-circle" style="margin-right: 8px;"></i> {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div style="background: rgba(239, 68, 68, 0.12); border: 1px solid rgba(239, 68, 68, 0.3); color: #ef4444; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;">
        <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> {{ session('error') }}
    </div>
@endif

<div class="card" style="margin-bottom: 24px; padding: 24px;">
    <h3 style="margin-top: 0; margin-bottom: 16px; font-size: 18px; color: var(--text-primary);"><i class="fas fa-download" style="color: var(--accent-blue); margin-right: 6px;"></i> Take New Backup</h3>
    <form action="{{ route('settings.configurations.backup') }}" method="POST" style="display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap;" onsubmit="const b=document.getElementById('backupBtn'); b.disabled=true; b.innerHTML='<i class=\'fas fa-spinner fa-spin\'></i> Backing up...';">
        @csrf
        <div style="flex: 1; min-width: 240px;">
            <label style="display: block; margin-bottom: 8px; font-size: 14px; color: var(--text-secondary); font-weight: 600;">Select Router</label>
            <select name="mikrotik_router_id" required style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--bg-color); color: var(--text-primary); font-size: 0.95rem;">
                <option value="">-- Choose a Router --</option>
                @foreach($routers as $router)
                    <option value="{{ $router->id }}">{{ $router->name }} ({{ $router->ip_address }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <button type="submit" id="backupBtn" class="btn primary" style="padding: 10px 24px;">
                <i class="fas fa-save"></i> Take Backup
            </button>
        </div>
    </form>
</div>

<div class="card" style="padding: 0; overflow: hidden;">
    <div style="padding: 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="margin: 0; font-size: 16px; font-weight: 600; color: var(--text-primary);"><i class="fas fa-history" style="color: var(--accent-blue); margin-right: 6px;"></i> Backup History</h3>
        <span style="font-size: 12px; color: var(--text-secondary);">{{ $backups->count() }} backup(s)</span>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Date</th>
                    <th style="padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Router Name</th>
                    <th style="padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Router IP</th>
                    <th style="padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">File Size</th>
                    <th style="padding: 14px 20px; text-align: right; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($backups as $backup)
                @php
                    $fullPath = public_path($backup->file_path);
                    $exists = \Illuminate\Support\Facades\File::exists($fullPath);
                    $sizeKb = $exists ? number_format(\Illuminate\Support\Facades\File::size($fullPath) / 1024, 1) . ' KB' : 'Missing';
                @endphp
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 14px 20px; color: var(--text-primary);">
                        <div style="font-weight: 500;">{{ $backup->created_at->format('M d, Y') }}</div>
                        <div style="font-size: 12px; color: var(--text-secondary);">{{ $backup->created_at->format('h:i A') }}</div>
                    </td>
                    <td style="padding: 14px 20px; color: var(--text-primary); font-weight: 600;">
                        {{ $backup->router_name }}
                    </td>
                    <td style="padding: 14px 20px; color: var(--text-secondary); font-family: monospace;">
                        {{ $backup->router_ip }}
                    </td>
                    <td style="padding: 14px 20px;">
                        <span style="padding: 3px 9px; border-radius: 12px; font-size: 12px; font-weight: 600; background: {{ $exists ? 'rgba(16, 185, 129, 0.12)' : 'rgba(239, 68, 68, 0.12)' }}; color: {{ $exists ? '#10b981' : '#ef4444' }};">
                            {{ $sizeKb }}
                        </span>
                    </td>
                    <td style="padding: 14px 20px; text-align: right;">
                        <div style="display: flex; gap: 8px; justify-content: flex-end;">
                            @if($exists)
                            <button type="button" onclick="previewBackup('{{ route('settings.configurations.preview', $backup->id) }}')" class="btn secondary" style="padding: 6px 12px; font-size: 0.85rem;">
                                <i class="fas fa-eye"></i> Preview
                            </button>
                            <a href="{{ route('settings.configurations.download', $backup->id) }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background: rgba(16, 185, 129, 0.12); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 6px; text-decoration: none; font-size: 0.85rem; font-weight: 600;">
                                <i class="fas fa-download"></i> Download .rsc
                            </a>
                            @endif
                            <form action="{{ route('settings.configurations.destroy', $backup->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this backup file? This action cannot be undone.');" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn danger" style="padding: 6px 12px;" title="Delete Backup">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="padding: 40px; text-align: center; color: var(--text-secondary);">
                        <i class="fas fa-server" style="font-size: 32px; margin-bottom: 15px; opacity: 0.5; display: block;"></i>
                        <p style="margin: 0;">No configuration backups found.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Preview Modal -->
<div id="backupPreviewModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 9999; align-items: center; justify-content: center; padding: 20px;">
    <div class="card" style="width: 100%; max-width: 820px; max-height: 85vh; display: flex; flex-direction: column; padding: 0; overflow: hidden; margin: 0;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <strong id="previewModalTitle" style="color: var(--text-primary);">Configuration Preview</strong>
            <button type="button" onclick="document.getElementById('backupPreviewModal').style.display='none'" class="btn secondary" style="padding: 4px 10px;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <pre id="previewModalContent" style="margin: 0; padding: 18px; overflow: auto; flex: 1; background: var(--bg-color); color: var(--text-primary); font-family: monospace; font-size: 12.5px; line-height: 1.5; white-space: pre-wrap;"></pre>
    </div>
</div>

<script>
async function previewBackup(url) {
    const modal = document.getElementById('backupPreviewModal');
    const title = document.getElementById('previewModalTitle');
    const body = document.getElementById('previewModalContent');
    title.textContent = 'Loading...';
    body.textContent = '';
    modal.style.display = 'flex';
    try {
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.message || 'Failed to load backup');
        title.textContent = `${data.router_name} — ${data.filename}`;
        body.textContent = data.content;
    } catch (e) {
        title.textContent = 'Preview Error';
        body.textContent = e.message;
    }
}
</script>
@endsection
