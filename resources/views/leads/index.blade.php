@extends('layouts.app')

@section('title', 'Online Connection Leads — Area Distribution')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:12px;">
    <div>
        <h1 style="font-size:23px;font-weight:800;color:var(--text-primary);margin:0;">Online Connection Leads</h1>
        <p style="color:var(--text-secondary);margin:4px 0 0;font-size:13px;">Web connection requests auto-routed by Service Area straight to your Field Engineer's Mobile App.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" class="btn btn-outline-info" onclick="copyBookingLink()"><i class="fas fa-link"></i> Copy Public Booking Link</button>
        <a href="{{ route('leads.book') }}" target="_blank" class="btn btn-outline-secondary"><i class="fas fa-external-link-alt"></i> Open Booking Form</a>
        <button type="button" class="btn btn-primary" onclick="document.getElementById('addLeadModal').style.display='flex'"><i class="fas fa-plus"></i> Add Lead</button>
    </div>
</div>

<!-- KPI Summary -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px;margin-bottom:18px;">
    <div class="card" style="padding:14px;">
        <div style="font-size:11.5px;color:var(--text-secondary);font-weight:700;text-transform:uppercase;">Open Area Leads</div>
        <div style="font-size:26px;font-weight:900;color:var(--accent-blue);">{{ $counts['open'] }}</div>
    </div>
    <div class="card" style="padding:14px;">
        <div style="font-size:11.5px;color:var(--text-secondary);font-weight:700;text-transform:uppercase;">New (Uncontacted)</div>
        <div style="font-size:26px;font-weight:900;color:var(--accent-amber);">{{ $counts['new'] }}</div>
    </div>
    <div class="card" style="padding:14px;">
        <div style="font-size:11.5px;color:var(--text-secondary);font-weight:700;text-transform:uppercase;">Converted / Installed</div>
        <div style="font-size:26px;font-weight:900;color:var(--accent-green);">{{ $counts['converted'] }}</div>
    </div>
    <div class="card" style="padding:14px;">
        <div style="font-size:11.5px;color:var(--text-secondary);font-weight:700;text-transform:uppercase;">Public Webhook API</div>
        <div style="font-size:11.5px;font-family:monospace;color:var(--accent-purple);margin-top:6px;word-break:break-all;">POST /api/public/book-connection</div>
    </div>
</div>

<!-- District & Area Pills Breakdown -->
@if(!empty($districts) && $districts->isNotEmpty())
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px;align-items:center;">
    <span style="font-size:11.5px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;">Districts:</span>
    <a href="{{ route('leads.index', ['status' => $status, 'q' => $search]) }}" class="btn btn-sm {{ !$district && !$zoneId ? 'btn-primary' : 'btn-outline-secondary' }}">All Districts</a>
    @foreach($districts as $dist)
        <a href="{{ route('leads.index', ['district' => $dist, 'status' => $status, 'q' => $search]) }}" class="btn btn-sm {{ $district === $dist ? 'btn-info text-dark fw-bold' : 'btn-outline-info' }}">{{ $dist }}</a>
    @endforeach
</div>
@endif
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center;">
    <span style="font-size:11.5px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;">Zones:</span>
    <a href="{{ route('leads.index', ['status' => $status, 'q' => $search]) }}" class="btn btn-sm {{ !$zoneId && !$district ? 'btn-primary' : 'btn-outline-secondary' }}">All Zones</a>
    @foreach($areaBreakdown as $az)
        <a href="{{ route('leads.index', ['zone_id' => $az->id, 'status' => $status, 'q' => $search]) }}" class="btn btn-sm {{ (int) $zoneId === (int) $az->id ? 'btn-primary' : 'btn-outline-secondary' }}">
            {{ $az->district_label !== $az->name ? $az->district_label . ' • ' : '' }}{{ $az->name }} <span style="opacity:.8;">({{ $az->open_leads_count }})</span>
        </a>
    @endforeach
</div>

<!-- Filter Form -->
<form method="GET" action="{{ route('leads.index') }}" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
    @if($zoneId)<input type="hidden" name="zone_id" value="{{ $zoneId }}">@endif
    <select name="status" class="form-control" style="max-width:190px;" onchange="this.form.submit()">
        <option value="">All Statuses</option>
        @foreach(\App\Models\ConnectionLead::STATUSES as $st)
            <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
        @endforeach
    </select>
    <input type="text" name="q" value="{{ $search }}" class="form-control" style="max-width:280px;" placeholder="Search name, phone, booking code...">
    <button type="submit" class="btn btn-outline-primary">Filter</button>
</form>

<!-- Leads Table -->
<div class="card" style="overflow-x:auto;">
    <table class="table" style="margin:0;width:100%;">
        <thead>
            <tr>
                <th>Ref / Source</th>
                <th>Applicant &amp; Phone</th>
                <th>Area &amp; Address</th>
                <th>Tech &amp; Plan</th>
                <th>Assigned Engineer</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($leads as $lead)
                <tr>
                    <td style="font-family:monospace;font-size:12px;">
                        <strong>{{ $lead->booking_code }}</strong><br>
                        <span style="color:var(--text-secondary);">{{ $lead->source }} &bull; {{ $lead->created_at?->diffForHumans() }}</span>
                    </td>
                    <td>
                        <strong>{{ $lead->full_name }}</strong><br>
                        <span style="font-size:12px;color:var(--text-secondary);">
                            {{ $lead->phone }}{{ $lead->email ? ' • ' . $lead->email : '' }}
                            @if($lead->email_verified_at)
                                <span class="badge bg-success ms-1" style="font-size:10px;">Verified</span>
                            @endif
                        </span>
                    </td>
                    <td style="max-width:260px;">
                        @php $leadDist = $lead->district ?: ($lead->zone?->district_label !== $lead->zone?->name ? $lead->zone?->district_label : ''); @endphp
                        @if($leadDist !== '')
                            <span class="badge bg-primary me-1">{{ $leadDist }}</span>
                        @endif
                        @if($lead->connection_type === 'Wireless')
                            <span class="badge bg-info text-dark">{{ $lead->wirelessAp ? ('AP: ' . $lead->wirelessAp->name) : ($lead->area_text ?: 'Wireless Tower Survey') }}</span>
                        @else
                            <span class="badge bg-info text-dark">{{ $lead->zone?->name ?: ($lead->area_text ?: 'Unmapped Area') }}</span>
                        @endif
                        <div style="font-size:12px;color:var(--text-secondary);margin-top:3px;">{{ $lead->address }}</div>
                    </td>
                    <td>
                        <span class="badge bg-secondary me-1">{{ $lead->customer_category ?: 'Domestic' }}</span>
                        <strong>{{ $lead->connection_type }}</strong><br>
                        <span style="font-size:12px;color:var(--text-secondary);">{{ $lead->plan?->plan_name ?? 'Survey choice' }}</span>
                    </td>
                    <td>
                        <form action="{{ route('leads.assign', $lead->id) }}" method="POST" style="display:flex;gap:5px;align-items:center;">
                            @csrf
                            <select name="zone_id" class="form-control form-control-sm" style="max-width:130px;">
                                <option value="">Area…</option>
                                @foreach($zones as $z)
                                    <option value="{{ $z->id }}" {{ (int) $lead->zone_id === (int) $z->id ? 'selected' : '' }}>{{ $z->name }}</option>
                                @endforeach
                            </select>
                            <select name="assigned_engineer_id" class="form-control form-control-sm" style="max-width:140px;">
                                <option value="">Auto-Area</option>
                                @foreach($engineers as $eng)
                                    <option value="{{ $eng->id }}" {{ (int) $lead->assigned_engineer_id === (int) $eng->id ? 'selected' : '' }}>{{ $eng->full_name ?: $eng->username }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                        </form>
                    </td>
                    <td>
                        <form action="{{ route('leads.status', $lead->id) }}" method="POST">
                            @csrf
                            <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                                @foreach(\App\Models\ConnectionLead::STATUSES as $st)
                                    <option value="{{ $st }}" {{ $lead->status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text-secondary);">No online leads yet. Share <a href="{{ route('leads.book') }}" target="_blank">{{ route('leads.book') }}</a> on your website!</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Add Lead Modal -->
<div id="addLeadModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:2000;align-items:center;justify-content:center;padding:16px;">
    <div class="card" style="width:480px;max-width:95vw;padding:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h3 style="margin:0;font-size:17px;">Add Area Lead</h3>
            <button type="button" onclick="document.getElementById('addLeadModal').style.display='none'" style="background:none;border:none;color:var(--text-secondary);font-size:18px;cursor:pointer;">&times;</button>
        </div>
        <form action="{{ route('leads.store') }}" method="POST" style="display:flex;flex-direction:column;gap:10px;">
            @csrf
            <input type="text" name="full_name" class="form-control" placeholder="Customer Name *" required>
            <input type="text" name="phone" class="form-control" placeholder="Mobile Number *" required>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <select name="zone_id" class="form-control">
                    <option value="">Auto-Match Area</option>
                    @foreach($zones as $z)<option value="{{ $z->id }}">{{ $z->name }}</option>@endforeach
                </select>
                <select name="connection_type" class="form-control">
                    <option value="Optical Fiber">Optical Fiber</option>
                    <option value="Wireless">Wireless</option>
                </select>
            </div>
            <select name="plan_id" class="form-control">
                <option value="">Preferred Plan (Optional)</option>
                @foreach($plans as $p)<option value="{{ $p->id }}">{{ $p->plan_name }} (₹{{ number_format($p->monthly_price, 0) }})</option>@endforeach
            </select>
            <textarea name="address" rows="2" class="form-control" placeholder="Installation Address *" required></textarea>
            <input type="text" name="notes" class="form-control" placeholder="Notes">
            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('addLeadModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn btn-primary">Save &amp; Route Lead</button>
            </div>
        </form>
    </div>
</div>
<script>
function copyBookingLink() {
    var url = @json(route('leads.book'));
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(function () { alert('Copied booking link: ' + url); });
    } else {
        prompt('Copy Public Booking Link:', url);
    }
}
</script>
@endsection
