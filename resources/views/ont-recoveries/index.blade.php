@extends('layouts.app')
@section('title', 'ONT Recovery Dispatch')

@section('content')
<div class="header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
    <div>
        <h1 style="margin:0; font-size:1.25rem; color:var(--text-primary);"><i class="fas fa-box-open" style="color:var(--accent-blue); margin-right:6px;"></i>ONT Recovery Dispatch</h1>
        <p style="color:var(--text-secondary); margin:2px 0 0; font-size:0.78rem;">Send hardware recovery requests (ONT, Adapter, Patch Cord, Router) directly to Field Engineer App</p>
    </div>
    <button type="button" onclick="document.getElementById('newRecoveryModal').style.display='flex'" class="btn primary" style="padding:6px 12px; font-size:0.8rem;">
        <i class="fas fa-plus"></i> New Recovery Request
    </button>
</div>

@if(session('success'))
<div style="background:rgba(34,197,94,0.12); border-left:4px solid #22c55e; color:#22c55e; padding:8px 12px; margin-bottom:10px; border-radius:6px; font-size:0.84rem;">
    <i class="fas fa-check-circle" style="margin-right:6px;"></i> {{ session('success') }}
</div>
@endif
@if(session('error'))
<div style="background:rgba(239,68,68,0.12); border-left:4px solid #ef4444; color:#ef4444; padding:8px 12px; margin-bottom:10px; border-radius:6px; font-size:0.84rem;">
    <i class="fas fa-exclamation-triangle" style="margin-right:6px;"></i> {{ session('error') }}
</div>
@endif
@if(isset($errors) && $errors->any())
<div style="background:rgba(239,68,68,0.12); border-left:4px solid #ef4444; color:#ef4444; padding:8px 12px; margin-bottom:10px; border-radius:6px; font-size:0.84rem;">
    <ul style="margin:0; padding-left:18px;">
        @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
    </ul>
</div>
@endif

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(120px, 1fr)); gap:8px; margin-bottom:10px;">
    <a href="{{ route('ont-recoveries.index') }}" class="card" style="padding:8px 10px; margin:0; text-decoration:none; border-left:3px solid var(--accent-blue);">
        <div style="font-size:0.65rem; color:var(--text-secondary); text-transform:uppercase; font-weight:700;">Total</div>
        <div style="font-size:1.15rem; font-weight:800; color:var(--text-primary); margin-top:2px;">{{ $counts['all'] }}</div>
    </a>
    <a href="{{ route('ont-recoveries.index', ['status' => 'Pending']) }}" class="card" style="padding:8px 10px; margin:0; text-decoration:none; border-left:3px solid #f59e0b;">
        <div style="font-size:0.65rem; color:var(--text-secondary); text-transform:uppercase; font-weight:700;">Pending</div>
        <div style="font-size:1.15rem; font-weight:800; color:#f59e0b; margin-top:2px;">{{ $counts['pending'] }}</div>
    </a>
    <a href="{{ route('ont-recoveries.index', ['status' => 'In Progress']) }}" class="card" style="padding:8px 10px; margin:0; text-decoration:none; border-left:3px solid #38bdf8;">
        <div style="font-size:0.65rem; color:var(--text-secondary); text-transform:uppercase; font-weight:700;">In Progress</div>
        <div style="font-size:1.15rem; font-weight:800; color:var(--accent-blue); margin-top:2px;">{{ $counts['in_progress'] }}</div>
    </a>
    <a href="{{ route('ont-recoveries.index', ['status' => 'Recovered']) }}" class="card" style="padding:8px 10px; margin:0; text-decoration:none; border-left:3px solid #22c55e;">
        <div style="font-size:0.65rem; color:var(--text-secondary); text-transform:uppercase; font-weight:700;">Recovered</div>
        <div style="font-size:1.15rem; font-weight:800; color:#22c55e; margin-top:2px;">{{ $counts['recovered'] }}</div>
    </a>
</div>

<div class="card" style="padding:10px 12px; margin-bottom:10px;">
    <form action="{{ route('ont-recoveries.index') }}" method="GET" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search customer, phone, ONT serial, FAT..." style="flex:1; min-width:200px; padding:7px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary); font-size:0.85rem;">
        <select name="status" style="padding:7px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary); font-size:0.85rem;">
            <option value="">All Statuses</option>
            @foreach(['Pending', 'In Progress', 'Recovered', 'Cancelled'] as $st)
                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn primary" style="padding:7px 14px;"><i class="fas fa-filter"></i> Filter</button>
        @if(request()->hasAny(['q', 'status']))
            <a href="{{ route('ont-recoveries.index') }}" class="btn secondary" style="padding:7px 12px; text-decoration:none;">Reset</a>
        @endif
    </form>
</div>

<div class="card" style="padding:0;">
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr>
                    <th style="padding:10px 14px; text-align:left; border-bottom:1px solid var(--border-color); font-size:11px; text-transform:uppercase; color:var(--text-secondary);">ID</th>
                    <th style="padding:10px 14px; text-align:left; border-bottom:1px solid var(--border-color); font-size:11px; text-transform:uppercase; color:var(--text-secondary);">Customer / Address</th>
                    <th style="padding:10px 14px; text-align:left; border-bottom:1px solid var(--border-color); font-size:11px; text-transform:uppercase; color:var(--text-secondary);">ONT / FAT / PON</th>
                    <th style="padding:10px 14px; text-align:left; border-bottom:1px solid var(--border-color); font-size:11px; text-transform:uppercase; color:var(--text-secondary);">Items to Collect</th>
                    <th style="padding:10px 14px; text-align:left; border-bottom:1px solid var(--border-color); font-size:11px; text-transform:uppercase; color:var(--text-secondary);">Engineer</th>
                    <th style="padding:10px 14px; text-align:left; border-bottom:1px solid var(--border-color); font-size:11px; text-transform:uppercase; color:var(--text-secondary);">Status</th>
                    <th style="padding:10px 14px; text-align:right; border-bottom:1px solid var(--border-color); font-size:11px; text-transform:uppercase; color:var(--text-secondary);">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $r)
                <tr style="border-bottom:1px solid var(--border-color);">
                    <td style="padding:10px 14px; font-family:monospace; color:var(--text-secondary);">#{{ $r->id }}</td>
                    <td style="padding:10px 14px;">
                        <div style="font-weight:700; color:var(--text-primary);">
                            @if($r->subscriber_id)
                                <a href="{{ route('subscribers.view', $r->subscriber_id) }}" style="color:var(--text-primary); text-decoration:none;">{{ $r->customer_name }}</a>
                            @else
                                {{ $r->customer_name }}
                            @endif
                        </div>
                        <div style="font-size:0.75rem; color:var(--text-secondary);">{{ $r->customer_phone ?: '—' }} • {{ \Illuminate\Support\Str::limit($r->customer_address ?: 'No address', 50) }}</div>
                        @if($r->reason)<div style="font-size:0.72rem; color:#f59e0b; margin-top:2px;">{{ $r->reason }}</div>@endif
                    </td>
                    <td style="padding:10px 14px; font-family:monospace; font-size:0.8rem;">
                        <div>{{ $r->ont_serial ?: 'No Serial' }} {{ $r->ont_model ? "• {$r->ont_model}" : '' }}</div>
                        <div style="color:var(--accent-blue); font-size:0.74rem;">{{ $r->pon_port ?: '' }} {{ $r->fat_code ? "• FAT {$r->fat_code}:P{$r->fat_port}" : '' }}</div>
                    </td>
                    <td style="padding:10px 14px; font-size:0.76rem;">
                        @foreach($r->requestedItemsList() as $itemLbl)
                            <span style="display:inline-block; background:rgba(56,189,248,0.12); color:var(--accent-blue); padding:2px 6px; border-radius:6px; margin:1px 2px 1px 0; font-weight:600;">{{ $itemLbl }}</span>
                        @endforeach
                    </td>
                    <td style="padding:10px 14px; font-size:0.8rem;">
                        <div style="font-weight:600;">{{ $r->assignee?->full_name ?: ($r->assignee?->username ?: 'Zone Team') }}</div>
                        <div style="font-size:0.72rem; color:var(--text-secondary);">{{ $r->zone?->name ?: '' }}</div>
                    </td>
                    <td style="padding:10px 14px;">
                        @if($r->status === 'Recovered')
                            <span style="background:rgba(34,197,94,0.16); color:#22c55e; padding:3px 9px; border-radius:999px; font-size:0.72rem; font-weight:700;">Recovered</span>
                        @elseif($r->status === 'In Progress')
                            <span style="background:rgba(56,189,248,0.16); color:var(--accent-blue); padding:3px 9px; border-radius:999px; font-size:0.72rem; font-weight:700;">In Progress</span>
                        @elseif($r->status === 'Cancelled')
                            <span style="background:rgba(148,163,184,0.16); color:var(--text-secondary); padding:3px 9px; border-radius:999px; font-size:0.72rem; font-weight:700;">Cancelled</span>
                        @else
                            <span style="background:rgba(245,158,11,0.16); color:#f59e0b; padding:3px 9px; border-radius:999px; font-size:0.72rem; font-weight:700;">Pending</span>
                        @endif
                        @if($r->completion_notes)
                            <div style="font-size:0.71rem; color:var(--text-secondary); margin-top:3px;">{{ \Illuminate\Support\Str::limit($r->completion_notes, 40) }}</div>
                        @endif
                    </td>
                    <td style="padding:10px 14px; text-align:right;">
                        @if(in_array($r->status, ['Pending', 'In Progress'], true))
                            <form action="{{ route('ont-recoveries.cancel', $r->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Cancel recovery request #{{ $r->id }}?');">
                                @csrf
                                <button type="submit" class="btn secondary" style="padding:4px 9px; font-size:0.74rem; color:#ef4444;">Cancel</button>
                            </form>
                        @else
                            <span style="font-size:0.74rem; color:var(--text-secondary);">{{ $r->recovered_at ? $r->recovered_at->format('d M h:i A') : 'Done' }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align:center; padding:26px; color:var(--text-secondary);">No ONT recovery requests yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:10px 14px;">{{ $items->links() }}</div>
</div>

<!-- New ONT Recovery Request Modal -->
<div id="newRecoveryModal" style="display:none; position:fixed; inset:0; z-index:10000; background:rgba(0,0,0,0.62); align-items:center; justify-content:center; padding:14px;">
    <div class="card" style="width:min(540px, 100%); max-height:90vh; overflow-y:auto; padding:18px; margin:0;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3 style="margin:0; font-size:1.05rem;"><i class="fas fa-box-open" style="color:var(--accent-blue); margin-right:6px;"></i>New ONT Recovery Request</h3>
            <button type="button" onclick="document.getElementById('newRecoveryModal').style.display='none'" style="background:none; border:none; color:var(--text-secondary); font-size:1.2rem; cursor:pointer;">✕</button>
        </div>
        <form action="{{ route('ont-recoveries.store') }}" method="POST">
            @csrf
            <div style="margin-bottom:10px;">
                <label style="display:block; font-size:0.76rem; font-weight:700; margin-bottom:4px;">Select Subscriber *</label>
                <select name="subscriber_id" id="recSubSelect" required onchange="fillRecoverySub(this)" style="width:100%; padding:8px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary);">
                    <option value="">-- Choose customer --</option>
                    @foreach($subscribers as $s)
                        @php $o = $s->oltOnus->first(); @endphp
                        <option value="{{ $s->id }}"
                            data-name="{{ $s->full_name ?: $s->username }}"
                            data-phone="{{ $s->phone }}"
                            data-address="{{ $s->address }}"
                            data-serial="{{ $o?->serial_number }}"
                            data-model="{{ $o?->onu_model }}"
                            data-eng="{{ $s->assigned_engineer_id }}">
                            {{ $s->full_name ?: $s->username }} ({{ $s->phone ?: 'No Phone' }}){{ $o ? ' — ONT ' . $o->serial_number : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:10px;">
                <div>
                    <label style="display:block; font-size:0.76rem; font-weight:700; margin-bottom:4px;">Assign Field Engineer</label>
                    <select name="assigned_to" id="recEngSelect" style="width:100%; padding:8px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary);">
                        <option value="">Auto (Subscriber / Area Engineer)</option>
                        @foreach($engineers as $eng)
                            <option value="{{ $eng->id }}">{{ $eng->full_name ?: $eng->username }} ({{ $eng->role }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:0.76rem; font-weight:700; margin-bottom:4px;">ONT Serial (optional override)</label>
                    <input type="text" name="ont_serial" id="recOntSerial" placeholder="e.g. ALCLB2D1DB1D" style="width:100%; padding:8px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary);">
                </div>
            </div>
            <div style="margin-bottom:10px; padding:10px; border-radius:8px; border:1px solid var(--border-color); background:var(--surface-subtle);">
                <div style="font-size:0.76rem; font-weight:700; margin-bottom:6px;">Equipment &amp; Accessories to Recover:</div>
                <div style="display:flex; flex-wrap:wrap; gap:12px; font-size:0.82rem;">
                    <label><input type="checkbox" name="recover_ont" value="1" checked> ONT Device</label>
                    <label><input type="checkbox" name="recover_adapter" value="1" checked> Power Adapter (12V)</label>
                    <label><input type="checkbox" name="recover_patch_cord" value="1" checked> Patch Cord / Drop Wire</label>
                    <label><input type="checkbox" name="recover_router" value="1"> Wi-Fi Router</label>
                </div>
                <input type="text" name="other_accessories" placeholder="Other items (e.g. 30m Drop cable, wall mount, PoE...)" style="width:100%; margin-top:8px; padding:7px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary); font-size:0.82rem;">
            </div>
            <div style="margin-bottom:10px;">
                <label style="display:block; font-size:0.76rem; font-weight:700; margin-bottom:4px;">Reason</label>
                <input type="text" name="reason" value="Disconnected / Equipment Recovery" style="width:100%; padding:8px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary);">
            </div>
            <div style="margin-bottom:12px;">
                <label style="display:block; font-size:0.76rem; font-weight:700; margin-bottom:4px;">Instructions / Notes for Engineer</label>
                <textarea name="notes" rows="2" placeholder="Collect ONT + adapter + patch cord from customer premises..." style="width:100%; padding:8px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-color); color:var(--text-primary);"></textarea>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" onclick="document.getElementById('newRecoveryModal').style.display='none'" class="btn secondary">Cancel</button>
                <button type="submit" class="btn primary"><i class="fas fa-paper-plane"></i> Send to Engineer App</button>
            </div>
        </form>
    </div>
</div>
<script>
function fillRecoverySub(sel) {
    var opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    document.getElementById('recOntSerial').value = opt.dataset.serial || '';
    if (opt.dataset.eng) document.getElementById('recEngSelect').value = opt.dataset.eng;
}
</script>
@endsection
