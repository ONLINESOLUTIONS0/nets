<div id="odbPortsModal" class="solt-modal-bg">
    <div class="solt-modal" style="width:760px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
            <h3 style="margin:0;"><i class="fas fa-sitemap" style="color:var(--accent-blue);margin-right:7px;"></i>Splitter Output Ports, Drop Names &amp; Feasibility</h3>
            <button type="button" onclick="document.getElementById('odbPortsModal').classList.remove('show')" style="background:none;border:none;color:var(--text-secondary);font-size:18px;cursor:pointer;"><i class="fas fa-times"></i></button>
        </div>
        <div id="odbPortsTitle" style="font-family:monospace;color:var(--accent-blue);font-size:13px;margin-bottom:10px;"></div>
        <form id="odbPortsForm" method="POST">
            @csrf
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:12px;padding:10px;border-radius:8px;background:rgba(0,0,0,.18);">
                <span style="font-size:12px;color:var(--text-secondary);">Quick fill:</span>
                <input type="text" id="odbPortsPrefix" class="solt-input" style="max-width:200px;" placeholder="Prefix, e.g. FAT / Lane / House">
                <button type="button" class="solt-btn gr" onclick="odbPortsFill()">Fill "Prefix 1 &hellip; N"</button>
                <button type="button" class="solt-btn gr" onclick="odbPortsClear()">Clear names</button>
                <span style="margin-left:auto;font-size:11px;color:var(--text-secondary);">Mark bad legs <strong>Faulty</strong> or pending work orders <strong>Reserved</strong></span>
            </div>
            <div id="odbPortsGrid" style="display:grid;grid-template-columns:1fr 1fr;gap:10px 14px;max-height:54vh;overflow-y:auto;padding-right:4px;"></div>
            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:14px;">
                <button type="button" class="solt-btn gr" onclick="document.getElementById('odbPortsModal').classList.remove('show')">Cancel</button>
                <button type="submit" class="solt-btn primary"><i class="fas fa-save"></i> Save ports &amp; status</button>
            </div>
        </form>
    </div>
</div>
<script>
window.openOdbPortsFromBtn = function (btn, focusPort) {
    var labels = {}, used = {}, meta = {}, children = {};
    try { labels = JSON.parse(btn.dataset.labels || '{}') || {}; } catch (e) {}
    try { used = JSON.parse(btn.dataset.used || '{}') || {}; } catch (e) {}
    try { meta = JSON.parse(btn.dataset.meta || '{}') || {}; } catch (e) {}
    try { children = JSON.parse(btn.dataset.children || '{}') || {}; } catch (e) {}
    return window.openOdbPorts(
        btn.dataset.id,
        btn.dataset.name || '',
        parseInt(btn.dataset.total || '16', 10) || 16,
        labels,
        used,
        focusPort,
        { meta: meta, role: btn.dataset.role || 'fat', children: children }
    );
};
window.openOdbPorts = function (id, name, total, labels, used, focusPort, extra) {
    labels = labels || {}; used = used || {}; extra = extra || {};
    var meta = extra.meta || {}, role = extra.role || 'fat', children = extra.children || {};
    document.getElementById('odbPortsForm').action = '{{ url('/olts/odbs') }}/' + id + '/ports';
    document.getElementById('odbPortsTitle').textContent = name + '  \u2022  ' + (role === 'primary' ? 'PRIMARY FDT/JC' : 'FAT BOX') + '  \u2022  ' + total + ' output ports';
    var grid = document.getElementById('odbPortsGrid');
    grid.innerHTML = '';

    for (var n = 1; n <= total; n++) {
        var key = String(n);
        var holder = used[n] || used[key] || '';
        var fedFat = children[n] || children[key] || '';
        var m = meta[n] || meta[key] || {};
        var state = holder ? 'free' : (m.state || 'free');

        var card = document.createElement('div');
        card.style.padding = '9px 10px';
        card.style.borderRadius = '8px';
        card.style.border = '1px solid ' + (holder ? 'rgba(34,197,94,.45)' : (fedFat ? 'rgba(192,132,252,.45)' : (state === 'faulty' ? 'rgba(239,68,68,.5)' : (state === 'reserved' ? 'rgba(251,191,36,.5)' : 'var(--border-color)'))));
        card.style.background = holder ? 'rgba(34,197,94,.07)' : (fedFat ? 'rgba(168,85,247,.08)' : (state === 'faulty' ? 'rgba(239,68,68,.08)' : (state === 'reserved' ? 'rgba(251,191,36,.07)' : 'rgba(255,255,255,.02)')));

        var top = document.createElement('div');
        top.style.cssText = 'display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:6px;';
        var defaultCode = role === 'fat' ? (name + String(n).padStart(2, '0')) : ('Port ' + n);
        var effectiveCode = labels[n] || labels[key] || defaultCode;
        var lab = document.createElement('label');
        lab.className = 'solt-label';
        lab.style.margin = '0';
        lab.textContent = role === 'fat' ? ('P' + n + ' \u2022 ' + effectiveCode) : ('Port ' + n);
        top.appendChild(lab);

        if (holder) {
            var badge = document.createElement('span');
            badge.className = 'solt-pill g';
            badge.style.cssText = 'font-size:10px;padding:2px 7px;max-width:170px;overflow:hidden;text-overflow:ellipsis;';
            badge.textContent = 'Customer: ' + holder;
            top.appendChild(badge);
        } else if (fedFat) {
            var fbadge = document.createElement('span');
            fbadge.className = 'solt-pill p';
            fbadge.style.cssText = 'font-size:10px;padding:2px 7px;max-width:185px;overflow:hidden;text-overflow:ellipsis;';
            fbadge.textContent = '\u2192 ' + fedFat;
            top.appendChild(fbadge);
        } else {
            var stSel = document.createElement('select');
            stSel.name = 'states[' + n + ']';
            stSel.className = 'solt-select';
            stSel.style.cssText = 'width:auto;padding:2px 7px;font-size:11px;height:24px;';
            [['free', 'Free'], ['reserved', 'Reserved'], ['faulty', 'Faulty (Bad leg)']].forEach(function (optPair) {
                var o = document.createElement('option');
                o.value = optPair[0]; o.textContent = optPair[1];
                if (state === optPair[0]) o.selected = true;
                stSel.appendChild(o);
            });
            top.appendChild(stSel);
        }
        card.appendChild(top);

        var inp = document.createElement('input');
        inp.type = 'text'; inp.name = 'labels[' + n + ']'; inp.maxLength = 60;
        inp.className = 'solt-input odb-port-name-inp';
        inp.style.marginBottom = '5px';
        inp.value = labels[n] || labels[key] || '';
        inp.placeholder = role === 'primary' ? 'e.g. FAT box / street direction' : ('Default: ' + defaultCode + ' (or custom port label)');
        card.appendChild(inp);

        var noteInp = document.createElement('input');
        noteInp.type = 'text'; noteInp.name = 'notes[' + n + ']'; noteInp.maxLength = 80;
        noteInp.className = 'solt-input';
        noteInp.style.cssText = 'font-size:11px;padding:5px 8px;opacity:.9;';
        noteInp.value = m.note || '';
        noteInp.placeholder = role === 'primary' ? 'F2 fiber core / distance note' : 'Drop length / booking ref (e.g. 90m drop)';
        card.appendChild(noteInp);

        grid.appendChild(card);
    }

    document.getElementById('odbPortsModal').classList.add('show');
    if (focusPort) {
        var target = grid.querySelector('input[name="labels[' + focusPort + ']"]');
        if (target) {
            target.style.borderColor = '#38bdf8';
            target.style.boxShadow = '0 0 0 2px rgba(56,189,248,.3)';
            target.scrollIntoView({ block: 'center', behavior: 'smooth' });
            setTimeout(function () { target.focus(); target.select(); }, 50);
        }
    }
};
window.odbPortsFill = function () {
    var p = (document.getElementById('odbPortsPrefix').value || 'Port').trim();
    document.querySelectorAll('#odbPortsGrid .odb-port-name-inp').forEach(function (i, idx) { i.value = p + ' ' + (idx + 1); });
};
window.odbPortsClear = function () {
    document.querySelectorAll('#odbPortsGrid .odb-port-name-inp').forEach(function (i) { i.value = ''; });
};
</script>
