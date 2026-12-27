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
      final fats = _fatsFor(_olt, _primary);
      _fat = fats.isNotEmpty ? fats.first : null;
      _slots = [];
      _probeResult = null;
      setState(() {});
      if (_fat != null) await _loadPorts(_fat!);
      if (_olt != null) await _probe(silent: true);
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

  Future<void> _probe({bool silent = false}) async {
    if (_olt == null) return;
    setState(() => _probing = true);
    try {
      final r = await widget.appState.api.checkUnprovisionedOnt(
        oltId: _olt!.id,
        serialNumber: _serialCtrl.text.trim(),
        primaryId: _primary?.id,
        odbId: _fat?.id,
        ponPort: _primary?.ponPort ?? _fat?.ponPort,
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

  @override
  Widget build(BuildContext context) {
    final olts = _ctx?.olts ?? [];
    final primaries = _olt?.primaries ?? [];
    final fats = _fatsFor(_olt, _primary);

    return Scaffold(
      appBar: AppBar(title: const Text('OLT, Primary & FAT Checker')),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)))
              : ListView(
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
                    const SizedBox(height: 14),
                    TactileCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const SectionEyebrow(title: '1. Select OLT -> Primary -> FAT'),
                          const SizedBox(height: 12),
                          DropdownButtonFormField<OltNode>(
                            initialValue: _olt,
                            decoration: const InputDecoration(labelText: 'Area OLT'),
                            items: olts.map((o) => DropdownMenuItem(value: o, child: Text(o.name))).toList(),
                            onChanged: (o) async {
                              final p = o != null && o.primaries.isNotEmpty ? o.primaries.first : null;
                              final nextFats = _fatsFor(o, p);
                              setState(() {
                                _olt = o;
                                _primary = p;
                                _fat = nextFats.isNotEmpty ? nextFats.first : null;
                                _slots = [];
                                _probeResult = null;
                              });
                              if (_fat != null) await _loadPorts(_fat!);
                              if (_olt != null) await _probe(silent: true);
                            },
                          ),
                          if (primaries.isNotEmpty) ...[
                            const SizedBox(height: 12),
                            DropdownButtonFormField<PrimarySplitter>(
                              initialValue: primaries.any((p) => p.id == _primary?.id) ? _primary : null,
                              decoration: const InputDecoration(labelText: 'Primary Splitter (1:N)'),
                              items: primaries
                                  .map((p) => DropdownMenuItem(value: p, child: Text('${p.code} (${p.ponPort ?? 'PON'})')))
                                  .toList(),
                              onChanged: (p) async {
                                final nextFats = _fatsFor(_olt, p);
                                setState(() {
                                  _primary = p;
                                  _fat = nextFats.isNotEmpty ? nextFats.first : null;
                                  _slots = [];
                                  _probeResult = null;
                                });
                                if (_fat != null) await _loadPorts(_fat!);
                                if (_olt != null) await _probe(silent: true);
                              },
                            ),
                          ],
                          const SizedBox(height: 12),
                          if (fats.isNotEmpty) ...[
                            SizedBox(
                              height: 62,
                              child: ListView.separated(
                                scrollDirection: Axis.horizontal,
                                itemCount: fats.length,
                                separatorBuilder: (_, _) => const SizedBox(width: 8),
                                itemBuilder: (context, idx) {
                                  final fat = fats[idx];
                                  final selected = _fat?.id == fat.id;
                                  return InkWell(
                                    borderRadius: BorderRadius.circular(14),
                                    onTap: () {
                                      setState(() => _fat = fat);
                                      _loadPorts(fat);
                                    },
                                    child: AnimatedContainer(
                                      duration: const Duration(milliseconds: 160),
                                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                                      decoration: BoxDecoration(
                                        color: selected ? AppTheme.cyan.withValues(alpha: 0.16) : AppTheme.surfaceOf(context),
                                        borderRadius: BorderRadius.circular(14),
                                        border: Border.all(
                                          color: selected ? AppTheme.cyan : AppTheme.borderOf(context),
                                          width: selected ? 1.7 : 1,
                                        ),
                                      ),
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        mainAxisAlignment: MainAxisAlignment.center,
                                        children: [
                                          Text(
                                            fat.code,
                                            style: TextStyle(
                                              fontWeight: FontWeight.w800,
                                              fontSize: 13,
                                              color: selected ? AppTheme.cyan : AppTheme.textOf(context),
                                            ),
                                          ),
                                          Text(
                                            '${fat.freePorts}/${fat.totalPorts} free • ${fat.splitRatio}',
                                            style: TextStyle(fontSize: 10.5, color: AppTheme.mutedOf(context)),
                                          ),
                                        ],
                                      ),
                                    ),
                                  );
                                },
                              ),
                            ),
                            const SizedBox(height: 12),
                            DropdownButtonFormField<FatBox>(
                              initialValue: fats.any((f) => f.id == _fat?.id) ? _fat : null,
                              decoration: const InputDecoration(labelText: 'FAT Splitter'),
                              items: fats
                                  .map((f) => DropdownMenuItem(value: f, child: Text('${f.code} (${f.freePorts}/${f.totalPorts} free)')))
                                  .toList(),
                              onChanged: (f) {
                                setState(() => _fat = f);
                                if (f != null) _loadPorts(f);
                              },
                            ),
                          ] else
                            const Text(
                              'No FAT boxes under this Primary splitter.',
                              style: TextStyle(color: AppTheme.amber, fontSize: 12.5, fontWeight: FontWeight.w600),
                            ),
                        ],
                      ),
                    ),
                    if (_fat != null) ...[
                      const SizedBox(height: 14),
                      FatPortGrid(
                        fat: _fat!,
                        slots: _slots,
                        selectedPort: _selectedPort,
                        loading: _loadingSlots,
                        onSelectPort: (p) => setState(() => _selectedPort = p),
                        onOpenCustomer: (slot) => CustomerDetailSheet.open(
                          context,
                          appState: widget.appState,
                          subscriberId: slot.subscriberId,
                          initialName: slot.subscriberName,
                          initialPhone: slot.subscriberPhone,
                        ),
                      ),
                    ],
                    const SizedBox(height: 14),
                    TactileCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const SectionEyebrow(title: '2. Primary-PON Unprovisioned ONTs'),
                          const SizedBox(height: 10),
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
                              ElevatedButton(onPressed: _probing ? null : () => _probe(), child: const Text('Probe')),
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
                              onRefreshProbe: () => _probe(),
                              onPickUnprovisioned: (u) {
                                setState(() => _serialCtrl.text = u.serialNumber);
                                _probe();
                              },
                            ),
                        ],
                      ),
                    ),
                  ],
                ),
    );
  }
}
