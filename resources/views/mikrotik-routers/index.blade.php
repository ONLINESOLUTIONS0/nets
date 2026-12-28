@extends('layouts.app')
@section('content')
<div class="header">
    <div>
        <h1>MikrotikRouters</h1>
        <p style="color: var(--text-muted); margin-top: 5px;">Manage your mikrotik routers</p>
    </div>
    <a href="#" class="btn btn-primary"><i class="fas fa-plus"></i> Add New</a>
</div>

<div class="glass-card" style="padding: 0; overflow: hidden;">
    <div style="padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="margin: 0; font-size: 16px; font-weight: 600;">All MikrotikRouters</h3>
        <span class="badge" style="background: rgba(99, 102, 241, 0.1); color: var(--primary);">{{ $items->count() }} Records</span>
    </div>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Id</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Created At</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Updated At</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                <tr style="border-bottom: 1px solid var(--border);">
                    <td style="padding: 15px 20px; color: var(--text-muted);">#{{ str_pad($item->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td style="padding: 15px 20px; color: var(--text-secondary); font-size: 14px;">{{ Str::limit($item->created_at, 40) }}</td>
                    <td style="padding: 15px 20px; color: var(--text-secondary); font-size: 14px;">{{ Str::limit($item->updated_at, 40) }}</td>
                    <td style="padding: 15px 20px;">
                        <div style="display: flex; gap: 8px;">
                            <a href="#" class="btn" style="padding: 6px 12px; background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); border: 1px solid rgba(56, 189, 248, 0.2);"><i class="fas fa-edit"></i></a>
                            <a href="#" class="btn btn-danger" style="padding: 6px 12px;"><i class="fas fa-ban"></i></a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" style="padding: 40px; text-align: center; color: var(--text-muted);">
                        <i class="fas fa-folder-open" style="font-size: 32px; margin-bottom: 15px; opacity: 0.5;"></i>
                        <p>No records found.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection