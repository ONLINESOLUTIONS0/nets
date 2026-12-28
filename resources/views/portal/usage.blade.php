@extends('portal.layouts.app')

@section('content')
@php
    if (!function_exists('formatBytes')) {
        function formatBytes($bytes, $precision = 2) {
            if ($bytes == 0) return '0 B';
            $k = 1024;
            $sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
            $i = floor(log($bytes) / log($k));
            return round($bytes / pow($k, $i), $precision) . ' ' . $sizes[$i];
        }
    }
@endphp

<style>
.u-stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
    margin-bottom: 10px;
}
.u-desktop-table { display: table; width: 100%; border-collapse: collapse; }
.u-mobile-list { display: none; }
@media (max-width: 768px) {
    .u-stats-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; }
    .u-stats-grid .card { padding: 8px 9px !important; gap: 6px !important; }
    .u-desktop-table { display: none; }
    .u-mobile-list { display: flex; flex-direction: column; gap: 6px; padding: 8px; }
}
</style>

<div class="portal-page-header">
    <div>
        <h2>Data &amp; Speed Usage</h2>
        <p>{{ \Carbon\Carbon::parse($currentMonth)->format('F Y') }} bandwidth consumption</p>
    </div>
</div>

<div class="u-stats-grid">
    <div class="card" style="margin-bottom:0; padding:10px 12px; display:flex; align-items:center; gap:9px;">
        <div style="width:32px; height:32px; border-radius:9px; background:rgba(56,189,248,0.14); color:var(--accent-blue); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
            <i class="fas fa-arrow-down"></i>
        </div>
        <div>
            <div style="color:var(--text-secondary); font-size:0.66rem; text-transform:uppercase; font-weight:700;">Download</div>
            <div style="font-size:1.05rem; font-weight:800; color:var(--text-primary);">{{ formatBytes($totalDownload) }}</div>
        </div>
    </div>

    <div class="card" style="margin-bottom:0; padding:10px 12px; display:flex; align-items:center; gap:9px;">
        <div style="width:32px; height:32px; border-radius:9px; background:rgba(16,185,129,0.14); color:#10b981; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
            <i class="fas fa-arrow-up"></i>
        </div>
        <div>
            <div style="color:var(--text-secondary); font-size:0.66rem; text-transform:uppercase; font-weight:700;">Upload</div>
            <div style="font-size:1.05rem; font-weight:800; color:var(--text-primary);">{{ formatBytes($totalUpload) }}</div>
        </div>
    </div>

    <div class="card u-total-card" style="margin-bottom:0; padding:10px 12px; display:flex; align-items:center; gap:9px;">
        <div style="width:32px; height:32px; border-radius:9px; background:rgba(129,140,248,0.14); color:#818cf8; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
            <i class="fas fa-chart-pie"></i>
        </div>
        <div>
            <div style="color:var(--text-secondary); font-size:0.66rem; text-transform:uppercase; font-weight:700;">Total Monthly</div>
            <div style="font-size:1.08rem; font-weight:800; color:var(--accent-blue);">{{ formatBytes($totalUsage) }}</div>
        </div>
    </div>
</div>

<div class="card" style="padding:12px; margin-bottom:10px;">
    <div class="portal-seg-tabs" style="margin-bottom:16px;">
        <button type="button" onclick="switchSpeedGraph('Daily')" id="tabSpeedDaily" class="portal-seg-btn active">Daily</button>
        <button type="button" onclick="switchSpeedGraph('Weekly')" id="tabSpeedWeekly" class="portal-seg-btn">Weekly</button>
        <button type="button" onclick="switchSpeedGraph('Monthly')" id="tabSpeedMonthly" class="portal-seg-btn">Monthly</button>
        <button type="button" onclick="switchSpeedGraph('Yearly')" id="tabSpeedYearly" class="portal-seg-btn">Yearly</button>
    </div>

    <div id="mrtgContainer" style="width:100%;">
        <div class="portal-surface" style="padding:14px; height:260px; position:relative;">
            <canvas id="usageChartCanvas" style="width:100%; height:100%; display:block;"></canvas>
            <img id="mrtgImage" alt="Usage Graph" style="width:100%; height:auto; max-height:230px; border-radius:8px; display:none; margin:0 auto;" onerror="handleImageError(this)">
        </div>
    </div>
</div>

<div class="card" style="padding:0; overflow:hidden; margin-bottom:0;">
    <div style="padding:16px 18px; border-bottom:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center;">
        <h3 style="margin:0; font-size:1rem; font-weight:800; color:var(--text-primary);">Date-wise Data Usage</h3>
        <span style="font-size:0.76rem; color:var(--text-secondary);">{{ $usageRecords->count() }} day(s)</span>
    </div>

    @if($usageRecords->count() > 0)
        <table class="u-desktop-table">
            <thead>
                <tr style="border-bottom:1px solid var(--border-color); color:var(--text-secondary); font-size:0.76rem; text-transform:uppercase;">
                    <th style="padding:14px 18px; text-align:left;">Date</th>
                    <th style="padding:14px 18px; text-align:left;">Download</th>
                    <th style="padding:14px 18px; text-align:left;">Upload</th>
                    <th style="padding:14px 18px; text-align:right;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($usageRecords as $record)
                <tr style="border-bottom:1px solid var(--border-color);">
                    <td style="padding:14px 18px; color:var(--text-primary); font-weight:600;">{{ \Carbon\Carbon::parse($record->date)->format('M d, Y') }}</td>
                    <td style="padding:14px 18px; color:var(--accent-blue);">{{ formatBytes($record->download_bytes) }}</td>
                    <td style="padding:14px 18px; color:#10b981;">{{ formatBytes($record->upload_bytes) }}</td>
                    <td style="padding:14px 18px; text-align:right; color:var(--accent-purple); font-weight:700;">{{ formatBytes($record->total_bytes) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="u-mobile-list">
            @foreach($usageRecords as $record)
            <div class="portal-surface" style="padding:12px 14px; display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <div style="font-weight:700; color:var(--text-primary); font-size:0.88rem;">{{ \Carbon\Carbon::parse($record->date)->format('d M, Y') }}</div>
                    <div style="font-size:0.74rem; color:var(--text-secondary); margin-top:3px;">
                        <span style="color:var(--accent-blue);">↓ {{ formatBytes($record->download_bytes) }}</span> ·
                        <span style="color:#10b981;">↑ {{ formatBytes($record->upload_bytes) }}</span>
                    </div>
                </div>
                <div style="font-weight:800; color:var(--accent-blue); font-size:0.92rem;">{{ formatBytes($record->total_bytes) }}</div>
            </div>
            @endforeach
        </div>
    @else
        <div style="padding:36px 20px; text-align:center; color:var(--text-secondary);">No usage data found for this month.</div>
    @endif
</div>

<script>
(function () {
    var datasets = @json($chartData ?? []);
    var fallbackUrl = "{{ url('portal/usage/graph') }}";

    window.handleImageError = function (img) {
        if (!img || !img.src || img.dataset.retried) return;
        img.dataset.retried = '1';
        img.src = img.src.split('?')[0] + '?t=' + Date.now();
    };

    window.switchSpeedGraph = function (type) {
        var key = String(type || 'daily').toLowerCase();
        ['Daily', 'Weekly', 'Monthly', 'Yearly'].forEach(function (t) {
            var el = document.getElementById('tabSpeed' + t);
            if (el) el.classList.toggle('active', t.toLowerCase() === key);
        });

        if (typeof window.renderPortalUsageChart === 'function') {
            window.renderPortalUsageChart({
                canvasId: 'usageChartCanvas',
                imgId: 'mrtgImage',
                datasets: datasets,
                typeKey: key,
                fallbackBaseUrl: fallbackUrl
            });
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            window.switchSpeedGraph('daily');
        });
    } else {
        window.switchSpeedGraph('daily');
    }
})();
</script>
@endsection
