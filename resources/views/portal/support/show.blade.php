@extends('portal.layouts.app')

@section('content')
<div style="margin-bottom:16px;">
    <a href="{{ route('portal.support') }}" style="color:var(--text-secondary); text-decoration:none; font-size:0.88rem; font-weight:600;"><i class="fas fa-arrow-left"></i> Back to Support</a>
</div>

<div class="portal-page-header">
    <div>
        <h2>{{ $ticket->subject }}</h2>
        <p style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-top:6px;">
            <span>Ticket #{{ $ticket->id }}</span>
            <span>·</span>
            <span>{{ $ticket->created_at->format('M d, Y h:i A') }}</span>
            <span style="padding:2px 9px; border-radius:999px; font-size:0.74rem; font-weight:700; background:{{ $ticket->status == 'Closed' ? 'rgba(16,185,129,0.14)' : 'rgba(56,189,248,0.14)' }}; color:{{ $ticket->status == 'Closed' ? '#10b981' : 'var(--accent-blue)' }};">
                {{ $ticket->status }}
            </span>
        </p>
    </div>
</div>

<div class="card" style="margin-bottom:14px; border-left:4px solid var(--accent-purple);">
    <div style="display:flex; gap:12px; align-items:flex-start;">
        <div style="width:38px; height:38px; border-radius:50%; background:linear-gradient(135deg, var(--accent-blue), var(--accent-purple)); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:800; flex-shrink:0;">
            {{ strtoupper(substr($subscriber->username, 0, 1)) }}
        </div>
        <div style="min-width:0; flex:1;">
            <div style="font-weight:700; color:var(--text-primary);">{{ $subscriber->full_name ?? $subscriber->username }}</div>
            <div style="color:var(--text-secondary); font-size:0.78rem; margin-bottom:8px;">{{ $ticket->created_at->diffForHumans() }}</div>
            <div style="line-height:1.55; color:var(--text-primary);">{!! nl2br(e($ticket->description)) !!}</div>
        </div>
    </div>
</div>

@foreach($ticket->comments as $comment)
<div class="card" style="margin-bottom:14px; border-left:4px solid {{ $comment->user_id ? 'var(--accent-blue)' : 'var(--accent-purple)' }};">
    <div style="display:flex; gap:12px; align-items:flex-start;">
        @if($comment->user_id)
            <div style="width:38px; height:38px; border-radius:50%; background:rgba(56,189,248,0.16); color:var(--accent-blue); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <i class="fas fa-headset"></i>
            </div>
        @else
            <div style="width:38px; height:38px; border-radius:50%; background:linear-gradient(135deg, var(--accent-blue), var(--accent-purple)); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:800; flex-shrink:0;">
                {{ strtoupper(substr($subscriber->username, 0, 1)) }}
            </div>
        @endif
        <div style="min-width:0; flex:1;">
            <div style="font-weight:700; color:{{ $comment->user_id ? 'var(--accent-blue)' : 'var(--text-primary)' }};">
                {{ $comment->user_id ? 'Support Staff' : 'You' }}
            </div>
            <div style="color:var(--text-secondary); font-size:0.78rem; margin-bottom:8px;">{{ $comment->created_at->diffForHumans() }}</div>
            <div style="line-height:1.55; color:var(--text-primary);">{!! nl2br(e($comment->comment)) !!}</div>
        </div>
    </div>
</div>
@endforeach

@if($ticket->status != 'Closed')
<div class="card" style="margin-top:20px; margin-bottom:0;">
    <h3 style="margin-top:0; margin-bottom:12px; font-size:1rem; color:var(--text-primary);"><i class="fas fa-reply" style="color:var(--accent-blue); margin-right:6px;"></i>Reply to Ticket</h3>
    <form action="{{ route('portal.support.reply', $ticket->id) }}" method="POST">
        @csrf
        <textarea name="comment" required rows="3" class="portal-input" style="margin-bottom:12px; resize:vertical;" placeholder="Type your reply here..."></textarea>
        <div style="text-align:right;">
            <button type="submit" class="btn primary" style="border-radius:12px; padding:10px 20px;"><i class="fas fa-paper-plane"></i> Send Reply</button>
        </div>
    </form>
</div>
@else
<div class="portal-surface" style="text-align:center; padding:20px; color:var(--text-secondary); margin-top:16px;">
    <i class="fas fa-lock" style="font-size:1.3rem; margin-bottom:8px; opacity:0.6; display:block;"></i>
    <div>This ticket is closed. Open a new ticket if you need further assistance.</div>
</div>
@endif
@endsection
