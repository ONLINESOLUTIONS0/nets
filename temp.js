
const CIRCUMFERENCE = 2 * Math.PI * 30; // r=30

function setGauge(elementId, percent) {
    const el = document.getElementById(elementId);
    if (!el) return;
    const offset = CIRCUMFERENCE - (percent / 100) * CIRCUMFERENCE;
    el.style.strokeDashoffset = offset;
}

async function fetchMikroTikStatus() {
    const banner = document.getElementById('connectionStatusCard');
    const dot = document.getElementById('statusDot');
    const title = document.getElementById('statusTitle');
    const sub = document.getElementById('statusSubtitle');
    const badge = document.getElementById('routerIpBadge');

    // Reset
    dot.className = 'mk-status-dot';
    banner.className = 'mk-conn-banner';
    title.innerText = 'Connecting to RouterOS API...';
    sub.innerText = 'Sending credentials...';

    try {
        const routerId = document.getElementById('routerSelector').value;
        const url = routerId ? `{{ url('/api') }}/mikrotik-routers/status?router_id=${routerId}` : '{{ url('/api/mikrotik-routers/status') }}';
        const res = await fetch(url);
        const data = await res.json();

        if (data.success) {
            dot.className = 'mk-status-dot online';
            banner.className = 'mk-conn-banner online';
            title.innerText = 'Online / Authenticated';
            sub.innerText = `Uptime: ${data.resources.uptime || 'Unknown'}`;
            badge.innerHTML = `<i class="fas fa-ethernet"></i> IP: <strong>${data.settings.ip}:${data.settings.port}</strong>`;

            // Resources
            document.getElementById('resBoard').innerText = data.resources['board-name'] || '--';
            document.getElementById('resVersion').innerText = data.resources.version || '--';

            const cpu = parseInt(data.resources['cpu-load']) || 0;
            document.getElementById('resCpuVal').innerText = `${cpu}%`;
            setGauge('cpuArc', cpu);

            const freeMem = parseInt(data.resources['free-memory']) || 0;
            const totalMem = parseInt(data.resources['total-memory']) || 1;
            const freeMemMb = Math.round(freeMem / (1024 * 1024));
            const totalMemMb = Math.round(totalMem / (1024 * 1024));
            const memPercent = Math.round((freeMem / totalMem) * 100);
            document.getElementById('resRamVal').innerText = `${freeMemMb}/${totalMemMb} MB`;
            setGauge('ramArc', memPercent);

            document.getElementById('resUptime').innerText = data.resources.uptime || '--';

            // Active PPPoE
            const activeBody = document.getElementById('activeTableBody');
            document.getElementById('activeCount').innerText = `${data.active_secrets.length} Online`;
            if (data.active_secrets.length === 0) {
                activeBody.innerHTML = `<tr class="mk-empty-row"><td colspan="5"><i class="fas fa-user-slash"></i>No active sessions found</td></tr>`;
            } else {
                activeBody.innerHTML = data.active_secrets.map(s => `
                    <tr>
                        <td><span class="user-cell"><i class="fas fa-user-circle" style="color: var(--accent-blue);"></i> ${s.name || '--'}</span></td>
                        <td class="mono">${s.address || '--'}</td>
                        <td class="mono">${s['caller-id'] || '--'}</td>
                        <td style="color: #4ade80; font-weight: 500;">${s.uptime || '--'}</td>
                        <td style="color: var(--text-secondary); font-size: 0.82rem;">${s.encoding || '--'} (${s.service || '--'})</td>
                    </tr>
                `).join('');
            }

            // Configured Secrets
            const secretsBody = document.getElementById('secretsTableBody');
            const secretsList = data.secrets || [];
            document.getElementById('secretsCount').innerText = `${secretsList.length} Configured`;
            if (secretsList.length === 0) {
                secretsBody.innerHTML = `<tr class="mk-empty-row"><td colspan="5"><i class="fas fa-user-slash"></i>No configured users found</td></tr>`;
            } else {
                secretsBody.innerHTML = secretsList.map(s => {
                    const dis = s.disabled === 'true';
                    return `
                    <tr style="opacity: ${dis ? 0.6 : 1};">
                        <td><span class="user-cell"><i class="fas fa-user" style="color: var(--accent-teal);"></i> ${s.name || '--'}</span></td>
                        <td style="font-weight: 500;">${s.profile || 'default'}</td>
                        <td style="color: var(--text-secondary); font-size: 0.82rem;">${s.service || 'any'}</td>
                        <td style="color: var(--text-secondary); font-size: 0.82rem; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${s.comment || ''}">${s.comment || '--'}</td>
                        <td><span class="mk-status-pill ${dis ? 'disabled' : 'active'}">${dis ? 'Disabled' : 'Active'}</span></td>
                    </tr>
                `}).join('');
            }

            // ARP Entries
            const arpBody = document.getElementById('arpTableBody');
            const arpList = data.arps || [];
            document.getElementById('arpCount').innerText = `${arpList.length} Entries`;
            if (arpList.length === 0) {
                arpBody.innerHTML = `<tr class="mk-empty-row"><td colspan="5"><i class="fas fa-ban"></i>No ARP entries found</td></tr>`;
            } else {
                arpBody.innerHTML = arpList.map(s => {
                    const dis = s.disabled === 'true';
                    return `
                    <tr style="opacity: ${dis ? 0.6 : 1};">
                        <td class="mono" style="font-weight: 500;">${s.address || '--'}</td>
                        <td class="mono">${s['mac-address'] || '--'}</td>
                        <td style="color: var(--text-secondary); font-size: 0.82rem;">${s.interface || 'any'}</td>
                        <td style="color: var(--text-secondary); font-size: 0.82rem; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${s.comment || ''}">${s.comment || '--'}</td>
                        <td><span class="mk-status-pill ${dis ? 'disabled' : 'active'}">${dis ? 'Disabled' : 'Active'}</span></td>
                    </tr>
                `}).join('');
            }

            // Queues
            const queuesBody = document.getElementById('queuesTableBody');
            if (data.queues.length === 0) {
                queuesBody.innerHTML = `<tr class="mk-empty-row"><td colspan="6"><i class="fas fa-ban"></i>No simple queues configured</td></tr>`;
            } else {
                queuesBody.innerHTML = data.queues.map(q => {
                    const dis = q.disabled === 'true';
                    return `
                        <tr style="opacity: ${dis ? 0.55 : 1};">
                            <td><span class="user-cell"><i class="fas fa-tachometer-alt" style="color: var(--accent-purple);"></i> ${q.name || '--'}</span></td>
                            <td class="mono">${q.target || '--'}</td>
                            <td style="font-weight: 500;">${q['max-limit'] || '--'}</td>
                            <td>${q.priority || '--'}</td>
                            <td class="mono" style="color: var(--text-secondary);">${q.bytes || '0/0'}</td>
                            <td><span class="mk-status-pill ${dis ? 'disabled' : 'active'}">${dis ? 'Disabled' : 'Active'}</span></td>
                        </tr>
                    `;
                }).join('');
            }

            // Interfaces
            const ifBody = document.getElementById('interfacesTableBody');
            if (data.interfaces.length === 0) {
                ifBody.innerHTML = `<tr class="mk-empty-row"><td colspan="7"><i class="fas fa-ethernet"></i>No network interfaces found</td></tr>`;
            } else {
                ifBody.innerHTML = data.interfaces.map(i => {
                    const running = i.running === 'true';
                    const up = i.disabled === 'false';
                    return `
                        <tr style="opacity: ${up ? 1 : 0.45};">
                            <td><span class="user-cell"><i class="fas fa-ethernet" style="color: var(--accent-blue);"></i> ${i.name || '--'}</span></td>
                            <td style="color: var(--text-secondary); font-size: 0.82rem;">${i.type || '--'}</td>
                            <td class="mono">${i['mac-address'] || '--'}</td>
                            <td>${i.mtu || '--'}</td>
                            <td class="mono">${formatBytes(i['tx-byte'] || 0)}</td>
                            <td class="mono">${formatBytes(i['rx-byte'] || 0)}</td>
                            <td><span class="mk-status-pill ${running ? 'running' : 'down'}"><i class="fas fa-circle" style="font-size: 0.45rem;"></i> ${running ? 'Running' : 'Link Down'}</span></td>
                        </tr>
                    `;
                }).join('');
            }
        } else {
            dot.className = 'mk-status-dot offline';
            banner.className = 'mk-conn-banner offline';
            title.innerText = 'Disconnected / Offline';
            sub.innerText = data.message || 'Verification failed';

            const errHtml = `<tr class="mk-empty-row"><td colspan="10"><i class="fas fa-exclamation-triangle" style="color: var(--accent-red);"></i><span style="color: var(--accent-red);">Cannot fetch stats. ${data.message}</span></td></tr>`;
            document.getElementById('activeTableBody').innerHTML = errHtml;
            document.getElementById('secretsTableBody').innerHTML = errHtml;
            document.getElementById('arpTableBody').innerHTML = errHtml;
            document.getElementById('queuesTableBody').innerHTML = errHtml;
            document.getElementById('interfacesTableBody').innerHTML = errHtml;

            setGauge('cpuArc', 0);
            setGauge('ramArc', 0);
        }
    } catch (e) {
        dot.className = 'mk-status-dot offline';
        banner.className = 'mk-conn-banner offline';
        title.innerText = 'Network Error';
        sub.innerText = 'Failed to fetch API endpoint';
    }
}

function switchSection(event, sectionId) {
    document.querySelectorAll('.mk-tab').forEach(btn => btn.classList.remove('active'));
    event.currentTarget.classList.add('active');
    document.querySelectorAll('.mk-section').forEach(sec => sec.style.display = 'none');
    document.getElementById(sectionId).style.display = 'block';
}

function formatBytes(bytes) {
    bytes = parseInt(bytes) || 0;
    if (bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

async function fetchBackups() {
    try {
        const res = await fetch('{{ url('/api/mikrotik-routers/backups') }}');
        const data = await res.json();
        const tbody = document.getElementById('backupsTableBody');
        if (!data.backups || data.backups.length === 0) {
            tbody.innerHTML = `<tr class="mk-empty-row"><td colspan="4"><i class="fas fa-folder-open"></i>No backups found. Configure your router to upload them here.</td></tr>`;
        } else {
            tbody.innerHTML = data.backups.map(b => `
                <tr>
                    <td class="mono" style="font-weight: 500;">${b.name}</td>
                    <td>${b.date}</td>
                    <td class="mono">${formatBytes(b.size)}</td>
                    <td style="text-align: right;">
                        <a href="{{ url('/api/mikrotik-routers/backups/${b.name}') }}" class="mk-btn mk-btn-primary" style="padding: 6px 12px; font-size: 0.75rem;"><i class="fas fa-download"></i> Download</a>
                    </td>
                </tr>
            `).join('');
        }
    } catch (e) {
        console.error("Failed to fetch backups", e);
    }
}

// ── Router Management ──
async function fetchRoutersList() {
    try {
        const res = await fetch('{{ url('/api/mikrotik-routers?_t=') }}' + Date.now(), { cache: 'no-store' });
        const data = await res.json();

        const selector = document.getElementById('routerSelector');
        let opts = `<option value="">Default Router (Global Config)</option>`;
        if (data.routers && data.routers.length > 0) {
            data.routers.forEach(r => {
                opts += `<option value="${r.id}">${r.name} (${r.ip_address})</option>`;
            });
        }
        const cur = selector.value;
        selector.innerHTML = opts;
        if (cur && Array.from(selector.options).some(o => o.value === cur)) {
            selector.value = cur;
        } else if (!cur && data.routers && data.routers.length > 0) {
            // Auto-select the first available router if none is selected
            selector.value = data.routers[0].id;
        }

        const tbody = document.getElementById('routersListBody');
        if (!data.routers || data.routers.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" style="padding: 28px; text-align: center; color: var(--text-secondary);"><i class="fas fa-server" style="opacity: 0.3; margin-right: 8px;"></i> No custom routers configured. Click <strong>Add Router</strong> to get started.</td></tr>`;
        } else {
            tbody.innerHTML = data.routers.map(r => `
                <tr>
                    <td style="color: var(--text-secondary);">#${r.id}</td>
                    <td style="font-weight: 600;">${r.name}</td>
                    <td class="mono">${r.ip_address}</td>
                    <td class="mono" style="color: var(--text-secondary);">${r.port}</td>
                    <td>
                        <span class="mk-status-pill ${r.is_active ? 'active' : 'disabled'}">
                            <i class="fas fa-circle" style="font-size: 0.4rem;"></i> ${r.is_active ? 'Active' : 'Disabled'}
                        </span>
                    </td>
                    <td>
                        <div class="mk-router-actions">
                            <button class="test-btn" onclick="testRouterFromModal(${r.id})" title="Test Connection"><i class="fas fa-plug"></i></button>
                            <button class="edit-btn" onclick='editRouter(${JSON.stringify(r).replace(/'/g, "&#39;")})' title="Edit"><i class="fas fa-edit"></i></button>
                            <button class="del-btn" onclick="deleteRouter(${r.id})" title="Delete"><i class="fas fa-trash-alt"></i></button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }
    } catch (e) {
        console.error("Failed to load routers list", e);
    }
}

async function testRouterFromModal(id) {
    toast('Testing connection...');
    try {
        const res = await fetch(`{{ url('/api') }}/mikrotik-routers/${id}/test`, { method: 'POST' });
        const data = await res.json();
        toast(data.message || (data.success ? 'Connection successful!' : 'Connection failed'), !data.success);
    } catch (err) {
        toast('Network error testing router', true);
    }
}

function openManageRoutersModal() {
    document.getElementById('manageRoutersModal').style.display = 'flex';
    fetchRoutersList();
}

function closeManageRoutersModal() {
    document.getElementById('manageRoutersModal').style.display = 'none';
    closeRouterForm();
}

function openAddRouterForm() {
    document.getElementById('routerFormContainer').style.display = 'block';
    document.getElementById('routerFormTitle').innerHTML = '<i class="fas fa-plus-circle"></i> Add New Router';
    document.getElementById('routerForm').reset();
    document.getElementById('routerId').value = '';
    document.getElementById('routerPass').setAttribute('required', 'required');
    document.getElementById('routerPass').placeholder = 'Required for new router';
}

function editRouter(router) {
    document.getElementById('routerFormContainer').style.display = 'block';
    document.getElementById('routerFormTitle').innerHTML = `<i class="fas fa-edit"></i> Edit: ${router.name}`;
    document.getElementById('routerId').value = router.id;
    document.getElementById('routerName').value = router.name;
    document.getElementById('routerIp').value = router.ip_address;
    document.getElementById('routerPort').value = router.port;
    document.getElementById('routerUser').value = router.username;
    document.getElementById('routerActive').value = router.is_active ? "1" : "0";
    document.getElementById('routerPass').removeAttribute('required');
    document.getElementById('routerPass').value = '';
    document.getElementById('routerPass').placeholder = 'Leave blank to keep unchanged';
}

function closeRouterForm() {
    document.getElementById('routerFormContainer').style.display = 'none';
    document.getElementById('routerForm').reset();
}

async function handleRouterSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('routerId').value;
    const isEdit = !!id;
    const url = isEdit ? `{{ url('/api') }}/mikrotik-routers/${id}` : '{{ url('/api/mikrotik-routers') }}';
    const method = isEdit ? 'PUT' : 'POST';

    const payload = {
        name: document.getElementById('routerName').value,
        ip_address: document.getElementById('routerIp').value,
        port: parseInt(document.getElementById('routerPort').value),
        username: document.getElementById('routerUser').value,
        is_active: parseInt(document.getElementById('routerActive').value)
    };

    const pass = document.getElementById('routerPass').value;
    if (pass) payload.password = pass;

    try {
        const res = await fetch(url, {
            method,
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.success) {
            toast(data.message || 'Router saved successfully');
            closeRouterForm();
            await fetchRoutersList();
            fetchMikroTikStatus();
        } else {
            toast(data.message || 'Failed to save router', true);
        }
    } catch (err) {
        toast('Network error saving router', true);
    }
}

async function deleteRouter(id) {
    if (!confirm('Are you sure you want to delete this router?')) return;
    try {
        const res = await fetch(`{{ url('/api') }}/mikrotik-routers/${id}`, { method: 'DELETE' });
        const data = await res.json();
        if (data.success) {
            toast(data.message || 'Router deleted');
            const sel = document.getElementById('routerSelector');
            if (sel.value === id.toString()) {
                sel.value = '';
                fetchMikroTikStatus();
            }
            fetchRoutersList();
        } else {
            toast(data.message || 'Failed to delete router', true);
        }
    } catch (err) {
        toast('Network error deleting router', true);
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', async () => {
    await fetchRoutersList();
    fetchMikroTikStatus();
    fetchBackups();
});

@endsection

