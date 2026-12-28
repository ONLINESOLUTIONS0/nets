@extends('layouts.app')
@section('title', 'View Ticket - ' . $ticket->subject)

@section('content')
<style>
    .ticket-layout {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 24px;
    }
    @media (max-width: 900px) {
        .ticket-layout { grid-template-columns: 1fr; }
    }
</style>

<div class="header" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:24px;">
    <div>
        <a href="{{ route('tickets.index') }}" style="color:var(--text-secondary); text-decoration:none; font-size:0.9rem;"><i class="fas fa-arrow-left"></i> Back to Tickets</a>
        <h1 style="margin:8px 0 0; font-size:1.8rem; color:var(--text-primary);">{{ $ticket->subject }}</h1>
        <p style="color:var(--text-secondary); margin-top:5px;">Ticket #{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }} • Created {{ $ticket->created_at->diffForHumans() }}</p>
    </div>

    <div style="display:flex; gap:10px; align-items:center;">
        <form action="{{ route('tickets.update', $ticket->id) }}" method="POST" style="display:inline;">
            @csrf
            @method('PUT')
            <input type="hidden" name="status" value="{{ $ticket->status == 'Closed' ? 'Open' : 'Closed' }}">
            @if($ticket->status == 'Closed')
                <button type="submit" class="btn" style="background:rgba(34,197,94,0.12); color:#22c55e; border:1px solid rgba(34,197,94,0.3); padding:8px 16px; border-radius:8px; cursor:pointer; font-weight:600;"><i class="fas fa-lock-open"></i> Reopen Ticket</button>
            @else
                <button type="submit" class="btn" style="background:rgba(239,68,68,0.12); color:#ef4444; border:1px solid rgba(239,68,68,0.3); padding:8px 16px; border-radius:8px; cursor:pointer; font-weight:600;"><i class="fas fa-lock"></i> Close Ticket</button>
            @endif
        </form>
    </div>
</div>

@if(session('success'))
<div style="background:rgba(34,197,94,0.12); border-left:4px solid #22c55e; color:#22c55e; padding:12px 16px; margin-bottom:20px; border-radius:6px;">
    <i class="fas fa-check-circle" style="margin-right:6px;"></i> {{ session('success') }}
</div>
@endif

@if(isset($errors) && $errors->any())
<div style="background:rgba(239,68,68,0.12); border-left:4px solid #ef4444; color:#ef4444; padding:12px 16px; margin-bottom:20px; border-radius:6px;">
    <ul style="margin:0; padding-left:18px;">
        @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>
@endif

@php
    $subName = $ticket->subscriber?->full_name ?: ($ticket->subscriber?->username ?? 'Deleted Subscriber');
    $subInitial = strtoupper(substr($subName, 0, 1));
@endphp

<div class="ticket-layout">
    <!-- LEFT SIDE: Conversation Thread -->
    <div style="display:flex; flex-direction:column; gap:20px;">
        <!-- Original Issue -->
        <div class="card" style="padding:20px; margin:0; border-left:4px solid var(--accent-blue);">
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border-color); padding-bottom:12px; margin-bottom:12px;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div style="width:40px; height:40px; border-radius:50%; background:var(--accent-purple); display:flex; justify-content:center; align-items:center; color:#fff; font-weight:bold;">
                        {{ $subInitial }}
                    </div>
                    <div>
                        <div style="color:var(--text-primary); font-weight:600;">{{ $subName }}</div>
                        <div style="color:var(--text-secondary); font-size:0.8rem;">Subscriber</div>
                    </div>
                </div>
                <div style="color:var(--text-secondary); font-size:0.85rem;">{{ $ticket->created_at->format('M d, Y h:i A') }}</div>
            </div>
            <div style="color:var(--text-primary); line-height:1.6; white-space:pre-wrap;">{{ $ticket->description }}</div>
        </div>

        <!-- Comments -->
        @foreach($ticket->comments as $reply)
        @php
            $authorName = $reply->user_id ? ($reply->user?->name ?? 'Staff') : $subName;
            $authorInitial = strtoupper(substr($authorName, 0, 1));
        @endphp
        <div class="card" style="padding:20px; margin:0; border-left:4px solid {{ $reply->user_id ? 'var(--accent-green)' : 'var(--accent-purple)' }}; margin-left:{{ $reply->user_id ? '24px' : '0' }};">
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border-color); padding-bottom:12px; margin-bottom:12px;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div style="width:40px; height:40px; border-radius:50%; background:{{ $reply->user_id ? 'var(--accent-green)' : 'var(--accent-purple)' }}; display:flex; justify-content:center; align-items:center; color:#fff; font-weight:bold;">
                        {{ $authorInitial }}
                    </div>
                    <div>
                        <div style="color:var(--text-primary); font-weight:600;">{{ $authorName }}</div>
                        <div style="color:var(--text-secondary); font-size:0.8rem;">{{ $reply->user_id ? 'Admin/Agent' : 'Subscriber' }}</div>
                    </div>
                </div>
                <div style="color:var(--text-secondary); font-size:0.85rem;">{{ $reply->created_at->format('M d, Y h:i A') }}</div>
            </div>
            <div style="color:var(--text-primary); line-height:1.6; white-space:pre-wrap;">{{ $reply->comment }}</div>
        </div>
        @endforeach

        <!-- Reply Form -->
        <div class="card" style="padding:20px; margin:0;">
            <h3 style="margin:0 0 16px; color:var(--text-primary); font-size:1.1rem;"><i class="fas fa-reply" style="color:var(--accent-blue); margin-right:8px;"></i>Add Reply</h3>
            <form action="{{ route('tickets.reply', $ticket->id) }}" method="POST">
                @csrf
                <textarea name="comment" required rows="4" style="width:100%; padding:12px; border-radius:8px; background:var(--bg-color); border:1px solid var(--border-color); color:var(--text-primary); font-size:.95rem; outline:none; resize:vertical; margin-bottom:16px;" placeholder="Type your reply here..."></textarea>
                <div style="display:flex; justify-content:flex-end;">
                    <button type="submit" class="btn primary" style="padding:10px 24px;"><i class="fas fa-paper-plane"></i> Send Reply</button>
                </div>
            </form>
        </div>
    </div>

    <!-- RIGHT SIDE: Ticket Meta & Details -->
    <div>
        <div class="card" style="padding:20px; position:sticky; top:20px;">
            <h3 style="margin:0 0 16px; color:var(--text-primary); font-size:1.1rem; border-bottom:1px solid var(--border-color); padding-bottom:12px;"><i class="fas fa-info-circle" style="color:var(--accent-blue); margin-right:8px;"></i>Ticket Properties</h3>

            <form action="{{ route('tickets.update', $ticket->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px; font-weight:600;">Status</label>
                    <select name="status" onchange="this.form.submit()" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--bg-color); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;">
                        <option value="Open" {{ $ticket->status == 'Open' ? 'selected' : '' }}>Open</option>
                        <option value="Pending" {{ $ticket->status == 'Pending' ? 'selected' : '' }}>Pending</option>
                        <option value="Resolved" {{ $ticket->status == 'Resolved' ? 'selected' : '' }}>Resolved</option>
                        <option value="Closed" {{ $ticket->status == 'Closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px; font-weight:600;">Priority</label>
                    <select name="priority" onchange="this.form.submit()" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--bg-color); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;">
                        <option value="Low" {{ $ticket->priority == 'Low' ? 'selected' : '' }}>Low</option>
                        <option value="Medium" {{ $ticket->priority == 'Medium' ? 'selected' : '' }}>Medium</option>
                        <option value="High" {{ $ticket->priority == 'High' ? 'selected' : '' }}>High</option>
                    </select>
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px; font-weight:600;">Assigned Field Engineer</label>
                    <select name="assigned_to" onchange="this.form.submit()" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--bg-color); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;">
                        <option value="">-- Unassigned --</option>
                        @foreach(($engineers ?? []) as $eng)
                            <option value="{{ $eng->id }}" {{ (int) $ticket->assigned_to === (int) $eng->id ? 'selected' : '' }}>{{ $eng->full_name ?: $eng->username }} ({{ $eng->role }})</option>
                        @endforeach
                    </select>
                </div>

                @if($ticket->happy_code || $ticket->opm_dbm || $ticket->closure_notes)
                <div style="margin-bottom:16px; padding:12px; border-radius:8px; background:rgba(56,189,248,0.08); border:1px solid rgba(56,189,248,0.2); font-size:0.85rem;">
                    @if($ticket->happy_code)
                        <div><strong>Happy Code OTP:</strong> <span style="font-family:monospace; color:var(--accent-blue); font-weight:700;">{{ $ticket->happy_code }}</span></div>
                    @endif
                    @if($ticket->opm_dbm)
                        <div style="margin-top:4px;"><strong>Field OPM Signal:</strong> {{ $ticket->opm_dbm }} dBm</div>
                    @endif
                    @if($ticket->closure_notes)
                        <div style="margin-top:4px;"><strong>Resolution:</strong> {{ $ticket->closure_notes }}</div>
                    @endif
                </div>
                @endif
            </form>

            <div style="margin-top:24px; border-top:1px solid var(--border-color); padding-top:16px;">
                <h4 style="margin:0 0 12px; color:var(--text-secondary); font-size:0.85rem; text-transform:uppercase;">Subscriber Info</h4>

                <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                    <i class="fas fa-user" style="color:var(--accent-blue); width:20px; text-align:center;"></i>
                    @if($ticket->subscriber)
                        <a href="{{ route('subscribers.view', $ticket->subscriber_id) }}" style="color:var(--text-primary); text-decoration:none; font-weight:600;">{{ $subName }}</a>
                    @else
                        <span style="color:var(--text-secondary);">{{ $subName }}</span>
                    @endif
                </div>

                @if($ticket->subscriber?->phone)
                <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                    <i class="fas fa-phone" style="color:var(--text-secondary); width:20px; text-align:center;"></i>
                    <span style="color:var(--text-primary); font-size:0.9rem;">{{ $ticket->subscriber->phone }}</span>
                </div>
                @endif

                <div style="display:flex; align-items:center; gap:12px;">
                    <i class="fas fa-network-wired" style="color:var(--text-secondary); width:20px; text-align:center;"></i>
                    <span style="color:var(--text-primary); font-size:0.9rem;">{{ $ticket->subscriber?->pppoe_username ?? 'No PPPoE' }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
