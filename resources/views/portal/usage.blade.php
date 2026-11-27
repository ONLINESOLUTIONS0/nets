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
    gap: 12px;
    margin-bottom: 16px;
}
.u-desktop-table { display: table; width: 100%; border-collapse: collapse; }
.u-mobile-list { display: none; }
@media (max-width: 768px) {
    .u-stats-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
    .u-stats-grid .u-total-card { grid-column: span 2; }
    .u-desktop-table { display: none; }
    .u-mobile-list { display: flex; flex-direction: column; gap: 10px; padding: 14px; }
}
</style>

<div class="portal-page-header">
    <div>
        <h2>Data &amp; Speed Usage</h2>
        <p>{{ \Carbon\Carbon::parse($currentMonth)->format('F Y') }} bandwidth consumption</p>
    </div>
</div>

<div class="u-stats-grid">
    <div class="card" style="margin-bottom:0; padding:16px; display:flex; align-items:center; gap:12px;">
        <div style="width:40px; height:40px; border-radius:12px; background:rgba(56,189,248,0.14); color:#38bdf8; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
            <i class="fas fa-arrow-down"></i>
        </div>
        <div>
            <div style="color:var(--text-secondary); font-size:0.72rem; text-transform:uppercase; font-weight:700;">Download</div>
            <div style="font-size:1.2rem; font-weight:800; color:var(--text-primary);">{{ formatBytes($totalDownload) }}</div>
        </div>
    </div>

    <div class="card" style="margin-bottom:0; padding:16px; display:flex; align-items:center; gap:12px;">
        <div style="width:40px; height:40px; border-radius:12px; background:rgba(16,185,129,0.14); color:#10b981; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
            <i class="fas fa-arrow-up"></i>
        </div>
        <div>
            <div style="color:var(--text-secondary); font-size:0.72rem; text-transform:uppercase; font-weight:700;">Upload</div>
            <div style="font-size:1.2rem; font-weight:800; color:var(--text-primary);">{{ formatBytes($totalUpload) }}</div>
        </div>
    </div>

    <div class="card u-total-card" style="margin-bottom:0; padding:16px; display:flex; align-items:center; gap:12px;">
        <div style="width:40px; height:40px; border-radius:12px; background:rgba(129,140,248,0.14); color:#818cf8; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
            <i class="fas fa-chart-pie"></i>
        </div>
        <div>
            <div style="color:var(--text-secondary); font-size:0.72rem; text-transform:uppercase; font-weight:700;">Total Monthly Data</div>
            <div style="font-size:1.25rem; font-weight:800; color:var(--accent-blue);">{{ formatBytes($totalUsage) }}</div>
        </div>
    </div>
</div>

<div class="card" style="padding:16px; margin-bottom:16px;">
    <div class="portal-seg-tabs" style="margin-bottom:16px;">
        <button type="button" onclick="switchSpeedGraph('Daily')" id="tabSpeedDaily" class="portal-seg-btn active">Daily</button>
        <button type="button" onclick="switchSpeedGraph('Weekly')" id="tabSpeedWeekly" class="portal-seg-btn">Weekly</button>
        <button type="button" onclick="switchSpeedGraph('Monthly')" id="tabSpeedMonthly" class="portal-seg-btn">Monthly</button>
        <button type="button" onclick="switchSpeedGraph('Yearly')" id="tabSpeedYearly" class="portal-seg-btn">Yearly</button>
    </div>

    <div id="mrtgContainer" style="width:100%;">
        <div class="portal-surface" style="padding:14px;">
            <canvas id="usageChartCanvas" style="max-height:260px; width:100%; display:none;"></canvas>
            <img id="mrtgImage" src="{{ route('portal.usage.graph', 'daily') }}" alt="Daily Usage Graph" style="width:100%; height:auto; max-height:260px; border-radius:8px; display:block; margin:0 auto;" onerror="handleImageError(this)">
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
                    <td style="padding:14px 18px; color:#38bdf8;">{{ formatBytes($record->download_bytes) }}</td>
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
                        <span style="color:#38bdf8;">↓ {{ formatBytes($record->download_bytes) }}</span> ·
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
const chartDatasets = @json($chartData ?? []);
let usageChart = null;

function initChartJS(typeKey) {
    const canvas = document.getElementById('usageChartCanvas');
    const imgEl = document.getElementById('mrtgImage');
    if (!canvas) return;
    const data = chartDatasets[typeKey] || { labels: [], download: [], upload: [] };

    if (typeof Chart !== 'undefined') {
        if (imgEl) imgEl.style.display = 'none';
        canvas.style.display = 'block';

        const styles = getComputedStyle(document.documentElement);
        const textCol = styles.getPropertyValue('--text-secondary').trim() || '#94a3b8';
        const gridCol = styles.getPropertyValue('--border-color').trim() || 'rgba(128,128,128,0.12)';

        const ctx = canvas.getContext('2d');
        if (usageChart) usageChart.destroy();

        usageChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    { label: 'Download (GB)', data: data.download, backgroundColor: 'rgba(56, 189, 248, 0.72)', borderColor: '#38bdf8', borderWidth: 1.5, borderRadius: 4, barPercentage: 0.75 },
                    { label: 'Upload (GB)', data: data.upload, backgroundColor: 'rgba(167, 139, 250, 0.72)', borderColor: '#a78bfa', borderWidth: 1.5, borderRadius: 4, barPercentage: 0.75 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { labels: { color: textCol } },
                    tooltip: {
                        callbacks: {
                            label: ctx => {
                                const val = Number(ctx.parsed.y || 0);
                                return val > 0 && val < 0.01
                                    ? `${ctx.dataset.label.replace(' (GB)', '')}: ${(val * 1024).toFixed(2)} MB`
                                    : `${ctx.dataset.label.replace(' (GB)', '')}: ${val.toFixed(2)} GB`;
                            }
                        }
                    }
                },
                scales: {
                    x: { stacked: false, ticks: { color: textCol }, grid: { display: false } },
                    y: { stacked: false, beginAtZero: true, ticks: { color: textCol, callback: v => v + ' GB' }, grid: { color: gridCol } }
                }
            }
        });
    }
}

function handleImageError(img) {
    img.src = img.src.split('?')[0] + '?t=' + Date.now();
}

function switchSpeedGraph(type) {
    ['Daily', 'Weekly', 'Monthly', 'Yearly'].forEach(t => {
        const el = document.getElementById('tabSpeed' + t);
        if (el) el.classList.toggle('active', t === type);
    });
    const typeKey = type.toLowerCase();
    const imgEl = document.getElementById('mrtgImage');
    if (typeof Chart !== 'undefined') {
        initChartJS(typeKey);
    } else if (imgEl) {
        imgEl.src = `/portal/usage/graph/${typeKey}?t=${Date.now()}`;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    initChartJS('daily');
});
</script>
@endsection
