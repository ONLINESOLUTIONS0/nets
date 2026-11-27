@extends('portal.layouts.app')

@section('content')
<div class="portal-page-header">
    <div>
        <h2>Internet &amp; Service Plans</h2>
        <p>Explore high-speed broadband packages and request instant upgrades.</p>
    </div>
</div>

<style>
.plans-grid-container {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
    gap: 16px;
}
@media (max-width: 600px) {
    .plans-grid-container { grid-template-columns: 1fr; gap: 12px; }
}
</style>

@forelse($plans as $category => $categoryPlans)
    <div style="margin-bottom: 28px;">
        <div style="display:inline-flex; align-items:center; gap:8px; padding:6px 14px; border-radius:999px; background:rgba(56,189,248,0.12); color:var(--accent-blue); font-size:0.88rem; font-weight:800; margin-bottom:14px;">
            @if(strtolower($category) === 'broadband')
                <i class="fas fa-wifi"></i>
            @elseif(strtolower($category) === 'leased line')
                <i class="fas fa-network-wired"></i>
            @elseif(strtolower($category) === 'voice')
                <i class="fas fa-phone-alt"></i>
            @elseif(strtolower($category) === 'iptv')
                <i class="fas fa-tv"></i>
            @else
                <i class="fas fa-box"></i>
            @endif
            <span>{{ $category }} Plans</span>
        </div>

        <div class="plans-grid-container">
            @foreach($categoryPlans as $plan)
                @php
                    $basePrice = (float) $plan->monthly_price;
                    $gstPercent = (float) $plan->gst_percentage;
                    $totalPrice = $basePrice + ($basePrice * ($gstPercent / 100));
                    $isCurrent = $subscriber->plan_id == $plan->id;
                @endphp
                <div class="card" style="margin-bottom:0; display:flex; flex-direction:column; position:relative; border: 1px solid {{ $isCurrent ? '#10b981' : 'var(--border-color)' }};">
                    @if($isCurrent)
                        <div style="position:absolute; top:14px; right:14px; background:rgba(16,185,129,0.16); color:#10b981; font-size:0.7rem; font-weight:800; padding:4px 10px; border-radius:999px; text-transform:uppercase;">
                            <i class="fas fa-check-circle"></i> Current
                        </div>
                    @endif

                    <div style="font-size:1.15rem; font-weight:800; color:var(--text-primary); margin-bottom:6px; padding-right:70px;">
                        {{ $plan->plan_name }}
                    </div>

                    <div style="margin-bottom:14px;">
                        <span style="font-size:1.7rem; font-weight:800; color:var(--accent-blue);">₹{{ number_format($totalPrice, 2) }}</span>
                        <span style="font-size:0.82rem; color:var(--text-secondary);">/ {{ $plan->duration_months > 1 ? $plan->duration_months . ' mos' : 'mo' }}</span>
                        @if($gstPercent > 0)
                            <div style="font-size:0.74rem; color:var(--text-secondary); margin-top:2px;">(₹{{ number_format($basePrice, 2) }} + {{ $gstPercent }}% GST)</div>
                        @endif
                    </div>

                    <div class="portal-surface" style="display:flex; padding:10px; margin-bottom:14px;">
                        <div style="flex:1; text-align:center;">
                            <div style="font-size:0.68rem; color:var(--text-secondary); text-transform:uppercase;">Download</div>
                            <div style="font-size:1.05rem; font-weight:800; color:#10b981; margin-top:2px;">↓ {{ $plan->download_mbps }} Mbps</div>
                        </div>
                        <div style="flex:1; text-align:center; border-left:1px solid var(--border-color);">
                            <div style="font-size:0.68rem; color:var(--text-secondary); text-transform:uppercase;">Upload</div>
                            <div style="font-size:1.05rem; font-weight:800; color:var(--accent-blue); margin-top:2px;">↑ {{ $plan->upload_mbps }} Mbps</div>
                        </div>
                    </div>

                    <div style="font-size:0.84rem; display:flex; flex-direction:column; gap:7px; color:var(--text-secondary); margin-bottom:16px; flex:1;">
                        <div><i class="fas fa-database" style="color:var(--accent-blue); width:18px;"></i> Data: <strong style="color:var(--text-primary);">{{ $plan->data_cap_gb > 0 ? $plan->data_cap_gb . ' GB' : 'Unlimited' }}</strong></div>
                        <div><i class="fas fa-layer-group" style="color:var(--accent-purple); width:18px;"></i> Pool: <strong style="color:var(--text-primary);">{{ $plan->address_pool ?: 'default' }}</strong></div>
                        @if($plan->burst_download > 0)
                            <div><i class="fas fa-bolt" style="color:#f59e0b; width:18px;"></i> Burst: <strong style="color:var(--text-primary);">{{ $plan->burst_download }} Mbps</strong></div>
                        @endif
                    </div>

                    @if($isCurrent)
                        <a href="{{ route('portal.billing') }}" class="btn" style="width:100%; display:block; text-align:center; background:rgba(16, 185, 129, 0.14); color:#10b981; border:1px solid rgba(16, 185, 129, 0.3); text-decoration:none; border-radius:12px;">
                            Renew Current Plan
                        </a>
                    @else
                        <a href="{{ route('portal.support') }}?subject=Request%20Plan%20Change%20to%20{{ urlencode($plan->plan_name) }}" class="btn primary" style="width:100%; display:block; text-align:center; text-decoration:none; border-radius:12px;">
                            Request Plan Change
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@empty
    <div class="card" style="text-align:center; padding:50px 20px;">
        <i class="fas fa-receipt" style="font-size:2.5rem; opacity:0.3; margin-bottom:12px; display:block;"></i>
        <h4 style="margin:0; font-size:1.05rem;">No plans available at the moment</h4>
        <p style="color:var(--text-secondary); margin-top:6px;">Please check back later or contact customer support.</p>
    </div>
@endforelse
@endsection
