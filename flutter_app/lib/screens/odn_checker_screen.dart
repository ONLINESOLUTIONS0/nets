import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
import '../widgets/fat_port_grid.dart';
import '../widgets/native_ui.dart';
import '../widgets/ont_probe_card.dart';
import '../widgets/qr_scanner_sheet.dart';
import '../widgets/zone_selector_bar.dart';
import 'customers_screen.dart';

class OdnCheckerScreen extends StatefulWidget {
  final AppState appState;

  const OdnCheckerScreen({super.key, required this.appState});

  @override
  State<OdnCheckerScreen> createState() => _OdnCheckerScreenState();
}

class _OdnCheckerScreenState extends State<OdnCheckerScreen> {
  bool _loading = true;
  bool _probing = false;
  int _modeTab = 0; // 0 = ODN & FAT Tree, 1 = PON ONT Signal Check
  String _fatFilterQuery = '';

  InstallContext? _ctx;
  OltNode? _olt;
  PrimarySplitter? _primary;
  final _serialCtrl = TextEditingController();
  OntProbeResult? _probeResult;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load(widget.appState.selectedZoneId);
  }

  @override
  void dispose() {
    _serialCtrl.dispose();
    super.dispose();
  }

  List<FatBox> _fatsFor(OltNode? olt, PrimarySplitter? prim) {
    return prim != null ? prim.fats : (olt?.orphanFats ?? const []);
  }

  Future<void> _load(int? zoneId) async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final ctx = await widget.appState.api.installContext(zoneId: zoneId);
      if (!mounted) return;
      _ctx = ctx;
      _olt = ctx.olts.isNotEmpty ? ctx.olts.first : null;
      _primary = _olt != null && _olt!.primaries.isNotEmpty ? _olt!.primaries.first : null;
      _probeResult = null;
      setState(() {});
      if (_olt != null) await _probe(silent: true);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _probe({bool silent = false}) async {
    if (_olt == null) return;
    setState(() => _probing = true);
    try {
      final r = await widget.appState.api.checkUnprovisionedOnt(
        oltId: _olt!.id,
        serialNumber: _serialCtrl.text.trim(),
        primaryId: _primary?.id,
        ponPort: _primary?.ponPort,
      );
      if (mounted) setState(() => _probeResult = r);
    } catch (e) {
      if (mounted && !silent) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
        );
      }
    } finally {
      if (mounted) setState(() => _probing = false);
    }
  }

  void _openFatPorts(FatBox fat) {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => FatPortsInspectorScreen(
          appState: widget.appState,
          oltName: _olt?.name ?? 'OLT',
          primary: _primary,
          fat: fat,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final olts = _ctx?.olts ?? [];
    final primaries = _olt?.primaries ?? [];
    final rawFats = _fatsFor(_olt, _primary);
    final q = _fatFilterQuery.trim().toLowerCase();
    final visibleFats = q.isEmpty
        ? rawFats
        : rawFats
            .where((f) =>
                f.code.toLowerCase().contains(q) ||
                f.name.toLowerCase().contains(q) ||
                (f.location ?? '').toLowerCase().contains(q))
            .toList();

    final allOltFats = [
      for (final p in primaries) ...p.fats,
      ...(_olt?.orphanFats ?? const <FatBox>[]),
    ];
    final totalDropPorts = allOltFats.fold<int>(0, (acc, f) => acc + f.totalPorts);
    final totalFreePorts = allOltFats.fold<int>(0, (acc, f) => acc + f.freePorts);
    final waitingOnts = _probeResult?.unprovisionedOnOlt.length ??
        (_ctx?.unprovisionedOnus.where((u) => _olt == null || u.oltId == _olt!.id).length ?? 0);
    final oltOnline = _olt?.status?.toLowerCase() == 'online';

    return Scaffold(
      appBar: AppBar(
        title: const Text('OLT & ODN Checker'),
        actions: [
          IconButton(
            tooltip: 'Refresh OLT & ODN',
            onPressed: _loading ? null : () => _load(_ctx?.selectedZoneId ?? widget.appState.selectedZoneId),
            icon: const Icon(Icons.refresh_rounded),
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)))
              : RefreshIndicator(
                  onRefresh: () => _load(_ctx?.selectedZoneId ?? widget.appState.selectedZoneId),
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(16, 10, 16, 28),
                    children: [
                      ZoneSelectorBar(
                        zones: _ctx?.zones ?? [],
                        selectedZoneId: _ctx?.selectedZoneId,
                        allowAll: false,
                        onChanged: (zid) {
                          widget.appState.selectZone(zid);
                          _load(zid);
                        },
                      ),
                      const SizedBox(height: 12),

                      // OLT Health & Selector Card (Name Only — IP Hidden)
                      TactileCard(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Container(
                                  width: 10,
                                  height: 10,
                                  decoration: BoxDecoration(
                                    color: _olt == null
                                        ? AppTheme.mutedOf(context)
                                        : (oltOnline ? AppTheme.emerald : AppTheme.amber),
                                    shape: BoxShape.circle,
                                  ),
                                ),
                                const SizedBox(width: 8),
                                Expanded(
                                  child: Text(
                                    _olt != null ? '${_olt!.vendor} Network OLT' : 'Network OLT',
                                    style: TextStyle(
                                      fontSize: 11.5,
                                      fontWeight: FontWeight.w800,
                                      color: AppTheme.mutedOf(context),
                                    ),
                                  ),
                                ),
                                if (_olt != null)
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                    decoration: BoxDecoration(
                                      color: (oltOnline ? AppTheme.emerald : AppTheme.amber).withValues(alpha: 0.14),
                                      borderRadius: BorderRadius.circular(999),
                                    ),
                                    child: Text(
                                      oltOnline ? 'ONLINE' : (_olt!.status ?? 'CHECK').toUpperCase(),
                                      style: TextStyle(
                                        fontSize: 10,
                                        fontWeight: FontWeight.w800,
                                        color: oltOnline ? AppTheme.emerald : AppTheme.amber,
                                      ),
                                    ),
                                  ),
                              ],
                            ),
                            const SizedBox(height: 10),
                            DropdownButtonFormField<OltNode>(
                              initialValue: olts.any((o) => o.id == _olt?.id) ? _olt : null,
                              decoration: const InputDecoration(
                                labelText: 'OLT Node',
                                prefixIcon: Icon(Icons.router_outlined),
                              ),
                              items: olts.map((o) => DropdownMenuItem(value: o, child: Text(o.name))).toList(),
                              onChanged: (o) async {
                                final p = o != null && o.primaries.isNotEmpty ? o.primaries.first : null;
                                setState(() {
                                  _olt = o;
                                  _primary = p;
                                  _probeResult = null;
                                });
                                if (_olt != null) await _probe(silent: true);
                              },
                            ),
                            if (_olt != null) ...[
                              const SizedBox(height: 12),
                              Row(
                                children: [
                                  _DiagStatPill(label: 'Primaries', value: '${primaries.length}', color: AppTheme.indigo),
                                  const SizedBox(width: 8),
                                  _DiagStatPill(label: 'FAT Boxes', value: '${allOltFats.length}', color: AppTheme.cyan),
                                  const SizedBox(width: 8),
                                  _DiagStatPill(
                                    label: 'Free Ports',
                                    value: '$totalFreePorts/$totalDropPorts',
                                    color: AppTheme.emerald,
                                  ),
                                  const SizedBox(width: 8),
                                  _DiagStatPill(label: 'Wait ONT', value: '$waitingOnts', color: AppTheme.amber),
                                ],
                              ),
                            ],
                          ],
                        ),
                      ),

                      const SizedBox(height: 14),
                      SegmentedButton<int>(
                        segments: const [
                          ButtonSegment(value: 0, icon: Icon(Icons.hub_outlined, size: 17), label: Text('FAT Boxes & Ports')),
                          ButtonSegment(value: 1, icon: Icon(Icons.radar_rounded, size: 17), label: Text('PON & ONT Signal')),
                        ],
                        selected: {_modeTab},
                        onSelectionChanged: (s) => setState(() => _modeTab = s.first),
                      ),
                      const SizedBox(height: 14),

                      if (_modeTab == 0) ...[
                        if (primaries.isNotEmpty) ...[
                          SectionEyebrow(
                            title: 'Primary Splitters',
                            badge: '${primaries.length}',
                            badgeColor: AppTheme.indigo,
                          ),
                          const SizedBox(height: 8),
                          SizedBox(
                            height: 66,
                            child: ListView.separated(
                              scrollDirection: Axis.horizontal,
                              itemCount: primaries.length,
                              separatorBuilder: (_, _) => const SizedBox(width: 8),
                              itemBuilder: (context, idx) {
                                final p = primaries[idx];
                                final active = _primary?.id == p.id;
                                final pFree = p.fats.fold<int>(0, (s, f) => s + f.freePorts);
                                final pTot = p.fats.fold<int>(0, (s, f) => s + f.totalPorts);
                                return InkWell(
                                  borderRadius: BorderRadius.circular(14),
                                  onTap: () {
                                    setState(() => _primary = p);
                                    _probe(silent: true);
                                  },
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 9),
                                    decoration: BoxDecoration(
                                      color: active ? AppTheme.indigo.withValues(alpha: 0.16) : AppTheme.cardOf(context),
                                      borderRadius: BorderRadius.circular(14),
                                      border: Border.all(
                                        color: active ? AppTheme.indigo : AppTheme.borderOf(context),
                                        width: active ? 1.7 : 1,
                                      ),
                                    ),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      children: [
                                        Text(
                                          '${p.code} (${p.splitRatio})',
                                          style: TextStyle(
                                            fontWeight: FontWeight.w800,
                                            fontSize: 13,
                                            color: active ? AppTheme.indigo : AppTheme.textOf(context),
                                          ),
                                        ),
                                        const SizedBox(height: 2),
                                        Text(
                                          '${p.ponPort ?? 'PON'} • ${p.fats.length} FATs • $pFree/$pTot free',
                                          style: TextStyle(fontSize: 10.5, color: AppTheme.mutedOf(context)),
                                        ),
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),
                          ),
                          const SizedBox(height: 16),
                        ],
                        SectionEyebrow(
                          title: _primary != null ? 'FAT Boxes in ${_primary!.code}' : 'FAT Boxes',
                          badge: '${visibleFats.length} FATs',
                          badgeColor: AppTheme.cyan,
                        ),
                        const SizedBox(height: 8),
                        if (rawFats.length > 3) ...[
                          TextField(
                            decoration: const InputDecoration(
                              hintText: 'Search FAT code or pole location...',
                              prefixIcon: Icon(Icons.search_rounded),
                            ),
                            onChanged: (v) => setState(() => _fatFilterQuery = v),
                          ),
                          const SizedBox(height: 10),
                        ],
                        if (visibleFats.isEmpty)
                          TactileCard(
                            child: Center(
                              child: Padding(
                                padding: const EdgeInsets.symmetric(vertical: 18),
                                child: Text(
                                  rawFats.isEmpty
                                      ? 'No FAT boxes wired under this Primary splitter yet.'
                                      : 'No FAT box matches "$_fatFilterQuery".',
                                  style: TextStyle(color: AppTheme.mutedOf(context), fontWeight: FontWeight.w600),
                                ),
                              ),
                            ),
                          )
                        else
                          ...visibleFats.map((fat) {
                            final allFree = fat.usedPorts == 0 && fat.freePorts == fat.totalPorts;
                            final statusColor = fat.freePorts == 0
                                ? AppTheme.crimson
                                : (allFree ? AppTheme.emerald : AppTheme.cyan);
                            return TactileCard(
                              margin: const EdgeInsets.only(bottom: 10),
                              onTap: () => _openFatPorts(fat),
                              borderColor: statusColor.withValues(alpha: 0.35),
                              child: Row(
                                children: [
                                  Container(
                                    padding: const EdgeInsets.all(11),
                                    decoration: BoxDecoration(
                                      color: statusColor.withValues(alpha: 0.14),
                                      borderRadius: BorderRadius.circular(13),
                                    ),
                                    child: Icon(Icons.hub_outlined, color: statusColor, size: 22),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          children: [
                                            Expanded(
                                              child: Text(
                                                fat.code,
                                                style: const TextStyle(
                                                  fontFamily: 'monospace',
                                                  fontWeight: FontWeight.w900,
                                                  fontSize: 15,
                                                ),
                                              ),
                                            ),
                                            if (fat.parentPort != null)
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                                decoration: BoxDecoration(
                                                  color: AppTheme.indigo.withValues(alpha: 0.14),
                                                  borderRadius: BorderRadius.circular(6),
                                                ),
                                                child: Text(
                                                  'Leg #${fat.parentPort}',
                                                  style: const TextStyle(
                                                    fontSize: 10,
                                                    fontWeight: FontWeight.w800,
                                                    color: AppTheme.indigo,
                                                  ),
                                                ),
                                              ),
                                          ],
                                        ),
                                        const SizedBox(height: 3),
                                        Text(
                                          allFree
                                              ? 'All ${fat.totalPorts} Ports Free • ${fat.splitRatio}'
                                              : '${fat.usedPorts} Customer(s) • ${fat.freePorts} Free / ${fat.totalPorts} (${fat.splitRatio})',
                                          style: TextStyle(
                                            fontSize: 12,
                                            fontWeight: FontWeight.w700,
                                            color: statusColor,
                                          ),
                                        ),
                                        if ((fat.location ?? '').isNotEmpty || fat.inputPowerDbm != null) ...[
                                          const SizedBox(height: 2),
                                          Text(
                                            '${fat.ponPort ?? 'PON'}'
                                            '${fat.inputPowerDbm != null ? ' • Est ${fat.inputPowerDbm!.toStringAsFixed(1)} dBm' : ''}'
                                            '${(fat.location ?? '').isNotEmpty ? ' • ${fat.location}' : ''}',
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context)),
                                          ),
                                        ],
                                      ],
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                                    decoration: BoxDecoration(
                                      color: AppTheme.cyan.withValues(alpha: 0.14),
                                      borderRadius: BorderRadius.circular(999),
                                    ),
                                    child: const Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Text(
                                          'Ports',
                                          style: TextStyle(
                                            color: AppTheme.cyan,
                                            fontWeight: FontWeight.w800,
                                            fontSize: 11.5,
                                          ),
                                        ),
                                        SizedBox(width: 2),
                                        Icon(Icons.chevron_right_rounded, color: AppTheme.cyan, size: 16),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                            );
                          }),
                      ] else ...[
                        TactileCard(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const SectionEyebrow(title: 'PON Optical & ONT Signal Check'),
                              const SizedBox(height: 10),
                              Row(
                                children: [
                                  Expanded(
                                    child: TextField(
                                      controller: _serialCtrl,
                                      textCapitalization: TextCapitalization.characters,
                                      decoration: const InputDecoration(
                                        labelText: 'Check ONT Serial / Optical Status',
                                        hintText: 'ALCL...',
                                      ),
                                    ),
                                  ),
                                  const SizedBox(width: 6),
                                  IconButton.filledTonal(
                                    onPressed: () async {
                                      final s = await QrScannerSheet.open(context);
                                      if (s != null) {
                                        setState(() => _serialCtrl.text = s);
                                        _probe();
                                      }
                                    },
                                    icon: const Icon(Icons.qr_code_scanner),
                                  ),
                                  const SizedBox(width: 6),
                                  ElevatedButton(
                                    onPressed: _probing ? null : () => _probe(),
                                    child: const Text('Check'),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 12),
                              if (_olt != null)
                                OntProbeCard(
                                  olt: _olt!,
                                  primary: _primary,
                                  selectedSerial: _serialCtrl.text,
                                  result: _probeResult,
                                  loading: _probing,
                                  diagnosticMode: true,
                                  onRefreshProbe: () => _probe(),
                                  onPickUnprovisioned: (u) {
                                    setState(() => _serialCtrl.text = u.serialNumber);
                                    _probe();
                                  },
                                  onOpenCustomer: (subId, name, phone) => CustomerDetailSheet.open(
                                    context,
                                    appState: widget.appState,
                                    subscriberId: subId,
                                    initialName: name,
                                    initialPhone: phone,
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
    );
  }
}

class FatPortsInspectorScreen extends StatefulWidget {
  final AppState appState;
  final String oltName;
  final PrimarySplitter? primary;
  final FatBox fat;

  const FatPortsInspectorScreen({
    super.key,
    required this.appState,
    required this.oltName,
    this.primary,
    required this.fat,
  });

  @override
  State<FatPortsInspectorScreen> createState() => _FatPortsInspectorScreenState();
}

class _FatPortsInspectorScreenState extends State<FatPortsInspectorScreen> {
  bool _loading = true;
  List<FatSlot> _slots = [];
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final list = await widget.appState.api.fatPorts(widget.fat.id);
      if (mounted) setState(() => _slots = list);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final freeCount = _slots.where((s) => s.state == 'free').length;
    final usedCount = _slots.where((s) => s.state != 'free' && s.state != 'faulty' && s.state != 'reserved').length;

    return Scaffold(
      appBar: AppBar(
        title: Text('FAT ${widget.fat.code}'),
        actions: [
          IconButton(
            tooltip: 'Refresh Ports',
            onPressed: _loading ? null : _load,
            icon: const Icon(Icons.refresh_rounded),
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
                    children: [
                      TactileCard(
                        borderColor: (freeCount == _slots.length ? AppTheme.emerald : AppTheme.cyan).withValues(alpha: 0.4),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              '${widget.oltName}'
                              '${widget.primary != null ? ' • ${widget.primary!.code}' : ''}'
                              '${widget.fat.ponPort != null ? ' • ${widget.fat.ponPort}' : ''}',
                              style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: AppTheme.mutedOf(context)),
                            ),
                            const SizedBox(height: 6),
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    'FAT ${widget.fat.code} (${widget.fat.splitRatio})',
                                    style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w900),
                                  ),
                                ),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                  decoration: BoxDecoration(
                                    color: (usedCount == 0 ? AppTheme.emerald : AppTheme.cyan).withValues(alpha: 0.16),
                                    borderRadius: BorderRadius.circular(999),
                                  ),
                                  child: Text(
                                    usedCount == 0 ? 'ALL $freeCount FREE' : '$usedCount USED • $freeCount FREE',
                                    style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w800,
                                      color: usedCount == 0 ? AppTheme.emerald : AppTheme.cyan,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            if ((widget.fat.location ?? '').isNotEmpty) ...[
                              const SizedBox(height: 4),
                              Text(
                                widget.fat.location!,
                                style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                              ),
                            ],
                          ],
                        ),
                      ),
                      const SizedBox(height: 14),
                      FatPortGrid(
                        fat: widget.fat,
                        slots: _slots,
                        loading: _loading,
                        selectionMode: false,
                        onOpenCustomer: (slot) => CustomerDetailSheet.open(
                          context,
                          appState: widget.appState,
                          subscriberId: slot.subscriberId,
                          initialName: slot.subscriberName,
                          initialPhone: slot.subscriberPhone,
                        ),
                      ),
                    ],
                  ),
                ),
    );
  }
}

class _DiagStatPill extends StatelessWidget {
  final String label;
  final String value;
  final Color color;

  const _DiagStatPill({required this.label, required this.value, required this.color});

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 8),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.10),
          borderRadius: BorderRadius.circular(11),
          border: Border.all(color: color.withValues(alpha: 0.25)),
        ),
        child: Column(
          children: [
            Text(value, style: TextStyle(fontWeight: FontWeight.w900, fontSize: 14, color: color)),
            const SizedBox(height: 2),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: AppTheme.mutedOf(context)),
            ),
          ],
        ),
      ),
    );
  }
}
