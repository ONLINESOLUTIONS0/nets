@extends('layouts.app')
@section('title', 'View Ticket - ' . $ticket->subject)

@section('content')
<div class="header" style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px;">
    <div>
        <a href="{{ route('tickets.index') }}" style="color:var(--text-muted); text-decoration:none; font-size:0.9rem;"><i class="fas fa-arrow-left"></i> Back to Tickets</a>
        <h1 style="margin:8px 0 0; font-size:1.8rem; color:#fff;">{{ $ticket->subject }}</h1>
        <p style="color:var(--text-muted); margin-top:5px;">Ticket #{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }} • Created {{ $ticket->created_at->diffForHumans() }}</p>
    </div>
    
    <div style="display:flex; gap:12px;">
        <form action="{{ route('tickets.update', $ticket->id) }}" method="POST" style="display:inline;">
            @csrf
            @method('PUT')
            <input type="hidden" name="status" value="{{ $ticket->status == 'Closed' ? 'Open' : 'Closed' }}">
            @if($ticket->status == 'Closed')
                <button type="submit" class="btn" style="background:rgba(34,197,94,0.1); color:#22c55e; border:1px solid rgba(34,197,94,0.2); padding:8px 16px; border-radius:8px; cursor:pointer;"><i class="fas fa-lock-open"></i> Reopen Ticket</button>
            @else
                <button type="submit" class="btn" style="background:rgba(239,68,68,0.1); color:#ef4444; border:1px solid rgba(239,68,68,0.2); padding:8px 16px; border-radius:8px; cursor:pointer;"><i class="fas fa-lock"></i> Close Ticket</button>
            @endif
        </form>
    </div>
</div>

@if(session('success'))
<div style="background:rgba(34,197,94,0.1); border-left:4px solid #22c55e; color:#22c55e; padding:12px 16px; margin-bottom:20px; border-radius:4px;">
    {{ session('success') }}
</div>
@endif

<div style="display:grid; grid-template-columns: 2fr 1fr; gap:24px;">
    
    <!-- LEFT SIDE: Conversation Thread -->
    <div style="display:flex; flex-direction:column; gap:20px;">
        
        <!-- Original Issue -->
        <div class="glass-card" style="padding:20px; border-left:4px solid var(--accent-blue);">
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom:12px; margin-bottom:12px;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div style="width:40px; height:40px; border-radius:50%; background:var(--accent-purple); display:flex; justify-content:center; align-items:center; color:#fff; font-weight:bold;">
                        {{ substr($ticket->subscriber->full_name, 0, 1) }}
                    </div>
                    <div>
                        <div style="color:#fff; font-weight:600;">{{ $ticket->subscriber->full_name }}</div>
                        <div style="color:var(--text-muted); font-size:0.8rem;">Subscriber</div>
                    </div>
                </div>
                <div style="color:var(--text-muted); font-size:0.85rem;">{{ $ticket->created_at->format('M d, Y h:i A') }}</div>
            </div>
            <div style="color:#e2e8f0; line-height:1.6; white-space:pre-wrap;">{{ $ticket->description }}</div>
        </div>

        <!-- Comments -->
        @foreach($ticket->comments as $reply)
        <div class="glass-card" style="padding:20px; border-left:4px solid {{ $reply->user_id ? 'var(--accent-green)' : 'var(--accent-purple)' }}; margin-left:{{ $reply->user_id ? '30px' : '0' }};">
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom:12px; margin-bottom:12px;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div style="width:40px; height:40px; border-radius:50%; background:{{ $reply->user_id ? 'var(--accent-green)' : 'var(--accent-purple)' }}; display:flex; justify-content:center; align-items:center; color:#fff; font-weight:bold;">
                        {{ $reply->user_id ? substr($reply->user->name, 0, 1) : substr($ticket->subscriber->full_name, 0, 1) }}
                    </div>
                    <div>
                        <div style="color:#fff; font-weight:600;">{{ $reply->user_id ? $reply->user->name : $ticket->subscriber->full_name }}</div>
                        <div style="color:var(--text-muted); font-size:0.8rem;">{{ $reply->user_id ? 'Admin/Agent' : 'Subscriber' }}</div>
                    </div>
                </div>
                <div style="color:var(--text-muted); font-size:0.85rem;">{{ $reply->created_at->format('M d, Y h:i A') }}</div>
            </div>
            <div style="color:#e2e8f0; line-height:1.6; white-space:pre-wrap;">{{ $reply->comment }}</div>
        </div>
        @endforeach

        <!-- Reply Form -->
        <div class="glass-card" style="padding:20px;">
            <h3 style="margin:0 0 16px; color:#fff; font-size:1.1rem;"><i class="fas fa-reply" style="color:var(--accent-blue); margin-right:8px;"></i>Add Reply</h3>
            <form action="{{ route('tickets.reply', $ticket->id) }}" method="POST">
                @csrf
                <textarea name="comment" required rows="4" style="width:100%; padding:12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; font-size:.95rem; outline:none; resize:vertical; margin-bottom:16px;" placeholder="Type your reply here..."></textarea>
                <div style="display:flex; justify-content:flex-end;">
                    <button type="submit" style="padding:10px 24px; border-radius:8px; border:none; background:var(--accent-blue); color:#fff; cursor:pointer; font-weight:600; box-shadow:0 4px 12px rgba(56,189,248,0.3); transition:0.2s;"><i class="fas fa-paper-plane" style="margin-right:8px;"></i> Send Reply</button>
                </div>
            </form>
        </div>

    </div>

    <!-- RIGHT SIDE: Ticket Meta & Details -->
    <div>
        <div class="glass-card" style="padding:20px; position:sticky; top:20px;">
            <h3 style="margin:0 0 16px; color:#fff; font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom:12px;"><i class="fas fa-info-circle" style="color:var(--accent-blue); margin-right:8px;"></i>Ticket Properties</h3>
            
            <form action="{{ route('tickets.update', $ticket->id) }}" method="POST">
                @csrf
                @method('PUT')
                
                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Status</label>
                    <select name="status" onchange="this.form.submit()" style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; font-size:.9rem; outline:none; appearance:none;">
                        <option value="Open" {{ $ticket->status == 'Open' ? 'selected' : '' }}>Open</option>
                        <option value="Pending" {{ $ticket->status == 'Pending' ? 'selected' : '' }}>Pending</option>
                        <option value="Resolved" {{ $ticket->status == 'Resolved' ? 'selected' : '' }}>Resolved</option>
                        <option value="Closed" {{ $ticket->status == 'Closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                </div>
                
                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Priority</label>
                    <select name="priority" onchange="this.form.submit()" style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; font-size:.9rem; outline:none; appearance:none;">
                        <option value="Low" {{ $ticket->priority == 'Low' ? 'selected' : '' }}>Low</option>
                        <option value="Medium" {{ $ticket->priority == 'Medium' ? 'selected' : '' }}>Medium</option>
                        <option value="High" {{ $ticket->priority == 'High' ? 'selected' : '' }}>High</option>
                    </select>
                </div>
            </form>

            <div style="margin-top:24px; border-top:1px solid rgba(255,255,255,0.05); padding-top:16px;">
                <h4 style="margin:0 0 12px; color:var(--text-muted); font-size:0.85rem; text-transform:uppercase;">Subscriber Info</h4>
                
                <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                    <i class="fas fa-user" style="color:var(--accent-blue); width:20px; text-align:center;"></i>
                    <a href="{{ route('subscribers.view', $ticket->subscriber_id) }}" style="color:#fff; text-decoration:none; font-weight:600;">{{ $ticket->subscriber->full_name }}</a>
                </div>
                
                @if($ticket->subscriber->phone)
                <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                    <i class="fas fa-phone" style="color:var(--text-muted); width:20px; text-align:center;"></i>
                    <span style="color:#e2e8f0; font-size:0.9rem;">{{ $ticket->subscriber->phone }}</span>
                </div>
                @endif
                
                <div style="display:flex; align-items:center; gap:12px;">
                    <i class="fas fa-network-wired" style="color:var(--text-muted); width:20px; text-align:center;"></i>
                    <span style="color:#e2e8f0; font-size:0.9rem;">{{ $ticket->subscriber->pppoe_username ?? 'No PPPoE' }}</span>
                </div>
            </div>
            
        </div>
    </div>
</div>

@endsection
