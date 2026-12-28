@php
    $rowLabels = $odb->port_labels ?: new \stdClass;
    $rowUsed = $odb->onus->whereNotNull('odb_port')->keyBy('odb_port')->map(fn($o) => $o->subscriber->full_name ?? $o->serial_number);
    $rowNamed = collect($odb->port_labels ?? [])->filter(fn($v) => trim((string) $v) !== '')->count();
    $rowChildren = $odb->children->whereNotNull('parent_port')->mapWithKeys(fn($c) => [$c->parent_port => ($c->fat_name ?: $c->name)]);
    $budget = \App\Services\AirtelFibreArchitecture::opticalBudget($odb, $port, $odb->onus);
    $feas = $odb->feasibilitySummary();
@endphp
<tr class="lay-row" data-status="{{ $odb->install_status }}" data-text="{{ strtolower($odb->name . ' ' . $odb->fat_name . ' ' . $odb->fat_location . ' ' . ($odb->feeder_cable ?? '')) }}">
    @if(!empty($insidePrimary))
        <td>
            <input type="hidden" name="odbs[{{ $odb->id }}][splitter_role]" value="fat">
            <input type="hidden" name="odbs[{{ $odb->id }}][parent_id]" value="{{ $odb->parent_id }}">
            <input type="number" name="odbs[{{ $odb->id }}][parent_port]" value="{{ old('odbs.' . $odb->id . '.parent_port', $odb->parent_port) }}" min="1" max="64" class="solt-input" style="width:74px;font-family:monospace;font-weight:700;" title="Primary leg # feeding this FAT">
        </td>
        <td><input type="text" name="odbs[{{ $odb->id }}][name]" value="{{ old('odbs.' . $odb->id . '.name', $odb->name) }}" class="solt-input" required></td>
    @else
        <td><input type="text" name="odbs[{{ $odb->id }}][name]" value="{{ old('odbs.' . $odb->id . '.name', $odb->name) }}" class="solt-input" required></td>
        <td style="min-width:210px;">
            <select name="odbs[{{ $odb->id }}][splitter_role]" class="solt-select" style="margin-bottom:4px;" onchange="toggleLayoutParent(this, {{ $odb->id }})">
                <option value="fat" {{ $odb->splitter_role !== 'primary' ? 'selected' : '' }}>FAT box (Level 2)</option>
                <option value="primary" {{ $odb->splitter_role === 'primary' ? 'selected' : '' }}>Primary JC (Level 1)</option>
            </select>
            <div style="display:grid;grid-template-columns:1.5fr 80px;gap:4px;" id="parent-wrap-{{ $odb->id }}">
                <select name="odbs[{{ $odb->id }}][parent_id]" class="solt-select" style="font-size:11.5px;padding:6px 8px;">
                    <option value="">{{ $primaries->isEmpty() ? '— no Primary on PON —' : '— attach to Primary —' }}</option>
                    @foreach($primaries as $pr)
                        @if($pr->id !== $odb->id)
                            <option value="{{ $pr->id }}" {{ (int)$odb->parent_id === (int)$pr->id ? 'selected' : '' }}>{{ $pr->name }} ({{ $pr->splitter_type }})</option>
                        @endif
                    @endforeach
                </select>
                <input type="number" name="odbs[{{ $odb->id }}][parent_port]" value="{{ old('odbs.' . $odb->id . '.parent_port', $odb->parent_port) }}" min="1" max="64" class="solt-input" style="font-size:11.5px;padding:6px 8px;" placeholder="Leg #">
            </div>
        </td>
    @endif
    <td>
        <select name="odbs[{{ $odb->id }}][splitter_type]" class="solt-select" style="width:136px;margin-bottom:4px;">
            @foreach($allRatios as $r)<option value="{{ $r }}" {{ $odb->splitter_type === $r ? 'selected' : '' }}>{{ $r }} ({{ \App\Services\AirtelFibreArchitecture::ratioDenominator($r) }} ports)</option>@endforeach
            @if(!in_array($odb->splitter_type, $allRatios, true))
                <option value="{{ $odb->splitter_type }}" selected>{{ $odb->splitter_type }} ({{ $odb->total_ports }} ports)</option>
            @endif
        </select>
        <div style="font-size:10.5px;font-family:monospace;color:{{ $budget['grade'] === 'good' ? '#4ade80' : ($budget['grade'] === 'c_plus' ? '#fbbf24' : '#f87171') }};">
            1:{{ $budget['combined_split'] }} • Est {{ $budget['expected_rx_dbm'] }}dBm
        </div>
        @if($budget['actual_avg_rx_dbm'] !== null)
            <div style="font-size:10.5px;font-family:monospace;color:{{ $budget['high_loss'] ? '#f87171' : '#38bdf8' }};">Avg {{ $budget['actual_avg_rx_dbm'] }}dBm {{ $budget['high_loss'] ? '⚠ HIGH LOSS' : '' }}</div>
        @endif
    </td>
    <td>
        <input type="text" name="odbs[{{ $odb->id }}][fat_name]" value="{{ old('odbs.' . $odb->id . '.fat_name', $odb->fat_name) }}" class="solt-input" style="margin-bottom:4px;" placeholder="e.g. FAT-017">
        <input type="text" name="odbs[{{ $odb->id }}][feeder_cable]" value="{{ old('odbs.' . $odb->id . '.feeder_cable', $odb->feeder_cable) }}" class="solt-input" style="font-size:11px;padding:5px 8px;" placeholder="F2 Cable / Core">
    </td>
    <td><input type="text" name="odbs[{{ $odb->id }}][fat_location]" value="{{ old('odbs.' . $odb->id . '.fat_location', $odb->fat_location) }}" class="solt-input" placeholder="e.g. Pole 14, Bus stand"></td>
    <td><select name="odbs[{{ $odb->id }}][install_status]" class="solt-select" style="width:128px;"><option value="installed" {{ $odb->install_status === 'installed' ? 'selected' : '' }}>✅ Installed</option><option value="not_installed" {{ $odb->install_status !== 'installed' ? 'selected' : '' }}>⬜ Planned</option></select></td>
    <td style="font-family:monospace;white-space:nowrap;font-size:12px;">
        <strong>{{ $feas['used'] }}/{{ $odb->total_ports }}</strong>
        <div style="font-size:10.5px;color:var(--accent-green);">{{ $feas['free'] }} free</div>
        @if($feas['reserved'] || $feas['faulty'])
            <div style="font-size:10px;color:var(--accent-amber);">{{ $feas['reserved'] ? $feas['reserved'].'R ' : '' }}{{ $feas['faulty'] ? $feas['faulty'].'F' : '' }}</div>
        @endif
    </td>
    <td style="text-align:right;white-space:nowrap;">
        <button type="button" class="solt-btn bl" style="padding:4px 8px;margin-right:4px;" title="Name output ports 1–{{ $odb->total_ports }} & set Reserved/Faulty"
            data-id="{{ $odb->id }}"
            data-name="{{ $odb->name }}"
            data-total="{{ $odb->total_ports }}"
            data-role="{{ $odb->splitter_role ?? 'fat' }}"
            data-labels="{{ json_encode($rowLabels) }}"
            data-meta="{{ json_encode($odb->port_meta ?: new \stdClass) }}"
            data-used="{{ json_encode($rowUsed) }}"
            data-children="{{ json_encode($rowChildren) }}"
            onclick="if(window.__oltMarkLayoutRestore)window.__oltMarkLayoutRestore();openOdbPortsFromBtn(this)"><i class="fas fa-tags"></i> Ports ({{ $rowNamed }}/{{ $odb->total_ports }})</button><button type="button" class="solt-btn rd" style="padding:4px 8px;" title="Delete splitter"
            data-url="{{ route('olts.odbs.destroy', $odb->id) }}"
            data-name="{{ $odb->name }}"
            data-used="{{ $odb->onus_count }}"
            onclick="if(window.__oltMarkLayoutRestore)window.__oltMarkLayoutRestore();deleteSplitterFromBtn(this)"><i class="fas fa-trash"></i></button>
    </td>
</tr>
