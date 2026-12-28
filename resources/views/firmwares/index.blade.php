@extends('layouts.app')

@section('title', 'Firmware Manager')

@section('content')
<div class="header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">Firmware Manager</h1>
        <p style="color: var(--text-muted); margin: 5px 0 0 0; font-size: 14px;">Upload and manage firmware binaries for OTA TR-069 Upgrades</p>
    </div>
    <div>
        <a href="{{ route('firmwares.create') }}" class="btn btn-primary" style="background: linear-gradient(135deg, #38bdf8 0%, #2563eb 100%); padding: 10px 20px; text-decoration: none; display: inline-block; box-shadow: 0 4px 15px rgba(56, 189, 248, 0.4);">
            <i class="fas fa-upload"></i> Upload Firmware
        </a>
    </div>
</div>

@if(session('success'))
<div style="background: rgba(34, 197, 94, 0.1); border-left: 4px solid #22c55e; padding: 16px 20px; border-radius: 8px; color: #22c55e; margin-bottom: 24px; font-weight: 500; display: flex; align-items: center; gap: 12px;">
    <i class="fas fa-check-circle" style="font-size: 20px;"></i> {{ session('success') }}
</div>
@endif

<div class="glass-card" style="padding: 0; overflow: hidden; border-radius: 12px; background: var(--card-bg); border: 1px solid var(--border-color);">
    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="background: var(--card-bg); color: var(--text-muted); font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em;">
                <th style="padding: 16px 20px; font-weight: 600;">Vendor / Model</th>
                <th style="padding: 16px 20px; font-weight: 600;">Version</th>
                <th style="padding: 16px 20px; font-weight: 600;">File URL</th>
                <th style="padding: 16px 20px; font-weight: 600;">Upload Date</th>
                <th style="padding: 16px 20px; font-weight: 600; text-align: right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($firmwares as $fw)
            <tr style="border-bottom: 1px solid var(--border-color); transition: all 0.2s;" onmouseover="this.style.background='var(--card-bg-hover)'" onmouseout="this.style.background='transparent'">
                <td style="padding: 16px 20px;">
                    <div style="font-weight: 600; color: var(--text-primary);">{{ $fw->vendor }}</div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">{{ $fw->model }}</div>
                </td>
                <td style="padding: 16px 20px;">
                    <span style="background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); padding: 4px 8px; border-radius: 6px; font-size: 12px; font-weight: 600; font-family: monospace;">{{ $fw->version }}</span>
                </td>
                <td style="padding: 16px 20px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="text" readonly value="{{ $fw->url }}" style="background: var(--card-bg); border: 1px solid var(--border-color); color: var(--text-secondary); padding: 6px 10px; border-radius: 6px; font-size: 11px; width: 200px; font-family: monospace;">
                        <button onclick="navigator.clipboard.writeText('{{ $fw->url }}'); toast('Copied to clipboard!');" style="background: transparent; border: none; color: var(--text-muted); cursor: pointer;" title="Copy URL"><i class="fas fa-copy"></i></button>
                    </div>
                </td>
                <td style="padding: 16px 20px; color: var(--text-secondary); font-size: 13px;">
                    {{ $fw->created_at->format('M d, Y') }}
                </td>
                <td style="padding: 16px 20px; text-align: right;">
                    <form action="{{ route('firmwares.destroy', $fw->id) }}" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this firmware?');">
                        @csrf @method('DELETE')
                        <button type="submit" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: var(--accent-red); padding: 6px 12px; border-radius: 6px; cursor: pointer; transition: 0.2s;" onmouseover="this.style.background='rgba(239, 68, 68, 0.2)'" onmouseout="this.style.background='rgba(239, 68, 68, 0.1)'">
                            <i class="fas fa-trash-alt"></i> Delete
                        </button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="padding: 40px; text-align: center; color: #64748b;">
                    <i class="fas fa-box-open" style="font-size: 40px; margin-bottom: 12px; opacity: 0.5;"></i>
                    <p style="margin: 0; font-size: 14px;">No firmwares uploaded yet.</p>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
