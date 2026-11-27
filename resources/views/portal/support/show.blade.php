@extends('portal.layouts.app')

@section('content')
<div style="margin-bottom:24px;">
    <a href="{{ route('portal.support') }}" style="color:var(--text-secondary); text-decoration:none; font-size:0.9rem;"><i class="fas fa-arrow-left"></i> Back to Tickets</a>
</div>

<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px;">
    <div>
        <h2 style="margin:0; font-size:1.8rem; margin-bottom:8px;">{{ $ticket->subject }}</h2>
        <div style="display:flex; gap:16px; align-items:center; color:var(--text-secondary); font-size:0.9rem;">
            <span>Ticket #{{ $ticket->id }}</span>
            <span><i class="far fa-calendar-alt"></i> {{ $ticket->created_at->format('M d, Y h:i A') }}</span>
            @if($ticket->status == 'Open')
                <span style="background:rgba(245,158,11,0.1); color:var(--warning); padding:2px 8px; border-radius:4px; font-weight:600;">Open</span>
            @elseif($ticket->status == 'Closed')
                <span style="background:rgba(16,185,129,0.1); color:var(--success); padding:2px 8px; border-radius:4px; font-weight:600;">Closed</span>
            @else
                <span style="background:rgba(56,189,248,0.1); color:var(--accent-blue); padding:2px 8px; border-radius:4px; font-weight:600;">{{ $ticket->status }}</span>
            @endif
        </div>
    </div>
</div>

<div class="card" style="margin-bottom:24px;">
    <div style="display:flex; gap:16px; align-items:flex-start; margin-bottom:16px;">
        <div style="width:40px; height:40px; border-radius:50%; background:linear-gradient(135deg, var(--accent-blue), var(--accent-purple)); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:bold; flex-shrink:0;">
            {{ strtoupper(substr($subscriber->username, 0, 1)) }}
        </div>
        <div>
            <div style="font-weight:600; margin-bottom:4px;">You ({{ $subscriber->full_name ?? $subscriber->username }})</div>
            <div style="color:var(--text-secondary); font-size:0.85rem; margin-bottom:12px;">{{ $ticket->created_at->diffForHumans() }}</div>
            <div style="line-height:1.6; color:#fff;">
                {!! nl2br(e($ticket->description)) !!}
            </div>
        </div>
    </div>
</div>

@foreach($ticket->comments as $comment)
<div class="card" style="margin-bottom:24px; {{ $comment->user_id ? 'border-left:4px solid var(--accent-blue);' : '' }}">
    <div style="display:flex; gap:16px; align-items:flex-start; margin-bottom:16px;">
        @if($comment->user_id)
            <div style="width:40px; height:40px; border-radius:50%; background:rgba(56,189,248,0.2); color:var(--accent-blue); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <i class="fas fa-headset"></i>
            </div>
            <div>
                <div style="font-weight:600; margin-bottom:4px; color:var(--accent-blue);">Support Staff</div>
                <div style="color:var(--text-secondary); font-size:0.85rem; margin-bottom:12px;">{{ $comment->created_at->diffForHumans() }}</div>
                <div style="line-height:1.6; color:#fff;">
                    {!! nl2br(e($comment->comment)) !!}
                </div>
            </div>
        @else
            <div style="width:40px; height:40px; border-radius:50%; background:linear-gradient(135deg, var(--accent-blue), var(--accent-purple)); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:bold; flex-shrink:0;">
                {{ strtoupper(substr($subscriber->username, 0, 1)) }}
            </div>
            <div>
                <div style="font-weight:600; margin-bottom:4px;">You</div>
                <div style="color:var(--text-secondary); font-size:0.85rem; margin-bottom:12px;">{{ $comment->created_at->diffForHumans() }}</div>
                <div style="line-height:1.6; color:#fff;">
                    {!! nl2br(e($comment->comment)) !!}
                </div>
            </div>
        @endif
    </div>
</div>
@endforeach

@if($ticket->status != 'Closed')
<div class="card" style="margin-top:40px; background:rgba(255,255,255,0.02);">
    <h3 style="margin-top:0; margin-bottom:16px; font-size:1.1rem;"><i class="fas fa-reply" style="color:var(--text-secondary); margin-right:8px;"></i> Reply to Ticket</h3>
    <form action="{{ route('portal.support.reply', $ticket->id) }}" method="POST">
        @csrf
        <div style="margin-bottom:16px;">
            <textarea name="comment" required rows="4" style="width:100%; padding:12px; background:rgba(15,23,42,0.5); border:1px solid rgba(255,255,255,0.1); border-radius:8px; color:#fff;" placeholder="Type your reply here..."></textarea>
        </div>
        <div style="text-align:right;">
            <button type="submit" style="background:var(--accent-blue); color:#fff; border:none; padding:10px 20px; border-radius:8px; cursor:pointer; font-weight:600;"><i class="fas fa-paper-plane"></i> Send Reply</button>
        </div>
    </form>
</div>
@else
<div style="text-align:center; padding:24px; color:var(--text-secondary); background:rgba(0,0,0,0.2); border-radius:8px; margin-top:24px;">
    <i class="fas fa-lock" style="font-size:1.5rem; margin-bottom:12px; opacity:0.5;"></i>
    <div>This ticket is closed. If you have a new issue, please open a new ticket.</div>
</div>
@endif

@endsection
