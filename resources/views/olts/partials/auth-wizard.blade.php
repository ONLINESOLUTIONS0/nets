<div id="smartAuthModal" class="solt-modal-bg">
    <div class="solt-modal" style="width:660px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <div>
                <h3 style="margin:0;font-size:17px;color:var(--text-primary);"><i class="fas fa-magic" style="color:var(--accent-green);margin-right:8px;"></i>SmartOLT Authorize ONU Wizard</h3>
                <div id="wiz-subtitle" style="font-size:12px;color:var(--text-secondary);margin-top:3px;"></div>
            </div>
            <button type="button" onclick="closeSmartAuthWizard()" style="background:none;border:none;color:var(--text-secondary);font-size:18px;cursor:pointer;"><i class="fas fa-times"></i></button>
        </div>

        <form id="smartAuthForm" method="POST">
            @csrf
            @if(isset($presets) && $presets->count() > 0)
            <div style="margin-bottom:14px;padding:10px 12px;border-radius:8px;background:rgba(56,189,248,.07);border:1px solid rgba(56,189,248,.2);">
                <label class="solt-label" style="color:var(--accent-blue);">Apply Authorization Preset (Optional)</label>
                <select id="wiz-preset" class="solt-select" onchange="applyAuthPreset(this)">
                    <option value="">— Manual Configuration —</option>
                    @foreach($presets as $preset)
                        <option value="{{ $preset->id }}"
                            data-zone="{{ $preset->zone_id }}"
                            data-type="{{ $preset->onu_type_id }}"
                            data-mode="{{ $preset->connection_mode }}"
                            data-wan="{{ $preset->wan_mode }}"
                            data-vlan="{{ $preset->vlan_id }}"
                            data-down="{{ $preset->download_profile }}"
                            data-up="{{ $preset->upload_profile }}"
                            data-tr069="{{ $preset->tr069_enabled ? '1' : '0' }}">
                            {{ $preset->name }} ({{ $preset->connection_mode }} • VLAN {{ $preset->vlan_id }} • {{ $preset->download_profile }})
                        </option>
                    @endforeach
                </select>
            </div>
            @endif

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="solt-label">Subscriber Account</label>
                    <select name="subscriber_id" id="wiz-subscriber" class="solt-select">
                        <option value="">— Unassigned / Assign Later —</option>
                        @foreach($subscribers as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->full_name }}{{ $sub->pppoe_username ? ' (' . $sub->pppoe_username . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="solt-label">ONU Label / Name</label>
                    <input type="text" name="name" id="wiz-name" class="solt-input" placeholder="e.g. House 42 - Ali">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="solt-label">ONU Type / Model</label>
                    <select name="onu_type_id" id="wiz-onu-type" class="solt-select">
                        <option value="">— Auto Detect —</option>
                        @foreach($onuTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->vendor }} {{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="solt-label">Zone</label>
                    <select name="zone_id" id="wiz-zone" class="solt-select">
                        <option value="">— Select Zone —</option>
                        @foreach($zones as $z)
                            <option value="{{ $z->id }}">{{ $z->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="solt-label">ONT ID (Optional)</label>
                    <input type="number" name="ont_id" id="wiz-ont-id" class="solt-input" min="1" max="128" placeholder="Auto (Lowest Free)">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:2fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="solt-label">ODB / FAT Splitter (ABSNET Drop Box)</label>
                    <select name="odb_id" id="wiz-odb" class="solt-select" onchange="wizFillOdbPorts()">
                        <option value="">— None —</option>
                        @foreach($odbs as $odb)
                            @php $feas = $odb->feasibilitySummary(); @endphp
                            <option value="{{ $odb->id }}" data-olt="{{ $odb->olt_id }}" data-port="{{ $odb->ponPort->name ?? '' }}" data-role="{{ $odb->splitter_role ?? 'fat' }}" data-total="{{ $odb->total_ports }}" data-labels="{{ json_encode($odb->port_labels ?: new \stdClass) }}" data-meta="{{ json_encode($odb->port_meta ?: new \stdClass) }}" data-used="{{ $odb->onus->pluck('odb_port')->filter()->implode(',') }}">{{ $odb->splitter_role === 'primary' ? '[Primary] ' : ($odb->parent ? $odb->parent->name . ($odb->parent_port ? ' P' . $odb->parent_port : '') . ' → ' : '') }}{{ $odb->name }} ({{ $odb->splitter_type }} • {{ $feas['free'] }} free{{ $feas['reserved'] ? ', ' . $feas['reserved'] . ' res' : '' }}{{ $feas['faulty'] ? ', ' . $feas['faulty'] . ' faulty' : '' }}){{ $odb->fat_name ? ' • ' . $odb->fat_name : '' }}{{ $odb->fat_location ? ' • ' . $odb->fat_location : '' }}{{ $odb->install_status !== 'installed' ? ' • not installed' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="solt-label">Splitter Port #</label>
                    <input type="hidden" id="wiz-odb-port-ph" value="">
                    <select name="odb_port" id="wiz-odb-port" class="solt-select"><option value="">— choose splitter first —</option></select>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="solt-label">ONU Mode</label>
                    <select name="connection_mode" id="wiz-mode" class="solt-select">
                        <option value="Route">Route (RGW)</option>
                        <option value="Bridge">Bridge (SFU)</option>
                    </select>
                </div>
                <div>
                    <label class="solt-label">WAN Mode</label>
                    <select name="wan_mode" id="wiz-wan" class="solt-select">
                        <option value="pppoe">PPPoE</option>
                        <option value="dhcp">DHCP / IPoE</option>
                        <option value="static">Static IP</option>
                        <option value="bridge">Bridge</option>
                    </select>
                </div>
                <div>
                    <label class="solt-label">User VLAN</label>
                    <input type="number" name="vlan" id="wiz-vlan" class="solt-input" value="{{ $vlans->firstWhere('is_default', true)->vlan_id ?? 4002 }}" min="1" max="4094" required>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                <div>
                    <label class="solt-label">Download Speed Profile</label>
                    <select name="download_profile" id="wiz-down" class="solt-select">
                        @foreach($speedProfiles as $sp)
                            <option value="{{ $sp->name }}" {{ $sp->is_default ? 'selected' : '' }}>{{ $sp->name }} ({{ $sp->olt_profile_name }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="solt-label">Upload Speed Profile</label>
                    <select name="upload_profile" id="wiz-up" class="solt-select">
                        @foreach($speedProfiles as $sp)
                            <option value="{{ $sp->name }}" {{ $sp->is_default ? 'selected' : '' }}>{{ $sp->name }} ({{ $sp->olt_profile_name }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="display:flex;gap:18px;flex-wrap:wrap;margin-bottom:14px;font-size:12.5px;color:var(--text-primary);">
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" name="tr069_enabled" id="wiz-tr069" value="1" checked> TR-069 / ACS Mgmt</label>
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" name="voip_enabled" value="1"> VoIP Service</label>
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" name="catv_enabled" value="1"> CATV RF Port</label>
            </div>

            @if(!\App\Services\OltSettings::isLive())
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:14px;padding:10px 12px;border-radius:8px;background:rgba(251,191,36,.10);border:1px solid rgba(251,191,36,.35);font-size:12px;color:var(--accent-amber);">
                <span><i class="fas fa-shield-alt"></i> <strong>SAFE MODE (Dry-Run) is ON:</strong> clicking Authorize will only preview commands and will not configure the OLT.</span>
                <a href="{{ route('olts.settings', ['tab' => 'automation']) }}" style="color:var(--accent-amber);font-weight:700;white-space:nowrap;">Enable Live Mode →</a>
            </div>
            @endif

            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" onclick="closeSmartAuthWizard()" class="solt-btn gr">Cancel</button>
                <button type="submit" class="solt-btn primary" style="padding:10px 20px;">
                    @if(\App\Services\OltSettings::isLive())
                        <i class="fas fa-check-circle"></i> Authorize &amp; Provision on OLT
                    @else
                        <i class="fas fa-vial"></i> Preview Authorize (Dry-Run)
                    @endif
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function wizFillOdbPorts() {
    var sel = document.getElementById('wiz-odb'), ps = document.getElementById('wiz-odb-port');
    ps.innerHTML = '<option value="">— splitter port —</option>';
    var o = sel.options[sel.selectedIndex];
    if (!o || !o.value) { ps.innerHTML = '<option value="">— choose splitter first —</option>'; return; }
    var total = parseInt(o.dataset.total || '16', 10), labels = {}, meta = {}, used = (o.dataset.used || '').split(',').filter(Boolean);
    try { labels = JSON.parse(o.dataset.labels || '{}'); } catch (e) {}
    try { meta = JSON.parse(o.dataset.meta || '{}'); } catch (e) {}
    for (var n = 1; n <= total; n++) {
        var opt = document.createElement('option');
        opt.value = n;
        var inUse = used.indexOf(String(n)) !== -1;
        var m = meta[n] || meta[String(n)] || {};
        var st = inUse ? 'used' : (m.state || 'free');
        var suffix = inUse ? '  (in use)' : (st === 'faulty' ? '  (FAULTY)' : (st === 'reserved' ? '  (Reserved' + (m.note ? ': ' + m.note : '') + ')' : ''));
        opt.textContent = 'Port ' + n + (labels[n] ? ' — ' + labels[n] : '') + suffix;
        if (inUse || st === 'faulty') opt.disabled = true;
        ps.appendChild(opt);
    }
}
function openSmartAuthWizard(btnOrData) {
    var d = btnOrData.dataset ? btnOrData.dataset : btnOrData;
    var form = document.getElementById('smartAuthForm');
    form.action = '{{ url("/olts") }}/' + d.oltId + '/authorize-onu/' + d.onuId;
    document.getElementById('wiz-subtitle').textContent = (d.oltName || 'OLT') + ' • ' + (d.ponPort || '') + ' • SN: ' + (d.serial || '');
    if (d.subId) document.getElementById('wiz-subscriber').value = d.subId;
    else document.getElementById('wiz-subscriber').value = '';
    var nameInput = document.getElementById('wiz-name');
    if (nameInput) nameInput.value = d.name || '';
    if (d.typeId) document.getElementById('wiz-onu-type').value = d.typeId;
    // only offer the splitters that belong to this ONU's OLT and PON port (plus unassigned ones)
    var sel = document.getElementById('wiz-odb');
    sel.value = '';
    Array.prototype.forEach.call(sel.options, function (o) {
        if (!o.value) return;
        var ok = (!o.dataset.olt || o.dataset.olt === String(d.oltId)) && (!o.dataset.port || o.dataset.port === (d.ponPort || ''));
        o.hidden = !ok; o.disabled = !ok;
    });
    wizFillOdbPorts();
    document.getElementById('smartAuthModal').classList.add('show');
}
function closeSmartAuthWizard() {
    document.getElementById('smartAuthModal').classList.remove('show');
}
function applyAuthPreset(sel) {
    var opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    if (opt.dataset.zone) document.getElementById('wiz-zone').value = opt.dataset.zone;
    if (opt.dataset.type) document.getElementById('wiz-onu-type').value = opt.dataset.type;
    if (opt.dataset.mode) document.getElementById('wiz-mode').value = opt.dataset.mode;
    if (opt.dataset.wan) document.getElementById('wiz-wan').value = opt.dataset.wan;
    if (opt.dataset.vlan) document.getElementById('wiz-vlan').value = opt.dataset.vlan;
    if (opt.dataset.down) document.getElementById('wiz-down').value = opt.dataset.down;
    if (opt.dataset.up) document.getElementById('wiz-up').value = opt.dataset.up;
    document.getElementById('wiz-tr069').checked = (opt.dataset.tr069 === '1');
}
</script>
