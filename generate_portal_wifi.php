<?php

$showContent = file_get_contents('tmp_show.blade.php');

// Extract WiFi Grid (lines 271 to 428 approx)
preg_match('/<div class="glass-card"[^>]*>\s*<h3[^>]*>.*?Wi-Fi Settings<\/h3>.*?<\/div>\s*<\/div>\s*<!-- PANE: LAN/s', $showContent, $wifiMatch);
$wifiHtml = str_replace('<!-- PANE: LAN', '', $wifiMatch[0]);

// Extract Hosts Grid (lines 662 to 702 approx)
preg_match('/<div id="pane-hosts" class="tab-pane">\s*<div class="glass-card"[^>]*>\s*<h3[^>]*>.*?Associated Hosts<\/h3>.*?<\/div>\s*<\/div>/s', $showContent, $hostsMatch);
$hostsHtml = $hostsMatch[0];
$hostsHtml = str_replace('id="pane-hosts" class="tab-pane"', 'style="margin-top: 24px;"', $hostsHtml);

// Extract JS
preg_match('/function saveWiFi\(band\) \{.*?\}/s', $showContent, $js1);
preg_match('/function toggleWiFiSettings\(band\) \{.*?\}/s', $showContent, $js2);
preg_match('/function toggleBlockHost\(btn, mac\) \{.*?\}/s', $showContent, $js3);

$js = $js1[0] . "\n\n" . $js2[0] . "\n\n" . $js3[0];


$newPortalContent = <<<HTML
@extends('portal.layouts.app')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
    <div>
        <h2 style="margin:0; font-size:1.8rem;">WiFi & Devices</h2>
        <div style="color:var(--text-secondary); margin-top:4px;">Manage your home network settings and associated devices.</div>
    </div>
</div>

@if(session('success'))
    <div style="background:rgba(16,185,129,0.1); border-left:4px solid var(--success); color:var(--success); padding:16px; border-radius:8px; margin-bottom:24px;">
        <i class="fas fa-check-circle"></i> {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div style="background:rgba(239, 68, 68, 0.1); border-left:4px solid var(--danger); color:#fca5a5; padding:16px; border-radius:8px; margin-bottom:24px;">
        <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
    </div>
@endif

@if(\$errors->any())
    <div style="background:rgba(239, 68, 68, 0.1); border-left:4px solid var(--danger); color:#fca5a5; padding:16px; border-radius:8px; margin-bottom:24px;">
        <i class="fas fa-exclamation-triangle"></i> {{ \$errors->first() }}
    </div>
@endif

@if(!\$acsDevice)
<div class="card" style="text-align:center; padding:48px 24px;">
    <i class="fas fa-router" style="font-size:3rem; color:var(--text-secondary); margin-bottom:16px; opacity:0.5;"></i>
    <h3 style="margin-bottom:8px;">No Router Linked</h3>
    <p style="color:var(--text-secondary); font-size:0.95rem; max-width:400px; margin:0 auto;">Your account currently does not have a managed router linked to it. Please contact support to link your device.</p>
</div>
@else

    <!-- WI-FI GRID -->
    $wifiHtml

    <!-- ASSOCIATED HOSTS -->
    $hostsHtml

    <!-- COMMAND FORM -->
    <form id="commandForm" action="{{ route('portal.wifi.update') }}" method="POST" style="display: none;">
        @csrf
        <input type="hidden" name="command" id="commandInput" value="">
        <input type="hidden" name="payload" id="payloadInput" value="">
    </form>

    <script>
    $js
    </script>
@endif

@endsection
HTML;

file_put_contents('resources/views/portal/wifi/index.blade.php', $newPortalContent);

echo "Done.";
