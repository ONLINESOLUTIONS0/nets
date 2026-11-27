@extends('layouts.app')

@section('content')
<div class="header">
    <h1>Provision New Subscriber</h1>
    <a href="{{ route('subscribers.index') }}" class="btn" style="background: rgba(255,255,255,0.1); color: white;">Back to List</a>
</div>

<div class="glass-card" style="max-width: 800px;">
    @if($errors->any())
        <div style="background: rgba(225, 29, 72, 0.1); color: #f43f5e; padding: 16px; border-radius: 12px; margin-bottom: 24px; border: 1px solid rgba(225, 29, 72, 0.2);">
            <ul style="margin: 0; padding-left: 20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('subscribers.store') }}" method="POST">
        @csrf
        <div class="grid" style="grid-template-columns: 1fr 1fr; margin-bottom: 0;">
            <div class="form-group">
                <label>PPPoE Username *</label>
                <input type="text" name="username" required placeholder="user@isp.net">
            </div>
            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password" required>
            </div>
        </div>
        
        <div class="grid" style="grid-template-columns: 1fr 1fr; margin-bottom: 0;">
            <div class="form-group">
                <label>Target Mikrotik Router *</label>
                <select name="router_id" required>
                    <option value="">Select a Router...</option>
                    @foreach($routers as $router)
                        <option value="{{ $router->id }}">{{ $router->name }} ({{ $router->ip_address }})</option>
                    @endforeach
                </select>
                <small style="color: var(--text-muted);">The credentials will be automatically synced via API.</small>
            </div>
            <div class="form-group">
                <label>Plan / Profile Name</label>
                <input type="text" name="plan_name" placeholder="e.g. 50Mbps_Unlimited">
            </div>
        </div>

        <div style="margin-top: 20px;">
            <button type="submit" class="btn btn-primary" style="padding: 12px 30px; font-size: 16px;">Provision Subscriber</button>
        </div>
    </form>
</div>
@endsection
