@extends('layouts.app')
@section('title', 'Tickets')
@section('content')
<div class="header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
    <div>
        <h1 style="margin:0; font-size:1.8rem; color:#fff;">Helpdesk Tickets</h1>
        <p style="color:var(--text-muted); margin-top:5px;">Manage subscriber support requests</p>
    </div>
    <button onclick="document.getElementById('addTicketModal').style.display='flex'" class="btn btn-primary" style="background:var(--accent-blue); color:#fff; border:none; padding:10px 20px; border-radius:8px; cursor:pointer;"><i class="fas fa-plus"></i> New Ticket</button>
</div>

@if(session('success'))
<div style="background:rgba(34,197,94,0.1); border-left:4px solid #22c55e; color:#22c55e; padding:12px 16px; margin-bottom:20px; border-radius:4px;">
    {{ session('success') }}
</div>
@endif

<div class="glass-card" style="padding: 0; overflow: hidden;">
    <div style="padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="margin: 0; font-size: 16px; font-weight: 600;">All Tickets</h3>
        <span class="badge" style="background: rgba(99, 102, 241, 0.1); color: var(--primary);">{{ $items->count() }} Records</span>
    </div>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Ticket #</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Subscriber</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Subject</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Status</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Priority</th>
                    <th style="padding: 15px 20px; text-align: left; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Date</th>
                    <th style="padding: 15px 20px; text-align: right; border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 12px; font-weight: 600; text-transform: uppercase;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                <tr style="border-bottom: 1px solid var(--border); transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.02)'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 15px 20px; color: var(--text-muted);">#{{ str_pad($item->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td style="padding: 15px 20px; color: #fff; font-weight:600;">
                        @if($item->subscriber)
                            <a href="{{ route('subscribers.view', $item->subscriber_id) }}" style="color:#fff; text-decoration:none;">{{ $item->subscriber->full_name }}</a>
                        @else
                            <span style="color:var(--text-muted)">Unknown</span>
                        @endif
                    </td>
                    <td style="padding: 15px 20px; color: #cbd5e1; font-size: 14px;">{{ Str::limit($item->subject, 40) }}</td>
                    <td style="padding: 15px 20px;">
                        @if($item->status == 'Open')
                            <span style="background:rgba(56,189,248,0.2); color:#38bdf8; padding:4px 10px; border-radius:12px; font-size:0.75rem;">{{ $item->status }}</span>
                        @elseif($item->status == 'Pending')
                            <span style="background:rgba(245,158,11,0.2); color:#f59e0b; padding:4px 10px; border-radius:12px; font-size:0.75rem;">{{ $item->status }}</span>
                        @elseif($item->status == 'Resolved')
                            <span style="background:rgba(34,197,94,0.2); color:#22c55e; padding:4px 10px; border-radius:12px; font-size:0.75rem;">{{ $item->status }}</span>
                        @else
                            <span style="background:rgba(255,255,255,0.1); color:#fff; padding:4px 10px; border-radius:12px; font-size:0.75rem;">{{ $item->status }}</span>
                        @endif
                    </td>
                    <td style="padding: 15px 20px;">
                        @if($item->priority == 'High')
                            <span style="background:rgba(239,68,68,0.2); color:#ef4444; padding:4px 10px; border-radius:12px; font-size:0.75rem;">{{ $item->priority }}</span>
                        @elseif($item->priority == 'Medium')
                            <span style="background:rgba(245,158,11,0.2); color:#f59e0b; padding:4px 10px; border-radius:12px; font-size:0.75rem;">{{ $item->priority }}</span>
                        @else
                            <span style="background:rgba(56,189,248,0.2); color:#38bdf8; padding:4px 10px; border-radius:12px; font-size:0.75rem;">{{ $item->priority }}</span>
                        @endif
                    </td>
                    <td style="padding: 15px 20px; color: #cbd5e1; font-size: 14px;">{{ $item->created_at->format('M d, Y h:i A') }}</td>
                    <td style="padding: 15px 20px; text-align:right;">
                        <a href="{{ route('tickets.show', $item->id) }}" class="btn" style="padding: 6px 12px; background: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2); text-decoration:none;">View Thread <i class="fas fa-arrow-right"></i></a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="padding: 40px; text-align: center; color: var(--text-muted);">
                        <i class="fas fa-ticket-alt" style="font-size: 32px; margin-bottom: 15px; opacity: 0.5;"></i>
                        <p>No tickets found. Add one to get started.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:20px; border-top:1px solid rgba(255,255,255,0.05);">
        {{ $items->links() }}
    </div>
</div>

<!-- Add Ticket Modal -->
<div id="addTicketModal" style="display:none; position:fixed; z-index:10000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; backdrop-filter:blur(3px);">
  <div style="background:#1e293b; border:1px solid rgba(255,255,255,0.1); border-radius:12px; padding:24px; width:500px; max-width:90%; box-shadow:0 10px 40px rgba(0,0,0,0.3);">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h3 style="margin:0; color:#fff; font-size:1.4rem;"><i class="fas fa-ticket-alt" style="color:var(--accent-blue); margin-right:8px;"></i>Create New Ticket</h3>
        <button onclick="document.getElementById('addTicketModal').style.display='none'" style="background:none; border:none; color:var(--text-secondary); cursor:pointer; font-size:1.2rem;"><i class="fas fa-times"></i></button>
    </div>
    
    <form action="{{ route('tickets.store') }}" method="POST">
        @csrf
        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Subscriber</label>
            <select name="subscriber_id" id="subscriberSelect" required style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; font-size:.9rem; outline:none;">
                <option value="">Select Subscriber...</option>
                @foreach($subscribers as $s)
                    <option value="{{ $s->id }}">{{ $s->full_name }} ({{ $s->pppoe_username ?? 'No PPPoE' }})</option>
                @endforeach
            </select>
        </div>
        
        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Subject</label>
            <input type="text" name="subject" required style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; font-size:.9rem; outline:none;" placeholder="Brief issue description">
        </div>
        
        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Priority</label>
            <select name="priority" required style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; font-size:.9rem; outline:none;">
                <option value="Low">Low</option>
                <option value="Medium" selected>Medium</option>
                <option value="High">High</option>
            </select>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Description</label>
            <textarea name="description" required rows="4" style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; font-size:.9rem; outline:none; resize:vertical;" placeholder="Detailed issue description..."></textarea>
        </div>
        
        <div style="display:flex; justify-content:flex-end; gap:12px;">
            <button type="button" onclick="document.getElementById('addTicketModal').style.display='none'" style="padding:10px 16px; border-radius:8px; border:1px solid rgba(255,255,255,0.1); background:transparent; color:var(--text-secondary); cursor:pointer; font-weight:600; transition:0.2s;">Cancel</button>
            <button type="submit" style="padding:10px 16px; border-radius:8px; border:none; background:var(--accent-blue); color:#fff; cursor:pointer; font-weight:600; box-shadow:0 4px 12px rgba(56,189,248,0.3); transition:0.2s;">Create Ticket</button>
        </div>
    </form>
  </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
<style>
.ts-control {
    background: rgba(15,23,42,0.8) !important;
    border: 1px solid rgba(255,255,255,0.15) !important;
    color: #fff !important;
    border-radius: 8px !important;
    padding: 10px 12px !important;
}
.ts-dropdown {
    background: #1e293b !important;
    border: 1px solid rgba(255,255,255,0.15) !important;
    color: #fff !important;
    border-radius: 8px !important;
}
.ts-dropdown .option {
    color: #cbd5e1 !important;
}
.ts-dropdown .option:hover, .ts-dropdown .active {
    background: rgba(56,189,248,0.2) !important;
    color: #38bdf8 !important;
}
.ts-control input {
    color: #fff !important;
}
.ts-control .item {
    color: #fff !important;
}
</style>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        new TomSelect('#subscriberSelect',{
            create: false,
            sortField: {
                field: "text",
                direction: "asc"
            }
        });
    });
</script>
@endsection