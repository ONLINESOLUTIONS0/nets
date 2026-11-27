@extends('portal.layouts.app')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
    <div>
        <h2 style="margin:0; font-size:1.8rem;">Data & Speed Usage</h2>
        <div style="color:var(--text-secondary); margin-top:4px;">Monitor your real-time speed and historical bandwidth usage.</div>
    </div>
</div>

@php
    function formatBytes($bytes) {
        if ($bytes == 0) return '0 B';
        $k = 1024;
        $sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = floor(log($bytes) / log($k));
        return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
    }
@endphp

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:24px; margin-bottom:24px;">
    <div class="card" style="display:flex; align-items:center; gap:16px;">
        <div style="width:48px; height:48px; background:rgba(96, 165, 250, 0.1); border-radius:12px; display:flex; align-items:center; justify-content:center; color:#60a5fa; font-size:1.5rem;">
            <i class="fas fa-download"></i>
        </div>
        <div>
            <div style="color:var(--text-secondary); font-size:0.9rem;">Downloaded ({{ \Carbon\Carbon::parse($currentMonth)->format('F Y') }})</div>
            <div style="font-size:1.5rem; font-weight:700;">{{ formatBytes($totalDownload) }}</div>
        </div>
    </div>
    
    <div class="card" style="display:flex; align-items:center; gap:16px;">
        <div style="width:48px; height:48px; background:rgba(52, 211, 153, 0.1); border-radius:12px; display:flex; align-items:center; justify-content:center; color:#34d399; font-size:1.5rem;">
            <i class="fas fa-upload"></i>
        </div>
        <div>
            <div style="color:var(--text-secondary); font-size:0.9rem;">Uploaded ({{ \Carbon\Carbon::parse($currentMonth)->format('F Y') }})</div>
            <div style="font-size:1.5rem; font-weight:700;">{{ formatBytes($totalUpload) }}</div>
        </div>
    </div>
    
    <div class="card" style="display:flex; align-items:center; gap:16px;">
        <div style="width:48px; height:48px; background:rgba(167, 139, 250, 0.1); border-radius:12px; display:flex; align-items:center; justify-content:center; color:#a78bfa; font-size:1.5rem;">
            <i class="fas fa-chart-pie"></i>
        </div>
        <div>
            <div style="color:var(--text-secondary); font-size:0.9rem;">Total Usage ({{ \Carbon\Carbon::parse($currentMonth)->format('F Y') }})</div>
            <div style="font-size:1.5rem; font-weight:700;">{{ formatBytes($totalUsage) }}</div>
        </div>
    </div>
</div>

<div class="card" style="padding:0; overflow:hidden;">
    <div style="display:flex; border-bottom:1px solid rgba(255,255,255,0.05); background:rgba(0,0,0,0.2);">
        <button onclick="switchSpeedGraph('Daily')" id="tabSpeedDaily" style="flex:1; background:transparent; color:#fff; border:none; padding:16px; cursor:pointer; font-weight:600; font-size:0.95rem; border-bottom:2px solid var(--accent-blue); transition:0.2s;">Daily</button>
        <button onclick="switchSpeedGraph('Weekly')" id="tabSpeedWeekly" style="flex:1; background:transparent; color:var(--text-secondary); border:none; padding:16px; cursor:pointer; font-weight:600; font-size:0.95rem; border-bottom:2px solid transparent; transition:0.2s;">Weekly</button>
        <button onclick="switchSpeedGraph('Monthly')" id="tabSpeedMonthly" style="flex:1; background:transparent; color:var(--text-secondary); border:none; padding:16px; cursor:pointer; font-weight:600; font-size:0.95rem; border-bottom:2px solid transparent; transition:0.2s;">Monthly</button>
        <button onclick="switchSpeedGraph('Yearly')" id="tabSpeedYearly" style="flex:1; background:transparent; color:var(--text-secondary); border:none; padding:16px; cursor:pointer; font-weight:600; font-size:0.95rem; border-bottom:2px solid transparent; transition:0.2s;">Yearly</button>
    </div>
    
    <div style="padding:24px; text-align:center; min-height:320px; display:flex; align-items:center; justify-content:center;">
        
        <div id="mrtgContainer" style="width:100%;">
            <div style="color:var(--text-secondary); margin-bottom:16px; font-size:0.9rem;">
                <i class="fas fa-chart-bar" style="color:var(--accent-blue);"></i> Real-time & Historical Bandwidth Usage Monitor
            </div>
            
            <div style="background:rgba(15,23,42,0.8); border-radius:12px; padding:20px; border:1px solid rgba(255,255,255,0.1); width: 100%; box-sizing:border-box;">
                <canvas id="usageChartCanvas" style="max-height: 280px; width: 100%; display:none;"></canvas>
                <img id="mrtgImage" src="{{ route('portal.usage.graph', 'daily') }}" alt="Daily Usage Graph" style="width:100%; height:auto; max-height:280px; border-radius:4px; display:block; margin: 0 auto;" onerror="handleImageError(this)">
            </div>
        </div>
    </div>
</div>

<div class="card" style="padding:0; overflow:hidden; margin-top: 24px;">
    <div style="padding:20px; border-bottom:1px solid rgba(255,255,255,0.05); background:rgba(0,0,0,0.2);">
        <h3 style="margin:0; font-size:1.2rem;">Date-wise Data Usage</h3>
    </div>
    <div style="padding: 0;">
        @if($usageRecords->count() > 0)
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); color: #94a3b8; font-size: 13px;">
                    <th style="padding: 16px 20px;">Date</th>
                    <th style="padding: 16px 20px;">Download</th>
                    <th style="padding: 16px 20px;">Upload</th>
                    <th style="padding: 16px 20px;">Total Usage</th>
                </tr>
            </thead>
            <tbody>
                @foreach($usageRecords as $record)
                <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                    <td style="padding: 16px 20px; color: white;">{{ \Carbon\Carbon::parse($record->date)->format('M d, Y') }}</td>
                    <td style="padding: 16px 20px; color: #60a5fa;">{{ formatBytes($record->download_bytes) }}</td>
                    <td style="padding: 16px 20px; color: #34d399;">{{ formatBytes($record->upload_bytes) }}</td>
                    <td style="padding: 16px 20px; color: #a78bfa; font-weight: 500;">{{ formatBytes($record->total_bytes) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <div style="padding: 30px; text-align: center; color: var(--text-secondary);">
            No usage data found for this month.
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const chartDatasets = @json($chartData ?? []);
let usageChart = null;

function initChartJS(typeKey) {
    const canvas = document.getElementById('usageChartCanvas');
    const imgEl = document.getElementById('mrtgImage');
    if (!canvas) return;

    const data = chartDatasets[typeKey] || { labels: [], download: [], upload: [] };

    if (typeof Chart !== 'undefined') {
        imgEl.style.display = 'none';
        canvas.style.display = 'block';

        const ctx = canvas.getContext('2d');
        if (usageChart) usageChart.destroy();

        usageChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Download (GB)',
                        data: data.download,
                        backgroundColor: 'rgba(96, 165, 250, 0.7)',
                        borderColor: '#60a5fa',
                        borderWidth: 1,
                        borderRadius: 4
                    },
                    {
                        label: 'Upload (GB)',
                        data: data.upload,
                        backgroundColor: 'rgba(52, 211, 153, 0.7)',
                        borderColor: '#34d399',
                        borderWidth: 1,
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: { color: '#cbd5e1' }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.parsed.y + ' GB';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: { color: '#94a3b8' },
                        grid: { color: 'rgba(255,255,255,0.05)' }
                    },
                    y: {
                        ticks: { color: '#94a3b8' },
                        grid: { color: 'rgba(255,255,255,0.05)' }
                    }
                }
            }
        });
    }
}

function handleImageError(img) {
    const cacheBuster = new Date().getTime();
    img.src = img.src.split('?')[0] + '?t=' + cacheBuster;
}

function switchSpeedGraph(type) {
    const tabs = ['Daily', 'Weekly', 'Monthly', 'Yearly'];
    tabs.forEach(t => {
        const el = document.getElementById('tabSpeed' + t);
        if (el) {
            el.style.color = 'var(--text-secondary)';
            el.style.borderBottomColor = 'transparent';
        }
    });

    const activeEl = document.getElementById('tabSpeed' + type);
    if (activeEl) {
        activeEl.style.color = '#fff';
        activeEl.style.borderBottomColor = 'var(--accent-blue)';
    }

    const typeKey = type.toLowerCase();
    const imgEl = document.getElementById('mrtgImage');
    
    if (typeof Chart !== 'undefined') {
        initChartJS(typeKey);
    } else if (imgEl) {
        const cacheBuster = new Date().getTime();
        imgEl.src = `/portal/usage/graph/${typeKey}?t=${cacheBuster}`;
        imgEl.alt = `${type} Usage Graph`;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    initChartJS('daily');
});
</script>
@endpush
@endsection
