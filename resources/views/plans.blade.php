@extends('layouts.app')
@section('title', 'Internet Plans – NetMon Pro')

@section('head')
<style>
.plans-grid {
  display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
  gap: 20px; margin-top: 24px;
}
.plan-card {
  background: var(--card-bg); border: 1px solid var(--border-color);
  border-radius: 16px; padding: 24px; transition: transform .2s, box-shadow .2s;
  position: relative; overflow: hidden;
}
.plan-card:hover { transform: translateY(-4px); box-shadow: 0 12px 40px rgba(0,0,0,.35); }
.plan-card.inactive { opacity: .55; }
.plan-card .plan-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; }
.plan-card .plan-name { font-size: 1.25rem; font-weight: 700; margin: 0; word-break: break-word; line-height: 1.3; }
.plan-card .plan-price { font-size: 1.5rem; font-weight: 800; color: var(--accent-blue); line-height: 1.2; flex-shrink: 0; }
.plan-card .plan-price small { font-size: .75rem; font-weight: 500; color: var(--text-secondary); display: block; margin-top: 2px; }
.plan-speed {
  display: flex; gap: 10px; margin: 16px 0;
  padding: 16px 14px; background: rgba(56,189,248,.06);
  border-radius: var(--radius-md); border: 1px solid rgba(56,189,248,.12);
  flex-wrap: wrap;
}
.plan-speed .sp { flex: 1; text-align: center; min-width: 45%; }
.plan-speed .sp .val { font-size: 1.25rem; font-weight: 700; color: #fff; word-break: break-word; }
.plan-speed .sp .lbl { font-size: .7rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: .05em; }
.plan-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: .82rem; }
.plan-meta .item { display: flex; align-items: center; gap: 6px; color: var(--text-secondary); }
.plan-meta .item i { width: 16px; color: var(--accent-blue); font-size: .75rem; }
.plan-meta .item span { color: var(--text-primary); font-weight: 500; }
.plan-actions { display: flex; gap: 8px; margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border-color); }
.plan-actions button {
  flex: 1; padding: 8px; border-radius: 8px; border: 1px solid var(--border-color);
  background: transparent; color: var(--text-secondary); cursor: pointer;
  font-size: .82rem; transition: .15s;
}
.plan-actions button:hover { background: rgba(255,255,255,.05); color: #fff; }
.plan-actions button.del:hover { color: var(--accent-red); border-color: rgba(239,68,68,.3); }
.plan-badge {
  position: absolute; top: 14px; right: 14px;
  padding: 3px 10px; border-radius: 20px; font-size: .68rem; font-weight: 700;
  text-transform: uppercase; letter-spacing: .05em;
}
.plan-badge.active { background: rgba(34,197,94,.15); color: #22c55e; }
.plan-badge.inactive { background: rgba(244,63,94,.15); color: #f43f5e; }
.sub-count-badge { font-size: .75rem; color: var(--accent-blue); margin-top: 4px; }

/* Header */
.plans-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
.btn-add-plan {
  background: var(--accent-blue); color: #fff; border: none;
  border-radius: 8px; padding: 10px 18px; cursor: pointer;
  font-size: .9rem; font-weight: 600; display: flex; align-items: center; gap: 8px;
  transition: .2s;
}
.btn-add-plan:hover { opacity: .88; transform: translateY(-1px); }

/* Modal */
#planModal .modal-content { max-width: 640px; max-height: 90vh; overflow-y: auto; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.form-grid .full { grid-column: 1 / -1; }
.form-group label { font-size: .8rem; color: var(--text-secondary); margin-bottom: 5px; display: block; }
.form-group input, .form-group select {
  width: 100%; background: rgba(255,255,255,.05); border: 1px solid var(--border-color);
  color: var(--text-primary); border-radius: 8px; padding: 9px 12px; font-size: .9rem;
  box-sizing: border-box;
}
.form-group select option { background: #0b0f1a; color: #f8fafc; }
.form-group input:focus, .form-group select:focus {
  outline: none; border-color: var(--accent-blue);
  box-shadow: 0 0 0 3px rgba(56,189,248,.15);
}
.section-divider {
  font-size: .72rem; text-transform: uppercase; letter-spacing: .1em;
  color: var(--accent-blue); font-weight: 700; margin: 8px 0 2px;
  grid-column: 1 / -1; border-bottom: 1px solid rgba(56,189,248,.2); padding-bottom: 4px;
}
.mikrotik-hint {
  grid-column: 1/-1; background: rgba(139,92,246,.08); border: 1px solid rgba(139,92,246,.2);
  border-radius: 8px; padding: 10px 14px; font-size: .78rem; color: var(--text-secondary);
}
.mikrotik-hint i { color: #8b5cf6; margin-right: 6px; }

/* Empty state */
.empty-state { text-align: center; padding: 80px 20px; color: var(--text-secondary); }
.empty-state i { font-size: 3rem; margin-bottom: 16px; opacity: .3; display: block; }

/* Stats bar */
.plans-stats { display: flex; gap: 20px; margin-bottom: 6px; flex-wrap: wrap; }
.plans-stats .stat { font-size: .85rem; color: var(--text-secondary); }
.plans-stats .stat strong { color: var(--text-primary); font-weight: 700; }
</style>
@endsection

@section('content')
<div class="plans-header">
  <div>
    <h1 style="font-size:1.6rem; margin:0; font-weight:700;">Internet Plans</h1>
    <p style="color:var(--text-secondary); margin:4px 0 0; font-size:.9rem;">Define bandwidth packages, pricing, and MikroTik queue settings</p>
  </div>
  <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
    <a href="{{ route('plans.export') }}" style="background:rgba(255,255,255,0.08); color:var(--text-primary); border:1px solid var(--border-color); border-radius:8px; padding:9px 15px; text-decoration:none; font-size:0.88rem; font-weight:600; display:inline-flex; align-items:center; gap:6px; transition:0.2s;">
      <i class="fas fa-file-export" style="color:var(--accent-blue);"></i> Export CSV
    </a>
    <a href="{{ route('plans.sample') }}" style="background:rgba(255,255,255,0.08); color:var(--text-primary); border:1px solid var(--border-color); border-radius:8px; padding:9px 15px; text-decoration:none; font-size:0.88rem; font-weight:600; display:inline-flex; align-items:center; gap:6px; transition:0.2s;">
      <i class="fas fa-file-csv" style="color:#eab308;"></i> Sample Template
    </a>
    <button onclick="openImportModal()" style="background:rgba(255,255,255,0.08); color:var(--text-primary); border:1px solid var(--border-color); border-radius:8px; padding:9px 15px; font-size:0.88rem; font-weight:600; display:inline-flex; align-items:center; gap:6px; cursor:pointer; transition:0.2s;">
      <i class="fas fa-file-import" style="color:#10b981;"></i> Import CSV
    </button>
    <button class="btn-add-plan" onclick="openAddPlan()">
      <i class="fas fa-plus-circle"></i> New Plan
    </button>
  </div>
</div>

<!-- Import Modal -->
<div id="importModal" class="modal">
  <div class="modal-content" style="max-width:480px;">
    <h2><i class="fas fa-file-import" style="color:#10b981;"></i> Import Plans from CSV</h2>
    <form action="{{ route('plans.import') }}" method="POST" enctype="multipart/form-data">
      @csrf
      <div class="form-group" style="margin-bottom:20px;">
        <label style="display:block; margin-bottom:8px; font-size:0.85rem; color:var(--text-secondary);">Select CSV File *</label>
        <input type="file" name="file" accept=".csv,text/csv" required style="width:100%; padding:10px; background:rgba(255,255,255,0.05); border:1px solid var(--border-color); border-radius:8px; color:var(--text-primary);">
      </div>
      <div style="font-size:0.82rem; color:var(--text-secondary); margin-bottom:20px; background:rgba(56,189,248,0.08); padding:12px; border-radius:8px; border:1px solid rgba(56,189,248,0.2);">
        <i class="fas fa-info-circle" style="color:var(--accent-blue);"></i> Don't have a template? Download the <a href="{{ route('plans.sample') }}" style="color:var(--accent-blue); text-decoration:underline;">Sample CSV Template</a> to view the format.
      </div>
      <div style="display:flex; gap:10px;">
        <button type="submit" class="primary" style="flex:1;"><i class="fas fa-upload"></i> Upload & Import</button>
        <button type="button" onclick="hideModal('importModal')" style="flex:1; background:rgba(255,255,255,0.08); color:var(--text-primary); border:1px solid var(--border-color); padding:10px 16px; border-radius:8px; cursor:pointer;">Cancel</button>
      </div>
    </form>
  </div>
</div>

@if(session('success'))
  <div style="background:rgba(16, 185, 129, 0.1); border-left:4px solid var(--success); padding:12px 16px; border-radius:8px; margin-top:16px; color:var(--success); font-size:0.9rem;">
    <i class="fas fa-check-circle" style="margin-right:8px;"></i> {{ session('success') }}
  </div>
@endif

@if(session('error'))
  <div style="background:rgba(239, 68, 68, 0.1); border-left:4px solid var(--danger); padding:12px 16px; border-radius:8px; margin-top:16px; color:#fca5a5; font-size:0.9rem;">
    <i class="fas fa-exclamation-triangle" style="margin-right:8px;"></i> {{ session('error') }}
  </div>
@endif

<div class="plans-stats" id="plansStats"></div>
<div id="plansGrid" style="margin-top: 24px;">
  <div class="empty-state" style="grid-column:1/-1;"><i class="fas fa-spinner fa-spin"></i>Loading plans…</div>
</div>

<!-- Plan Modal -->
<div id="planModal" class="modal">
  <div class="modal-content">
    <h2 id="planModalTitle"><i class="fas fa-plus-circle"></i> New Plan</h2>
    <form id="planForm" onsubmit="savePlan(event)">
      <input type="hidden" id="planId">
      <div class="form-grid">

        <div class="section-divider">Basic Info</div>
        <div class="form-group full">
          <label>Plan Name *</label>
          <input type="text" id="planName" placeholder="e.g. 50 Mbps Home" required>
        </div>
        <div class="form-group">
          <label>Download (Mbps)</label>
          <input type="number" id="planDl" value="10" min="1">
        </div>
        <div class="form-group">
          <label>Upload (Mbps)</label>
          <input type="number" id="planUl" value="5" min="1">
        </div>
        <div class="form-group">
          <label>Data Cap (GB) — 0 = Unlimited</label>
          <input type="number" id="planCap" value="0" min="0">
        </div>
        <div class="form-group">
          <label>Monthly Price (₹)</label>
          <input type="number" id="planPrice" value="0" min="0" step="0.01">
        </div>
        <div class="form-group">
          <label>GST (%)</label>
          <input type="number" id="planGst" value="0" min="0" max="100" step="0.01">
        </div>
        <div class="form-group">
          <label>Duration (Months)</label>
          <input type="number" id="planDuration" value="1" min="1">
        </div>
        <div class="form-group">
          <label>Category</label>
          <select id="planCategory">
            <option value="Broadband">Broadband</option>
            <option value="Leased Line">Leased Line</option>
            <option value="Voice">Voice</option>
            <option value="IPTV">IPTV</option>
            <option value="Other">Other</option>
          </select>
        </div>
        <div class="form-group">
          <label>Status</label>
          <select id="planActive">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
        <div class="form-group">
          <label>Show on Portal</label>
          <select id="planShowOnPortal">
            <option value="1">Yes</option>
            <option value="0">No</option>
          </select>
        </div>

        <div class="section-divider"><i class="fas fa-server" style="margin-right:4px;"></i> MikroTik Queue Settings</div>
        <div class="mikrotik-hint">
          <i class="fas fa-info-circle"></i>
          These settings map to MikroTik Simple Queue / PPPoE Profile. Leave burst values at 0 to disable bursting.
        </div>
        <div class="form-group">
          <label>Burst Download (Mbps)</label>
          <input type="number" id="planBurstDl" value="0" min="0">
        </div>
        <div class="form-group">
          <label>Burst Upload (Mbps)</label>
          <input type="number" id="planBurstUl" value="0" min="0">
        </div>
        <div class="form-group">
          <label>Burst Threshold DL (Mbps)</label>
          <input type="number" id="planThreshDl" value="0" min="0">
        </div>
        <div class="form-group">
          <label>Burst Threshold UL (Mbps)</label>
          <input type="number" id="planThreshUl" value="0" min="0">
        </div>
        <div class="form-group">
          <label>Burst Time (seconds)</label>
          <input type="number" id="planBurstTime" value="0" min="0">
        </div>
        <div class="form-group">
          <label>Queue Priority (1-8)</label>
          <input type="number" id="planPriority" value="8" min="1" max="8">
        </div>
        <div class="form-group full">
          <label>Address Pool Name</label>
          <input type="text" id="planPool" value="default" placeholder="default">
        </div>
      </div>
      <div style="display:flex; gap:10px; margin-top:24px;">
        <button type="submit" class="primary" style="flex:1;" id="planSaveBtn">
          <i class="fas fa-save"></i> Save Plan
        </button>
        <button type="button" onclick="hideModal('planModal')" style="flex:1;">Cancel</button>
      </div>
    </form>
  </div>
</div>
@endsection

@section('scripts')
<script>
let allPlans = [];

document.addEventListener('DOMContentLoaded', loadPlans);

async function loadPlans() {
  try {
    const res = await fetch('{{ url('/api/plans') }}');
    const data = await res.json();
    allPlans = data.plans || [];
    renderPlans();
  } catch(e) {
    document.getElementById('plansGrid').innerHTML =
      '<div class="empty-state" style="grid-column:1/-1;"><i class="fas fa-exclamation-triangle"></i>Failed to load plans.</div>';
  }
}

function renderPlans() {
  const grid = document.getElementById('plansGrid');
  const stats = document.getElementById('plansStats');
  const active = allPlans.filter(p => p.is_active);
  const totalSubs = allPlans.reduce((a,p) => a + (p.sub_count||0), 0);

  stats.innerHTML = `
    <div class="stat"><strong>${allPlans.length}</strong> total plans</div>
    <div class="stat"><strong>${active.length}</strong> active</div>
    <div class="stat"><strong>${totalSubs}</strong> subscribers assigned</div>
  `;

  if (!allPlans.length) {
    grid.innerHTML = `<div class="empty-state" style="grid-column:1/-1;">
      <i class="fas fa-receipt"></i>No plans yet. Create your first internet plan!</div>`;
    return;
  }

  let tableHTML = `
    <div class="table-responsive">
      <table>
        <thead>
          <tr>
            <th>Plan Name</th>
            <th>Category</th>
            <th>Speed (DL/UL)</th>
            <th>Price</th>
            <th>Data Cap</th>
            <th>Status</th>
            <th>Portal Visibility</th>
            <th>Subscribers</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
  `;

  tableHTML += allPlans.map(p => {
    const statusBadge = p.is_active 
      ? '<span class="status-badge success"><i class="fas fa-circle" style="font-size:8px; margin-right:4px;"></i> Active</span>' 
      : '<span class="status-badge error"><i class="fas fa-circle" style="font-size:8px; margin-right:4px;"></i> Inactive</span>';
    
    const cap = p.data_cap_gb > 0 ? `${p.data_cap_gb} GB` : 'Unlimited';
    
    const basePrice = Number(p.monthly_price || 0);
    const gstPercent = Number(p.gst_percentage || 0);
    const gstAmount = basePrice * (gstPercent / 100);
    const totalPrice = basePrice + gstAmount;
    
    let priceDetails = `/${p.duration_months > 1 ? p.duration_months + ' mo' : 'mo'}`;
    if (gstPercent > 0) {
      priceDetails += `<div style="color:#10b981; font-weight:600; margin-top:2px;">(₹${basePrice.toLocaleString()} + ₹${gstAmount.toLocaleString(undefined, {minimumFractionDigits:0, maximumFractionDigits:2})} GST)</div>`;
    }

    const portalVisibilityBadge = p.show_on_portal 
      ? '<span class="status-badge success"><i class="fas fa-eye" style="font-size:8px; margin-right:4px;"></i> Visible</span>' 
      : '<span class="status-badge error"><i class="fas fa-eye-slash" style="font-size:8px; margin-right:4px;"></i> Hidden</span>';

    return `
      <tr style="${!p.is_active ? 'opacity: 0.6;' : ''}">
        <td>
          <div style="font-weight: 700; color: #fff;">${esc(p.plan_name)}</div>
          <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 4px;">Pool: ${esc(p.address_pool||'default')}</div>
        </td>
        <td>
          <span style="background:rgba(255,255,255,0.08); padding:3px 8px; border-radius:12px; font-size:.78rem;">${esc(p.category || 'Broadband')}</span>
        </td>
        <td>
          <div style="display: flex; gap: 10px; align-items: center;">
            <span style="color: var(--accent-green);"><i class="fas fa-arrow-down"></i> ${p.download_mbps}</span>
            <span style="color: var(--accent-blue);"><i class="fas fa-arrow-up"></i> ${p.upload_mbps}</span>
          </div>
        </td>
        <td>
          <div style="font-weight: 700; color: var(--accent-blue);">₹${totalPrice.toLocaleString(undefined, {minimumFractionDigits:0, maximumFractionDigits:2})}</div>
          <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 4px;">
            ${priceDetails}
          </div>
        </td>
        <td>${cap}</td>
        <td>${statusBadge}</td>
        <td>${portalVisibilityBadge}</td>
        <td>
          <div style="background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); padding: 4px 10px; border-radius: 20px; display: inline-flex; align-items: center; gap: 6px; font-size: 0.8rem; font-weight: 600;">
            <i class="fas fa-users"></i> ${p.sub_count||0}
          </div>
        </td>
        <td>
          <div style="display: flex; gap: 8px;">
            <button onclick="openViewPlan(${p.id})" style="background: transparent; border: 1px solid var(--border-color); color: var(--accent-green); padding: 6px 12px; border-radius: 6px; cursor: pointer; transition: 0.2s;"><i class="fas fa-eye"></i></button>
            <button onclick="openEditPlan(${p.id})" style="background: transparent; border: 1px solid var(--border-color); color: var(--accent-blue); padding: 6px 12px; border-radius: 6px; cursor: pointer; transition: 0.2s;"><i class="fas fa-pen"></i></button>
            <button onclick="deletePlan(${p.id}, '${esc(p.plan_name).replace(/'/g, "\\'")}')" style="background: transparent; border: 1px solid var(--border-color); color: var(--accent-red); padding: 6px 12px; border-radius: 6px; cursor: pointer; transition: 0.2s;"><i class="fas fa-trash"></i></button>
          </div>
        </td>
      </tr>
    `;
  }).join('');

  tableHTML += `
        </tbody>
      </table>
    </div>
  `;

  grid.innerHTML = tableHTML;
}

function esc(s) { return String(s??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

function openImportModal() {
  showModal('importModal');
}

function openAddPlan() {
  document.getElementById('planModalTitle').innerHTML = '<i class="fas fa-plus-circle"></i> New Plan';
  document.getElementById('planId').value = '';
  document.getElementById('planName').value = '';
  document.getElementById('planDl').value = 10;
  document.getElementById('planUl').value = 5;
  document.getElementById('planCap').value = 0;
  document.getElementById('planPrice').value = 0;
  document.getElementById('planGst').value = 0;
  document.getElementById('planDuration').value = 1;
  document.getElementById('planCategory').value = 'Broadband';
  document.getElementById('planActive').value = '1';
  document.getElementById('planShowOnPortal').value = '1';
  document.getElementById('planBurstDl').value = 0;
  document.getElementById('planBurstUl').value = 0;
  document.getElementById('planThreshDl').value = 0;
  document.getElementById('planThreshUl').value = 0;
  document.getElementById('planBurstTime').value = 0;
  document.getElementById('planPriority').value = 8;
  document.getElementById('planPool').value = 'default';
  
  document.getElementById('planSaveBtn').style.display = 'block';
  document.querySelectorAll('#planForm input, #planForm select').forEach(el => el.disabled = false);
  
  showModal('planModal');
}

async function openEditPlan(id) {
  const res = await fetch(`{{ url('/api') }}/plans/${id}`);
  if (!res.ok) { toast('Failed to load plan', true); return; }
  const data = await res.json();
  const p = data.plan;
  document.getElementById('planModalTitle').innerHTML = '<i class="fas fa-pen"></i> Edit Plan';
  document.getElementById('planId').value = p.id;
  document.getElementById('planName').value = p.plan_name || '';
  document.getElementById('planDl').value = p.download_mbps || 10;
  document.getElementById('planUl').value = p.upload_mbps || 5;
  document.getElementById('planCap').value = p.data_cap_gb || 0;
  document.getElementById('planPrice').value = p.monthly_price || 0;
  document.getElementById('planGst').value = p.gst_percentage || 0;
  document.getElementById('planDuration').value = p.duration_months || 1;
  document.getElementById('planCategory').value = p.category || 'Broadband';
  document.getElementById('planActive').value = p.is_active ? '1' : '0';
  document.getElementById('planShowOnPortal').value = p.show_on_portal ? '1' : '0';
  document.getElementById('planBurstDl').value = p.burst_download || 0;
  document.getElementById('planBurstUl').value = p.burst_upload || 0;
  document.getElementById('planThreshDl').value = p.burst_threshold_dl || 0;
  document.getElementById('planThreshUl').value = p.burst_threshold_ul || 0;
  document.getElementById('planBurstTime').value = p.burst_time || 0;
  document.getElementById('planPriority').value = p.priority || 8;
  document.getElementById('planPool').value = p.address_pool || 'default';
  
  document.getElementById('planSaveBtn').style.display = 'block';
  document.querySelectorAll('#planForm input, #planForm select').forEach(el => el.disabled = false);
  
  showModal('planModal');
}

async function openViewPlan(id) {
  const res = await fetch(`{{ url('/api') }}/plans/${id}`);
  if (!res.ok) { toast('Failed to load plan', true); return; }
  const data = await res.json();
  const p = data.plan;
  document.getElementById('planModalTitle').innerHTML = '<i class="fas fa-eye"></i> View Plan';
  document.getElementById('planId').value = p.id;
  document.getElementById('planName').value = p.plan_name || '';
  document.getElementById('planDl').value = p.download_mbps || 10;
  document.getElementById('planUl').value = p.upload_mbps || 5;
  document.getElementById('planCap').value = p.data_cap_gb || 0;
  document.getElementById('planPrice').value = p.monthly_price || 0;
  document.getElementById('planGst').value = p.gst_percentage || 0;
  document.getElementById('planDuration').value = p.duration_months || 1;
  document.getElementById('planCategory').value = p.category || 'Broadband';
  document.getElementById('planActive').value = p.is_active ? '1' : '0';
  document.getElementById('planShowOnPortal').value = p.show_on_portal ? '1' : '0';
  document.getElementById('planBurstDl').value = p.burst_download || 0;
  document.getElementById('planBurstUl').value = p.burst_upload || 0;
  document.getElementById('planThreshDl').value = p.burst_threshold_dl || 0;
  document.getElementById('planThreshUl').value = p.burst_threshold_ul || 0;
  document.getElementById('planBurstTime').value = p.burst_time || 0;
  document.getElementById('planPriority').value = p.priority || 8;
  document.getElementById('planPool').value = p.address_pool || 'default';
  
  document.getElementById('planSaveBtn').style.display = 'none';
  document.querySelectorAll('#planForm input, #planForm select').forEach(el => el.disabled = true);
  
  showModal('planModal');
}

async function savePlan(e) {
  e.preventDefault();
  const id = document.getElementById('planId').value;
  const btn = document.getElementById('planSaveBtn');
  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';

  const payload = {
    plan_name: document.getElementById('planName').value.trim(),
    category: document.getElementById('planCategory').value,
    download_mbps: document.getElementById('planDl').value || 0,
    upload_mbps: document.getElementById('planUl').value || 0,
    data_cap_gb: document.getElementById('planCap').value || 0,
    monthly_price: document.getElementById('planPrice').value || 0,
    gst_percentage: document.getElementById('planGst').value || 0,
    duration_months: document.getElementById('planDuration').value || 1,
    is_active: document.getElementById('planActive').value,
    show_on_portal: document.getElementById('planShowOnPortal').value,
    burst_download: document.getElementById('planBurstDl').value || 0,
    burst_upload: document.getElementById('planBurstUl').value || 0,
    burst_threshold_dl: document.getElementById('planThreshDl').value || 0,
    burst_threshold_ul: document.getElementById('planThreshUl').value || 0,
    burst_time: document.getElementById('planBurstTime').value || 0,
    priority: document.getElementById('planPriority').value || 8,
    address_pool: document.getElementById('planPool').value.trim() || 'default'
  };
  const method = id ? 'PUT' : 'POST';
  const url = id ? `/api/plans/${id}` : '/api/plans';

  try {
    const res = await fetch(url, { method, headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload) });
    const data = await res.json();
    if (data.success) { toast(data.message); hideModal('planModal'); loadPlans(); }
    else toast(data.error || data.message || 'Error', true);
  } catch { toast('Network error', true); }
  finally { btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Save Plan'; }
}

async function deletePlan(id, name) {
  if (!confirm(`Delete plan "${name}"? Subscribers using this plan will be unlinked.`)) return;
  try {
    const res = await fetch(`{{ url('/api') }}/plans/${id}`, { method: 'DELETE' });
    const data = await res.json();
    if (data.success) { toast('Plan deleted'); loadPlans(); }
    else toast('Failed', true);
  } catch { toast('Network error', true); }
}
</script>
@endsection
