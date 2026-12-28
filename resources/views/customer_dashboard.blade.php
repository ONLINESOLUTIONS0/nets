@extends('layouts.app')

@section('title', 'Reseller Dashboard')

@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
        <h1 style="margin:0; font-size: 1.8rem;"><i class="fas fa-chart-pie" style="color: var(--accent-blue);"></i> Customer Dashboard</h1>
        <p class="text-secondary" style="margin-top: 5px; font-size: 1.1rem;">Overview of your customers and network revenue</p>
    </div>
    <div>
        <a href="{{ route('subscribers.index') }}" class="btn btn-primary" style="background: var(--accent-blue);">
            <i class="fas fa-users"></i> Manage Customers
        </a>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 25px;">
    <div class="stat-card">
        <div class="stat-icon" style="background: rgba(56, 189, 248, 0.1); color: var(--accent-blue);">
            <i class="fas fa-users"></i>
        </div>
        <div>
            <div class="text-secondary">Total Customers</div>
            <div class="stat-value" style="color: var(--text-primary)">{{ $totalSubscribers }}</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: rgba(34, 197, 94, 0.1); color: var(--accent-green);">
            <i class="fas fa-user-check"></i>
        </div>
        <div>
            <div class="text-secondary">Active Connections</div>
            <div class="stat-value" style="color: var(--accent-green)">{{ $activeSubscribers }}</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: rgba(239, 68, 68, 0.1); color: var(--accent-red);">
            <i class="fas fa-user-slash"></i>
        </div>
        <div>
            <div class="text-secondary">Suspended/Expired</div>
            <div class="stat-value" style="color: var(--accent-red)">{{ $suspendedSubscribers }}</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
            <i class="fas fa-wallet"></i>
        </div>
        <div>
            <div class="text-secondary">Active Monthly Revenue</div>
            <div class="stat-value" style="color: #10b981">₹{{ number_format($totalRevenue, 2) }}</div>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px; margin-bottom: 25px;">
    <div class="glass-card" style="padding: 25px;">
        <h3 style="margin-bottom: 20px; font-size: 1rem;"><i class="fas fa-link" style="color: var(--accent-blue)"></i> Your Public Registration Link</h3>
        <p style="color: var(--text-secondary); margin-bottom: 15px;">Send this link to your customers so they can register for a new connection. Their applications will automatically appear in your account.</p>
        <div style="display: flex; gap: 10px;">
            <input type="text" id="kycLink" readonly value="{{ url('/kyc?reseller=' . Auth::id()) }}" style="flex: 1; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary); font-family: monospace;">
            <button class="btn btn-primary" onclick="copyKycLink()" style="background: var(--accent-blue);">
                <i class="fas fa-copy"></i> Copy
            </button>
        </div>
    </div>
    
    <div class="glass-card" style="padding: 25px;">
        <h3 style="margin-bottom: 20px; font-size: 1rem;"><i class="fas fa-server" style="color: #f59e0b"></i> Quick Actions</h3>
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <a href="{{ route('subscribers.index') }}" class="btn" style="background: var(--surface-subtle); color: var(--text-primary); text-align: left; padding: 12px; border: 1px solid var(--border-color);">
                <i class="fas fa-plus-circle" style="color: var(--accent-green); width: 20px;"></i> Add New Customer
            </a>
            <a href="{{ url('/kyc') }}" class="btn" style="background: var(--surface-subtle); color: var(--text-primary); text-align: left; padding: 12px; border: 1px solid var(--border-color);">
                <i class="fas fa-file-signature" style="color: var(--accent-blue); width: 20px;"></i> View KYC Applications
            </a>
            <a href="{{ url('/mikrotik-routers') }}" class="btn" style="background: var(--surface-subtle); color: var(--text-primary); text-align: left; padding: 12px; border: 1px solid var(--border-color);">
                <i class="fas fa-network-wired" style="color: #f59e0b; width: 20px;"></i> Manage MikroTik Routers
            </a>
        </div>
    </div>
</div>

<script>
function copyKycLink() {
    var copyText = document.getElementById("kycLink");
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    document.execCommand("copy");
    alert("Public registration link copied to clipboard!");
}
</script>
@endsection
