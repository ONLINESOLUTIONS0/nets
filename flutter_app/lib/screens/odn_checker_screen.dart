import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
import '../widgets/fat_port_grid.dart';
import '../widgets/ont_probe_card.dart';
import '../widgets/qr_scanner_sheet.dart';
import '../widgets/zone_selector_bar.dart';

class OdnCheckerScreen extends StatefulWidget {
  final AppState appState;

  const OdnCheckerScreen({super.key, required this.appState});

  @override
  State<OdnCheckerScreen> createState() => _OdnCheckerScreenState();
}

class _OdnCheckerScreenState extends State<OdnCheckerScreen> {
  bool _loading = true;
  bool _loadingSlots = false;
  bool _probing = false;
  InstallContext? _ctx;
  OltNode? _olt;
  PrimarySplitter? _primary;
  FatBox? _fat;
  List<FatSlot> _slots = [];
  int? _selectedPort;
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
      _fat = _primary != null && _primary!.fats.isNotEmpty
          ? _primary!.fats.first
          : (_olt != null && _olt!.orphanFats.isNotEmpty ? _olt!.orphanFats.first : null);
      _slots = [];
      _probeResult = null;
      setState(() {});
      if (_fat != null) await _loadPorts(_fat!);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _loadPorts(FatBox fat) async {
    setState(() => _loadingSlots = true);
    try {
      final list = await widget.appState.api.fatPorts(fat.id);
      if (mounted) setState(() => _slots = list);
    } catch (_) {} finally {
      if (mounted) setState(() => _loadingSlots = false);
    }
  }

  Future<void> _probe() async {
    if (_olt == null) return;
    setState(() => _probing = true);
    try {
      final r = await widget.appState.api.checkUnprovisionedOnt(
        oltId: _olt!.id,
        serialNumber: _serialCtrl.text.trim(),
        odbId: _fat?.id,
      );
      if (mounted) setState(() => _probeResult = r);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson));
      }
    } finally {
      if (mounted) setState(() => _probing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final olts = _ctx?.olts ?? [];
    final primaries = _olt?.primaries ?? [];
    final fats = _primary != null ? _primary!.fats : (_olt?.orphanFats ?? []);

    return Scaffold(
      appBar: AppBar(title: const Text('OLT, FAT & Unprovisioned ONT Checker')),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)))
              : ListView(
                  padding: const EdgeInsets.all(16),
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
                    const SizedBox(height: 14),
                    DropdownButtonFormField<OltNode>(
                      initialValue: _olt,
                      decoration: const InputDecoration(labelText: 'Area OLT'),
                      items: olts.map((o) => DropdownMenuItem(value: o, child: Text('${o.name} (${o.ipAddress})'))).toList(),
                      onChanged: (o) {
                        setState(() {
                          _olt = o;
                          _primary = o != null && o.primaries.isNotEmpty ? o.primaries.first : null;
                          _fat = _primary != null && _primary!.fats.isNotEmpty
                              ? _primary!.fats.first
                              : (o != null && o.orphanFats.isNotEmpty ? o.orphanFats.first : null);
                          _probeResult = null;
                        });
                        if (_fat != null) _loadPorts(_fat!);
                      },
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _serialCtrl,
                            textCapitalization: TextCapitalization.characters,
                            decoration: const InputDecoration(
                              labelText: 'ONT Serial to Verify on OLT',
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
                        ElevatedButton(onPressed: _probing ? null : _probe, child: const Text('Probe')),
                      ],
                    ),
                    const SizedBox(height: 12),
                    if (_olt != null)
                      OntProbeCard(
                        olt: _olt!,
                        result: _probeResult,
                        loading: _probing,
                        onRefreshProbe: _probe,
                        onPickUnprovisioned: (u) {
                          setState(() => _serialCtrl.text = u.serialNumber);
                          _probe();
                        },
                      ),
                    const SizedBox(height: 14),
                    if (primaries.isNotEmpty)
                      DropdownButtonFormField<PrimarySplitter>(
                        initialValue: _primary,
                        decoration: const InputDecoration(labelText: 'Primary Splitter'),
                        items: primaries.map((p) => DropdownMenuItem(value: p, child: Text('${p.code} (${p.ponPort ?? ''})'))).toList(),
                        onChanged: (p) {
                          setState(() {
                            _primary = p;
                            _fat = p != null && p.fats.isNotEmpty ? p.fats.first : null;
                          });
                          if (_fat != null) _loadPorts(_fat!);
                        },
                      ),
                    if (fats.isNotEmpty) ...[
                      const SizedBox(height: 12),
                      DropdownButtonFormField<FatBox>(
                        initialValue: fats.any((f) => f.id == _fat?.id) ? _fat : null,
                        decoration: const InputDecoration(labelText: 'FAT Splitter'),
                        items: fats.map((f) => DropdownMenuItem(value: f, child: Text('${f.code} (${f.freePorts}/${f.totalPorts} free)'))).toList(),
                        onChanged: (f) {
                          setState(() => _fat = f);
                          if (f != null) _loadPorts(f);
                        },
                      ),
                    ],
                    if (_fat != null) ...[
                      const SizedBox(height: 12),
                      FatPortGrid(
                        fat: _fat!,
                        slots: _slots,
                        selectedPort: _selectedPort,
                        loading: _loadingSlots,
                        onSelectPort: (p) => setState(() => _selectedPort = p),
                      ),
                    ],
                  ],
                ),
    );
  }
}
