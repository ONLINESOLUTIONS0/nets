@extends('layouts.app')
@section('title', 'Subscribers Management – NetMon Pro')

@section('head')
<style>
/* Stats (Ultra-Compact High-Density KPIs) */
.sub-stats { display:grid; grid-template-columns:repeat(9, minmax(0, 1fr)); gap:6px; margin-bottom:10px; }
@media (max-width: 1180px) { .sub-stats { grid-template-columns:repeat(5, minmax(0, 1fr)); } }
.sub-stat-card { cursor:pointer; background:var(--card-bg); border:1px solid var(--border-color); border-radius:9px; padding:5px 6px; display:flex; align-items:center; gap:5px; min-width:0; box-shadow:var(--shadow-sm); transition:border-color var(--transition-fast), background-color var(--transition-fast); }
.sub-stat-card:hover { border-color:var(--accent-blue); background:var(--card-bg-hover); }
.sub-stat-icon { width:22px; height:22px; border-radius:6px; background:var(--surface-subtle, rgba(255,255,255,0.04)); display:flex; align-items:center; justify-content:center; font-size:.7rem; flex-shrink:0; border:1px solid var(--border-color); }
.sub-stat-info { min-width:0; flex:1; }
.sub-stat-info .label { font-size:.6rem; color:var(--text-secondary); letter-spacing:0; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; line-height:1.15; }
.sub-stat-info .value { font-size:1.05rem; font-weight:800; line-height:1.05; margin-top:1px; font-variant-numeric:tabular-nums; }

/* Toolbar */
.sub-toolbar { display:flex; gap:6px; align-items:center; flex-wrap:wrap; margin-bottom:10px; }
.sub-toolbar .search-wrap { flex:1; min-width:190px; position:relative; }
.sub-toolbar .search-wrap i { position:absolute; left:11px; top:50%; transform:translateY(-50%); color:var(--text-secondary); font-size:.78rem; }
.sub-toolbar input[type="search"] { width:100%; height:32px; background:var(--input-bg, var(--card-bg)); border:1px solid var(--border-color); color:var(--text-primary); border-radius:8px; padding:4px 10px 4px 30px; font-size:.8rem; transition:border-color var(--transition-fast), box-shadow var(--transition-fast); }
.sub-toolbar select { height:32px; background:var(--input-bg, var(--card-bg)); border:1px solid var(--border-color); color:var(--text-primary); border-radius:8px; padding:4px 8px; font-size:.78rem; cursor:pointer; transition:border-color var(--transition-fast), box-shadow var(--transition-fast); }
.sub-toolbar input[type="search"]:focus, .sub-toolbar select:focus { outline:none; border-color:var(--accent-blue); box-shadow:0 0 0 2px rgba(59,130,246,0.22); }
.sub-toolbar select option { background:var(--card-bg); color:var(--text-primary); }

.btn-export { background:var(--surface-subtle, rgba(255,255,255,0.06)); border:1px solid var(--border-color); color:var(--text-primary); border-radius:7px; height:28px; padding:0 10px; cursor:pointer; font-family:inherit; font-size:.74rem; font-weight:600; line-height:1.1; display:inline-flex; align-items:center; justify-content:center; gap:5px; box-sizing:border-box; white-space:nowrap; transition:background-color var(--transition-fast), border-color var(--transition-fast), transform .12s ease; }
.btn-export:hover { background:var(--card-bg-hover); border-color:var(--border-strong, var(--accent-blue)); transform:translateY(-1px); }
.sub-chip-sync { background:rgba(14,165,233,.10) !important; border-color:rgba(14,165,233,.28) !important; color:#0284c7 !important; }
.sub-chip-sample { background:rgba(99,102,241,.10) !important; border-color:rgba(99,102,241,.28) !important; color:#4f46e5 !important; }
.sub-chip-import { background:rgba(16,185,129,.10) !important; border-color:rgba(16,185,129,.28) !important; color:#059669 !important; }
.sub-chip-export { background:rgba(245,158,11,.10) !important; border-color:rgba(245,158,11,.28) !important; color:#d97706 !important; }
.btn-add-sub { background:var(--accent-blue); color:#fff; border:1px solid var(--accent-blue); border-radius:8px; height:32px; padding:0 12px; cursor:pointer; font-size:.8rem; font-weight:600; display:inline-flex; align-items:center; gap:6px; white-space:nowrap; transition:background-color var(--transition-fast); }
.btn-add-sub:hover { background:#2563eb; }

/* Table (High Density) */
.sub-table-wrap { background:var(--card-bg); border:1px solid var(--border-color); border-radius:var(--radius-lg); overflow-x:auto; overflow-y:hidden; box-shadow:var(--shadow-sm); }
.sub-table { width:100%; border-collapse:collapse; }
.sub-table th { background:var(--table-head-bg, rgba(255,255,255,.03)); color:var(--text-secondary); font-size:.62rem; text-transform:uppercase; letter-spacing:.02em; padding:6px 3px; text-align:left; cursor:pointer; white-space:nowrap; user-select:none; border-bottom:1px solid var(--border-color); font-weight:700; }
.sub-table th:hover { color:var(--text-primary); }
.sub-table th .sort-icon { margin-left:2px; opacity:.4; }
.sub-table th.sorted .sort-icon { opacity:1; color:var(--accent-blue); }
.sub-table td { padding:4px 3px; border-bottom:1px solid var(--border-color); font-size:.72rem; vertical-align:middle; color:var(--text-primary); font-variant-numeric:tabular-nums; }
.sub-table tr { transition:background-color var(--transition-fast); }
.sub-table tr:hover { background:var(--card-bg-hover, rgba(255,255,255,.04)); }
.sub-table .btn, .sub-table .tbl-btn { padding:3px 5px !important; font-size:.7rem !important; gap:2px; border-radius:6px; border:1px solid var(--border-color); background:var(--surface-subtle); }
.sub-actions-wrap { display:inline-flex; flex-wrap:nowrap; justify-content:flex-end; align-items:center; gap:3px; width:auto; white-space:nowrap; margin-left:auto; }
.sub-table .sub-act-btn { box-sizing:border-box; width:24px; height:24px; padding:0 !important; font-size:.7rem !important; border-radius:6px; border:1px solid var(--border-color); background:var(--surface-subtle); color:var(--text-primary); display:inline-flex; align-items:center; justify-content:center; text-decoration:none; cursor:pointer; flex-shrink:0; transition:transform .12s ease, background-color .15s ease, border-color .15s ease, color .15s ease; }
.sub-table .sub-act-btn:hover { transform:translateY(-1px); border-color:var(--accent-blue); background:var(--card-bg-hover); }
.sub-table .sub-act-activate { background:rgba(34,197,94,.14); color:#16a34a; border-color:rgba(34,197,94,.35); }
.sub-table .sub-act-activate:hover { background:rgba(34,197,94,.24); border-color:#16a34a; }
.sub-table .sub-act-acs { color:#6366f1; background:rgba(99,102,241,.10); border-color:rgba(99,102,241,.28); }
.sub-table .sub-act-sync { color:#0284c7; background:rgba(14,165,233,.10); border-color:rgba(14,165,233,.26); }
.sub-table .sub-act-view { color:var(--accent-blue); background:rgba(79,70,229,.10); border-color:rgba(79,70,229,.26); }
.sub-table .sub-act-recharge { color:#d97706; background:rgba(245,158,11,.10); border-color:rgba(245,158,11,.28); }
.sub-table .sub-act-pay { color:#059669; background:rgba(16,185,129,.10); border-color:rgba(16,185,129,.28); }
.sub-table .sub-act-edit { color:var(--text-primary); background:var(--surface-subtle); }
.sub-table .sub-act-del { color:#dc2626; background:rgba(239,68,68,.10); border-color:rgba(239,68,68,.26); }
.sub-table .sub-act-del:hover { background:rgba(239,68,68,.2); border-color:#dc2626; }
.sub-table .badge, .sub-table .status-badge { padding:2px 5px; font-size:.63rem; gap:3px; white-space:nowrap; }

/* Badges */
.badge { display:inline-flex; align-items:center; gap:4px; padding:2px 7px; border-radius:20px; font-size:.66rem; font-weight:600; }
.badge-active { background:rgba(34,197,94,.15); color:#22c55e; }
.badge-suspended { background:rgba(245,158,11,.15); color:#f59e0b; }
.badge-terminated { background:rgba(244,63,94,.15); color:#f43f5e; }

/* Avatar */
.sub-avatar { width:24px; height:24px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:.64rem; background:#dc2626; color:#ffffff; flex-shrink:0; margin-right:5px; text-decoration:none; transition:background-color .2s ease, box-shadow .2s ease, transform .12s ease; }
.sub-avatar:hover { transform:scale(1.06); }
.sub-avatar.online { background:#16a34a; box-shadow:0 0 0 2px rgba(34,197,94,.24); }
.sub-avatar.offline { background:#dc2626; box-shadow:0 0 0 2px rgba(239,68,68,.22); }
.sub-name-cell { display:flex; align-items:center; max-width:130px; min-width:96px; }
.sub-name-cell > div:last-child { min-width:0; overflow:hidden; flex:1; }
.sub-name-cell > div:last-child > div { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.sub-name-link { font-weight:600; font-size:.73rem; color:var(--text-primary); text-decoration:none; display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; transition:color var(--transition-fast); }
.sub-name-link:hover { color:var(--accent-blue); text-decoration:underline; }

/* Action buttons */
.tbl-btn { background:none; border:none; padding:5px 7px; border-radius:6px; cursor:pointer; font-size:.82rem; transition:.15s; }

/* Responsive Mobile View */
@media (max-width: 768px) {
    .sub-page-head { margin-bottom: 8px !important; gap: 6px !important; }
    .sub-page-head h1 { font-size: 1.05rem !important; }
    .sub-head-sub { display: none; }
    .sub-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 5px; margin-bottom: 8px; }
    .sub-stat-card { flex-direction: row; align-items: center; text-align: left; padding: 5px 6px; gap: 5px; border-radius: 8px; }
    .sub-stat-icon { width: 22px; height: 22px; font-size: 0.68rem; border-radius: 6px; }
    .sub-stat-info .label { font-size: 0.54rem; }
    .sub-stat-info .value { font-size: 0.94rem; }
    .sub-lbl-full { display: none; }
    .sub-header-actions { width: 100%; display: flex !important; flex-wrap: wrap; align-items: center; gap: 5px; }
    .sub-header-actions .btn-export { flex: 1 1 0; min-width: 0; width: auto; height: 28px; justify-content: center; padding: 0 6px; font-size: 0.72rem; gap: 4px; }
    
    .sub-toolbar { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 5px; margin-bottom: 8px; }
    .sub-toolbar .search-wrap { grid-column: 1 / -1; min-width: 0; }
    .sub-toolbar input[type="search"], .sub-toolbar select { height: 30px; font-size: 0.76rem; padding: 4px 8px; }
    .sub-toolbar input[type="search"] { padding-left: 28px; }
    .sub-toolbar .btn-add-sub { grid-column: 1 / -1; width: 100%; height: 32px; justify-content: center; }
    
    /* Compact table rows for max customer density */
    .sub-table th, .sub-table td { padding: 5px 4px; font-size: 0.74rem; }
    .sub-name-cell { max-width: 126px; min-width: 0; }
    .sub-actions-wrap { flex-wrap: nowrap; gap: 3px; }
    .sub-table .sub-act-btn { width: 26px; height: 26px; font-size: .74rem !important; }
    
    /* Hide some less critical columns on very small screens */
    .hide-on-mobile { display: none; }
}

@media (max-width: 480px) {
    .sub-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
.tbl-btn.edit { color:var(--accent-blue); }
.tbl-btn.edit:hover { background:rgba(56,189,248,.12); }
.tbl-btn.del { color:var(--accent-red); }
.tbl-btn.del:hover { background:rgba(239,68,68,.12); }
.tbl-btn.pay { color:var(--accent-teal); }
.tbl-btn.pay:hover { background:rgba(20,184,166,.12); }
.tbl-btn.toggle { color:var(--accent-amber); }
.tbl-btn.toggle:hover { background:rgba(245,158,11,.12); }

/* Empty state */
.empty-state { text-align:center; padding:60px 20px; color:var(--text-secondary); }
.empty-state i { font-size:3rem; margin-bottom:16px; opacity:.3; display:block; }

/* Modal */
#subModal { align-items: stretch; justify-content: flex-start; }
#subModal .modal-content { position:fixed; left:0; top:0; width:100vw; height:100vh; max-width:none; max-height:none; border-radius:0; padding:28px; box-sizing:border-box; overflow-y:auto; z-index:100000; }
.form-grid { display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px; }
.form-grid .full { grid-column:1/-1; }
.form-grid .span2 { grid-column:span 2; }
.form-group label { font-size:.78rem; color:var(--text-secondary); margin-bottom:4px; display:block; }
.form-group input, .form-group select, .form-group textarea { width:100%; background:var(--input-bg, var(--bg-color)); border:1px solid var(--border-color); color:var(--text-primary); border-radius:8px; padding:9px 11px; font-size:.9rem; box-sizing:border-box; }
.form-group select option { background:var(--card-bg); color:var(--text-primary); }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline:none; border-color:var(--accent-blue); box-shadow:0 0 0 3px rgba(56,189,248,.15); }
.section-divider { font-size:.7rem; text-transform:uppercase; letter-spacing:.1em; color:var(--accent-blue); font-weight:700; margin:8px 0 2px; grid-column:1/-1; border-bottom:1px solid rgba(56,189,248,.2); padding-bottom:4px; }

/* Modal tabs */
.modal-tabs { display:flex; gap:4px; margin-bottom:20px; background:var(--card-bg); border-radius:12px; padding:4px; border:1px solid var(--border-color); }
.modal-tabs button { flex:1; display:flex; align-items:center; justify-content:center; gap:8px; background:transparent; border:none; color:var(--text-secondary); padding:11px 16px; border-radius:10px; font-weight:600; cursor:pointer; font-size:.82rem; transition:all 0.25s; }
.modal-tabs button:hover { color:var(--text-primary); background:rgba(255,255,255,0.04); }
.modal-tabs button.active { background:rgba(56,189,248,0.15); color:var(--accent-blue); border:1px solid rgba(56,189,248,0.25); box-shadow:inset 0 0 10px rgba(56,189,248,0.05); }
.modal-tab-content { display:none; }
.modal-tab-content.active { display:block; animation:fadeIn .3s ease; }
@keyframes fadeIn { from{opacity:0;transform:translateY(5px)} to{opacity:1;transform:translateY(0)} }

/* Auto-gen button */
.btn-gen { background:rgba(139,92,246,.12); border:1px solid rgba(139,92,246,.3); color:#8b5cf6; border-radius:6px; padding:4px 10px; cursor:pointer; font-size:.72rem; margin-left:6px; transition:.15s; }
.btn-gen:hover { background:rgba(139,92,246,.22); }

/* Delete/Payment modals */
#deleteModal .modal-content { max-width:420px; text-align:center; }
#deleteModal .del-icon { font-size:3rem; color:var(--accent-red); margin:10px 0 16px; }
#payModal .modal-content { max-width:560px; }
.pay-history { max-height:250px; overflow-y:auto; margin-top:16px; }
.pay-row { display:flex; align-items:center; justify-content:space-between; padding:10px 12px; border-bottom:1px solid var(--border-color); font-size:.84rem; }
.pay-row:hover { background:rgba(255,255,255,.03); }

/* Connection type badge */
.conn-badge { padding:3px 8px; border-radius:12px; font-size:.7rem; font-weight:600; }
.conn-pppoe { background:rgba(139,92,246,.12); color:#8b5cf6; }
.conn-ipoe { background:rgba(6,182,212,.12); color:#06b6d4; }
.conn-dhcp { background:rgba(56,189,248,.12); color:var(--accent-blue); }
.conn-static { background:rgba(34,197,94,.12); color:#22c55e; }
.conn-hotspot { background:rgba(251,146,60,.12); color:var(--accent-amber); }
.conn-l2tp { background:rgba(168,85,247,.12); color:#a855f7; }
.conn-wireguard { background:rgba(34,211,238,.12); color:#22d3ee; }
.conn-bridge { background:rgba(245,158,11,.12); color:#f59e0b; }

/* Balance */
.balance-positive { color:var(--accent-red); font-weight:600; }
.balance-zero { color:var(--accent-green); font-weight:600; }

/* High-Contrast Daylight Overrides for Subscribers Page */
[data-theme="light"] .sub-stat-card { background: #ffffff; border-color: #e2e8f0; }
[data-theme="light"] .sub-stat-card:hover { background: #f8fafc; border-color: var(--accent-blue); }
[data-theme="light"] .sub-table-wrap { background: #ffffff; border-color: #e2e8f0; }
[data-theme="light"] .sub-table th { background: #f8fafc; color: #334155; border-bottom: 1px solid #cbd5e1; }
[data-theme="light"] .sub-table td { border-bottom: 1px solid #e2e8f0; color: #09090b; }
[data-theme="light"] .sub-table tr:hover { background: #f8fafc; }
[data-theme="light"] .sub-toolbar input[type="search"],
[data-theme="light"] .sub-toolbar select { background: #ffffff; color: #09090b; border-color: #cbd5e1; }
[data-theme="light"] .sub-toolbar select option { background: #ffffff; color: #09090b; }
[data-theme="light"] .btn-export { background: #ffffff; border-color: #cbd5e1; color: #09090b; }
[data-theme="light"] .btn-export:hover { background: #f1f5f9; border-color: var(--accent-blue); }
[data-theme="light"] .badge-active { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
[data-theme="light"] .badge-suspended { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
[data-theme="light"] .badge-terminated { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
[data-theme="light"] .conn-pppoe { background: #f5f3ff; color: #5b21b6; }
[data-theme="light"] .conn-ipoe { background: #ecfeff; color: #0e7490; }
[data-theme="light"] .conn-dhcp { background: #eff6ff; color: #1d4ed8; }
[data-theme="light"] .conn-static { background: #ecfdf5; color: #047857; }
[data-theme="light"] .conn-hotspot { background: #fff7ed; color: #c2410c; }
[data-theme="light"] .conn-l2tp { background: #faf5ff; color: #6b21a8; }
[data-theme="light"] .conn-wireguard { background: #ecfeff; color: #0e7490; }
[data-theme="light"] .conn-bridge { background: #fffbeb; color: #b45309; }
[data-theme="light"] .form-group select option { background: #ffffff; color: var(--text-primary); }
[data-theme="light"] .modal-tabs { background: #f1f5f9; }
[data-theme="light"] .modal-tabs button:hover { background: #e2e8f0; }
[data-theme="light"] .pay-row:hover { background: #f8fafc; }

@media (max-width:1100px) { .form-grid { grid-template-columns:1fr 1fr; } }
@media (max-width:900px) { .form-grid { grid-template-columns:1fr; } .form-grid .full,.form-grid .span2 { grid-column:1; } }

/* Single page Network Edit Modal styling */
.modal-tabs { display: none !important; }
#subBackBtn, #subNextBtn { display: none !important; }
#subSaveBtn { display: block !important; }
#tab-connection { display: block !important; }
#tab-personal, #tab-billing, #tab-notes { display: none !important; }
</style>
@endsection

@section('content')

<!-- Add/Edit Subscriber Modal -->
<div id="subModal" class="modal">
  <div class="modal-content">
    <h2 id="subModalTitle" style="margin-top:0; margin-bottom: 20px; font-size: 1.5rem;"><i class="fas fa-user-plus"></i> Add Subscriber</h2>
    <div class="modal-tabs">
      <button class="active" onclick="switchTab(event,'tab-personal')"><i class="fas fa-user"></i> User</button>
      <button onclick="switchTab(event,'tab-connection')"><i class="fas fa-plug"></i> Net</button>
      <button onclick="switchTab(event,'tab-billing')"><i class="fas fa-file-invoice-dollar"></i> Bill</button>
      <button onclick="switchTab(event,'tab-notes')"><i class="fas fa-sticky-note"></i> Note</button>
    </div>
    <form id="subForm" onsubmit="saveSubscriber(event)" novalidate>
      <input type="hidden" id="subId">

      <!-- TAB: Personal -->
      <div id="tab-personal" class="modal-tab-content active">
        <div class="form-grid">
          <div class="form-group full" id="pendingKycGroup" style="background: rgba(59,130,246,0.05); border: 1px solid rgba(59,130,246,0.3); padding: 12px; border-radius: 8px; margin-bottom: 5px; display: none;">
            <label style="color: var(--accent-blue); font-weight: 600;"><i class="fas fa-id-card-alt"></i> Load from Pending KYC</label>
            <select id="pendingKycSelect" onchange="loadKycData(this.value)" style="border-color: rgba(59,130,246,0.5);">
              <option value="">-- Select a pending KYC application to auto-fill --</option>
            </select>
          </div>
          <div class="form-group full"><label>Full Name *</label><input type="text" id="subName" placeholder="Full Name" oninput="autoFillQueueName()"></div>
          <div class="form-group"><label>Phone</label><input type="tel" id="subPhone" placeholder="+91 XXXX XXXX" oninput="syncPortalUsername(this.value)"></div>
          <div class="form-group"><label>Email</label><input type="email" id="subEmail" placeholder="email@example.com"></div>
          <div class="form-group"><label>National ID</label><input type="text" id="subNationalId" placeholder="ID Number"></div>
          <div class="form-group span2"><label>Address</label><input type="text" id="subAddress" placeholder="Street, City"></div>
          <div class="form-group"><label>Building/House No</label><input type="text" id="subBuilding" placeholder="Building"></div>
          <div class="form-group"><label>Area / Zone</label><input type="text" id="subArea" placeholder="e.g. Sector 5"></div>
          <div class="form-group"><label>Fathers Name</label><input type="text" id="subFathersName" placeholder="Father's Name"></div>
          <div class="form-group"><label>District</label><input type="text" id="subDistrict" placeholder="District"></div>
          <div class="form-group"><label>State</label><input type="text" id="subState" placeholder="State"></div>
          <div class="form-group"><label>Status</label>
            <select id="subStatus">
                <option value="Active">Active</option>
                <option value="Not Activated">Not Activated</option>
                <option value="Suspended">Suspended</option>
                <option value="Terminated">Terminated</option>
            </select>
          </div>
        </div>
      </div>

      <!-- TAB: Connection -->
      <div id="tab-connection" class="modal-tab-content">
        <div class="form-grid">
          
          

          <div class="form-group" id="routerGroup"><label>Target Router</label>
            <select id="subRouter" onchange="fetchIspRoutes(); fetchIpPools();">
              <option value="">- Global Default Router -</option>
              @foreach($routers as $r)
              <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->ip_address }})</option>
              @endforeach
            </select>
          </div>
          <div class="form-group"><label>Connection Type</label>
            <select id="subConnType" onchange="onConnTypeChange()">
              <option value="PPPoE">PPPoE</option>
              <option value="IPoE">IPoE</option>
              <option value="DHCP">DHCP</option>
              <option value="Static">Static IP</option>
              <option value="Hotspot">Hotspot</option>
              <option value="L2TP">L2TP / VPN</option>
              <option value="WireGuard">WireGuard</option>
              <option value="Bridge">Bridge</option>
            </select>
          </div>
          <div class="form-group"><label>Internet Plan</label>
            <select id="subPlan">
              <option value="">- Select Plan -</option>
              @foreach($plans as $p)<option value="{{ $p->id }}" data-price="{{ $p->monthly_price }}">{{ $p->plan_name }} ({{ $p->download_mbps }}/{{ $p->upload_mbps }} Mbps)</option>@endforeach
            </select>
          </div>
          <div class="form-group" id="natInterfaceGroup">
            <input type="hidden" id="subIsp" value="Auto">
            <label>NAT Out Interface</label>
            <select id="subOutInterface">
              <option value="Auto">Auto (Default)</option>
            </select>
            <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:4px;" id="subOutInterfaceLoading"></div>
          </div>
          
          <div class="form-group" style="grid-column: 1 / -1; margin: 10px 0;"><div class="section-divider" id="credentialsSectionTitle" style="margin:0;"><i class="fas fa-key" style="margin-right:4px;"></i> Credentials & Network Options</div></div>
          <div class="form-group" id="pppoeUserGroup">
            <label id="pppoeUserLabel">Username <button type="button" class="btn-gen" onclick="autoGenPPPoE()"><i class="fas fa-magic"></i> Auto</button></label>
            <input type="text" id="subPPPoEUser" placeholder="user_001">
          </div>
          <div class="form-group" id="pppoePassGroup"><label id="pppoePassLabel">Password</label><input type="text" id="subPPPoEPass" placeholder="password123"></div>
          
          <div class="form-group"><label>Portal Username</label><input type="text" id="subPortalUsername" placeholder="Auto-filled from Mobile Number"></div>
          <div class="form-group"><label>Portal Password</label><input type="text" id="subPortalPassword" placeholder="Leave blank to keep unchanged"></div>

          <div class="form-group" id="mkProfileGroup" style="display: none;"><label>MikroTik Profile</label><input type="text" id="subMkProfile" placeholder="default"></div>
          <div class="form-group" id="mkQueueGroup"><label>Queue Name</label><input type="text" id="subMkQueue" placeholder="queue-name"></div>
          
          <div class="form-group" style="grid-column: 1 / -1; margin: 10px 0;"><div class="section-divider" style="margin:0;"><i class="fas fa-server" style="margin-right:4px;"></i> Hardware / Bindings</div></div>

          <div class="form-group">
            <label>IP Assignment Type</label>
            <select id="subIpType" onchange="onIpTypeChange()">
              <option value="none">None / Dynamic</option>
              <option value="private">Private IP (Masquerade NAT)</option>
              <option value="public">Public IP (1:1 NAT)</option>
            </select>
          </div>
          <div class="form-group" id="groupStaticPool" style="display:none;">
            <label>Select IP Pool (Private)</label>
            <select id="subStaticPool" onchange="fetchAvailableIps('subStaticPool', 'dlStaticIps', 'subStaticIp')">
                <option value="">Select Pool...</option>
            </select>
          </div>
          <div class="form-group" id="groupStaticIp" style="display:none;">
            <label>Private IP</label>
            <input type="text" id="subStaticIp" placeholder="10.0.0.100" list="dlStaticIps">
            <datalist id="dlStaticIps"></datalist>
          </div>
          <div class="form-group" id="groupPublicPool" style="display:none;">
            <label>Select IP Pool (Public)</label>
            <select id="subPublicPool" onchange="fetchAvailableIps('subPublicPool', 'dlPublicIps', 'subPublicIp')">
                <option value="">Select Pool...</option>
            </select>
          </div>
          <div class="form-group" id="groupPublicIp" style="display:none;">
            <label>Public IP</label>
            <input type="text" id="subPublicIp" placeholder="203.0.113.10" list="dlPublicIps">
            <datalist id="dlPublicIps"></datalist>
          </div>
          <div class="form-group"><label>MAC Bind</label>
            <select id="subMacBindChoice" onchange="onMacBindChoiceChange()">
              <option value="no">No</option>
              <option value="yes">Yes</option>
            </select>
          </div>
          <div class="form-group" id="groupMacBind" style="display:none;"><label>MAC Address <button type="button" class="btn-gen" onclick="autoGenMac()"><i class="fas fa-search"></i> Fetch</button> <button type="button" class="btn-gen" style="color:var(--accent-red); border-color:rgba(239,68,68,0.3); background:rgba(239,68,68,0.1);" onclick="releaseMac()"><i class="fas fa-eraser"></i> Release</button></label><input type="text" id="subMac" placeholder="AA:BB:CC:DD:EE:FF"></div>
          <div class="form-group" style="display: none;"><label>Installation Date</label><input type="date" id="subInstallDate"></div>
          <div class="form-group"><label>Expiry Date</label><input type="date" id="subExpiryDate"></div>
        </div>
      </div>

      <!-- TAB: Billing -->
      <div id="tab-billing" class="modal-tab-content">
        <div class="form-grid">
          <div class="form-group"><label>Monthly Price (₹)</label><input type="number" id="subMonthlyPrice" value="0" min="0" step="0.01"></div>
          <div class="form-group"><label>Billing Due Day (1-28)</label><input type="number" id="subDueDay" value="1" min="1" max="28"></div>
          <div class="form-group"><label>Current Balance (₹)</label><input type="number" id="subBalance" value="0" step="0.01"></div>
        </div>
      </div>

      <!-- TAB: Notes -->
      <div id="tab-notes" class="modal-tab-content">
        <div class="form-group"><label>Notes</label><textarea id="subNotes" rows="5" placeholder="Any additional information…"></textarea></div>
      </div>

      <div style="display:flex; gap:10px; margin-top:24px;">
        <button type="button" onclick="hideModal('subModal')" style="flex:1;">Cancel</button>
        <button type="button" class="btn" style="flex:1; display:none; background:var(--surface-color); border:1px solid var(--border-color); border-radius:6px; color:var(--text-primary);" id="subBackBtn" onclick="prevTab()"><i class="fas fa-arrow-left" style="margin-right:4px;"></i> Back</button>
        <button type="button" class="primary" style="flex:1;" id="subNextBtn" onclick="nextTab()">Next <i class="fas fa-arrow-right" style="margin-left:4px;"></i></button>
        <button type="submit" class="primary" style="flex:1; display:none;" id="subSaveBtn"><i class="fas fa-save"></i> Save Subscriber</button>
      </div>
    </form>
  </div>
</div>

<div style="padding:20px 20px 0;">
  @if(session('success'))
    <div style="padding:15px; background:rgba(16, 185, 129, 0.1); border-left:4px solid var(--accent-green); color:var(--accent-green); margin-bottom:20px; border-radius:4px;">
      <i class="fas fa-check-circle" style="margin-right:8px;"></i> {{ session('success') }}
    </div>
  @endif

  @if(session('error'))
    <div style="padding:15px; background:rgba(239, 68, 68, 0.1); border-left:4px solid var(--accent-red); color:var(--accent-red); margin-bottom:20px; border-radius:4px;">
      <i class="fas fa-exclamation-circle" style="margin-right:8px;"></i> {{ session('error') }}
    </div>
  @endif
  
  @if($errors->any())
    <div style="padding:15px; background:rgba(239, 68, 68, 0.1); border-left:4px solid var(--accent-red); color:var(--accent-red); margin-bottom:20px; border-radius:4px;">
      <ul style="margin:0; padding-left:20px;">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif
</div>

<div class="sub-page-head" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; flex-wrap:wrap; gap:8px;">
  <div>
    <h1 style="font-size:1.24rem; font-weight:800; letter-spacing:-0.02em; color:var(--text-primary); margin:0;">Subscribers Management</h1>
    <p class="sub-head-sub" style="color:var(--text-muted); margin:2px 0 0; font-size:.78rem;">Active broadband subscribers, bindings, billing &amp; live sessions</p>
  </div>
  <div class="sub-header-actions" style="display:flex; gap:5px; flex-wrap:wrap; align-items:center;">
    <button class="btn-export sub-chip-sync" onclick="syncMikrotik()" id="syncMkBtn" title="Sync MikroTik"><i class="fas fa-rotate"></i> Sync<span class="sub-lbl-full"> MikroTik</span></button>
    <a class="btn-export sub-chip-sample" href="{{ url('/api/subscribers/import/template') }}" style="text-decoration:none;" title="Download Sample CSV"><i class="fas fa-file-arrow-down"></i> Sample<span class="sub-lbl-full"> CSV</span></a>
    <input type="file" id="csvFileInput" accept=".csv" style="display:none;" onchange="importCSV(event)">
    <button class="btn-export sub-chip-import" onclick="document.getElementById('csvFileInput').click()" title="Import CSV"><i class="fas fa-file-import"></i> Import<span class="sub-lbl-full"> CSV</span></button>
    <button class="btn-export sub-chip-export" onclick="exportCSV()" title="Export CSV"><i class="fas fa-file-export"></i> Export<span class="sub-lbl-full"> CSV</span></button>
    <button class="btn-export" id="bulkSyncBtn" style="display:none; border-color:var(--accent-blue); color:var(--accent-blue);" onclick="bulkSyncSelected()"><i class="fas fa-sync"></i> Sync Selected (<span id="bulkSyncCount">0</span>)</button>
    <button class="btn-export" id="bulkDeleteBtn" style="display:none; border-color:var(--accent-red); color:var(--accent-red);" onclick="bulkDeleteSelected()"><i class="fas fa-trash-alt"></i> Delete Selected (<span id="bulkDeleteCount">0</span>)</button>
    <button class="btn-export" id="bulkRenewBtn" style="display:none; border-color:var(--accent-teal); color:var(--accent-teal);" onclick="bulkRenewSelected()"><i class="fas fa-check-double"></i> Renew Selected (<span id="bulkRenewCount">0</span>)</button>
  </div>
</div>

<!-- Stats -->
<div class="sub-stats">
  <div class="sub-stat-card" onclick="filterByStatus('Not Activated')" title="Pending Activation">
    <div class="sub-stat-icon" style="background:rgba(239,68,68,.15);"><i class="fas fa-clock" style="color:var(--accent-red);"></i></div>
    <div class="sub-stat-info"><div class="label">Pending</div><div class="value" id="statNotActivated" style="color:var(--accent-red);">-</div></div>
  </div>
  <div class="sub-stat-card" onclick="filterByStatus('Active')" title="Active Subscribers">
    <div class="sub-stat-icon" style="background:rgba(5,150,105,.12);"><i class="fas fa-user-check" style="color:var(--accent-green);"></i></div>
    <div class="sub-stat-info"><div class="label">Active</div><div class="value" id="statActive" style="color:var(--accent-green);">-</div></div>
  </div>
  <div class="sub-stat-card" onclick="filterByStatus('ExpiringToday')" title="Expiring Today">
    <div class="sub-stat-icon" style="background:rgba(217,119,6,.12);"><i class="fas fa-calendar-day" style="color:var(--accent-amber);"></i></div>
    <div class="sub-stat-info"><div class="label">Due Today</div><div class="value" id="statExpiringToday" style="color:var(--accent-amber);">-</div></div>
  </div>
  <div class="sub-stat-card" onclick="filterByStatus('ExpiredToday')" title="Expired Today">
    <div class="sub-stat-icon" style="background:rgba(220,38,38,.12);"><i class="fas fa-calendar-times" style="color:var(--accent-red);"></i></div>
    <div class="sub-stat-info"><div class="label">Exp Today</div><div class="value" id="statExpiredToday" style="color:var(--accent-red);">-</div></div>
  </div>
  <div class="sub-stat-card" onclick="filterByStatus('Expiring')" title="Expiring within 7 days">
    <div class="sub-stat-icon" style="background:rgba(109,40,217,.12);"><i class="fas fa-hourglass-half" style="color:var(--accent-purple);"></i></div>
    <div class="sub-stat-info"><div class="label">Due ≤ 7d</div><div class="value" id="statExpiringSoon" style="color:var(--accent-purple);">-</div></div>
  </div>
  <div class="sub-stat-card" onclick="filterByStatus('ExpireThisMonth')" title="Expired This Month">
    <div class="sub-stat-icon" style="background:rgba(244,63,94,.15);"><i class="fas fa-calendar-times" style="color:var(--accent-rose);"></i></div>
    <div class="sub-stat-info"><div class="label">Exp Month</div><div class="value" id="statExpireThisMonth" style="color:var(--accent-rose);">-</div></div>
  </div>
  <div class="sub-stat-card" onclick="filterByStatus('Suspended')" title="Suspended (>3 Months)">
    <div class="sub-stat-icon" style="background:rgba(245,158,11,.15);"><i class="fas fa-user-clock" style="color:var(--accent-amber);"></i></div>
    <div class="sub-stat-info"><div class="label">Suspended</div><div class="value" id="statSuspended" style="color:var(--accent-amber);">-</div></div>
  </div>
  <div class="sub-stat-card" onclick="filterByStatus('Expired')" title="Expired (≤3 Months)">
    <div class="sub-stat-icon" style="background:rgba(220,38,38,.15);"><i class="fas fa-exclamation-triangle" style="color:#dc2626;"></i></div>
    <div class="sub-stat-info"><div class="label">Exp ≤ 3Mo</div><div class="value" id="statExpired" style="color:#dc2626;">-</div></div>
  </div>
  <div class="sub-stat-card" onclick="filterByStatus('')" title="All Subscribers">
    <div class="sub-stat-icon" style="background:rgba(56,189,248,.15);"><i class="fas fa-users" style="color:var(--accent-blue);"></i></div>
    <div class="sub-stat-info"><div class="label">Total</div><div class="value" id="statTotal">-</div></div>
  </div>
</div>

<!-- Toolbar -->
<div class="sub-toolbar">
  <div class="search-wrap">
    <i class="fas fa-search"></i>
    <input type="search" id="searchInput" placeholder="Search name, phone, PPPoE user, IP, area…" oninput="debounceLoad()">
  </div>
  <select id="statusFilter" onchange="loadSubscribers()">
    <option value="" selected>All Statuses</option>
    <option value="Active">Active</option>
    <option value="Suspended">Suspended (> 3 months expired)</option>
    <option value="ExpireThisMonth">Expired This Month</option>
    <option value="ExpiredToday">Expired Today</option>
    <option value="ExpiringToday">Expiring Today</option>
    <option value="Expiring">Expiring ≤ 7d</option>
    <option value="Expired">Expired (≤ 3 months)</option>
    <option value="Not Activated">Not Activated (Pending KYC)</option>
  </select>
  <select id="connTypeFilter" onchange="loadSubscribers()">
    <option value="">All Connections</option>
    <option value="PPPoE">PPPoE</option>
    <option value="IPoE">IPoE</option>
    <option value="DHCP">DHCP</option>
    <option value="Static">Static IP</option>
    <option value="Hotspot">Hotspot</option>
    <option value="L2TP">L2TP/VPN</option>
    <option value="WireGuard">WireGuard</option>
    <option value="Bridge">Bridge</option>
  </select>
  <select id="packageFilter" onchange="loadSubscribers()">
    <option value="">All Packages</option>
  </select>
  <select id="routerFilter" onchange="loadSubscribers()">
    <option value="">All Routers</option>
    @foreach($routers as $r)
      <option value="{{ $r->id }}">{{ $r->name }}</option>
    @endforeach
  </select>
</div>

<!-- Table -->
<div class="sub-table-wrap">
  <table class="sub-table">
    <thead>
      <tr>
        <th style="width: 30px; text-align:center;"><input type="checkbox" id="selectAllSubs" onclick="toggleAllSubs(this)"></th>
        <th onclick="sortBy('full_name')" id="th-full_name">Subscriber <span class="sort-icon"><i class="fas fa-sort"></i></span></th>
        <th onclick="sortBy('phone')" id="th-phone">Contact <span class="sort-icon"><i class="fas fa-sort"></i></span></th>
        <th onclick="sortBy('static_ip')" id="th-static_ip" class="hide-on-mobile">Network <span class="sort-icon"><i class="fas fa-sort"></i></span></th>
        <th onclick="sortBy('downloaded_gb')" id="th-downloaded_gb" class="hide-on-mobile">Traffic <span class="sort-icon"><i class="fas fa-sort"></i></span></th>
        <th onclick="sortBy('live_dl')" id="th-live_dl" class="hide-on-mobile">Live Speed <span class="sort-icon"><i class="fas fa-sort"></i></span></th>
        <th onclick="sortBy('status')" id="th-status" class="hide-on-mobile">Account <span class="sort-icon"><i class="fas fa-sort"></i></span></th>
        <th>Net Status</th>
        <th onclick="sortBy('plan_name')" id="th-plan_name" class="hide-on-mobile">Plan <span class="sort-icon"><i class="fas fa-sort"></i></span></th>
        <th style="text-align:right;">Actions</th>
      </tr>
    </thead>
    <tbody id="subTableBody">
      <tr><td colspan="12" class="empty-state"><i class="fas fa-spinner fa-spin"></i>Loading…</td></tr>
    </tbody>
  </table>
</div>
<div id="subCount" style="color:var(--text-secondary); font-size:.8rem; margin-top:10px; text-align:right;"></div>



<!-- Delete Modal -->
<div id="deleteModal" class="modal">
  <div class="modal-content">
    <div class="del-icon"><i class="fas fa-user-times"></i></div>
    <h2 style="margin:0 0 8px;">Delete Subscriber?</h2>
    <p class="text-secondary" id="deleteSubName" style="margin:0 0 24px;"></p>
    <p class="text-secondary" style="font-size:.85rem; margin-bottom:24px;">This action cannot be undone.</p>
    <div style="display:flex; gap:10px;">
      <button onclick="hideModal('deleteModal')" style="flex:1;">Cancel</button>
      <button id="confirmDeleteBtn" class="primary" style="flex:1; background:var(--accent-red); border-color:var(--accent-red);" onclick="confirmDelete()"><i class="fas fa-trash"></i> Delete</button>
    </div>
  </div>
</div>

<!-- Payment Modal -->
<div id="payModal" class="modal">
  <div class="modal-content">
    <h2><i class="fas fa-file-invoice-dollar"></i> Record Payment — <span id="paySubName"></span></h2>
    <input type="hidden" id="paySubId">
    <div class="form-grid" style="grid-template-columns:1fr 1fr;">
      <div class="form-group"><label>Amount (₹) *</label><input type="number" id="payAmount" min="0" step="0.01" required></div>
      <div class="form-group"><label>Date</label><input type="date" id="payDate"></div>
      <div class="form-group"><label>Method</label>
        <select id="payMethod"><option>Cash</option><option>Bank Transfer</option><option>UPI</option><option>Online</option><option>Cheque</option><option>Other</option></select>
      </div>
      <div class="form-group"><label>Receipt #</label><input type="text" id="payReceipt" placeholder="Optional"></div>
      <div class="form-group full"><label>Notes</label><input type="text" id="payNotes" placeholder="Optional"></div>
    </div>
    <div style="display:flex; gap:10px; margin-top:14px;">
      <button onclick="hideModal('payModal')" style="flex:1;">Close</button>
      <button class="primary" style="flex:1;" id="payBtn" onclick="submitPayment()"><i class="fas fa-check"></i> Record Payment</button>
    </div>
    <h3 style="font-size:.9rem; margin:22px 0 8px; color:var(--text-secondary);"><i class="fas fa-history"></i> Payment History</h3>
    <div class="pay-history" id="payHistory"><div class="empty-state" style="padding:20px;"><i class="fas fa-receipt" style="font-size:1.5rem;"></i>No payments recorded</div></div>
  </div>
</div>

<!-- Recharge Modal -->
<div id="rechargeModal" class="modal">
  <div class="modal-content">
    <h2><i class="fas fa-bolt"></i> Recharge — <span id="rechargeSubName"></span></h2>
    <form id="rechargeForm" onsubmit="submitRecharge(event)">
      @csrf
      <input type="hidden" id="rechargeSubId" name="subscriber_id">
      <div class="form-grid" style="grid-template-columns:1fr;">
        <div class="form-group">
          <label>Select Plan *</label>
          <select name="plan_id" id="rechargePlanId" required>
            @foreach($plans as $p)
              <option value="{{ $p->id }}">{{ $p->plan_name }} (₹{{ $p->monthly_price }}/mo)</option>
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label>Months *</label>
          <input type="number" name="months" id="rechargeMonths" min="1" value="1" required>
        </div>
        <div class="form-group" style="display:flex; align-items:center; gap:8px; margin-top:8px;">
          <input type="checkbox" name="generate_invoice" id="rechargeGenerateInvoice" value="1" checked style="width:auto; margin:0; cursor:pointer;">
          <label for="rechargeGenerateInvoice" style="margin:0; font-weight:500; cursor:pointer; color:var(--text-primary); font-size:0.85rem;">Generate Invoice</label>
        </div>
        <div class="form-group" style="display:flex; align-items:center; gap:8px; margin-top:4px;">
          <input type="checkbox" name="record_payment" id="rechargeRecordPayment" value="1" checked style="width:auto; margin:0; cursor:pointer;">
          <label for="rechargeRecordPayment" style="margin:0; font-weight:500; cursor:pointer; color:var(--text-primary); font-size:0.85rem;">Record Payment Receipt</label>
        </div>
      </div>
      <div style="display:flex; gap:10px; margin-top:14px;">
        <button type="button" onclick="hideModal('rechargeModal')" style="flex:1;">Cancel</button>
        <button type="submit" id="rechargeBtn" class="primary" style="flex:1;"><i class="fas fa-bolt"></i> Recharge</button>
      </div>
    </form>
  </div>
</div>

<!-- Sync MikroTik Modal -->
<div id="syncMikrotikModal" class="modal">
  <div class="modal-content" style="max-width:500px;">
    <h2><i class="fas fa-sync" style="color:var(--accent-blue);"></i> Sync MikroTik Routers</h2>
    <form id="syncMikrotikForm" onsubmit="executeMikrotikSync(event)">
      <div class="form-grid" style="grid-template-columns:1fr;">
        <div class="form-group">
          <label style="display:block; margin-bottom:6px; font-size:0.85rem; color:var(--text-secondary); font-weight:600;">Select MikroTik Router *</label>
          <select id="syncRouterSelect" style="width:100%; padding:10px 12px; background:var(--input-bg, var(--card-bg)); border:1px solid var(--border-color); border-radius:8px; color:var(--text-primary); font-size:0.9rem;">
            <option value="all">-- All Active MikroTik Routers --</option>
            @foreach($routers as $r)
              <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->ip_address }})</option>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label style="display:block; margin-bottom:6px; font-size:0.85rem; color:var(--text-secondary); font-weight:600;">Subscribers Scope</label>
          <select id="syncScopeSelect" style="width:100%; padding:10px 12px; background:var(--input-bg, var(--card-bg)); border:1px solid var(--border-color); border-radius:8px; color:var(--text-primary); font-size:0.9rem;">
            <option value="false">All Subscribers (Active & Offline)</option>
            <option value="true">Active Subscribers Only</option>
          </select>
        </div>
      </div>

      <div style="background:rgba(56,189,248,0.08); border:1px solid rgba(56,189,248,0.2); padding:12px; border-radius:8px; margin:16px 0; font-size:0.82rem; color:var(--text-secondary);">
        <i class="fas fa-info-circle" style="color:var(--accent-blue);"></i> This will sync PPPoE secrets, leases, queues, ARP, NAT and Firewall rules with the selected MikroTik router.
      </div>

      <div style="display:flex; gap:10px; margin-top:14px;">
        <button type="button" onclick="hideModal('syncMikrotikModal')" style="flex:1;">Cancel</button>
        <button type="submit" id="startSyncBtn" class="primary" style="flex:1;"><i class="fas fa-play"></i> Start Sync</button>
      </div>
    </form>
  </div>
</div>

<!-- Import Status Modal -->
<div id="importStatusModal" class="modal" style="display:none; align-items:flex-start; justify-content:center;">
  <div class="modal-content" style="max-width:560px; width:90%; position:relative; padding:28px; border-radius:var(--radius-lg); border:1px solid var(--border-color);">
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; border-bottom:1px solid var(--border-color); padding-bottom:14px;">
      <h2 style="margin:0; font-size:1.35rem; font-weight:700; display:flex; align-items:center; gap:10px; color:var(--text-primary);">
        <i class="fas fa-file-import" style="color:var(--accent-blue);"></i> Subscriber Import Status
      </h2>
      <button type="button" onclick="hideModal('importStatusModal')" style="background:none; border:none; color:var(--text-secondary); cursor:pointer; font-size:1.2rem; transition:0.2s;"><i class="fas fa-times"></i></button>
    </div>

    <!-- Loading / Upload Progress State -->
    <div id="importStatusLoading" style="display:none; text-align:center; padding:30px 15px;">
      <div style="position:relative; display:inline-block; margin-bottom:16px;">
        <i id="importLoadingSpinner" class="fas fa-cloud-upload-alt" style="font-size:3rem; color:var(--accent-blue);"></i>
      </div>
      <h3 id="importProgressTitle" style="margin:0 0 8px; font-size:1.2rem; font-weight:700; color:var(--text-primary);">Uploading CSV File...</h3>
      <p id="importProgressSub" style="margin:0 0 20px; color:var(--text-secondary); font-size:0.88rem; line-height:1.4;">Uploading subscriber data to server. Please do not close this window.</p>
      
      <!-- Progress Bar Container -->
      <div style="background:var(--surface-subtle); border:1px solid var(--border-color); border-radius:12px; height:24px; overflow:hidden; position:relative; margin-bottom:12px;">
        <div id="importProgressBar" style="width:0%; height:100%; background:linear-gradient(90deg, #38bdf8, #8b5cf6); transition:width 0.2s ease; border-radius:12px;"></div>
        <span id="importProgressPercent" style="position:absolute; inset:0; display:flex; align-items:center; justify-content:center; font-size:0.82rem; font-weight:800; color:var(--text-primary); text-shadow:0 1px 2px rgba(0,0,0,0.7);">0%</span>
      </div>
      <div id="importProgressDetail" style="font-size:0.8rem; color:var(--text-secondary); font-family:monospace;">Preparing upload...</div>
    </div>

    <!-- Results State -->
    <div id="importStatusResults" style="display:none;">
      <!-- Status Banner -->
      <div id="importStatusBanner" style="padding:14px 18px; border-radius:10px; margin-bottom:22px; display:flex; align-items:center; gap:14px; font-weight:600; font-size:0.95rem; transition:all 0.3s ease;">
        <i id="importStatusBannerIcon" class="fas fa-check-circle" style="font-size:1.5rem; flex-shrink:0;"></i>
        <div style="flex:1;">
          <div id="importStatusBannerTitle" style="font-weight:700; font-size:1rem; margin-bottom:2px;">Import Complete</div>
          <div id="importStatusBannerSub" style="font-weight:400; font-size:0.85rem; opacity:0.9;">Process finished successfully.</div>
        </div>
      </div>

      <!-- Metric Grid -->
      <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:14px; margin-bottom:22px;">
        <div style="background:rgba(56,189,248,0.08); border:1px solid rgba(56,189,248,0.2); border-radius:10px; padding:14px; text-align:center;">
          <div style="font-size:0.75rem; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.06em; font-weight:700;">New Added</div>
          <div id="importCountAdded" style="font-size:1.8rem; font-weight:800; color:var(--accent-blue); margin-top:4px; line-height:1;">0</div>
        </div>
        <div style="background:rgba(192,132,252,0.08); border:1px solid rgba(192,132,252,0.2); border-radius:10px; padding:14px; text-align:center;">
          <div style="font-size:0.75rem; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.06em; font-weight:700;">Updated</div>
          <div id="importCountUpdated" style="font-size:1.8rem; font-weight:800; color:var(--accent-purple); margin-top:4px; line-height:1;">0</div>
        </div>
        <div style="background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.2); border-radius:10px; padding:14px; text-align:center;">
          <div style="font-size:0.75rem; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.06em; font-weight:700;">Skipped</div>
          <div id="importCountSkipped" style="font-size:1.8rem; font-weight:800; color:var(--accent-red); margin-top:4px; line-height:1;">0</div>
        </div>
      </div>

      <!-- Errors / Warnings Detail Box -->
      <div id="importErrorsContainer" style="display:none; margin-bottom:22px;">
        <div style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); margin-bottom:8px; text-transform:uppercase; letter-spacing:0.06em; display:flex; align-items:center; justify-content:space-between;">
          <span><i class="fas fa-exclamation-triangle" style="color:var(--accent-red); margin-right:6px;"></i> Skipped / Errors Details</span>
          <span id="importErrorsBadge" style="background:rgba(239,68,68,0.2); color:var(--accent-red); padding:3px 10px; border-radius:12px; font-size:0.72rem; font-weight:700;">0 errors</span>
        </div>
        <div id="importErrorsList" style="max-height:160px; overflow-y:auto; background:var(--surface-subtle); border:1px solid var(--border-color); border-radius:8px; padding:12px; font-family:monospace; font-size:0.82rem; color:var(--accent-red); display:flex; flex-direction:column; gap:8px;">
        </div>
      </div>

      <!-- Actions -->
      <div style="display:flex; gap:12px;">
        <button type="button" onclick="document.getElementById('csvFileInput').click()" style="flex:1; background:var(--surface-subtle); color:var(--text-primary); border:1px solid var(--border-color); padding:12px 16px; border-radius:8px; cursor:pointer; font-weight:600; font-size:0.9rem; display:flex; align-items:center; justify-content:center; gap:8px; transition:0.2s;">
          <i class="fas fa-file-upload"></i> Import Another
        </button>
        <button type="button" onclick="hideModal('importStatusModal')" style="flex:1; background:var(--accent-blue); color:#fff; border:none; padding:12px 16px; border-radius:8px; cursor:pointer; font-weight:600; font-size:0.9rem; display:flex; align-items:center; justify-content:center; gap:8px; transition:0.2s;">
          <i class="fas fa-check"></i> Done
        </button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
var allSubs=[], sortCol='created_at', sortDir='desc', deleteTarget=null, debTimer=null;
var API_BASE = '{{ url('/api') }}';

document.addEventListener('DOMContentLoaded', () => {
  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.has('search')) {
    document.getElementById('searchInput').value = urlParams.get('search');
    if (!urlParams.has('status')) {
        document.getElementById('statusFilter').value = '';
    }
  } else {
    if (!urlParams.has('status')) {
        document.getElementById('statusFilter').value = 'Active';
    }
  }
  loadSubscribers();
  if (urlParams.get('action') === 'edit') {
    setTimeout(() => {
      openEditModal(urlParams.get('id'));
      window.history.replaceState({}, document.title, window.location.pathname);
    }, 100);
  }
  // Auto-fill price when plan changes
  document.getElementById('subPlan').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    if (opt.dataset.price) document.getElementById('subMonthlyPrice').value = opt.dataset.price;
    const isEditing = document.getElementById('subId').value !== '';
    if (opt.value && !isEditing) {
      const installDateVal = document.getElementById('subInstallDate').value;
      const baseDate = installDateVal ? new Date(installDateVal) : new Date();
      baseDate.setMonth(baseDate.getMonth() + 1);
      document.getElementById('subExpiryDate').value = baseDate.toISOString().split('T')[0];
    }
  });
});

function debounceLoad() { clearTimeout(debTimer); debTimer = setTimeout(loadSubscribers, 320); }

function switchTab(e, tabId) {
  document.querySelectorAll('.modal-tabs button').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.modal-tab-content').forEach(t => t.classList.remove('active'));
  if (e && e.currentTarget) {
    e.currentTarget.classList.add('active');
  } else {
    // Fallback if triggered programmatically
    const btn = document.querySelector(`.modal-tabs button[onclick*="${tabId}"]`);
    if (btn) btn.classList.add('active');
  }
  document.getElementById(tabId).classList.add('active');

  const tabs = ['tab-personal', 'tab-connection', 'tab-billing', 'tab-notes'];
  const currentIndex = tabs.indexOf(tabId);
  
  if (currentIndex === 0) {
    document.getElementById('subBackBtn').style.display = 'none';
  } else {
    document.getElementById('subBackBtn').style.display = '';
  }

  if (currentIndex === tabs.length - 1) {
    document.getElementById('subNextBtn').style.display = 'none';
    document.getElementById('subSaveBtn').style.display = '';
  } else {
    document.getElementById('subNextBtn').style.display = '';
    document.getElementById('subSaveBtn').style.display = 'none';
  }
}

function nextTab() {
  const tabs = ['tab-personal', 'tab-connection', 'tab-billing', 'tab-notes'];
  const currentTab = document.querySelector('.modal-tab-content.active').id;
  const currentIndex = tabs.indexOf(currentTab);
  if (currentIndex < tabs.length - 1) {
    switchTab(null, tabs[currentIndex + 1]);
  }
}

function prevTab() {
  const tabs = ['tab-personal', 'tab-connection', 'tab-billing', 'tab-notes'];
  const currentTab = document.querySelector('.modal-tab-content.active').id;
  const currentIndex = tabs.indexOf(currentTab);
  if (currentIndex > 0) {
    switchTab(null, tabs[currentIndex - 1]);
  }
}

async function loadSubscribers() {
  const search = document.getElementById('searchInput').value;
  const status = document.getElementById('statusFilter').value;
  const pkg    = document.getElementById('packageFilter').value;
  const connType = document.getElementById('connTypeFilter').value;
  const routerId = document.getElementById('routerFilter').value;
  try {
  let apiUrl = `${API_BASE}/subscribers?search=${encodeURIComponent(search)}&status=${encodeURIComponent(status)}&package=${encodeURIComponent(pkg)}`;
    if (connType) apiUrl += `&connection_type=${encodeURIComponent(connType)}`;
    if (routerId) apiUrl += `&router_id=${encodeURIComponent(routerId)}`;
    const res = await fetch(apiUrl);
    const data = await res.json();
    allSubs = data.subscribers || [];
    const s = data.stats || {};
    document.getElementById('statTotal').textContent     = s.total ?? 0;
    if (document.getElementById('statNotActivated')) document.getElementById('statNotActivated').textContent = s.not_activated ?? 0;
    document.getElementById('statActive').textContent    = s.active ?? 0;
    document.getElementById('statExpiringToday').textContent = s.expiring_today ?? 0;
    document.getElementById('statExpiredToday').textContent = s.expired_today ?? 0;
    document.getElementById('statSuspended').textContent = s.suspended ?? 0;
    document.getElementById('statExpireThisMonth').textContent= s.expire_this_month ?? 0;
    document.getElementById('statExpiringSoon').textContent = s.expiring_soon ?? 0;
    document.getElementById('statExpired').textContent   = s.expired ?? 0;
    const pkgSel = document.getElementById('packageFilter');
    const cur = pkgSel.value;
    pkgSel.innerHTML = '<option value="">All Packages</option>';
    (data.packages || []).forEach(p => { const o = document.createElement('option'); o.value = p; o.textContent = p; if (p===cur) o.selected=true; pkgSel.appendChild(o); });
    renderTable();
    startTrafficPolling();
  } catch(e) {
    document.getElementById('subTableBody').innerHTML = `<tr><td colspan="8" class="empty-state"><i class="fas fa-exclamation-triangle"></i>Failed to load.</td></tr>`;
  }
}

function sortBy(col) {
  if (sortCol===col) sortDir = sortDir==='asc'?'desc':'asc';
  else { sortCol=col; sortDir='asc'; }
  document.querySelectorAll('.sub-table th').forEach(th => th.classList.remove('sorted'));
  const th = document.getElementById('th-'+col);
  if (th) { th.classList.add('sorted'); th.querySelector('.sort-icon').innerHTML = `<i class="fas fa-sort-${sortDir==='asc'?'up':'down'}"></i>`; }
  renderTable();
}

function renderTable() {
  const sorted = [...allSubs].sort((a,b) => {
    let va = a[sortCol], vb = b[sortCol];
    if (sortCol === 'balance' || sortCol === 'monthly_price' || sortCol === 'live_dl' || sortCol === 'downloaded_gb') { va = parseFloat(va)||0; vb = parseFloat(vb)||0; return sortDir==='asc' ? va-vb : vb-va; }
    va = (va??'').toString().toLowerCase(); vb = (vb??'').toString().toLowerCase();
    return sortDir==='asc' ? va.localeCompare(vb) : vb.localeCompare(va);
  });
  const tbody = document.getElementById('subTableBody');
  if (!sorted.length) {
    tbody.innerHTML = `<tr><td colspan="12"><div class="empty-state"><i class="fas fa-users-slash"></i>No subscribers found.</div></td></tr>`;
    document.getElementById('subCount').textContent = '';
    return;
  }
  
  const today = new Date();
  today.setHours(0,0,0,0);
  
  tbody.innerHTML = sorted.map(s => {
    const initials = (s.full_name||'?').split(' ').slice(0,2).map(w => w[0]).join('').toUpperCase();
    let badge = '';
    if (s.status === 'Active') {
      badge = '<span class="badge badge-active"><i class="fas fa-circle" style="font-size:.45rem;"></i> Active</span>';
    } else if (s.status === 'Suspended') {
      badge = '<span class="badge badge-suspended"><i class="fas fa-pause-circle" style="font-size:.45rem;"></i> Suspended</span>';
    } else if (s.status === 'Expired') {
      badge = '<span class="badge" style="background:rgba(244,63,94,.15); color:#f43f5e;"><i class="fas fa-exclamation-circle" style="font-size:.45rem;"></i> Expired</span>';
    } else if (s.status === 'Not Activated') {
      badge = '<span class="badge" style="background:rgba(239,68,68,0.15); color:var(--accent-red);"><i class="fas fa-exclamation-triangle" style="font-size:.45rem;"></i> Not Activated</span>';
    } else {
      badge = '<span class="badge badge-terminated"><i class="fas fa-times-circle" style="font-size:.45rem;"></i> Terminated</span>';
    }
    const planText = s.plan_name ? `${esc(s.plan_name)}` : (s.package ? esc(s.package) : '—');
    const planSpeeds = s.download_mbps ? `<br><small class="text-secondary">${s.download_mbps}/${s.upload_mbps} Mbps</small>` : '';
    const ct = (s.connection_type||'PPPoE').toLowerCase();
    const connBadge = `<span class="conn-badge conn-${ct}">${esc(s.connection_type||'PPPoE')}</span>`;
    const pppoe = s.pppoe_username ? `<br><small class="text-secondary"><i class="fas fa-key"></i> ${esc(s.pppoe_username)}</small>` : '';
    const routerName = s.mikrotik_name ? `<br><small class="text-secondary" style="display:inline-block; max-width:105px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; vertical-align:bottom;" title="${esc(s.mikrotik_name)}"><i class="fas fa-network-wired" style="opacity:0.7; margin-right:3px;"></i>${esc(s.mikrotik_name)}</small>` : '';
    const ont = s.ont_serial ? `<code style="font-size:.74rem; color:var(--accent-blue);">${s.ont_serial}</code>` : '<span class="text-secondary">—</span>';
    const bal = parseFloat(s.balance||0);
    const balClass = bal > 0 ? 'balance-positive' : 'balance-zero';
    const balText = bal > 0 ? `₹${bal.toLocaleString()}` : '₹0';
    const toggleLabel = s.status==='Active' ? 'Suspend' : 'Activate';
    const toggleStatus = s.status==='Active' ? 'Suspended' : 'Active';
    
    // Expiry calculation
    let expiryHTML = '<span class="text-secondary">—</span>';
    if (s.expiry_date) {
      const expDate = new Date(s.expiry_date);
      expDate.setHours(0,0,0,0);
      const diffTime = expDate - today;
      const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
      
      let expColor = '';
      let expIcon = '';
      if (diffDays < 0) {
        expColor = 'color: var(--accent-rose); font-weight: 700;';
        expIcon = '<i class="fas fa-exclamation-circle" style="margin-right:4px;"></i>';
      } else if (diffDays <= 3) {
        expColor = 'color: var(--accent-amber); font-weight: 600;';
        expIcon = '<i class="fas fa-clock" style="margin-right:4px;"></i>';
      }
      expiryHTML = `<span style="${expColor}">${expIcon}${s.expiry_date}</span>`;
    }
    
    // Net Status fallback
    const isOnline = s.is_online === true;
    const netStatusBadge = isOnline 
      ? '<span style="color:#22c55e; font-weight:600; font-size:.8rem;"><i class="fas fa-circle" style="font-size:.5rem; margin-right:4px;"></i>Online</span>'
      : '<span style="color:var(--text-secondary); font-weight:600; font-size:.8rem;"><i class="fas fa-circle" style="font-size:.5rem; margin-right:4px;"></i>Offline</span>';
    
    const acsBtn = s.acs_device 
      ? `<a href="/acs-devices/${s.acs_device.id}" class="sub-act-btn sub-act-acs" title="View ACS Device"><i class="fas fa-satellite-dish"></i></a>` 
      : '';

    const isNotActivated = s.status === 'Not Activated';
    const trStyle = isNotActivated ? 'background: rgba(239,68,68,0.05); border-left: 3px solid var(--accent-red);' : '';

    return `<tr style="${trStyle}">
      <td style="text-align:center;"><input type="checkbox" class="sub-checkbox" value="${s.id}" onclick="updateBulkActions()"></td>
      <td>
        <div class="sub-name-cell">
          <a href="/subscribers/${s.id}/view" id="sub-avatar-${s.id}" class="sub-avatar ${isOnline ? 'online' : 'offline'}" title="${isOnline ? 'Online' : 'Offline'} — View ${esc(s.full_name)}">${initials}</a>
          <div>
            <a href="/subscribers/${s.id}/view" class="sub-name-link" title="${esc(s.full_name)}">${esc(s.full_name)}</a>
            <div style="font-size:.75rem; color:var(--text-secondary);"><i class="fas fa-user-circle" style="margin-right:3px;"></i>${esc(s.pppoe_username||'—')}</div>
          </div>
        </div>
      </td>
      <td>
        <div style="font-weight:500; white-space:nowrap;">${esc(s.phone||'—')}</div>
        <div style="font-size:.69rem; color:var(--text-secondary); max-width:88px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="${esc(s.address||'')}">${esc(s.address||'—')}</div>
      </td>
      <td class="hide-on-mobile">
        ${connBadge}
        <br><code style="font-size:.69rem; color:var(--accent-blue);">${esc(s.static_ip || s.public_ip || '—')}</code>
        ${routerName}
      </td>
      <td class="hide-on-mobile" style="white-space:nowrap;">
        <div style="font-size:.7rem; color:var(--text-secondary); line-height:1.35;">
          <div style="color:var(--text-primary);"><i class="fas fa-arrow-down" style="color:var(--accent-blue); font-size:.6rem; margin-right:2px;"></i><span id="traffic-dl-${s.id}">${s.downloaded_gb !== undefined ? s.downloaded_gb : '0.00'}</span>G</div>
          <div><i class="fas fa-arrow-up" style="color:var(--accent-teal); font-size:.6rem; margin-right:2px;"></i><span id="traffic-ul-${s.id}">${s.uploaded_gb !== undefined ? s.uploaded_gb : '0.00'}</span>G</div>
        </div>
      </td>
      <td class="hide-on-mobile" style="white-space:nowrap;">
        <div style="font-size:.7rem; color:var(--text-secondary); line-height:1.35;">
          <div style="color:var(--text-primary);"><i class="fas fa-arrow-down" style="color:var(--accent-blue); font-size:.6rem; margin-right:2px;"></i><span id="speed-dl-${s.id}">${Number(s.live_dl || 0).toFixed(2)}</span>M</div>
          <div><i class="fas fa-arrow-up" style="color:var(--accent-teal); font-size:.6rem; margin-right:2px;"></i><span id="speed-ul-${s.id}">${Number(s.live_ul || 0).toFixed(2)}</span>M</div>
        </div>
      </td>
      <td class="hide-on-mobile">
        ${badge}
        <div style="margin-top:4px; font-size:0.68rem; white-space:nowrap;">${expiryHTML}</div>
      </td>
      <td id="netstatus-${s.id}">${netStatusBadge}</td>
      <td class="hide-on-mobile"><span style="background:rgba(139,92,246,.12); color:var(--accent-purple); padding:2px 6px; border-radius:10px; font-size:.64rem; font-weight:600; display:inline-block; max-width:74px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="${planText}">${planText}</span>${planSpeeds}</td>
      <td style="text-align:right;">
        <div class="sub-actions-wrap">
        ${s.status === 'Not Activated' ? `<button class="sub-act-btn sub-act-activate" title="Activate Now" onclick="activateSubscriber(${s.id})"><i class="fas fa-play"></i></button>` : ''}
        ${acsBtn}
        <button class="sub-act-btn sub-act-sync" title="Sync to MikroTik" onclick="syncSingleSubscriber(${s.id})"><i class="fas fa-sync"></i></button>
        <a class="sub-act-btn sub-act-view" title="View" href="/subscribers/${s.id}/view"><i class="fas fa-eye"></i></a>
        <button class="sub-act-btn sub-act-recharge" title="Recharge" data-username="${esc(s.username)}" onclick="openRechargeModal(${s.id}, this.dataset.username)"><i class="fas fa-bolt"></i></button>
        <button class="sub-act-btn sub-act-pay" title="Payment" data-username="${esc(s.username)}" onclick="openPayModal(${s.id}, this.dataset.username)"><i class="fas fa-money-bill"></i></button>
        <button class="sub-act-btn sub-act-edit" title="Edit" onclick="openEditModal(${s.id})"><i class="fas fa-edit"></i></button>
        <button class="sub-act-btn sub-act-del" title="Delete" data-username="${esc(s.username)}" onclick="openDeleteModal(${s.id}, this.dataset.username)"><i class="fas fa-trash"></i></button>
        </div>
      </td>
    </tr>`;
  }).join('');
  document.getElementById('subCount').textContent = `Showing ${sorted.length} subscriber${sorted.length!==1?'s':''}`;
}

function esc(s) { return String(s??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }

function autoGenPPPoE() {
  const name = document.getElementById('subName').value.trim().toLowerCase().replace(/\s+/g,'_').replace(/[^a-z0-9_]/g,'');
  const suffix = String(Math.floor(Math.random()*900)+100);
  document.getElementById('subPPPoEUser').value = (name || 'user') + '_' + suffix;
  document.getElementById('subPPPoEPass').value = Array.from({length:10}, ()=>'abcdefghijklmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'[Math.floor(Math.random()*58)]).join('');
}

async function autoGenMac() {
  const btn = event.currentTarget;
  const oldHtml = btn.innerHTML;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Fetching...';
  
  const staticIp = document.getElementById('subStaticIp').value.trim();
  const publicIp = document.getElementById('subPublicIp').value.trim();
  const ip = publicIp || staticIp;
  const pppoe = document.getElementById('subPPPoEUser').value.trim() || document.getElementById('subPortalUsername').value.trim();
  const router_id = document.getElementById('subRouter').value;
  
  try {
    const res = await fetch(`{{ url('/api') }}/tools/discover-mac?ip=${encodeURIComponent(ip)}&pppoe=${encodeURIComponent(pppoe)}&router_id=${encodeURIComponent(router_id)}`);
    const data = await res.json();
    if (data.success && data.mac) {
      document.getElementById('subMac').value = data.mac;
      document.getElementById('subMacBindChoice').value = 'yes';
      onMacBindChoiceChange();
      toast(`MAC address found: ${data.mac}`, false);
    } else {
      toast(data.message || 'MAC not found on router active sessions or leases', true);
    }
  } catch (e) {
    console.error(e);
    toast('Error fetching MAC from router', true);
  } finally {
    btn.innerHTML = oldHtml;
  }
}

function clearForm() {
  ['subId','subName','subPhone','subEmail','subPortalUsername','subPortalPassword','subAddress','subBuilding','subNationalId','subArea','subFathersName','subDistrict','subState','subPPPoEUser','subPPPoEPass','subStaticIp','subPublicIp','subMac','subNotes','subMkProfile','subMkQueue'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('subPortalUsername').dataset.userEdited = 'false';
  document.getElementById('subRouter').value = '';
  document.getElementById('subStatus').value = 'Active';
  document.getElementById('subPlan').value = '';
  
  document.getElementById('subConnType').value = 'PPPoE';
  onConnTypeChange();
  document.getElementById('subIpType').value = 'none';
  onIpTypeChange();
  document.getElementById('subMacBindChoice').value = 'no';
  onMacBindChoiceChange();
  document.getElementById('subInstallDate').value = '';
  document.getElementById('subExpiryDate').value = '';
  document.getElementById('subMonthlyPrice').value = 0;
  document.getElementById('subDueDay').value = 1;
  document.getElementById('subBalance').value = 0;
  // Reset to first tab
  document.querySelectorAll('.modal-tabs button')[0].click();
}

async function fetchIpPools(targetStaticIp = '', targetPublicIp = '') {
  const routerId = document.getElementById('subRouter').value;
  const staticPoolSelect = document.getElementById('subStaticPool');
  const publicPoolSelect = document.getElementById('subPublicPool');

  if (!staticPoolSelect || !publicPoolSelect) return;

  const currentStaticPool = staticPoolSelect.value;
  const currentPublicPool = publicPoolSelect.value;

  try {
    const res = await fetch(`{{ url('/api') }}/tools/ip-pools?router_id=${encodeURIComponent(routerId)}`);
    const data = await res.json();
    const pools = data.pools || [];

    let poolOptions = '<option value="">Select Pool...</option>';
    pools.forEach(p => {
      const pName = typeof p === 'string' ? p : (p.name || p);
      poolOptions += `<option value="${esc(pName)}">${esc(pName)}</option>`;
    });

    staticPoolSelect.innerHTML = poolOptions;
    publicPoolSelect.innerHTML = poolOptions;

    if (currentStaticPool) staticPoolSelect.value = currentStaticPool;
    if (currentPublicPool) publicPoolSelect.value = currentPublicPool;

    if (staticPoolSelect.value) {
      fetchAvailableIps('subStaticPool', 'dlStaticIps', 'subStaticIp', targetStaticIp);
    }
    if (publicPoolSelect.value) {
      fetchAvailableIps('subPublicPool', 'dlPublicIps', 'subPublicIp', targetPublicIp);
    }
  } catch (e) {
    console.error('Error fetching IP pools:', e);
  }
}

async function fetchAvailableIps(poolSelectId, datalistId, inputId, defaultIp = '') {
  const poolSelect = document.getElementById(poolSelectId);
  const datalist = document.getElementById(datalistId);
  const inputEl = document.getElementById(inputId);

  if (!poolSelect || !datalist || !inputEl) return;

  const poolName = poolSelect.value;
  const routerId = document.getElementById('subRouter').value;
  const currentIp = defaultIp || inputEl.value.trim();

  datalist.innerHTML = '';

  if (!poolName) return;

  try {
    const res = await fetch(`{{ url('/api') }}/tools/ip-pools/available?router_id=${encodeURIComponent(routerId)}&pool_name=${encodeURIComponent(poolName)}&current_ip=${encodeURIComponent(currentIp)}`);
    const data = await res.json();

    if (data.success && Array.isArray(data.ips)) {
      let optionsHtml = '';
      data.ips.forEach(ip => {
        optionsHtml += `<option value="${esc(ip)}"></option>`;
      });
      datalist.innerHTML = optionsHtml;

      if (!inputEl.value.trim() && data.ips.length > 0) {
        inputEl.value = data.ips[0];
      }

      toast(`Loaded ${data.ips.length} available IP(s) for ${poolName}`, false);
    } else {
      toast(data.message || `No available IPs found for pool ${poolName}`, true);
    }
  } catch (e) {
    console.error('Error fetching available IPs:', e);
  }
}

function openAddModal() {
  document.getElementById('subModalTitle').innerHTML = '<i class="fas fa-user-plus"></i> Add Subscriber';
  clearForm();
  document.getElementById('subIpType').value = 'none'; // reset to none
  document.getElementById('subInstallDate').value = new Date().toISOString().split('T')[0];
  
  // Populate Pending KYC dropdown
  const pendingKycGroup = document.getElementById('pendingKycGroup');
  const pendingKycSelect = document.getElementById('pendingKycSelect');
  const pendingSubs = allSubs.filter(s => s.status === 'Not Activated');
  
  if (pendingSubs.length > 0) {
      pendingKycGroup.style.display = 'block';
      let options = '<option value="">-- Select a pending KYC application to auto-fill --</option>';
      pendingSubs.forEach(s => {
          options += `<option value="${s.id}">${esc(s.full_name)} (${esc(s.phone)}) - ${esc(s.area || s.district || 'No Area')}</option>`;
      });
      pendingKycSelect.innerHTML = options;
  } else {
      pendingKycGroup.style.display = 'none';
  }
  
  // Clear Queue Name so it can be auto-filled
  document.getElementById('subMkQueue').value = '';
  document.getElementById('subMkQueue').dataset.userEdited = 'false';
  
  fetchIspRoutes();
  fetchIpPools();
  onIpTypeChange(); // trigger UI update
  showModal('subModal');
}

async function loadKycData(id) {
    if (!id) { clearForm(); return; }
    try {
        const res = await fetch(`${API_BASE}/subscribers/${id}`);
        if (!res.ok) throw new Error('Failed to load');
        const s = await res.json();
        
        document.getElementById('subId').value = s.id;
        document.getElementById('subName').value = s.full_name || '';
        document.getElementById('subPhone').value = s.phone || '';
        document.getElementById('subPortalUsername').value = s.phone || '';
        document.getElementById('subEmail').value = s.email || '';
        document.getElementById('subNationalId').value = s.national_id || '';
        document.getElementById('subAddress').value = s.address || '';
        document.getElementById('subArea').value = s.area || '';
        document.getElementById('subDistrict').value = s.district || '';
        document.getElementById('subState').value = s.state || '';
        document.getElementById('subFathersName').value = s.fathers_name || '';
        document.getElementById('subConnType').value = s.connection_type || 'PPPoE';
        if(s.plan_id) document.getElementById('subPlan').value = s.plan_id;
        document.getElementById('subNotes').value = s.notes || '';
        
        // Trigger changes
        onConnTypeChange();
        const planSelect = document.getElementById('subPlan');
        if(planSelect.selectedIndex > 0) {
            planSelect.dispatchEvent(new Event('change'));
        }
        
        autoFillQueueName(); // Auto fill the queue name
        toast('KYC data loaded into form', false);
    } catch (e) {
        toast('Error loading KYC data', true);
    }
}

function autoFillQueueName() {
    const name = document.getElementById('subName').value;
    const queueInput = document.getElementById('subMkQueue');
    const isEditing = document.getElementById('subId').value !== '';
    
    // Only autofill if they haven't manually typed a queue name
    if (queueInput.dataset.userEdited === 'true' && isEditing) return;
    
    // Auto-generate queue name (lowercase, spaces to dashes)
    const generatedQueue = name.trim().toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-]/g, '');
    queueInput.value = generatedQueue;
}

function syncPortalUsername(val) {
    const clean = val.replace(/\s+/g, '').trim();
    const portalUser = document.getElementById('subPortalUsername');
    const pppoeUser = document.getElementById('subPPPoEUser');
    const isEditing = document.getElementById('subId').value !== '';
    
    if (portalUser && (portalUser.dataset.userEdited !== 'true' || !isEditing)) {
        portalUser.value = clean;
    }
    if (pppoeUser && (pppoeUser.dataset.userEdited !== 'true' || !isEditing) && (!pppoeUser.value || pppoeUser.value.startsWith('pppoe_'))) {
        pppoeUser.value = clean;
    }
}

// Mark the queue input as user-edited if they manually type in it
document.addEventListener('DOMContentLoaded', () => {
    const queueInput = document.getElementById('subMkQueue');
    if(queueInput) {
        queueInput.addEventListener('input', function() {
            this.dataset.userEdited = 'true';
        });
    }
    const portalUserEl = document.getElementById('subPortalUsername');
    if(portalUserEl) {
        portalUserEl.addEventListener('input', function() {
            this.dataset.userEdited = 'true';
        });
    }
});

async function openEditModal(id) {
  const res = await fetch(`{{ url('/api') }}/subscribers/${id}`);
  if (!res.ok) { toast('Failed to load', true); return; }
  const s = await res.json();
  document.getElementById('subModalTitle').innerHTML = '<i class="fas fa-user-edit"></i> Edit Subscriber';
  showModal('subModal');
  document.getElementById('subId').value = s.id;
  document.getElementById('subName').value = s.full_name||'';
  document.getElementById('subPhone').value = s.phone||'';
  document.getElementById('subEmail').value = s.email||'';
  document.getElementById('subPortalUsername').value = s.username||s.phone||'';
  document.getElementById('subPortalUsername').dataset.userEdited = 'true';
  document.getElementById('subPortalPassword').value = ''; // Always empty on load
  document.getElementById('subAddress').value = s.address||'';
  document.getElementById('subBuilding').value = s.building||'';
  document.getElementById('subNationalId').value = s.national_id||'';
  document.getElementById('subArea').value = s.area||'';
  document.getElementById('subFathersName').value = s.fathers_name||'';
  document.getElementById('subDistrict').value = s.district||'';
  document.getElementById('subState').value = s.state||'';
  document.getElementById('subStatus').value = s.status||'Active';
  document.getElementById('subPlan').value = s.plan_id||'';
  
  document.getElementById('subConnType').value = s.connection_type||'PPPoE';
  document.getElementById('subIsp').value = s.isp_route||'Auto';
  document.getElementById('subOutInterface').value = s.nat_out_interface||'Auto';
  onConnTypeChange();
  document.getElementById('subStaticIp').value = s.static_ip||'';
  document.getElementById('subPublicIp').value = s.public_ip||'';
  
  if (s.public_ip) {
      document.getElementById('subIpType').value = 'public';
  } else if (s.static_ip) {
      document.getElementById('subIpType').value = 'private';
  } else {
      document.getElementById('subIpType').value = 'none';
  }
  onIpTypeChange();
  
  fetchIpPools(s.static_ip, s.public_ip);
  
  document.getElementById('subMac').value = s.mac_address||'';
  if (s.mac_address) {
    document.getElementById('subMacBindChoice').value = 'yes';
  } else {
    document.getElementById('subMacBindChoice').value = 'no';
  }
  onMacBindChoiceChange();
  
  // Format dates correctly for HTML5 date inputs (YYYY-MM-DD)
  const formatDate = (dateStr) => dateStr ? dateStr.split(' ')[0].split('T')[0] : '';
  
  document.getElementById('subInstallDate').value = formatDate(s.installation_date);
  document.getElementById('subExpiryDate').value = formatDate(s.expiry_date);
  
  document.getElementById('subPPPoEUser').value = s.pppoe_username||'';
  document.getElementById('subPPPoEPass').value = s.pppoe_password||'';
  document.getElementById('subRouter').value = s.mikrotik_id||'';
  document.getElementById('subMkProfile').value = s.mikrotik_profile||'';
  document.getElementById('subMkQueue').value = s.mikrotik_queue||'';
  if (!s.mikrotik_queue) {
      document.getElementById('subMkQueue').dataset.userEdited = 'false';
      autoFillQueueName();
  } else {
      document.getElementById('subMkQueue').dataset.userEdited = 'true';
  }
  document.getElementById('subMonthlyPrice').value = s.monthly_price||0;
  document.getElementById('subDueDay').value = s.due_day||1;
  document.getElementById('subBalance').value = s.balance||0;
  document.getElementById('subNotes').value = s.notes||'';
  await fetchIspRoutes(s.isp_route, s.nat_out_interface);
  document.querySelectorAll('.modal-tabs button')[1].click();
}

async function saveSubscriber(e) {
  e.preventDefault();
  
  const statusEl = document.getElementById('subStatus');
  const id = document.getElementById('subId').value;
  const payload = {
    full_name: document.getElementById('subName').value.trim(),
  };
  if (!payload.full_name) {
    toast('Full Name is required', true);
    return;
  }

  const macBindChoice = document.getElementById('subMacBindChoice').value;
  const rawMac = document.getElementById('subMac').value.trim();
  if (macBindChoice === 'yes') {
    if (!rawMac) {
      toast('MAC Address is required when MAC Bind is enabled', true);
      const tabs = document.querySelectorAll('.modal-tabs button');
      if (tabs.length > 1) tabs[1].click();
      document.getElementById('subMac').focus();
      return;
    }
    const cleanMac = rawMac.replace(/-/g, ':').toUpperCase();
    const macRegex = /^([0-9A-F]{2}:){5}[0-9A-F]{2}$/;
    if (!macRegex.test(cleanMac)) {
      toast('Invalid MAC Address format (e.g. AA:BB:CC:DD:EE:FF)', true);
      const tabs = document.querySelectorAll('.modal-tabs button');
      if (tabs.length > 1) tabs[1].click();
      document.getElementById('subMac').focus();
      return;
    }
    document.getElementById('subMac').value = cleanMac;
  }

  const btn = document.getElementById('subSaveBtn');
  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';
  const fullPayload = {
    full_name: payload.full_name,
    phone: document.getElementById('subPhone').value.trim(),
    email: document.getElementById('subEmail').value.trim(),
    username: document.getElementById('subPortalUsername').value.trim() || document.getElementById('subPhone').value.trim(),
    password: document.getElementById('subPortalPassword').value.trim(),
    address: document.getElementById('subAddress').value.trim(),
    building: document.getElementById('subBuilding').value.trim(),
    national_id: document.getElementById('subNationalId').value.trim(),
    area: document.getElementById('subArea').value.trim(),
    fathers_name: document.getElementById('subFathersName').value.trim(),
    district: document.getElementById('subDistrict').value.trim(),
    state: document.getElementById('subState').value.trim(),
    status: document.getElementById('subStatus').value,
    plan_id: document.getElementById('subPlan').value || null,
    package: 'Basic',
    connection_type: document.getElementById('subConnType').value,
    isp_route: document.getElementById('subIsp').value,
    nat_out_interface: document.getElementById('subOutInterface').value,
    acs_device_id: null,
    static_ip: document.getElementById('subIpType').value === 'private' ? document.getElementById('subStaticIp').value.trim() : (document.getElementById('subIpType').value === 'public' ? document.getElementById('subStaticIp').value.trim() : ''),
    public_ip: document.getElementById('subIpType').value === 'public' ? (document.getElementById('subPublicIp').value.trim() || document.getElementById('subStaticIp').value.trim()) : '',
    mac_bind: macBindChoice,
    mac_address: macBindChoice === 'yes' ? document.getElementById('subMac').value.trim() : '',
    installation_date: document.getElementById('subInstallDate').value,
    expiry_date: document.getElementById('subExpiryDate').value,
    pppoe_username: document.getElementById('subPPPoEUser').value.trim() || document.getElementById('subPortalUsername').value.trim() || document.getElementById('subPhone').value.trim(),
    pppoe_password: document.getElementById('subPPPoEPass').value.trim(),
    mikrotik_id: document.getElementById('subRouter').value || null,
    mikrotik_profile: document.getElementById('subMkProfile').value.trim(),
    mikrotik_queue: document.getElementById('subMkQueue').value.trim(),
    monthly_price: document.getElementById('subMonthlyPrice').value,
    due_day: document.getElementById('subDueDay').value,
    balance: document.getElementById('subBalance').value,
    notes: document.getElementById('subNotes').value.trim()
  };
  try {
    const url = id ? `${API_BASE}/subscribers/${id}` : `${API_BASE}/subscribers`;
    // API uses POST for both create and update in this app's api.php
    const method = 'POST';
    const res = await fetch(url, {
      method: method,
      headers: {'Content-Type':'application/json', 'Accept': 'application/json'},
      body: JSON.stringify(fullPayload)
    });

    console.log('Saving subscriber to', url, 'payload:', fullPayload);
    let data = null;
    const text = await res.text();
    try { data = JSON.parse(text); } catch(e) { data = null; }
    console.log('Server response', res.status, res.statusText, text, data);

    if (!res.ok) {
      const bodyText = data && (data.message || data.error) ? (data.message || data.error) : text;
      toast(`Error ${res.status}: ${bodyText}`, true);
    } else {
      if (data && data.success) {
        toast(data.message || 'Saved');
        hideModal('subModal');
        loadSubscribers();
      } else {
        const msg = (data && (data.message || data.error)) || 'Unknown error';
        toast(msg, true);
      }
    }
  } catch (err) {
    console.error('saveSubscriber error', err);
    toast('Network error: ' + (err.message || ''), true);
  }
  finally { btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Save Subscriber'; }
}

/* Activate Subscriber */
async function activateSubscriber(id) {
  if (!confirm("Are you sure you want to activate this subscriber on the network?")) return;
  try {
    const res = await fetch(`{{ url('/api') }}/subscribers/${id}/activate`, {
      method:'POST', headers:{'Content-Type':'application/json'}
    });
    const d = await res.json();
    if (d.success) { toast(d.message); loadSubscribers(); }
    else toast(d.message || 'Activation failed', true);
  } catch (err) { toast('Network error: ' + err.message, true); }
}

/* Status toggle */
async function toggleStatus(id, newStatus) {
  try {
    const res = await fetch(`{{ url('/api') }}/subscribers/${id}/status`, {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({status: newStatus})
    });
    const d = await res.json();
    if (d.success) { toast(d.message); loadSubscribers(); }
    else toast('Failed', true);
  } catch { toast('Network error', true); }
}

/* Delete */
function openDeleteModal(id, name) { deleteTarget = id; document.getElementById('deleteSubName').textContent = `Delete "${name}"?`; showModal('deleteModal'); }
async function confirmDelete() {
  if (!deleteTarget) return;
  const btn = document.getElementById('confirmDeleteBtn');
  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
  try {
    const res = await fetch(`{{ url('/api') }}/subscribers/${deleteTarget}`, {method:'DELETE'});
    const d = await res.json();
    if (d.success) { toast('Deleted'); hideModal('deleteModal'); loadSubscribers(); }
    else toast('Failed', true);
  } catch { toast('Network error', true); }
  finally { btn.disabled = false; btn.innerHTML = '<i class="fas fa-trash"></i> Delete'; deleteTarget = null; }
}

/* Payments */
function openRechargeModal(id, name) {
  document.getElementById('rechargeSubId').value = id;
  document.getElementById('rechargeSubName').textContent = name;
  showModal('rechargeModal');
}

async function submitRecharge(event) {
  event.preventDefault();
  const btn = document.getElementById('rechargeBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
  
  const payload = {
    subscriber_id: document.getElementById('rechargeSubId').value,
    plan_id: document.getElementById('rechargePlanId').value,
    months: document.getElementById('rechargeMonths').value,
    generate_invoice: document.getElementById('rechargeGenerateInvoice').checked ? 1 : 0,
    record_payment: document.getElementById('rechargeRecordPayment').checked ? 1 : 0,
    _token: document.querySelector('input[name="_token"]').value
  };

  try {
    const res = await fetch(`{{ route('subscribers.recharge') }}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify(payload)
    });
    
    const data = await res.json();
    if (res.ok && data.success) {
      toast(data.message || 'Recharge successful');
      hideModal('rechargeModal');
      loadSubscribers(); // Refresh the list
    } else {
      toast(data.message || 'Recharge failed', true);
    }
  } catch (err) {
    toast('Network error during recharge', true);
  } finally {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-bolt"></i> Recharge';
  }
}

async function openPayModal(id, name) {
  document.getElementById('paySubId').value = id;
  document.getElementById('paySubName').textContent = name;
  document.getElementById('payAmount').value = '';
  document.getElementById('payDate').value = new Date().toISOString().split('T')[0];
  document.getElementById('payReceipt').value = 'REC-' + Math.floor(100000 + Math.random() * 900000);
  document.getElementById('payNotes').value = '';
  document.getElementById('payMethod').value = 'Cash';
  showModal('payModal');
  loadPayments(id);
}

async function loadPayments(subId) {
  const hist = document.getElementById('payHistory');
  try {
    const res = await fetch(`{{ url('/api') }}/subscribers/${subId}/payments`);
    const data = await res.json();
    const pays = data.payments || [];
    if (!pays.length) { hist.innerHTML = '<div class="empty-state" style="padding:20px;"><i class="fas fa-receipt" style="font-size:1.5rem;"></i>No payments yet</div>'; return; }
    hist.innerHTML = pays.map(p => `
      <div class="pay-row">
        <div>
          <strong style="color:var(--accent-green);">₹${Number(p.amount).toLocaleString()}</strong>
          <span class="text-secondary" style="margin-left:8px; font-size:.78rem;">${p.payment_method}</span>
          ${p.receipt_number ? `<span class="text-secondary" style="margin-left:6px; font-size:.72rem;">#${esc(p.receipt_number)}</span>` : ''}
        </div>
        <div style="display:flex; align-items:center; gap:10px;">
          <span class="text-secondary" style="font-size:.78rem;">${p.payment_date||''}</span>
          <button class="tbl-btn del" onclick="deletePayment(${subId},${p.id})" title="Remove"><i class="fas fa-times"></i></button>
        </div>
      </div>`).join('');
  } catch { hist.innerHTML = '<div class="text-secondary" style="padding:12px;">Error loading payments</div>'; }
}

async function releaseMac() {
  const btn = event ? event.currentTarget : null;
  const oldHtml = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Releasing…';
  }

  document.getElementById('subMac').value = '';
  document.getElementById('subMacBindChoice').value = 'no';
  onMacBindChoiceChange();

  const subId = document.getElementById('subId').value;
  if (subId) {
    try {
      const res = await fetch(`${API_BASE}/subscribers/${subId}/release-mac`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        }
      });
      const data = await res.json();
      if (res.ok && data.success) {
        toast(data.message || 'MAC Address released & removed from router', false);
      } else {
        toast((data && data.message) || 'Error releasing MAC address', true);
      }
    } catch (e) {
      console.error('releaseMac error:', e);
      toast('Network error releasing MAC address', true);
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = oldHtml;
      }
    }
  } else {
    toast('MAC Address Released', false);
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = oldHtml;
    }
  }
}

function onMacBindChoiceChange() {
  const choice = document.getElementById('subMacBindChoice').value;
  const groupMac = document.getElementById('groupMacBind');
  if (choice === 'yes') {
    groupMac.style.display = 'block';
  } else {
    groupMac.style.display = 'none';
    document.getElementById('subMac').value = '';
  }
}

async function submitPayment() {
  const subId = document.getElementById('paySubId').value;
  const btn = document.getElementById('payBtn');
  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
  try {
    const res = await fetch(`{{ url('/api') }}/subscribers/${subId}/payments`, {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({
        amount: document.getElementById('payAmount').value,
        payment_date: document.getElementById('payDate').value,
        payment_method: document.getElementById('payMethod').value,
        receipt_number: document.getElementById('payReceipt').value,
        notes: document.getElementById('payNotes').value
      })
    });
    const d = await res.json();
    if (d.success) { toast('Payment recorded'); loadPayments(subId); loadSubscribers(); document.getElementById('payAmount').value = ''; }
    else toast(d.message||'Error', true);
  } catch { toast('Network error', true); }
  finally { btn.disabled = false; btn.innerHTML = '<i class="fas fa-check"></i> Record Payment'; }
}

async function deletePayment(subId, pid) {
  if (!confirm('Delete this payment?')) return;
  try {
    const res = await fetch(`{{ url('/api') }}/subscribers/${subId}/payments/${pid}`, {method:'DELETE'});
    const d = await res.json();
    if (d.success) { toast('Payment removed'); loadPayments(subId); loadSubscribers(); }
  } catch { toast('Error', true); }
}

async function syncSingleSubscriber(id) {
  toast('Syncing to MikroTik...', false);
  try {
    const res = await fetch(`{{ url('/api') }}/subscribers/${id}/sync`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
      }
    });
    const d = await res.json();
    if (res.ok && d.success) {
      toast(d.message || 'Synced successfully to MikroTik!');
      loadSubscribers();
    } else {
      toast((d && (d.message || d.error)) || 'Sync failed', true);
    }
  } catch (err) {
    toast('Network error during sync: ' + (err.message || ''), true);
  }
}

function syncMikrotik() {
  showModal('syncMikrotikModal');
}

async function executeMikrotikSync(e) {
  e.preventDefault();
  const routerId = document.getElementById('syncRouterSelect').value;
  const activeOnly = document.getElementById('syncScopeSelect').value === 'true';
  const btn = document.getElementById('startSyncBtn');
  const oldHtml = btn.innerHTML;
  btn.disabled = true;

  const chunkSize = 20;
  let offset = 0;
  let totalSubscribers = 0;
  let totalSynced = 0;
  let totalFailed = 0;
  let totalSkipped = 0;
  let allErrors = [];

  try {
    while (true) {
      btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Syncing (${totalSynced}/${totalSubscribers || '...'})`;
      
      const res = await fetch('{{ url('/api/subscribers/sync-all') }}', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
        },
        body: JSON.stringify({
          router_id: routerId,
          active_only: activeOnly,
          offset: offset,
          limit: chunkSize
        })
      });

      const data = await res.json();

      if (!res.ok || !data.success) {
        const errMsg = (data && (data.message || data.error)) || `Sync failed (HTTP ${res.status})`;
        toast(errMsg, true);
        alert('Sync Failed: ' + errMsg);
        break;
      }

      totalSubscribers = data.total || 0;
      totalSynced += (data.synced || 0);
      totalFailed += (data.failed || 0);
      totalSkipped += (data.skipped || 0);
      if (data.errors && data.errors.length) {
        allErrors = allErrors.concat(data.errors);
      }

      offset += chunkSize;
      if (offset >= totalSubscribers || data.chunk_total === 0) {
        break;
      }
    }

    hideModal('syncMikrotikModal');

    let report = `Sync Report:\n━━━━━━━━━━━━━━━━━━━\n`;
    report += `Total Subscribers: ${totalSubscribers}\n`;
    report += `✅ Synced: ${totalSynced}\n`;
    report += `❌ Failed: ${totalFailed}\n`;
    report += `⏩ Skipped: ${totalSkipped}\n`;
    if (allErrors.length > 0) {
      report += `\n━━━━━━ Details ━━━━━━\n`;
      allErrors.slice(0, 50).forEach((err) => {
        report += `• ${err}\n`;
      });
      if (allErrors.length > 50) report += `... and ${allErrors.length - 50} more\n`;
    }
    alert(report);
    toast(`Synchronization complete (${totalSynced}/${totalSubscribers} synced)`);
    loadSubscribers();
  } catch (err) {
    alert('Network error during sync: ' + (err.message || ''));
  } finally {
    btn.disabled = false;
    btn.innerHTML = oldHtml;
  }
}



var trafficPollTimer = null;
var isFetchingTraffic = false;
var trafficPollGen = 0;

function stopTrafficPolling() {
  if (trafficPollTimer) {
    clearInterval(trafficPollTimer);
    trafficPollTimer = null;
  }
}

if (!window.__subPollCleanupRegistered) {
  window.__subPollCleanupRegistered = true;
  document.addEventListener('spa:navigated', () => {
    if (!document.getElementById('subTableBody')) {
      stopTrafficPolling();
    }
  });
}

function resolveSubscriberTrafficFromBulk(s, trafficData) {
  if (!trafficData) return null;
  const user = (s.pppoe_username || s.username || '').trim();
  if (s.mikrotik_queue && trafficData[s.mikrotik_queue]) return trafficData[s.mikrotik_queue];
  if (user && trafficData[user]) return trafficData[user];
  if (user && trafficData['queue_' + user]) return trafficData['queue_' + user];
  if (user && trafficData['<' + user + '>']) return trafficData['<' + user + '>'];
  if (user && trafficData['<pppoe-' + user + '>']) return trafficData['<pppoe-' + user + '>'];
  if (s.static_ip && trafficData[s.static_ip]) return trafficData[s.static_ip];
  if (s.public_ip && trafficData[s.public_ip]) return trafficData[s.public_ip];
  return null;
}

function applyRouterTrafficUpdate(targetSubs, data) {
  if (!data || !data.success || !Array.isArray(targetSubs) || targetSubs.length === 0) return;

  const trafficData = data.traffic || {};
  const onlineData = data.online || {};
  const hasOnlineIdList = Array.isArray(data.online_subscriber_ids);
  const onlineIdSet = hasOnlineIdList ? new Set(data.online_subscriber_ids.map(Number)) : null;

  targetSubs.forEach(s => {
    const tr = resolveSubscriberTrafficFromBulk(s, trafficData);
    const dlEl = document.getElementById('speed-dl-' + s.id);
    const ulEl = document.getElementById('speed-ul-' + s.id);
    const trafDlEl = document.getElementById('traffic-dl-' + s.id);
    const trafUlEl = document.getElementById('traffic-ul-' + s.id);
    const netEl = document.getElementById('netstatus-' + s.id);

    let isOnline = false;
    if ((s.status || '') === 'Active') {
      if (onlineIdSet) {
        isOnline = onlineIdSet.has(Number(s.id));
      } else {
        const user = (s.pppoe_username || s.username || '').trim();
        if (user && onlineData[user]) isOnline = true;
        if (s.static_ip && onlineData[s.static_ip]) isOnline = true;
        if (s.public_ip && onlineData[s.public_ip]) isOnline = true;
        if (tr && Number(tr.rx) > 0) isOnline = true;
      }
    }
    s.is_online = isOnline;

    if (tr) {
      const dl_mbps = parseFloat((tr.tx / 1024 / 1024).toFixed(2));
      const ul_mbps = parseFloat((tr.rx / 1024 / 1024).toFixed(2));
      s.live_dl = dl_mbps;
      s.live_ul = ul_mbps;
      if (dlEl) dlEl.textContent = dl_mbps.toFixed(2);
      if (ulEl) ulEl.textContent = ul_mbps.toFixed(2);

      if (tr.total_download_bytes !== undefined) {
        const dl_gb = parseFloat((tr.total_download_bytes / (1024 * 1024 * 1024)).toFixed(2));
        const ul_gb = parseFloat((tr.total_upload_bytes / (1024 * 1024 * 1024)).toFixed(2));
        s.downloaded_gb = dl_gb;
        s.uploaded_gb = ul_gb;
        if (trafDlEl) trafDlEl.textContent = dl_gb.toFixed(2);
        if (trafUlEl) trafUlEl.textContent = ul_gb.toFixed(2);
      }
    } else {
      s.live_dl = 0.00;
      s.live_ul = 0.00;
      if (dlEl) dlEl.textContent = '0.00';
      if (ulEl) ulEl.textContent = '0.00';
    }

    if (netEl) {
      netEl.innerHTML = isOnline
        ? '<span style="color:#22c55e; font-weight:600; font-size:.8rem;"><i class="fas fa-circle" style="font-size:.5rem; margin-right:4px;"></i>Online</span>'
        : '<span style="color:var(--text-secondary); font-weight:600; font-size:.8rem;"><i class="fas fa-circle" style="font-size:.5rem; margin-right:4px;"></i>Offline</span>';
    }
    const avatarEl = document.getElementById('sub-avatar-' + s.id);
    if (avatarEl) {
      avatarEl.classList.toggle('online', isOnline);
      avatarEl.classList.toggle('offline', !isOnline);
      avatarEl.title = `${isOnline ? 'Online' : 'Offline'} — View ${s.full_name || s.username || ''}`;
    }
  });
}

async function fetchTrafficBulk() {
  if (!document.getElementById('subTableBody')) {
    stopTrafficPolling();
    return;
  }
  if (document.hidden || isFetchingTraffic || !allSubs || allSubs.length === 0) return;
  isFetchingTraffic = true;
  const gen = trafficPollGen;
  try {
    const subsByRouter = new Map();
    allSubs.forEach(s => {
      const ridKey = (s.mikrotik_id != null && s.mikrotik_id !== '') ? String(s.mikrotik_id) : 'default';
      if (!subsByRouter.has(ridKey)) subsByRouter.set(ridKey, []);
      subsByRouter.get(ridKey).push(s);
    });

    const requests = Array.from(subsByRouter.entries()).map(([rid, ridSubs]) => {
      let url = `${API_BASE}/subscribers/traffic/bulk`;
      if (rid !== 'default') url += '?router_id=' + encodeURIComponent(rid);
      return fetch(url)
        .then(r => r.json())
        .then(data => {
          if (gen !== trafficPollGen || !document.getElementById('subTableBody')) return;
          if (data && data.success) {
            applyRouterTrafficUpdate(ridSubs, data);
          }
        })
        .catch(() => {});
    });

    await Promise.allSettled(requests);

    if (gen === trafficPollGen && (sortCol === 'live_dl' || sortCol === 'downloaded_gb')) {
      renderTable();
    }
  } catch(e) {
    console.error(e);
  } finally {
    isFetchingTraffic = false;
  }
}

function startTrafficPolling() {
  stopTrafficPolling();
  trafficPollGen++;
  isFetchingTraffic = false;
  fetchTrafficBulk();
  trafficPollTimer = setInterval(fetchTrafficBulk, 5000);
}

function filterByStatus(status) {
  document.getElementById('statusFilter').value = status;
  loadSubscribers();
}

async function renewSubscriber(id, name) {
  if (!confirm(`Renew service for ${name}? This will record a payment for the plan price and extend the service by 1 month.`)) return;
  toast('Renewing subscription...');
  try {
    const res = await fetch(`{{ url('/api') }}/subscribers/${id}/renew`, { method: 'POST' });
    const d = await res.json();
    if (d.success) {
      toast(d.message);
      if (d.invoice_id) {
          if (confirm('Invoice generated. Do you want to print the receipt/invoice now?')) {
              window.open('/invoices/' + d.invoice_id + '/print', '_blank');
          }
      }
      loadSubscribers();
    } else {
      toast(d.message || 'Renewal failed', true);
    }
  } catch {
    toast('Network error during renewal', true);
  }
}

function copySyncScript() {
  const el = document.getElementById('syncScriptText');
  el.select();
  document.execCommand('copy');
  toast('RouterOS commands copied to clipboard!');
}

function syncPortalUsername(phoneVal) {
  const portalUserEl = document.getElementById('subPortalUsername');
  if (portalUserEl) {
    if (!portalUserEl.dataset.userEdited || portalUserEl.dataset.userEdited === 'false') {
      portalUserEl.value = (phoneVal || '').trim();
    }
  }
}

function ip2long(ip) {
  if (!ip || typeof ip !== 'string') return null;
  const parts = ip.trim().split('.');
  if (parts.length !== 4) return null;
  let res = 0;
  for (let i = 0; i < 4; i++) {
    const num = parseInt(parts[i], 10);
    if (isNaN(num) || num < 0 || num > 255) return null;
    res = (res << 8) + num;
  }
  return res >>> 0;
}

function isIpInRanges(ipStr, rangesStr) {
  if (!ipStr || !rangesStr) return false;
  const ipLong = ip2long(ipStr);
  if (!ipLong) return false;
  const parts = rangesStr.split(',');
  for (let p of parts) {
    p = p.trim();
    if (p.includes('-')) {
      const [start, end] = p.split('-');
      const sLong = ip2long(start);
      const eLong = ip2long(end);
      if (sLong && eLong && ipLong >= sLong && ipLong <= eLong) return true;
    } else {
      if (ip2long(p) === ipLong) return true;
    }
  }
  return false;
}

async function fetchIpPools(targetStaticIp = null, targetPublicIp = null) {
  const routerId = document.getElementById('subRouter').value || '';
  const statSelect = document.getElementById('subStaticPool');
  const pubSelect = document.getElementById('subPublicPool');
  
  const staticIpToMatch = targetStaticIp !== null ? targetStaticIp : document.getElementById('subStaticIp').value;
  const publicIpToMatch = targetPublicIp !== null ? targetPublicIp : document.getElementById('subPublicIp').value;
  
  statSelect.innerHTML = '<option value="">Loading pools...</option>';
  pubSelect.innerHTML = '<option value="">Loading pools...</option>';
  
  try {
    const res = await fetch(`{{ url('/api') }}/tools/ip-pools?router_id=${encodeURIComponent(routerId)}`);
    const data = await res.json();
    const pools = data.pools || [];
    
    const opts = '<option value="">Select Pool</option>' + pools.map(p => `<option value="${p.name}">${p.name}</option>`).join('');
    statSelect.innerHTML = opts;
    pubSelect.innerHTML = opts;

    if (staticIpToMatch) {
      const matchedPool = pools.find(p => isIpInRanges(staticIpToMatch, p.ranges));
      if (matchedPool) {
        statSelect.value = matchedPool.name;
        fetchAvailableIps('subStaticPool', 'dlStaticIps', 'subStaticIp', true);
      }
    }
    if (publicIpToMatch) {
      const matchedPool = pools.find(p => isIpInRanges(publicIpToMatch, p.ranges));
      if (matchedPool) {
        pubSelect.value = matchedPool.name;
        fetchAvailableIps('subPublicPool', 'dlPublicIps', 'subPublicIp', true);
      }
    }
  } catch(e) { 
    console.error(e);
    statSelect.innerHTML = '<option value="">Error loading</option>';
    pubSelect.innerHTML = '<option value="">Error loading</option>';
  }
}

async function fetchAvailableIps(poolId, datalistId, inputId, keepCurrentIp = false) {
  const routerId = document.getElementById('subRouter').value;
  const poolName = document.getElementById(poolId).value;
  const dl = document.getElementById(datalistId);
  const input = document.getElementById(inputId);
  
  if (!poolName) return;
  
  const currentIp = input.value.trim();
  
  try {
    input.placeholder = 'Fetching IPs...';
    let fetchUrl = `{{ url('/api') }}/tools/ip-pools/available?router_id=${encodeURIComponent(routerId)}&pool_name=${encodeURIComponent(poolName)}`;
    if (currentIp) {
      fetchUrl += `&current_ip=${encodeURIComponent(currentIp)}`;
    }
    const res = await fetch(fetchUrl);
    const data = await res.json();
    
    if (data.success && data.ips && data.ips.length > 0) {
      dl.innerHTML = data.ips.map(ip => `<option value="${ip}">`).join('');
      if (!keepCurrentIp && !data.ips.includes(currentIp)) {
        input.value = '';
      }
      toast(`Found ${data.ips.length} available IPs in ${poolName}`, false);
    } else {
      dl.innerHTML = '';
      if (!keepCurrentIp) input.value = '';
      toast(`No available IPs found in ${poolName}`, true);
    }
    input.placeholder = '';
  } catch(e) { console.error(e); input.placeholder = ''; }
}

async function fetchIspRoutes(selectedIsp, selectedInterface) {
  const routerId = document.getElementById('subRouter').value;
  const outIfSelect = document.getElementById('subOutInterface');
  const ifLoading = document.getElementById('subOutInterfaceLoading');
  
  ifLoading.textContent = "Fetching interfaces...";

  try {
    const ires = await fetch(`{{ url('/api') }}/tools/interfaces?router_id=${encodeURIComponent(routerId)}`);
    const idata = await ires.json();
    
    outIfSelect.innerHTML = '<option value="Auto">Auto (Default)</option>';
    if (idata.interfaces && idata.interfaces.length > 0) {
      idata.interfaces.forEach(i => {
        outIfSelect.innerHTML += `<option value="${i}">${i}</option>`;
      });
      ifLoading.textContent = `Found ${idata.interfaces.length} interfaces.`;
    } else {
      ifLoading.textContent = "No interfaces found.";
    }
  } catch (err) {
    ifLoading.textContent = "Error fetching interfaces.";
  }
  
  if (selectedInterface) {
    const optionExists = Array.from(outIfSelect.options).some(opt => opt.value === selectedInterface);
    if (!optionExists && selectedInterface !== '') {
      outIfSelect.innerHTML += `<option value="${selectedInterface}">${selectedInterface}</option>`;
    }
    outIfSelect.value = selectedInterface;
  }
}

function onRouterChange() {
  fetchIspRoutes();
  fetchIpPools(document.getElementById('subStaticIp').value, document.getElementById('subPublicIp').value);
}

function onIpTypeChange() {
  const ipType = document.getElementById('subIpType').value;
  const groupStaticPool = document.getElementById('groupStaticPool');
  const groupStatic = document.getElementById('groupStaticIp');
  const groupPublicPool = document.getElementById('groupPublicPool');
  const groupPublic = document.getElementById('groupPublicIp');
  
  if (ipType === 'none') {
    groupStaticPool.style.display = 'none';
    groupStatic.style.display = 'none';
    groupPublicPool.style.display = 'none';
    groupPublic.style.display = 'none';
    document.getElementById('natInterfaceGroup').style.display = 'none';
    document.getElementById('subStaticIp').value = '';
    document.getElementById('subPublicIp').value = '';
  } else if (ipType === 'private') {
    groupStaticPool.style.display = 'block';
    groupStatic.style.display = 'block';
    groupPublicPool.style.display = 'none';
    groupPublic.style.display = 'none';
    document.getElementById('natInterfaceGroup').style.display = 'block';
    document.getElementById('subPublicIp').value = '';
    fetchIpPools(document.getElementById('subStaticIp').value, '');
  } else if (ipType === 'public') {
    groupStaticPool.style.display = 'block';
    groupStatic.style.display = 'block';
    groupPublicPool.style.display = 'none';
    groupPublic.style.display = 'none';
    document.getElementById('natInterfaceGroup').style.display = 'none';
    fetchIpPools('', document.getElementById('subStaticIp').value || document.getElementById('subPublicIp').value);
  }
}

/* Connection Type dynamic form logic */
function onConnTypeChange() {
  const ct = document.getElementById('subConnType').value;
  const userGroup = document.getElementById('pppoeUserGroup');
  const passGroup = document.getElementById('pppoePassGroup');

  const sectionTitle = document.getElementById('credentialsSectionTitle');
  const userLabel = document.getElementById('pppoeUserLabel');
  const passLabel = document.getElementById('pppoePassLabel');

  const mkProfileGroup = document.getElementById('mkProfileGroup');
  const mkQueueGroup = document.getElementById('mkQueueGroup');
  const routerGroup = document.getElementById('routerGroup');

  // Connection types that use username/password credentials
  const credTypes = ['PPPoE', 'Hotspot', 'L2TP', 'IPoE'];
  const hasCreds = credTypes.includes(ct);

  userGroup.style.display = hasCreds ? '' : 'none';
  passGroup.style.display = hasCreds ? '' : 'none';

  // Router is relevant for most types except Bridge
  routerGroup.style.display = (ct !== 'Bridge') ? '' : 'none';

  // MikroTik Profile is permanently hidden
  mkProfileGroup.style.display = 'none';

  // Queue makes sense for any rate-limited connection type
  mkQueueGroup.style.display = ['PPPoE', 'Hotspot', 'L2TP', 'IPoE', 'Static'].includes(ct) ? '' : 'none';

  // Adapt labels per connection type
  if (ct === 'PPPoE') {
    sectionTitle.parentNode.style.display = 'block';
    sectionTitle.innerHTML = '<i class="fas fa-key" style="margin-right:4px;"></i> PPPoE Credentials';
    userLabel.innerHTML = 'PPPoE Username <button type="button" class="btn-gen" onclick="autoGenPPPoE()"><i class="fas fa-magic"></i> Auto</button>';
    passLabel.textContent = 'PPPoE Password';
  } else if (ct === 'Hotspot') {
    sectionTitle.parentNode.style.display = 'block';
    sectionTitle.innerHTML = '<i class="fas fa-wifi" style="margin-right:4px;"></i> Hotspot Credentials';
    userLabel.innerHTML = 'Hotspot Username <button type="button" class="btn-gen" onclick="autoGenPPPoE()"><i class="fas fa-magic"></i> Auto</button>';
    passLabel.textContent = 'Hotspot Password';
  } else if (ct === 'L2TP') {
    sectionTitle.parentNode.style.display = 'block';
    sectionTitle.innerHTML = '<i class="fas fa-shield-alt" style="margin-right:4px;"></i> L2TP / VPN Credentials';
    userLabel.innerHTML = 'VPN Username <button type="button" class="btn-gen" onclick="autoGenPPPoE()"><i class="fas fa-magic"></i> Auto</button>';
    passLabel.textContent = 'VPN Password';
  } else if (ct === 'IPoE') {
    sectionTitle.parentNode.style.display = 'block';
    sectionTitle.innerHTML = '<i class="fas fa-network-wired" style="margin-right:4px;"></i> IPoE Credentials';
    userLabel.innerHTML = 'IPoE Username <button type="button" class="btn-gen" onclick="autoGenPPPoE()"><i class="fas fa-magic"></i> Auto</button>';
    passLabel.textContent = 'IPoE Password';
  } else {
    sectionTitle.parentNode.style.display = 'none';
  }
}
function toggleAllSubs(masterCheckbox) {
  const checkboxes = document.querySelectorAll('.sub-checkbox');
  checkboxes.forEach(cb => cb.checked = masterCheckbox.checked);
  updateBulkActions();
}

function updateBulkActions() {
  const checkedCount = document.querySelectorAll('.sub-checkbox:checked').length;
  const renewBtn = document.getElementById('bulkRenewBtn');
  const deleteBtn = document.getElementById('bulkDeleteBtn');
  const syncBtn = document.getElementById('bulkSyncBtn');
  
  if (checkedCount > 0) {
    renewBtn.style.display = 'inline-flex';
    deleteBtn.style.display = 'inline-flex';
    syncBtn.style.display = 'inline-flex';
    document.getElementById('bulkRenewCount').textContent = checkedCount;
    document.getElementById('bulkDeleteCount').textContent = checkedCount;
    document.getElementById('bulkSyncCount').textContent = checkedCount;
  } else {
    renewBtn.style.display = 'none';
    deleteBtn.style.display = 'none';
    syncBtn.style.display = 'none';
    if(document.getElementById('selectAllSubs')) document.getElementById('selectAllSubs').checked = false;
  }
}

async function bulkSyncSelected() {
  const checked = document.querySelectorAll('.sub-checkbox:checked');
  if (!checked.length) return;
  if (!confirm(`Are you sure you want to sync ${checked.length} selected subscriber(s) to MikroTik?`)) return;

  const btn = document.getElementById('bulkSyncBtn');
  const originalHtml = btn.innerHTML;
  btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Syncing...`;
  btn.disabled = true;

  let successCount = 0;
  let errorCount = 0;

  for (let i = 0; i < checked.length; i++) {
    const subId = checked[i].value;
    try {
      const res = await fetch(`{{ url('/api') }}/subscribers/${subId}/sync`, { method: 'POST' });
      const data = await res.json();
      if (data.success) successCount++;
      else errorCount++;
    } catch(e) {
      errorCount++;
    }
  }

  btn.innerHTML = originalHtml;
  btn.disabled = false;
  
  toast(`Bulk Sync Complete. Success: ${successCount}, Failed: ${errorCount}`, errorCount > 0);
  document.getElementById('selectAllSubs').checked = false;
  updateBulkActions();
  loadSubscribers();
}

async function bulkDeleteSelected() {
  const checked = document.querySelectorAll('.sub-checkbox:checked');
  if (!checked.length) return;
  if (!confirm(`Are you sure you want to permanently delete ${checked.length} selected subscriber(s)? This action cannot be undone.`)) return;

  const btn = document.getElementById('bulkDeleteBtn');
  const originalHtml = btn.innerHTML;
  btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Deleting...`;
  btn.disabled = true;

  const ids = Array.from(checked).map(cb => cb.value);

  try {
    const res = await fetch(`{{ url('/api') }}/subscribers/bulk`, {
      method: 'DELETE',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ids })
    });
    const data = await res.json();
    
    if (data.success) {
      toast(`Successfully deleted ${data.deleted} subscribers`, false);
      document.getElementById('selectAllSubs').checked = false;
      loadSubscribers();
    } else {
      toast(data.error || 'Failed to delete subscribers', true);
    }
  } catch(e) {
    toast('Network error during bulk delete', true);
  }

  btn.innerHTML = originalHtml;
  btn.disabled = false;
  updateBulkActions();
}

async function bulkRenewSelected() {
  const checked = document.querySelectorAll('.sub-checkbox:checked');
  if (!checked.length) return;
  if (!confirm(`Are you sure you want to renew ${checked.length} selected subscriber(s)? This will extend their expiry by 1 month and record a payment based on their current plan price.`)) return;

  const btn = document.getElementById('bulkRenewBtn');
  const originalHtml = btn.innerHTML;
  btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Renewing...`;
  btn.disabled = true;

  let successCount = 0;
  let errorCount = 0;

  for (let i = 0; i < checked.length; i++) {
    const subId = checked[i].value;
    try {
      const res = await fetch(`{{ url('/api') }}/subscribers/${subId}/renew`, { method: 'POST' });
      const data = await res.json();
      if (data.success) successCount++;
      else errorCount++;
    } catch(e) {
      errorCount++;
    }
  }

  btn.innerHTML = originalHtml;
  btn.disabled = false;
  
  alert(`Bulk Renewal Complete.\nSuccess: ${successCount}\nFailed: ${errorCount}`);
  if(document.getElementById('selectAllSubs')) document.getElementById('selectAllSubs').checked = false;
  loadSubscribers();
}

function exportCSV() {
  const search = document.getElementById('searchInput').value;
  const status = document.getElementById('statusFilter').value;
  const pkg    = document.getElementById('packageFilter').value;
  const connType = document.getElementById('connTypeFilter').value;
  const routerId = document.getElementById('routerFilter').value;

  let exportUrl = `{{ url('/api/subscribers/export') }}?search=${encodeURIComponent(search)}&status=${encodeURIComponent(status)}&package=${encodeURIComponent(pkg)}`;
  if (connType) exportUrl += `&connection_type=${encodeURIComponent(connType)}`;
  if (routerId) exportUrl += `&router_id=${encodeURIComponent(routerId)}`;

  window.location.href = exportUrl;
}

function importCSV(e) {
  const file = e.target.files[0];
  if (!file) return;

  const formData = new FormData();
  formData.append('file', file);

  const loadingEl = document.getElementById('importStatusLoading');
  const resultsEl = document.getElementById('importStatusResults');
  const progressBar = document.getElementById('importProgressBar');
  const progressPercent = document.getElementById('importProgressPercent');
  const progressDetail = document.getElementById('importProgressDetail');
  const progressTitle = document.getElementById('importProgressTitle');
  const progressSub = document.getElementById('importProgressSub');
  const spinnerIcon = document.getElementById('importLoadingSpinner');

  // Reset Loading UI State
  if (progressBar) progressBar.style.width = '0%';
  if (progressPercent) progressPercent.innerText = '0%';
  if (progressDetail) progressDetail.innerText = '0 KB / 0 KB uploaded';
  if (progressTitle) progressTitle.innerText = 'Uploading CSV File...';
  if (progressSub) progressSub.innerText = 'Uploading subscriber CSV data to server. Please wait...';
  if (spinnerIcon) spinnerIcon.className = 'fas fa-cloud-upload-alt';

  if (loadingEl) loadingEl.style.display = 'block';
  if (resultsEl) resultsEl.style.display = 'none';
  
  showModal('importStatusModal');

  const xhr = new XMLHttpRequest();
  xhr.open('POST', `{{ url('/api/subscribers/import') }}`, true);

  // Track Real-time Upload Progress
  xhr.upload.onprogress = function(event) {
    if (event.lengthComputable) {
      const percentComplete = Math.round((event.loaded / event.total) * 100);
      const loadedKB = (event.loaded / 1024).toFixed(1);
      const totalKB = (event.total / 1024).toFixed(1);

      if (progressBar) progressBar.style.width = percentComplete + '%';
      if (progressPercent) progressPercent.innerText = percentComplete + '%';
      if (progressDetail) progressDetail.innerText = `${loadedKB} KB / ${totalKB} KB uploaded`;

      if (percentComplete >= 100) {
        if (progressTitle) progressTitle.innerText = 'Processing Subscribers...';
        if (progressSub) progressSub.innerText = 'Upload complete! Validating records and updating subscriber database...';
        if (spinnerIcon) spinnerIcon.className = 'fas fa-spinner fa-spin';
      }
    }
  };

  xhr.onload = function() {
    e.target.value = '';
    if (loadingEl) loadingEl.style.display = 'none';
    if (resultsEl) resultsEl.style.display = 'block';

    let data = {};
    try {
      data = JSON.parse(xhr.responseText);
    } catch(err) {
      data = { success: false, message: 'Server returned an invalid response' };
    }

    const imported  = data.imported || 0;
    const updated   = data.updated || 0;
    const skipped   = data.skipped || 0;
    const errors    = data.errors || [];
    const isSuccess = (xhr.status >= 200 && xhr.status < 300) && data.success;

    // Update Counter Badges
    document.getElementById('importCountAdded').innerText = imported;
    document.getElementById('importCountUpdated').innerText = updated;
    document.getElementById('importCountSkipped').innerText = skipped;

    // Configure Status Banner
    const banner = document.getElementById('importStatusBanner');
    const bannerIcon = document.getElementById('importStatusBannerIcon');
    const bannerTitle = document.getElementById('importStatusBannerTitle');
    const bannerSub = document.getElementById('importStatusBannerSub');

    if (isSuccess && skipped === 0) {
      banner.style.background = 'rgba(34,197,94,0.12)';
      banner.style.border = '1px solid rgba(34,197,94,0.3)';
      banner.style.color = '#22c55e';
      bannerIcon.className = 'fas fa-check-circle';
      bannerTitle.innerText = 'Import Completed Successfully';
      bannerSub.innerText = data.message || `All subscriber records imported successfully. (${imported} added, ${updated} updated)`;
    } else if (isSuccess && skipped > 0) {
      banner.style.background = 'rgba(245,158,11,0.12)';
      banner.style.border = '1px solid rgba(245,158,11,0.3)';
      banner.style.color = '#f59e0b';
      bannerIcon.className = 'fas fa-exclamation-triangle';
      bannerTitle.innerText = 'Import Completed with Skipped Rows';
      bannerSub.innerText = data.message || `Import finished, but ${skipped} row(s) were skipped due to errors.`;
    } else {
      banner.style.background = 'rgba(239,68,68,0.12)';
      banner.style.border = '1px solid rgba(239,68,68,0.3)';
      banner.style.color = '#f87171';
      bannerIcon.className = 'fas fa-times-circle';
      bannerTitle.innerText = 'Import Failed';
      bannerSub.innerText = data.message || 'CSV Import encountered an error and could not complete.';
    }

    // Configure Error Details Box
    const errContainer = document.getElementById('importErrorsContainer');
    const errList = document.getElementById('importErrorsList');
    const errBadge = document.getElementById('importErrorsBadge');

    if (errors && errors.length > 0) {
      errContainer.style.display = 'block';
      errBadge.innerText = `${errors.length} error${errors.length > 1 ? 's' : ''}`;
      errList.innerHTML = errors.map(errStr => `
        <div style="display:flex; align-items:flex-start; gap:8px;">
          <i class="fas fa-arrow-right" style="font-size:0.75rem; margin-top:3px; opacity:0.7;"></i>
          <span>${errStr}</span>
        </div>
      `).join('');
    } else {
      errContainer.style.display = 'none';
      errList.innerHTML = '';
    }

    // Refresh subscriber table
    loadSubscribers();
  };

  xhr.onerror = function() {
    e.target.value = '';
    if (loadingEl) loadingEl.style.display = 'none';
    if (resultsEl) resultsEl.style.display = 'block';

    const banner = document.getElementById('importStatusBanner');
    const bannerIcon = document.getElementById('importStatusBannerIcon');
    const bannerTitle = document.getElementById('importStatusBannerTitle');
    const bannerSub = document.getElementById('importStatusBannerSub');

    banner.style.background = 'rgba(239,68,68,0.12)';
    banner.style.border = '1px solid rgba(239,68,68,0.3)';
    banner.style.color = '#f87171';
    bannerIcon.className = 'fas fa-wifi-slash';
    bannerTitle.innerText = 'Network Connection Error';
    bannerSub.innerText = 'A network error occurred while uploading CSV data. Please check your connection and try again.';

    document.getElementById('importCountAdded').innerText = '0';
    document.getElementById('importCountUpdated').innerText = '0';
    document.getElementById('importCountSkipped').innerText = '0';
    document.getElementById('importErrorsContainer').style.display = 'none';
  };

  xhr.send(formData);
}
</script>
@endsection
