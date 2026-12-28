@extends('layouts.app')
@section('title', 'Scheduled Reports')

@section('content')
<div class="content-header" style="margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary);">Automated Report Delivery</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Manage scheduled email dispatch of financial summaries</p>
    </div>
    <button class="btn btn-primary" style="padding: 10px 20px; background: var(--accent-blue); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;"><i class="fas fa-plus"></i> New Schedule</button>
</div>

<div class="glass-card" style="padding: 20px;">
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
            <thead>
                <tr style="text-align: left; color: var(--text-secondary); border-bottom: 1px solid var(--border-color); background: var(--surface-subtle);">
                    <th style="padding: 15px 10px;">Report Type</th>
                    <th style="padding: 15px 10px;">Delivery Frequency</th>
                    <th style="padding: 15px 10px;">Recipients</th>
                    <th style="padding: 15px 10px; text-align: center;">Status</th>
                    <th style="padding: 15px 10px; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reports as $report)
                <tr style="border-bottom: 1px solid var(--border-color); transition: background 0.3s;" onmouseover="this.style.background='var(--card-bg-hover)'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 15px 10px; color: var(--text-primary); font-weight: 600;">
                        <i class="fas fa-file-pdf" style="color: var(--accent-red); margin-right: 8px;"></i> {{ $report->name }}
                    </td>
                    <td style="padding: 15px 10px; color: var(--text-primary);">
                        <div style="display: inline-block; background: var(--surface-subtle); padding: 4px 10px; border-radius: 6px; border: 1px solid var(--border-color);">
                            <i class="fas fa-clock fa-sm" style="color: var(--accent-blue); margin-right: 5px;"></i> {{ $report->frequency }}
                        </div>
                    </td>
                    <td style="padding: 15px 10px; color: var(--text-muted); font-family: monospace;">{{ $report->recipients }}</td>
                    <td style="padding: 15px 10px; text-align: center;">
                        <span style="background: rgba(34,197,94,0.1); color: var(--accent-green); padding: 4px 12px; border-radius: 20px; font-weight: 600; font-size: 0.8rem;">
                            {{ $report->status }}
                        </span>
                    </td>
                    <td style="padding: 15px 10px; text-align: center;">
                        <button style="background: none; border: none; color: var(--text-secondary); cursor: pointer; margin: 0 5px;" title="Edit"><i class="fas fa-edit"></i></button>
                        <button style="background: none; border: none; color: var(--text-secondary); cursor: pointer; margin: 0 5px;" title="Send Now"><i class="fas fa-paper-plane"></i></button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
