@extends('layouts.app')

@section('title', 'Field Installer App — ABSNET FTTH Drop Activation')

@section('content')
@include('olts.partials.nav')

<div style="max-width:860px;margin:0 auto;">
    <div style="margin-bottom:16px;display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:10px;">
        <div>
            <h1 style="font-size:22px;font-weight:800;margin:0;color:var(--text-primary);"><i class="fas fa-mobile-alt" style="color:var(--accent-green);margin-right:8px;"></i>Mobile Field Installer — FTTH Port Selection</h1>
            <p style="color:var(--text-secondary);margin:4px 0 0;font-size:13px;">Select OLT &rarr; PON Port &rarr; Primary Splitter &rarr; FAT Box &rarr; tap exact Output Port (1–8 / 1–16 / 1–32) connected at site.</p>
        </div>
        <button type="button" class="solt-btn gr" onclick="loadInstallerTree()"><i class="fas fa-sync-alt"></i> Refresh Splitters</button>
    </div>

    <!-- Step 1-4 Cascading Selectors -->
    <div class="solt-card-pad" style="margin-bottom:16px;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px;">
            <div>
                <label class="solt-label">1. Select OLT</label>
                <select id="inst-olt" class="solt-select" onchange="instOltChanged()">
                    <option value="">Loading OLTs…</option>
                </select>
            </div>
            <div>
                <label class="solt-label">2. PON Port</label>
                <select id="inst-pon" class="solt-select" onchange="instPonChanged()">
                    <option value="">Select PON…</option>
                </select>
            </div>
            <div>
                <label class="solt-label">3. Primary Splitter</label>
                <select id="inst-pri" class="solt-select" onchange="instPriChanged()">
                    <option value="">Select Primary…</option>
                </select>
            </div>
            <div>
                <label class="solt-label">4. FAT Box (1:8 / 1:16 / …)</label>
                <select id="inst-fat" class="solt-select" onchange="instFatChanged()">
                    <option value="">Select FAT Box…</option>
                </select>
            </div>
        </div>
        <div id="inst-fat-banner" style="display:none;margin-top:12px;padding:10px 12px;border-radius:8px;background:rgba(56,189,248,.08);border:1px solid rgba(56,189,248,.25);font-size:12.5px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;"></div>
    </div>

    <!-- Step 5 Dynamic Port Grid -->
    <div class="solt-card-pad" id="inst-ports-card" style="display:none;margin-bottom:16px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:8px;">
            <h3 style="margin:0;font-size:15px;font-weight:800;"><i class="fas fa-th" style="color:var(--accent-blue);margin-right:7px;"></i>5. Tap Installed Port on FAT Box</h3>
            <span style="font-size:11.5px;color:var(--text-secondary);">Green = Occupied • Amber = Reserved • Red = Faulty • Dashed = Free</span>
        </div>
        <div id="inst-port-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(145px,1fr));gap:9px;"></div>
    </div>

    <!-- Step 6 Install / Bind Customer Action Panel -->
    <div class="solt-card-pad" id="inst-form-card" style="display:none;border-color:rgba(74,222,128,.45);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
            <h3 style="margin:0;font-size:15px;font-weight:800;color:var(--accent-green);" id="inst-chosen-title">Port Selected</h3>
            <button type="button" class="solt-btn gr" style="padding:4px 9px;" onclick="document.getElementById('inst-form-card').style.display='none';">Close</button>
        </div>
        <form id="inst-submit-form" onsubmit="submitInstallation(event)" style="display:flex;flex-direction:column;gap:12px;">
            <input type="hidden" id="inst-sel-port">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div>
                    <label class="solt-label">Installation Action</label>
                    <select id="inst-mode" class="solt-select">
                        <option value="install">Complete Installation (Bind Customer / ONT)</option>
                        <option value="reserve">Reserve Port (Drop Planned / Order Pending)</option>
                    </select>
                </div>
                <div>
                    <label class="solt-label">Customer / Port Label</label>
                    <input type="text" id="inst-label" class="solt-input" maxlength="60" placeholder="e.g. Tariq House / Lane 2">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div>
                    <label class="solt-label">Select Discovered / Existing ONU</label>
                    <select id="inst-onu-id" class="solt-select" onchange="if(this.value){document.getElementById('inst-serial').value='';}">
                        <option value="">— Optional / Enter Serial Below —</option>
                        @foreach($onus as $o)
                            <option value="{{ $o->id }}">{{ $o->serial_number }} ({{ $o->status === 'unauthorized' ? 'UNCONF' : strtoupper($o->oper_status ?? 'ok') }}{{ $o->subscriber ? ' • ' . $o->subscriber->full_name : '' }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="solt-label">Or Scan / Type ONT Serial</label>
                    <input type="text" id="inst-serial" class="solt-input" style="font-family:monospace;text-transform:uppercase;" placeholder="e.g. ALCLB2D1DB1D">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1.3fr 1fr 1fr;gap:12px;">
                <div>
                    <label class="solt-label">Subscriber</label>
                    <select id="inst-sub-id" class="solt-select">
                        <option value="">— Select Subscriber —</option>
                        @foreach($subscribers as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->full_name }}{{ $sub->pppoe_username ? ' (' . $sub->pppoe_username . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="solt-label">Drop Cable (meters)</label>
                    <input type="number" id="inst-meters" class="solt-input" min="1" max="5000" placeholder="e.g. 90">
                </div>
                <div>
                    <label class="solt-label">OPM Signal Check (dBm)</label>
                    <input type="number" step="0.1" id="inst-opm" class="solt-input" min="-45" max="10" placeholder="e.g. -19.5">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1.6fr 1fr 1fr auto;gap:10px;align-items:end;">
                <div><label class="solt-label">Installer Field Note</label><input type="text" id="inst-note" class="solt-input" maxlength="80" placeholder="e.g. Pole 8 splice OK"></div>
                <div><label class="solt-label">GPS Lat</label><input type="text" id="inst-lat" class="solt-input" placeholder="optional"></div>
                <div><label class="solt-label">GPS Lng</label><input type="text" id="inst-lng" class="solt-input" placeholder="optional"></div>
                <button type="button" class="solt-btn bl" onclick="grabGps()"><i class="fas fa-location-arrow"></i> GPS</button>
            </div>
            <div id="inst-feedback" style="display:none;padding:10px;border-radius:8px;font-size:13px;"></div>
            <button type="submit" id="inst-save-btn" class="solt-btn primary" style="justify-content:center;padding:12px;font-size:14px;">
                <i class="fas fa-check-circle"></i> Save Port Installation
            </button>
        </form>
    </div>
</div>

<script>
window.__instTree = [];
window.__instActiveFat = null;

async function loadInstallerTree() {
    var res = await fetch('{{ url('/api/installer/tree') }}', { headers: { 'Accept': 'application/json' } });
    var d = await res.json();
    window.__instTree = d.olts || [];
    var oltSel = document.getElementById('inst-olt');
    var prev = oltSel.value;
    oltSel.innerHTML = '<option value="">— Choose OLT —</option>';
    window.__instTree.forEach(function (o) {
        var opt = document.createElement('option');
        opt.value = o.id;
        opt.textContent = o.name + ' (' + o.pon_ports.length + ' PONs)';
        oltSel.appendChild(opt);
    });
    if (prev) oltSel.value = prev;
    else if (window.__instTree.length === 1) oltSel.value = String(window.__instTree[0].id);
    instOltChanged();
}

function instOltChanged() {
    var id = document.getElementById('inst-olt').value;
    var olt = window.__instTree.find(function (o) { return String(o.id) === String(id); });
    var ponSel = document.getElementById('inst-pon');
    ponSel.innerHTML = '<option value="">— Choose PON Port —</option>';
    if (olt) {
        olt.pon_ports.forEach(function (p) {
            var opt = document.createElement('option');
            opt.value = p.id;
            opt.textContent = 'Port ' + p.port_number + (p.description ? ' — ' + p.description : '') + ' (' + p.name + ')';
            ponSel.appendChild(opt);
        });
    }
    instPonChanged();
}

function instPonChanged() {
    var oid = document.getElementById('inst-olt').value;
    var pid = document.getElementById('inst-pon').value;
    var olt = window.__instTree.find(function (o) { return String(o.id) === String(oid); });
    var pon = olt ? olt.pon_ports.find(function (p) { return String(p.id) === String(pid); }) : null;
    var priSel = document.getElementById('inst-pri');
    priSel.innerHTML = '<option value="">— Choose Primary —</option>';
    if (pon) {
        pon.primaries.forEach(function (pr) {
            var opt = document.createElement('option');
            opt.value = pr.id;
            opt.textContent = pr.name + ' (' + pr.splitter_type + ' • ' + pr.fats.length + ' FATs)';
            priSel.appendChild(opt);
        });
        if (pon.unlinked_fats && pon.unlinked_fats.length) {
            var uOpt = document.createElement('option');
            uOpt.value = '__unlinked';
            uOpt.textContent = 'Standalone / Direct FATs (' + pon.unlinked_fats.length + ')';
            priSel.appendChild(uOpt);
        }
        if (pon.primaries.length === 1) priSel.value = String(pon.primaries[0].id);
        else if (pon.primaries.length === 0 && pon.unlinked_fats && pon.unlinked_fats.length) priSel.value = '__unlinked';
    }
    instPriChanged();
}

function instPriChanged() {
    var oid = document.getElementById('inst-olt').value;
    var pid = document.getElementById('inst-pon').value;
    var prid = document.getElementById('inst-pri').value;
    var olt = window.__instTree.find(function (o) { return String(o.id) === String(oid); });
    var pon = olt ? olt.pon_ports.find(function (p) { return String(p.id) === String(pid); }) : null;
    var fatSel = document.getElementById('inst-fat');
    fatSel.innerHTML = '<option value="">— Choose FAT Box —</option>';
    var fats = [];
    if (pon) {
        if (prid === '__unlinked') fats = pon.unlinked_fats || [];
        else {
            var pri = pon.primaries.find(function (pr) { return String(pr.id) === String(prid); });
            if (pri) fats = pri.fats || [];
        }
    }
    fats.forEach(function (f) {
        var opt = document.createElement('option');
        opt.value = f.id;
        var legPrefix = f.parent_port ? ('Leg #' + f.parent_port + ' → ') : '';
        opt.textContent = legPrefix + (f.fat_name || f.name) + ' [' + f.splitter_type + ' • ' + f.feasibility.free + '/' + f.total_ports + ' free]';
        fatSel.appendChild(opt);
    });
    if (fats.length === 1) fatSel.value = String(fats[0].id);
    instFatChanged();
}

async function instFatChanged() {
    var fid = document.getElementById('inst-fat').value;
    var card = document.getElementById('inst-ports-card');
    var banner = document.getElementById('inst-fat-banner');
    document.getElementById('inst-form-card').style.display = 'none';
    if (!fid) {
        card.style.display = 'none';
        banner.style.display = 'none';
        return;
    }
    var res = await fetch('{{ url('/api/installer/fats') }}/' + fid + '/ports', { headers: { 'Accept': 'application/json' } });
    var d = await res.json();
    if (!d || d.status !== 'ok') return;
    window.__instActiveFat = d.fat;
    banner.style.display = 'flex';
    banner.innerHTML = '<div><strong>' + (d.fat.fat_name || d.fat.name) + '</strong> (' + d.fat.splitter_type + ' &rarr; ' + d.fat.total_ports + ' ports)'
        + (d.fat.primary_name ? ' &bull; Primary: <strong>' + d.fat.primary_name + '</strong> Leg #' + (d.fat.primary_leg || '?') : '')
        + (d.fat.fat_location ? ' &bull; ' + d.fat.fat_location : '') + '</div>'
        + '<div><span class="solt-pill g">' + d.fat.feasibility.free + ' Free</span> <span class="solt-pill b">' + d.fat.feasibility.used + ' Used</span></div>';

    var grid = document.getElementById('inst-port-grid');
    grid.innerHTML = '';
    d.ports.forEach(function (pt) {
        var btn = document.createElement('button');
        btn.type = 'button';
        var isFaulty = pt.state === 'faulty';
        var isOcc = pt.state === 'occupied';
        var isRes = pt.state === 'reserved';
        var col = isOcc ? 'rgba(34,197,94,.45)' : (isFaulty ? 'rgba(239,68,68,.5)' : (isRes ? 'rgba(251,191,36,.5)' : 'var(--border-color)'));
        var bg = isOcc ? 'rgba(34,197,94,.1)' : (isFaulty ? 'rgba(239,68,68,.08)' : (isRes ? 'rgba(251,191,36,.08)' : 'rgba(255,255,255,.02)'));
        btn.style.cssText = 'text-align:left;padding:10px;border-radius:8px;border:1px ' + (pt.state === 'free' ? 'dashed' : 'solid') + ' ' + col + ';background:' + bg + ';color:var(--text-primary);cursor:' + (isFaulty ? 'not-allowed' : 'pointer') + ';font-size:12px;';
        if (isFaulty) btn.disabled = true;
        btn.innerHTML = '<div style="font-weight:800;color:' + (isOcc ? '#4ade80' : (isFaulty ? '#f87171' : (isRes ? '#fbbf24' : '#38bdf8'))) + ';">Port ' + pt.port + (pt.label ? ' — ' + escapeHtml(pt.label) : '') + '</div>'
            + '<div style="font-size:11px;color:var(--text-secondary);margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">'
            + (isOcc ? ((pt.subscriber_name || pt.onu_serial) + (pt.rx_power ? ' • ' + pt.rx_power : '')) : (isFaulty ? 'FAULTY (Blocked)' : (isRes ? 'RESERVED' + (pt.note ? ' • ' + pt.note : '') : 'Tap to install')))
            + '</div>';
        if (!isFaulty) {
            btn.onclick = function () { selectInstallPort(pt); };
        }
        grid.appendChild(btn);
    });
    card.style.display = 'block';
}

function escapeHtml(s) {
    return String(s || '').replace(/[&<>"']/g, function (m) {
        return ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' })[m];
    });
}

function selectInstallPort(pt) {
    document.getElementById('inst-sel-port').value = pt.port;
    document.getElementById('inst-chosen-title').textContent = (window.__instActiveFat.fat_name || window.__instActiveFat.name) + ' • Port #' + pt.port + ' (' + window.__instActiveFat.splitter_type + ')';
    document.getElementById('inst-label').value = pt.label || '';
    document.getElementById('inst-onu-id').value = pt.onu_id ? String(pt.onu_id) : '';
    document.getElementById('inst-sub-id').value = pt.subscriber_id ? String(pt.subscriber_id) : '';
    document.getElementById('inst-feedback').style.display = 'none';
    document.getElementById('inst-form-card').style.display = 'block';
    document.getElementById('inst-form-card').scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function grabGps() {
    if (!navigator.geolocation) return;
    navigator.geolocation.getCurrentPosition(function (pos) {
        document.getElementById('inst-lat').value = pos.coords.latitude.toFixed(6);
        document.getElementById('inst-lng').value = pos.coords.longitude.toFixed(6);
    });
}

async function submitInstallation(ev) {
    ev.preventDefault();
    var fid = document.getElementById('inst-fat').value;
    var pnum = document.getElementById('inst-sel-port').value;
    var fb = document.getElementById('inst-feedback');
    var btn = document.getElementById('inst-save-btn');
    btn.disabled = true;
    try {
        var payload = {
            odb_id: parseInt(fid, 10),
            odb_port: parseInt(pnum, 10),
            mode: document.getElementById('inst-mode').value,
            port_label: document.getElementById('inst-label').value,
            onu_id: document.getElementById('inst-onu-id').value || null,
            serial_number: document.getElementById('inst-serial').value,
            subscriber_id: document.getElementById('inst-sub-id').value || null,
            drop_meters: document.getElementById('inst-meters').value || null,
            opm_dbm: document.getElementById('inst-opm').value || null,
            drop_note: document.getElementById('inst-note').value,
            latitude: document.getElementById('inst-lat').value || null,
            longitude: document.getElementById('inst-lng').value || null
        };
        var res = await fetch('{{ url('/api/installer/install') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify(payload)
        });
        var d = await res.json();
        fb.style.display = 'block';
        if (!res.ok || d.status !== 'ok') {
            fb.style.background = 'rgba(239,68,68,.12)';
            fb.style.color = '#f87171';
            fb.textContent = d.message || 'Installation failed.';
        } else {
            fb.style.background = 'rgba(34,197,94,.12)';
            fb.style.color = '#4ade80';
            fb.textContent = d.message;
            if (typeof toast === 'function') toast(d.message, false);
            await instFatChanged();
        }
    } finally {
        btn.disabled = false;
    }
}

loadInstallerTree();
</script>
@endsection
