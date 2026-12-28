@extends('layouts.app')
@section('title', 'Helpdesk Tickets – NetMon Pro')

@section('content')
<div class="header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
    <div>
        <h1 style="margin:0; font-size:1.25rem; color:var(--text-primary);"><i class="fas fa-ticket-alt" style="color:var(--accent-blue); margin-right:6px;"></i>Helpdesk Tickets</h1>
        <p style="color:var(--text-secondary); margin:2px 0 0; font-size:0.78rem;">Manage, filter, and resolve subscriber support requests</p>
    </div>
    <button type="button" onclick="document.getElementById('addTicketModal').style.display='flex'" class="btn primary" style="padding:6px 12px; font-size:0.8rem;">
        <i class="fas fa-plus"></i> New Ticket
    </button>
</div>

@if(session('success'))
<div style="background:rgba(34,197,94,0.12); border-left:4px solid #22c55e; color:#22c55e; padding:8px 12px; margin-bottom:10px; border-radius:6px; font-size:0.84rem;">
    <i class="fas fa-check-circle" style="margin-right:6px;"></i> {{ session('success') }}
</div>
@endif

@if(isset($errors) && $errors->any())
<div style="background:rgba(239,68,68,0.12); border-left:4px solid #ef4444; color:#ef4444; padding:8px 12px; margin-bottom:10px; border-radius:6px; font-size:0.84rem;">
    <ul style="margin:0; padding-left:18px;">
        @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>
@endif

<!-- KPI Summary Strip -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(110px, 1fr)); gap:8px; margin-bottom:10px;">
    <a href="{{ route('tickets.index') }}" class="card" style="padding:8px 10px; margin:0; text-decoration:none; border-left:3px solid var(--accent-blue);">
        <div style="font-size:0.65rem; color:var(--text-secondary); text-transform:uppercase; font-weight:700;">Total</div>
        <div style="font-size:1.15rem; font-weight:800; color:var(--text-primary); margin-top:2px;">{{ $counts['all'] }}</div>
    </a>
    <a href="{{ route('tickets.index', ['status' => 'Open']) }}" class="card" style="padding:8px 10px; margin:0; text-decoration:none; border-left:3px solid #38bdf8;">
        <div style="font-size:0.65rem; color:var(--text-secondary); text-transform:uppercase; font-weight:700;">Open</div>
        <div style="font-size:1.15rem; font-weight:800; color:var(--accent-blue); margin-top:2px;">{{ $counts['open'] }}</div>
    </a>
    <a href="{{ route('tickets.index', ['status' => 'Pending']) }}" class="card" style="padding:8px 10px; margin:0; text-decoration:none; border-left:3px solid #f59e0b;">
        <div style="font-size:0.65rem; color:var(--text-secondary); text-transform:uppercase; font-weight:700;">Pending</div>
        <div style="font-size:1.15rem; font-weight:800; color:#f59e0b; margin-top:2px;">{{ $counts['pending'] }}</div>
    </a>
    <a href="{{ route('tickets.index', ['status' => 'Resolved']) }}" class="card" style="padding:8px 10px; margin:0; text-decoration:none; border-left:3px solid #22c55e;">
        <div style="font-size:0.65rem; color:var(--text-secondary); text-transform:uppercase; font-weight:700;">Resolved</div>
        <div style="font-size:1.15rem; font-weight:800; color:#22c55e; margin-top:2px;">{{ $counts['resolved'] }}</div>
    </a>
    <a href="{{ route('tickets.index', ['priority' => 'High']) }}" class="card" style="padding:8px 10px; margin:0; text-decoration:none; border-left:3px solid #ef4444;">
        <div style="font-size:0.65rem; color:var(--text-secondary); text-transform:uppercase; font-weight:700;">High Priority</div>
        <div style="font-size:1.15rem; font-weight:800; color:#ef4444; margin-top:2px;">{{ $counts['high'] }}</div>
    </a>
</div>

<!-- Search & Filter Bar -->
<div class="card" style="padding:10px 12px; margin-bottom:10px;">
    <form action="{{ route('tickets.index') }}" method="GET" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search ticket #, subject, subscriber, phone, PPPoE..." style="flex:1; min-width:220px; padding:9px 12px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary); font-size:0.9rem;">
        <select name="status" style="padding:9px 12px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary); font-size:0.9rem;">
            <option value="">All Statuses</option>
            @foreach(['Open', 'Pending', 'Resolved', 'Closed'] as $st)
                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        <select name="priority" style="padding:9px 12px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary); font-size:0.9rem;">
            <option value="">All Priorities</option>
            @foreach(['High', 'Medium', 'Low'] as $pr)
                <option value="{{ $pr }}" {{ request('priority') === $pr ? 'selected' : '' }}>{{ $pr }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn primary" style="padding:9px 18px;"><i class="fas fa-filter"></i> Filter</button>
        @if(request()->hasAny(['q', 'status', 'priority']))
            <a href="{{ route('tickets.index') }}" class="btn secondary" style="padding:9px 14px; text-decoration:none;">Reset</a>
        @endif
    </form>
</div>

<div class="card" style="padding: 0; overflow: hidden;">
    <div style="padding: 18px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="margin: 0; font-size: 16px; font-weight: 600; color: var(--text-primary);">All Tickets</h3>
        <span style="padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; background: rgba(59, 130, 246, 0.12); color: var(--accent-blue);">{{ $items->total() }} Records</span>
    </div>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Ticket #</th>
                    <th style="padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Subscriber</th>
                    <th style="padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Subject</th>
                    <th style="padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Engineer / Area</th>
                    <th style="padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Status</th>
                    <th style="padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Priority</th>
                    <th style="padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Date</th>
                    <th style="padding: 14px 20px; text-align: right; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                <tr style="border-bottom: 1px solid var(--border-color); transition:0.2s;">
                    <td style="padding: 14px 20px; color: var(--text-secondary); font-family: monospace;">#{{ str_pad($item->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td style="padding: 14px 20px; color: var(--text-primary); font-weight:600;">
                        @if($item->subscriber)
                            <a href="{{ route('subscribers.view', $item->subscriber_id) }}" style="color:var(--text-primary); text-decoration:none;">{{ $item->subscriber->full_name ?: $item->subscriber->username }}</a>
                        @else
                            <span style="color:var(--text-secondary)">Unknown</span>
                        @endif
                    </td>
                    <td style="padding: 14px 20px; color: var(--text-primary); font-size: 14px;">
                        {{ Str::limit($item->subject, 45) }}
                        @if(!empty($item->category) && $item->category !== 'complaint')
                            <span style="margin-left:6px; background:rgba(168,85,247,0.16); color:var(--accent-purple); padding:2px 7px; border-radius:999px; font-size:0.7rem; font-weight:600; text-transform:uppercase;">{{ $item->category }}</span>
                        @endif
                    </td>
                    <td style="padding: 14px 20px; font-size: 13px;">
                        <div style="color:var(--text-primary); font-weight:600;">{{ $item->assignee ? ($item->assignee->full_name ?: $item->assignee->username) : 'Unassigned' }}</div>
                        @if($item->zone)
                            <div style="color:var(--accent-blue); font-size:0.75rem;">{{ $item->zone->name }}</div>
                        @endif
                    </td>
                    <td style="padding: 14px 20px;">
                        @if($item->status == 'Open')
                            <span style="background:rgba(56,189,248,0.18); color:var(--accent-blue); padding:4px 10px; border-radius:12px; font-size:0.75rem; font-weight:600;">{{ $item->status }}</span>
                        @elseif($item->status == 'Pending')
                            <span style="background:rgba(245,158,11,0.18); color:#f59e0b; padding:4px 10px; border-radius:12px; font-size:0.75rem; font-weight:600;">{{ $item->status }}</span>
                        @elseif($item->status == 'Resolved')
                            <span style="background:rgba(34,197,94,0.18); color:#22c55e; padding:4px 10px; border-radius:12px; font-size:0.75rem; font-weight:600;">{{ $item->status }}</span>
                        @else
                            <span style="background:rgba(128,128,128,0.18); color:var(--text-secondary); padding:4px 10px; border-radius:12px; font-size:0.75rem; font-weight:600;">{{ $item->status }}</span>
                        @endif
                    </td>
                    <td style="padding: 14px 20px;">
                        @if($item->priority == 'High')
                            <span style="background:rgba(239,68,68,0.18); color:#ef4444; padding:4px 10px; border-radius:12px; font-size:0.75rem; font-weight:600;">{{ $item->priority }}</span>
                        @elseif($item->priority == 'Medium')
                            <span style="background:rgba(245,158,11,0.18); color:#f59e0b; padding:4px 10px; border-radius:12px; font-size:0.75rem; font-weight:600;">{{ $item->priority }}</span>
                        @else
                            <span style="background:rgba(56,189,248,0.18); color:var(--accent-blue); padding:4px 10px; border-radius:12px; font-size:0.75rem; font-weight:600;">{{ $item->priority }}</span>
                        @endif
                    </td>
                    <td style="padding: 14px 20px; color: var(--text-secondary); font-size: 13px;">{{ $item->created_at->format('M d, Y h:i A') }}</td>
                    <td style="padding: 14px 20px; text-align:right;">
                        <div style="display:inline-flex; gap:8px; align-items:center;">
                            <a href="{{ route('tickets.show', $item->id) }}" style="padding: 6px 12px; background: rgba(56, 189, 248, 0.12); color: var(--accent-blue); border: 1px solid rgba(56, 189, 248, 0.3); border-radius:6px; text-decoration:none; font-size:0.85rem; font-weight:600;">
                                View Thread <i class="fas fa-arrow-right"></i>
                            </a>
                            <form action="{{ route('tickets.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Delete ticket #{{ $item->id }}?');" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn danger" style="padding: 6px 10px;" title="Delete Ticket"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="padding: 40px; text-align: center; color: var(--text-secondary);">
                        <i class="fas fa-ticket-alt" style="font-size: 32px; margin-bottom: 15px; opacity: 0.5; display:block;"></i>
                        <p style="margin:0;">No tickets found. Add one or adjust your filters.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:16px 20px; border-top:1px solid var(--border-color);">
        {{ $items->links() }}
    </div>
</div>

<!-- Add Ticket Modal -->
<div id="addTicketModal" style="display:none; position:fixed; z-index:10000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center;">
  <div class="card" style="width:500px; max-width:92%; margin:0; padding:24px; box-shadow:0 10px 40px rgba(0,0,0,0.3);">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h3 style="margin:0; color:var(--text-primary); font-size:1.35rem;"><i class="fas fa-ticket-alt" style="color:var(--accent-blue); margin-right:8px;"></i>Create New Ticket</h3>
        <button type="button" onclick="document.getElementById('addTicketModal').style.display='none'" style="background:none; border:none; color:var(--text-secondary); cursor:pointer; font-size:1.2rem;"><i class="fas fa-times"></i></button>
    </div>

    <form action="{{ route('tickets.store') }}" method="POST">
        @csrf
        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px; font-weight:600;">Subscriber</label>
            <select name="subscriber_id" id="subscriberSelect" required style="width:100%; padding:10px 12px; border-radius:8px; background:var(--bg-color); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;">
                <option value="">Select Subscriber...</option>
                @foreach($subscribers as $s)
                    <option value="{{ $s->id }}">{{ $s->full_name ?: $s->username }} ({{ $s->pppoe_username ?? $s->phone ?? 'N/A' }})</option>
                @endforeach
            </select>
        </div>

        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px; font-weight:600;">Subject</label>
            <input type="text" name="subject" required style="width:100%; padding:10px 12px; border-radius:8px; background:var(--bg-color); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;" placeholder="Brief issue description">
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:16px;">
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px; font-weight:600;">Category</label>
                <select name="category" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--bg-color); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;">
                    <option value="complaint" selected>Complaint / Slow Speed</option>
                    <option value="los">LOS / Fiber Cut</option>
                    <option value="installation">New Installation</option>
                    <option value="shifting">Shifting</option>
                    <option value="disconnection">Disconnection</option>
                </select>
            </div>
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px; font-weight:600;">Priority</label>
                <select name="priority" required style="width:100%; padding:10px 12px; border-radius:8px; background:var(--bg-color); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;">
                    <option value="Low">Low</option>
                    <option value="Medium" selected>Medium</option>
                    <option value="High">High</option>
                </select>
            </div>
        </div>

        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px; font-weight:600;">Assign Field Engineer</label>
            <select name="assigned_to" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--bg-color); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;">
                <option value="">-- Auto / Unassigned --</option>
                @foreach(($engineers ?? []) as $eng)
                    <option value="{{ $eng->id }}">{{ $eng->full_name ?: $eng->username }} ({{ $eng->role }})</option>
                @endforeach
            </select>
        </div>

        <div style="margin-bottom:20px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px; font-weight:600;">Description</label>
            <textarea name="description" required rows="4" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--bg-color); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none; resize:vertical;" placeholder="Detailed issue description..."></textarea>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:12px;">
            <button type="button" onclick="document.getElementById('addTicketModal').style.display='none'" class="btn secondary">Cancel</button>
            <button type="submit" class="btn primary">Create Ticket</button>
        </div>
    </form>
  </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
<style>
.ts-control {
    background: var(--bg-color) !important;
    border: 1px solid var(--border-color) !important;
    color: var(--text-primary) !important;
    border-radius: 8px !important;
    padding: 10px 12px !important;
}
.ts-dropdown {
    background: var(--card-bg) !important;
    border: 1px solid var(--border-color) !important;
    color: var(--text-primary) !important;
    border-radius: 8px !important;
}
.ts-dropdown .option {
    color: var(--text-primary) !important;
}
.ts-dropdown .option:hover, .ts-dropdown .active {
    background: rgba(56,189,248,0.18) !important;
    color: var(--accent-blue) !important;
}
.ts-control input, .ts-control .item {
    color: var(--text-primary) !important;
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    new TomSelect('#subscriberSelect', {
        create: false,
        sortField: { field: "text", direction: "asc" }
    });
});
</script>
@endsection
