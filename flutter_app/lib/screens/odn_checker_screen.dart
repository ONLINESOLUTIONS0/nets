import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../services/precision_location_service.dart';
import '../state/app_state.dart';
import '../widgets/fat_location_sheet.dart';
import '../widgets/fat_port_grid.dart';
import '../widgets/native_ui.dart';
import '../widgets/ont_probe_card.dart';
import '../widgets/qr_scanner_sheet.dart';
import '../widgets/zone_selector_bar.dart';
import 'customers_screen.dart';

class _PonPrimaryGroup {
  final String keyId;
  final String title;
  final String? subtitle;
  final String? ponPortName;
  final String? portNumber;
  final PrimarySplitter? primarySplitter;
  final List<FatBox> fats;
  final int onuCount;
  final int activeCount;

  int get connectedCustomersCount => primarySplitter != null
      ? primarySplitter!.connectedCustomersCount
      : fats.fold<int>(0, (s, f) => s + f.connectedCustomersCount);

  int get totalDropPorts => primarySplitter != null && primarySplitter!.totalDropPorts > 0
      ? primarySplitter!.totalDropPorts
      : fats.fold<int>(0, (s, f) => s + f.totalPorts);

  _PonPrimaryGroup({
    required this.keyId,
    required this.title,
    this.subtitle,
    this.ponPortName,
    this.portNumber,
    this.primarySplitter,
    required this.fats,
    this.onuCount = 0,
    this.activeCount = 0,
  });
}

class OdnCheckerScreen extends StatefulWidget {
  final AppState appState;
  final PrecisionLocationService? locationService;

  const OdnCheckerScreen({
    super.key,
    required this.appState,
    this.locationService,
  });

  @override
  State<OdnCheckerScreen> createState() => _OdnCheckerScreenState();
}

class _OdnCheckerScreenState extends State<OdnCheckerScreen> {
  bool _loading = true;
  bool _probing = false;
  int _modeTab = 0; // 0 = PON/Primary -> FATs -> Port Rows, 1 = PON ONT Signal
  String _fatFilterQuery = '';

  InstallContext? _ctx;
  int? _filterZoneId;
  OltNode? _olt;
  String? _selectedGroupKey;
  final _serialCtrl = TextEditingController();
  OntProbeResult? _probeResult;
  String? _error;

  @override
  void initState() {
    super.initState();
    // Default to All Assigned OLTs / Districts unless engineer specifically narrowed to one District
    final zCount = widget.appState.availableZones.length;
    final oltCount = widget.appState.user?.assignedOltIds.length ?? 0;
    _filterZoneId = (zCount <= 1 && oltCount <= 1) ? widget.appState.selectedZoneId : null;
    _load(_filterZoneId);
  }

  @override
  void dispose() {
    _serialCtrl.dispose();
    super.dispose();
  }

  String _normPon(String? raw) {
    return (raw ?? '')
        .toUpperCase()
        .replaceAll('GPON ', '')
        .replaceAll('EPON ', '')
        .replaceAll('PON ', '')
        .trim();
  }

  List<_PonPrimaryGroup> _buildGroups(OltNode? olt) {
    if (olt == null) return const [];
    final groups = <_PonPrimaryGroup>[];
    final usedPrimIds = <int>{};
    final usedFatIds = <int>{};

    // 1. Each configured PON port on the OLT is a Primary entry holding any Primary splitters & direct FATs on that PON.
    for (final port in olt.ports) {
      final normP = _normPon(port.name);
      final matchingPrimaries = olt.primaries.where((pr) {
        if (pr.oltPortId != null && pr.oltPortId == port.id) return true;
        return normP.isNotEmpty && _normPon(pr.ponPort) == normP;
      }).toList();

      final matchingDirectFats = olt.orphanFats.where((f) {
        if (f.oltPortId != null && f.oltPortId == port.id) return true;
        return normP.isNotEmpty && _normPon(f.ponPort) == normP;
      }).toList();

      final fats = <FatBox>[
        for (final pr in matchingPrimaries) ...pr.fats,
        ...matchingDirectFats,
      ];
      for (final pr in matchingPrimaries) {
        usedPrimIds.add(pr.id);
      }
      for (final f in fats) {
        usedFatIds.add(f.id);
      }

      final primaryNames = matchingPrimaries.map((p) => '${p.code} (${p.splitRatio})').join(', ');
      final portNumLabel = port.portNumber.isNotEmpty ? 'PON #${port.portNumber}' : port.name;
      groups.add(
        _PonPrimaryGroup(
          keyId: 'pon_${port.id}',
          title: portNumLabel,
          subtitle: primaryNames.isNotEmpty
              ? '$primaryNames • ${port.name}'
              : port.name,
          ponPortName: port.name,
          portNumber: port.portNumber.isNotEmpty ? port.portNumber : null,
          primarySplitter: matchingPrimaries.isNotEmpty ? matchingPrimaries.first : null,
          fats: fats,
          onuCount: port.onuCount,
          activeCount: port.activeCount,
        ),
      );
    }

    // 2. Include any Primary splitters not mapped to an explicit PonPortNode (e.g. mock or legacy configs).
    for (final pr in olt.primaries) {
      if (usedPrimIds.contains(pr.id)) continue;
      for (final f in pr.fats) {
        usedFatIds.add(f.id);
      }
      groups.add(
        _PonPrimaryGroup(
          keyId: 'pri_${pr.id}',
          title: pr.ponPortNumber != null ? 'PON #${pr.ponPortNumber}' : pr.code,
          subtitle: '${pr.code} (${pr.splitRatio})${pr.ponPort != null ? ' • ${pr.ponPort}' : ''}',
          ponPortName: pr.ponPort,
          portNumber: pr.ponPortNumber?.toString(),
          primarySplitter: pr,
          fats: pr.fats,
        ),
      );
    }

    // 3. Include any remaining direct FATs not matched to a PON or Primary.
    final remainingFats = olt.orphanFats.where((f) => !usedFatIds.contains(f.id)).toList();
    if (remainingFats.isNotEmpty) {
      groups.add(
        _PonPrimaryGroup(
          keyId: 'direct_fats',
          title: 'Direct FATs',
          subtitle: 'Unlinked PON',
          ponPortName: remainingFats.first.ponPort,
          fats: remainingFats,
        ),
      );
    }

    // Put groups with FATs first when none is selected yet, preserving PON order otherwise.
    return groups;
  }

  _PonPrimaryGroup? _activeGroup(List<_PonPrimaryGroup> groups) {
    if (groups.isEmpty) return null;
    if (_selectedGroupKey != null) {
      for (final g in groups) {
        if (g.keyId == _selectedGroupKey) return g;
      }
    }
    for (final g in groups) {
      if (g.fats.isNotEmpty) return g;
    }
    return groups.first;
  }

  Future<void> _load(int? zoneId) async {
    setState(() {
      _loading = true;
      _error = null;
      _filterZoneId = zoneId;
    });
    try {
      final ctx = await widget.appState.api.installContext(
        zoneId: zoneId,
        includeAllOlts: zoneId == null,
      );
      if (!mounted) return;
      _ctx = ctx;
      if (_olt != null && ctx.olts.any((o) => o.id == _olt!.id)) {
        _olt = ctx.olts.firstWhere((o) => o.id == _olt!.id);
      } else {
        _olt = ctx.olts.isNotEmpty ? ctx.olts.first : null;
      }
      final groups = _buildGroups(_olt);
      _selectedGroupKey = _activeGroup(groups)?.keyId;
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
    final group = _activeGroup(_buildGroups(_olt));
    setState(() => _probing = true);
    try {
      final r = await widget.appState.api.checkUnprovisionedOnt(
        oltId: _olt!.id,
        serialNumber: _serialCtrl.text.trim(),
        primaryId: group?.primarySplitter?.id,
        ponPort: group?.ponPortName,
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

  Future<void> _openFatLocation(FatBox fat) async {
    final updated = await FatLocationSheet.open(
      context,
      appState: widget.appState,
      fat: fat,
      locationService: widget.locationService,
    );
    if (updated != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Locked ${updated.code}: ${updated.coordinatesText}'
            '${updated.gpsAccuracyM != null ? ' (±${updated.gpsAccuracyM!.toStringAsFixed(2)}m)' : ''}',
          ),
          backgroundColor: AppTheme.emerald,
        ),
      );
      await _load(_filterZoneId);
    }
  }

  Future<void> _openMaps(FatBox fat) async {
    final url = fat.googleMapsUrl ??
        (fat.hasCoordinates ? 'https://maps.google.com/?q=${fat.latitude},${fat.longitude}' : null);
    if (url == null) return;
    final uri = Uri.parse(url);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  void _openFatPorts(FatBox fat, _PonPrimaryGroup? group) async {
    final updated = await Navigator.push<bool>(
      context,
      MaterialPageRoute(
        builder: (_) => FatPortsInspectorScreen(
          appState: widget.appState,
          oltName: _olt?.name ?? 'OLT',
          ponOrPrimaryLabel: group?.title,
          primary: group?.primarySplitter,
          fat: fat,
          locationService: widget.locationService,
        ),
      ),
    );
    if (updated == true && mounted) {
      await _load(_filterZoneId);
    }
  }

  @override
  Widget build(BuildContext context) {
    final olts = _ctx?.olts ?? [];
    final groups = _buildGroups(_olt);
    final activeGroup = _activeGroup(groups);
    final rawFats = activeGroup?.fats ?? const <FatBox>[];
    final q = _fatFilterQuery.trim().toLowerCase();
    final visibleFats = q.isEmpty
        ? rawFats
        : rawFats
            .where((f) =>
                f.code.toLowerCase().contains(q) ||
                f.name.toLowerCase().contains(q) ||
                (f.location ?? '').toLowerCase().contains(q))
            .toList();

    final allOltFatsMap = <int, FatBox>{};
    for (final g in groups) {
      for (final f in g.fats) {
        allOltFatsMap[f.id] = f;
      }
    }
    final allOltFats = allOltFatsMap.values.toList();
    final totalDropPorts = allOltFats.fold<int>(0, (acc, f) => acc + f.totalPorts);
    final totalFreePorts = allOltFats.fold<int>(0, (acc, f) => acc + f.freePorts);
    final waitingOnts = _probeResult?.unprovisionedOnOlt.length ??
        (_ctx?.unprovisionedOnus.where((u) => _olt == null || u.oltId == _olt!.id).length ?? 0);
    final oltOnline = _olt?.status?.toLowerCase() == 'online';
    final primaryCount = groups.length;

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
                        selectedZoneId: _filterZoneId,
                        allowAll: true,
                        onChanged: (zid) {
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
                                    _olt != null
                                        ? '${_olt!.vendor} Network OLT • ${olts.length} OLT${olts.length == 1 ? '' : 's'} Assigned'
                                        : 'Network OLT',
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
                              isExpanded: true,
                              decoration: const InputDecoration(
                                labelText: 'OLT Node',
                                prefixIcon: Icon(Icons.router_outlined),
                              ),
                              items: olts.map((o) {
                                final areaTag = (o.district != null && o.district!.isNotEmpty)
                                    ? o.district!
                                    : (o.zoneName ?? '');
                                return DropdownMenuItem(
                                  value: o,
                                  child: Row(
                                    children: [
                                      Expanded(
                                        child: Text(
                                          o.name,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                        ),
                                      ),
                                      if (areaTag.isNotEmpty) ...[
                                        const SizedBox(width: 6),
                                        Text(
                                          areaTag,
                                          style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context)),
                                        ),
                                      ],
                                    ],
                                  ),
                                );
                              }).toList(),
                              onChanged: (o) async {
                                final nextGroups = _buildGroups(o);
                                setState(() {
                                  _olt = o;
                                  _selectedGroupKey = _activeGroup(nextGroups)?.keyId;
                                  _probeResult = null;
                                });
                                if (_olt != null) await _probe(silent: true);
                              },
                            ),
                            if (_olt != null) ...[
                              const SizedBox(height: 12),
                              Row(
                                children: [
                                  _DiagStatPill(label: 'PON / Pri', value: '$primaryCount', color: AppTheme.indigo),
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
                        if (groups.isNotEmpty) ...[
                          SectionEyebrow(
                            title: '1. Select PON / Primary',
                            badge: '${groups.length} PONs',
                            badgeColor: AppTheme.indigo,
                          ),
                          const SizedBox(height: 8),
                          SizedBox(
                            height: 84,
                            child: ListView.separated(
                              scrollDirection: Axis.horizontal,
                              itemCount: groups.length,
                              separatorBuilder: (_, _) => const SizedBox(width: 8),
                              itemBuilder: (context, idx) {
                                final g = groups[idx];
                                final active = activeGroup?.keyId == g.keyId;
                                final gCust = g.connectedCustomersCount;
                                final gTot = g.totalDropPorts;
                                final priCap = g.primarySplitter?.totalPorts;
                                final fatsLabel = priCap != null
                                    ? '${g.fats.length}/$priCap FATs'
                                    : '${g.fats.length} FATs';
                                return InkWell(
                                  borderRadius: BorderRadius.circular(14),
                                  onTap: () {
                                    setState(() => _selectedGroupKey = g.keyId);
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
                                        Row(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            Text(
                                              g.title,
                                              style: TextStyle(
                                                fontWeight: FontWeight.w900,
                                                fontSize: 13,
                                                color: active ? AppTheme.indigo : AppTheme.textOf(context),
                                              ),
                                            ),
                                            if (g.primarySplitter != null && g.primarySplitter!.code != g.title) ...[
                                              const SizedBox(width: 6),
                                              Text(
                                                g.primarySplitter!.code,
                                                style: TextStyle(
                                                  fontFamily: 'monospace',
                                                  fontSize: 11,
                                                  fontWeight: FontWeight.w700,
                                                  color: AppTheme.mutedOf(context),
                                                ),
                                              ),
                                            ],
                                          ],
                                        ),
                                        const SizedBox(height: 3),
                                        Text(
                                          '$fatsLabel • $gCust${gTot > 0 ? '/$gTot' : ''} Customers',
                                          style: TextStyle(
                                            fontSize: 11,
                                            fontWeight: FontWeight.w700,
                                            color: gCust > 0 ? AppTheme.cyan : AppTheme.mutedOf(context),
                                          ),
                                        ),
                                        if (g.ponPortName != null)
                                          Text(
                                            g.ponPortName!,
                                            style: TextStyle(fontFamily: 'monospace', fontSize: 10, color: AppTheme.mutedOf(context)),
                                          ),
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),
                          ),
                          if (activeGroup != null) ...[
                            const SizedBox(height: 10),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                              decoration: BoxDecoration(
                                color: AppTheme.indigo.withValues(alpha: 0.08),
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(color: AppTheme.indigo.withValues(alpha: 0.3)),
                              ),
                              child: Row(
                                children: [
                                  const Icon(Icons.account_tree_rounded, color: AppTheme.indigo, size: 18),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: Text(
                                      '${activeGroup.title}${activeGroup.primarySplitter != null ? ' • ${activeGroup.primarySplitter!.code} (${activeGroup.primarySplitter!.splitRatio})' : ''}'
                                      '${activeGroup.ponPortName != null ? ' • ${activeGroup.ponPortName}' : ''}',
                                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800),
                                    ),
                                  ),
                                  Text(
                                    '${activeGroup.fats.length} FATs • ${activeGroup.connectedCustomersCount} Customers',
                                    style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: AppTheme.cyan),
                                  ),
                                ],
                              ),
                            ),
                          ],
                          const SizedBox(height: 14),
                        ],
                        SectionEyebrow(
                          title: activeGroup != null ? '2. FATs inside ${activeGroup.title}' : '2. Secondary FAT Boxes',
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
                                      ? 'No FAT boxes wired under ${activeGroup?.title ?? 'this PON'} yet.'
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
                              onTap: () => _openFatPorts(fat, activeGroup),
                              borderColor: statusColor.withValues(alpha: 0.35),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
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
                                                  ? '0/${fat.totalPorts} Customers • All Ports Free (${fat.splitRatio})'
                                                  : '${fat.connectedCustomersCount}/${fat.totalPorts} Customers • ${fat.freePorts} Free (${fat.splitRatio})',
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
                                  const SizedBox(height: 8),
                                  Row(
                                    children: [
                                      Expanded(
                                        child: fat.hasCoordinates
                                            ? Row(
                                                children: [
                                                  const Icon(Icons.gps_fixed_rounded, size: 14, color: AppTheme.emerald),
                                                  const SizedBox(width: 5),
                                                  Flexible(
                                                    child: Text(
                                                      '${fat.coordinatesText}'
                                                      '${fat.gpsAccuracyM != null ? ' (±${fat.gpsAccuracyM!.toStringAsFixed(1)}m)' : ''}',
                                                      maxLines: 1,
                                                      overflow: TextOverflow.ellipsis,
                                                      style: const TextStyle(
                                                        fontFamily: 'monospace',
                                                        fontSize: 11,
                                                        fontWeight: FontWeight.w700,
                                                        color: AppTheme.emerald,
                                                      ),
                                                    ),
                                                  ),
                                                ],
                                              )
                                            : Row(
                                                children: [
                                                  Icon(Icons.location_off_outlined, size: 14, color: AppTheme.amber),
                                                  const SizedBox(width: 5),
                                                  Text(
                                                    'No GPS location locked',
                                                    style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context)),
                                                  ),
                                                ],
                                              ),
                                      ),
                                      if (fat.hasCoordinates) ...[
                                        OutlinedButton.icon(
                                          style: OutlinedButton.styleFrom(
                                            minimumSize: const Size(0, 32),
                                            padding: const EdgeInsets.symmetric(horizontal: 9),
                                          ),
                                          onPressed: () => _openMaps(fat),
                                          icon: const Icon(Icons.map_outlined, size: 14),
                                          label: const Text('Map', style: TextStyle(fontSize: 11)),
                                        ),
                                        const SizedBox(width: 6),
                                      ],
                                      OutlinedButton.icon(
                                        style: OutlinedButton.styleFrom(
                                          minimumSize: const Size(0, 32),
                                          padding: const EdgeInsets.symmetric(horizontal: 10),
                                          side: BorderSide(
                                            color: (fat.hasCoordinates ? AppTheme.cyan : AppTheme.emerald).withValues(alpha: 0.55),
                                          ),
                                        ),
                                        onPressed: () => _openFatLocation(fat),
                                        icon: Icon(
                                          fat.hasCoordinates ? Icons.edit_location_alt_outlined : Icons.add_location_alt_rounded,
                                          size: 14,
                                          color: fat.hasCoordinates ? AppTheme.cyan : AppTheme.emerald,
                                        ),
                                        label: Text(
                                          fat.hasCoordinates ? 'Update Location' : 'Add Location',
                                          style: TextStyle(
                                            fontSize: 11,
                                            fontWeight: FontWeight.w700,
                                            color: fat.hasCoordinates ? AppTheme.cyan : AppTheme.emerald,
                                          ),
                                        ),
                                      ),
                                    ],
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
                                  primary: activeGroup?.primarySplitter,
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
  final String? ponOrPrimaryLabel;
  final PrimarySplitter? primary;
  final FatBox fat;
  final PrecisionLocationService? locationService;

  const FatPortsInspectorScreen({
    super.key,
    required this.appState,
    required this.oltName,
    this.ponOrPrimaryLabel,
    this.primary,
    required this.fat,
    this.locationService,
  });

  @override
  State<FatPortsInspectorScreen> createState() => _FatPortsInspectorScreenState();
}

class _FatPortsInspectorScreenState extends State<FatPortsInspectorScreen> {
  late FatBox _fat;
  bool _locationUpdated = false;
  bool _loading = true;
  List<FatSlot> _slots = [];
  String? _error;

  @override
  void initState() {
    super.initState();
    _fat = widget.fat;
    _load();
  }

  Future<void> _updateLocation() async {
    final updated = await FatLocationSheet.open(
      context,
      appState: widget.appState,
      fat: _fat,
      locationService: widget.locationService,
    );
    if (updated != null && mounted) {
      setState(() {
        _fat = updated;
        _locationUpdated = true;
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Locked ${_fat.code}: ${_fat.coordinatesText}'
            '${_fat.gpsAccuracyM != null ? ' (±${_fat.gpsAccuracyM!.toStringAsFixed(2)}m)' : ''}',
          ),
          backgroundColor: AppTheme.emerald,
        ),
      );
    }
  }

  Future<void> _openMaps() async {
    final url = _fat.googleMapsUrl ??
        (_fat.hasCoordinates ? 'https://maps.google.com/?q=${_fat.latitude},${_fat.longitude}' : null);
    if (url == null) return;
    final uri = Uri.parse(url);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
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

  Future<void> _openLinkCustomerDialog(FatSlot slot) async {
    if (slot.onuId == null) return;
    List<CustomerSummary> allSubs = [];
    String query = '';
    try {
      allSubs = await widget.appState.api.customers(zoneId: widget.appState.selectedZoneId);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Failed to load customers: $e'), backgroundColor: AppTheme.crimson),
        );
      }
      return;
    }
    if (!mounted) return;

    final chosen = await showModalBottomSheet<CustomerSummary>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) {
          final q = query.trim().toLowerCase();
          final filtered = q.isEmpty
              ? allSubs
              : allSubs
                  .where((c) =>
                      c.fullName.toLowerCase().contains(q) ||
                      c.phone.toLowerCase().contains(q) ||
                      (c.pppoeUsername ?? '').toLowerCase().contains(q))
                  .toList();
          return DraggableScrollableSheet(
            initialChildSize: 0.72,
            maxChildSize: 0.92,
            minChildSize: 0.45,
            expand: false,
            builder: (ctx, scrollCtrl) => Padding(
              padding: const EdgeInsets.fromLTRB(16, 6, 16, 20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    'Link Customer to ${slot.codeForFat(widget.fat.code)}',
                    style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w900),
                  ),
                  Text(
                    'ONT ${slot.serialNumber ?? '—'} • ${slot.rxPower ?? 'Rx N/A'}',
                    style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(ctx)),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    autofocus: true,
                    decoration: const InputDecoration(
                      hintText: 'Search customer name, phone or PPPoE...',
                      prefixIcon: Icon(Icons.search_rounded),
                    ),
                    onChanged: (v) => setModalState(() => query = v),
                  ),
                  const SizedBox(height: 10),
                  Expanded(
                    child: ListView.builder(
                      controller: scrollCtrl,
                      itemCount: filtered.length,
                      itemBuilder: (ctx, i) {
                        final c = filtered[i];
                        return ListTile(
                          leading: const Icon(Icons.person_outline_rounded, color: AppTheme.cyan),
                          title: Text(c.fullName, style: const TextStyle(fontWeight: FontWeight.w700)),
                          subtitle: Text('${c.phone} • ${c.planName ?? 'No Plan'} • ${c.status}'),
                          onTap: () => Navigator.pop(ctx, c),
                        );
                      },
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );

    if (chosen == null || !mounted) return;
    try {
      await widget.appState.api.linkOnuSubscriber(onuId: slot.onuId!, subscriberId: chosen.id);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Linked ${chosen.fullName} to ${slot.codeForFat(widget.fat.code)}.'),
            backgroundColor: AppTheme.emerald,
          ),
        );
      }
      await _load();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final freeCount = _slots.where((s) => s.state == 'free').length;
    final usedCount = _slots.where((s) => s.state != 'free' && s.state != 'faulty' && s.state != 'reserved').length;

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop && mounted) {
          Navigator.pop(context, _locationUpdated);
        }
      },
      child: Scaffold(
      appBar: AppBar(
        title: Text('FAT ${_fat.code}'),
        actions: [
          IconButton(
            tooltip: _fat.hasCoordinates ? 'Update FAT GPS Location' : 'Add FAT GPS Location',
            onPressed: _updateLocation,
            icon: Icon(
              _fat.hasCoordinates ? Icons.edit_location_alt_outlined : Icons.add_location_alt_rounded,
              color: _fat.hasCoordinates ? AppTheme.cyan : AppTheme.emerald,
            ),
          ),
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
                              widget.oltName +
                                  (widget.primary != null
                                      ? ' • ${widget.primary!.code}'
                                      : (widget.ponOrPrimaryLabel != null ? ' • ${widget.ponOrPrimaryLabel}' : '')) +
                                  (_fat.ponPort != null ? ' • ${_fat.ponPort}' : ''),
                              style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: AppTheme.mutedOf(context)),
                            ),
                            const SizedBox(height: 6),
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    'FAT ${_fat.code} (${_fat.splitRatio})',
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
                                    usedCount == 0
                                        ? '0 Customers • ALL $freeCount FREE'
                                        : '$usedCount Customers • $freeCount FREE',
                                    style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w800,
                                      color: usedCount == 0 ? AppTheme.emerald : AppTheme.cyan,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            if ((_fat.location ?? '').isNotEmpty) ...[
                              const SizedBox(height: 4),
                              Text(
                                _fat.location!,
                                style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                              ),
                            ],
                            const SizedBox(height: 10),
                            Row(
                              children: [
                                Expanded(
                                  child: _fat.hasCoordinates
                                      ? Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                                          decoration: BoxDecoration(
                                            color: AppTheme.emerald.withValues(alpha: 0.12),
                                            borderRadius: BorderRadius.circular(10),
                                            border: Border.all(color: AppTheme.emerald.withValues(alpha: 0.35)),
                                          ),
                                          child: Row(
                                            children: [
                                              const Icon(Icons.gps_fixed_rounded, size: 15, color: AppTheme.emerald),
                                              const SizedBox(width: 6),
                                              Expanded(
                                                child: Text(
                                                  '${_fat.coordinatesText}'
                                                  '${_fat.gpsAccuracyM != null ? ' (±${_fat.gpsAccuracyM!.toStringAsFixed(1)}m)' : ''}',
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: const TextStyle(
                                                    fontFamily: 'monospace',
                                                    fontSize: 11.5,
                                                    fontWeight: FontWeight.w800,
                                                    color: AppTheme.emerald,
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                        )
                                      : Text(
                                          'Add high-precision GPS coordinates (< 2m) to trace this FAT.',
                                          style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                                        ),
                                ),
                                const SizedBox(width: 8),
                                if (_fat.hasCoordinates) ...[
                                  OutlinedButton.icon(
                                    style: OutlinedButton.styleFrom(
                                      minimumSize: const Size(0, 36),
                                      padding: const EdgeInsets.symmetric(horizontal: 10),
                                    ),
                                    onPressed: _openMaps,
                                    icon: const Icon(Icons.map_rounded, size: 15),
                                    label: const Text('Maps', style: TextStyle(fontSize: 11.5)),
                                  ),
                                  const SizedBox(width: 6),
                                ],
                                ElevatedButton.icon(
                                  style: ElevatedButton.styleFrom(
                                    minimumSize: const Size(0, 36),
                                    padding: const EdgeInsets.symmetric(horizontal: 12),
                                  ),
                                  onPressed: _updateLocation,
                                  icon: Icon(
                                    _fat.hasCoordinates ? Icons.edit_location_alt_outlined : Icons.add_location_alt_rounded,
                                    size: 16,
                                  ),
                                  label: Text(
                                    _fat.hasCoordinates ? 'Update Location' : 'Add Location',
                                    style: const TextStyle(fontSize: 12),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 14),
                      FatPortGrid(
                        fat: _fat,
                        slots: _slots,
                        loading: _loading,
                        selectionMode: false,
                        rowLayout: true,
                        onOpenCustomer: (slot) => CustomerDetailSheet.open(
                          context,
                          appState: widget.appState,
                          subscriberId: slot.subscriberId,
                          initialName: slot.subscriberName,
                          initialPhone: slot.subscriberPhone,
                        ),
                        onLinkCustomer: _openLinkCustomerDialog,
                      ),
                    ],
                  ),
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
