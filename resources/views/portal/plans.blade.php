@extends('portal.layouts.app')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
    <div>
        <h2 style="margin:0; font-size:1.8rem;">Available Internet & Services Plans</h2>
        <div style="color:var(--text-secondary); margin-top:4px;">Explore our high-speed internet packages, voice options, and more.</div>
    </div>
</div>

<style>
@media (max-width: 576px) {
    .plans-grid-container {
        grid-template-columns: 1fr !important;
        gap: 14px !important;
    }
}
</style>

@forelse($plans as $category => $categoryPlans)
    <div style="margin-bottom: 40px;">
        <h3 style="font-size: 1.3rem; font-weight: 700; color: var(--accent-blue); margin-bottom: 20px; padding-bottom: 8px; border-bottom: 1px solid rgba(56, 189, 248, 0.2); display: flex; align-items: center; gap: 8px;">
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
            {{ $category }} Plans
        </h3>

        <div class="plans-grid-container" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px;">
            @foreach($categoryPlans as $plan)
                @php
                    $basePrice = (float) $plan->monthly_price;
                    $gstPercent = (float) $plan->gst_percentage;
                    $gstAmount = $basePrice * ($gstPercent / 100);
                    $totalPrice = $basePrice + $gstAmount;
                    $isCurrent = $subscriber->plan_id == $plan->id;
                @endphp
                <div class="card" style="margin-bottom:0; display:flex; flex-direction:column; position:relative; overflow:hidden; border: 1px solid {{ $isCurrent ? 'rgba(16, 185, 129, 0.4)' : 'var(--glass-border)' }}; background: {{ $isCurrent ? 'linear-gradient(135deg, rgba(16, 185, 129, 0.05), rgba(30,41,59,0.9))' : 'var(--card-bg)' }}; transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 12px 30px rgba(0,0,0,0.3)';" onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 6px -1px rgba(0, 0, 0, 0.1)';">
                    
                    @if($isCurrent)
                        <div style="position:absolute; top:12px; right:12px; background:var(--success); color:#fff; font-size:0.7rem; font-weight:700; padding:4px 8px; border-radius:12px; text-transform:uppercase; letter-spacing:0.05em; display:flex; align-items:center; gap:4px;">
                            <i class="fas fa-check-circle"></i> Active Plan
                        </div>
                    @endif

                    <div style="font-size:1.25rem; font-weight:700; color:#fff; margin-bottom:8px;">
                        {{ $plan->plan_name }}
                    </div>

                    <div style="margin-bottom:16px;">
                        <span style="font-size: 1.8rem; font-weight: 800; color: var(--accent-blue);">₹{{ number_format($totalPrice, 2) }}</span>
                        <span style="font-size: 0.85rem; color: var(--text-secondary);">/ {{ $plan->duration_months > 1 ? $plan->duration_months . ' months' : 'mo' }}</span>
                        @if($gstPercent > 0)
                            <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:2px;">
                                (₹{{ number_format($basePrice, 2) }} + {{ $gstPercent }}% GST)
                            </div>
                        @endif
                    </div>

                    <!-- Speed Display -->
                    <div style="display:flex; gap:12px; background:rgba(255,255,255,0.03); padding:12px; border-radius:8px; margin-bottom:16px; border:1px solid rgba(255,255,255,0.05);">
                        <div style="flex:1; text-align:center;">
                            <div style="font-size:0.7rem; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.05em;">Download</div>
                            <div style="font-size:1.1rem; font-weight:700; color:var(--success); margin-top:2px;">
                                <i class="fas fa-arrow-down" style="font-size:0.9rem;"></i> {{ $plan->download_mbps }} Mbps
                            </div>
                        </div>
                        <div style="flex:1; text-align:center; border-left:1px solid rgba(255,255,255,0.08);">
                            <div style="font-size:0.7rem; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.05em;">Upload</div>
                            <div style="font-size:1.1rem; font-weight:700; color:var(--accent-blue); margin-top:2px;">
                                <i class="fas fa-arrow-up" style="font-size:0.9rem;"></i> {{ $plan->upload_mbps }} Mbps
                            </div>
                        </div>
                    </div>

                    <!-- Features -->
                    <div style="font-size:0.85rem; display:flex; flex-direction:column; gap:8px; color:var(--text-secondary); margin-bottom:20px; flex:1;">
                        <div style="display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-database" style="color:var(--accent-blue); width:16px;"></i>
                            <span>Data Cap: <strong>{{ $plan->data_cap_gb > 0 ? $plan->data_cap_gb . ' GB' : 'Unlimited Data' }}</strong></span>
                        </div>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-infinity" style="color:var(--accent-purple); width:16px;"></i>
                            <span>Address Pool: <strong>{{ $plan->address_pool ?: 'default' }}</strong></span>
                        </div>
                        @if($plan->burst_download > 0)
                            <div style="display:flex; align-items:center; gap:8px;">
                                <i class="fas fa-bolt" style="color:#eab308; width:16px;"></i>
                                <span>Burst Speeds up to: <strong>{{ $plan->burst_download }} Mbps</strong></span>
                            </div>
                        @endif
                    </div>

                    @if($isCurrent)
                        <a href="{{ route('portal.billing') }}" class="btn" style="width:100%; display:block; text-align:center; background:rgba(16, 185, 129, 0.1); color:var(--success); border:1px solid rgba(16, 185, 129, 0.2); text-decoration:none; padding:10px; border-radius:8px;">
                            Renew Plan
                        </a>
                    @else
                        <a href="{{ route('portal.support') }}?subject=Request%20Plan%20Change%20to%20{{ urlencode($plan->plan_name) }}" class="btn" style="width:100%; display:block; text-align:center; background:rgba(255,255,255,0.05); color:var(--text-primary); border:1px solid var(--border-color); text-decoration:none; padding:10px; border-radius:8px; transition:0.2s;" onmouseover="this.style.background='var(--accent-blue)'; this.style.color='#fff'; this.style.borderColor='var(--accent-blue)';" onmouseout="this.style.background='rgba(255,255,255,0.05)'; this.style.color='var(--text-primary)'; this.style.borderColor='var(--border-color)';">
                            Request Change
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@empty
    <div class="card" style="text-align:center; padding:60px 20px;">
        <i class="fas fa-receipt" style="font-size:3rem; opacity:0.3; margin-bottom:16px; display:block;"></i>
        <h4 style="margin:0; font-size:1.1rem;">No plans available at the moment</h4>
        <p style="color:var(--text-secondary); margin-top:8px;">Please check back later or contact customer support.</p>
    </div>
@endforelse
@endsection
