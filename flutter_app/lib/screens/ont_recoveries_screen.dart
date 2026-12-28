import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
import '../widgets/native_ui.dart';
import '../widgets/zone_selector_bar.dart';
import 'customers_screen.dart';

class OntRecoveriesScreen extends StatefulWidget {
  final AppState appState;
  final String initialStatus;

  const OntRecoveriesScreen({
    super.key,
    required this.appState,
    this.initialStatus = 'all',
  });

  @override
  State<OntRecoveriesScreen> createState() => _OntRecoveriesScreenState();
}

class _OntRecoveriesScreenState extends State<OntRecoveriesScreen> {
  bool _loading = true;
  late String _statusFilter;
  String _search = '';
  Map<String, int> _counts = const {};
  List<OntRecoveryItem> _recoveries = const [];
  String? _error;

  @override
  void initState() {
    super.initState();
    _statusFilter = widget.initialStatus;
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await widget.appState.api.recoveries(
        zoneId: widget.appState.selectedZoneId,
        status: _statusFilter,
        q: _search,
      );
      if (!mounted) return;
      setState(() {
        _counts = Map<String, int>.from(res['counts'] as Map? ?? {});
        _recoveries = List<OntRecoveryItem>.from(res['recoveries'] as List? ?? const []);
      });
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _callCustomer(String phone) async {
    final uri = Uri(scheme: 'tel', path: phone.trim());
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri);
    }
  }

  Future<void> _markInProgress(OntRecoveryItem item) async {
    try {
      await widget.appState.api.updateRecoveryStatus(
        recoveryId: item.id,
        status: 'In Progress',
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Recovery #${item.id} (${item.customerName}) marked In Progress'),
          backgroundColor: AppTheme.cyan,
        ),
      );
      await _load();
      widget.appState.refreshHome();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
        );
      }
    }
  }

  Future<void> _openCompleteSheet(OntRecoveryItem item) async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => _CompleteRecoverySheet(
        appState: widget.appState,
        item: item,
        onCompleted: () {
          _load();
          widget.appState.refreshHome();
        },
      ),
    );
  }

  Color _accentFor(OntRecoveryItem r) {
    if (r.isRecovered) return AppTheme.emerald;
    if (r.isInProgress) return AppTheme.cyan;
    return AppTheme.amber;
  }

  @override
  Widget build(BuildContext context) {
    final pending = _counts['pending'] ?? 0;
    final inProgress = _counts['in_progress'] ?? 0;
    final recovered = _counts['recovered'] ?? 0;
    final total = pending + inProgress + recovered;

    return Scaffold(
      appBar: AppBar(
        title: const Text('ONT & Hardware Recovery'),
        actions: [
          IconButton(
            tooltip: 'Refresh recoveries',
            icon: const Icon(Icons.refresh_rounded),
            onPressed: _load,
          ),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 8),
            child: ZoneSelectorBar(
              zones: widget.appState.availableZones,
              selectedZoneId: widget.appState.selectedZoneId,
              onChanged: (zid) async {
                await widget.appState.selectZone(zid);
                await _load();
              },
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: TextField(
              decoration: const InputDecoration(
                hintText: 'Search customer, phone, ONT serial, FAT, PON...',
                prefixIcon: Icon(Icons.search_rounded),
              ),
              onChanged: (v) {
                _search = v;
                _load();
              },
            ),
          ),
          const SizedBox(height: 10),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: [
                _FilterChip(
                  label: 'All ($total)',
                  selected: _statusFilter == 'all',
                  color: AppTheme.indigo,
                  onTap: () {
                    setState(() => _statusFilter = 'all');
                    _load();
                  },
                ),
                _FilterChip(
                  label: 'Pending ($pending)',
                  selected: _statusFilter == 'Pending',
                  color: AppTheme.amber,
                  onTap: () {
                    setState(() => _statusFilter = 'Pending');
                    _load();
                  },
                ),
                _FilterChip(
                  label: 'In Progress ($inProgress)',
                  selected: _statusFilter == 'In Progress',
                  color: AppTheme.cyan,
                  onTap: () {
                    setState(() => _statusFilter = 'In Progress');
                    _load();
                  },
                ),
                _FilterChip(
                  label: 'Recovered ($recovered)',
                  selected: _statusFilter == 'Recovered',
                  color: AppTheme.emerald,
                  onTap: () {
                    setState(() => _statusFilter = 'Recovered');
                    _load();
                  },
                ),
              ],
            ),
          ),
          const SizedBox(height: 8),
          Expanded(
            child: RefreshIndicator(
              onRefresh: _load,
              child: _loading
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                      ? ListView(
                          padding: const EdgeInsets.all(24),
                          children: [
                            TactileCard(
                              borderColor: AppTheme.crimson.withValues(alpha: 0.45),
                              child: Column(
                                children: [
                                  const Icon(Icons.error_outline_rounded, color: AppTheme.crimson, size: 34),
                                  const SizedBox(height: 8),
                                  Text(_error!, textAlign: TextAlign.center),
                                  const SizedBox(height: 10),
                                  ElevatedButton(onPressed: _load, child: const Text('Retry')),
                                ],
                              ),
                            ),
                          ],
                        )
                      : _recoveries.isEmpty
                          ? ListView(
                              padding: const EdgeInsets.all(24),
                              children: [
                                TactileCard(
                                  borderColor: AppTheme.emerald.withValues(alpha: 0.4),
                                  child: Column(
                                    children: [
                                      const Icon(Icons.inventory_2_outlined, color: AppTheme.emerald, size: 42),
                                      const SizedBox(height: 10),
                                      const Text(
                                        'No ONT Recovery Requests',
                                        style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        'Admin-dispatched hardware recovery pickups (ONT, Adapter, Patch Cord, Router) will appear here.',
                                        textAlign: TextAlign.center,
                                        style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            )
                          : ListView.builder(
                              padding: const EdgeInsets.fromLTRB(16, 4, 16, 28),
                              itemCount: _recoveries.length,
                              itemBuilder: (context, idx) {
                                final r = _recoveries[idx];
                                final accent = _accentFor(r);
                                return TactileCard(
                                  margin: const EdgeInsets.only(bottom: 10),
                                  padding: const EdgeInsets.all(14),
                                  borderColor: accent.withValues(alpha: 0.45),
                                  onTap: r.subscriberId != null
                                      ? () => CustomerDetailSheet.open(
                                            context,
                                            appState: widget.appState,
                                            subscriberId: r.subscriberId!,
                                            initialName: r.customerName,
                                            initialPhone: r.customerPhone,
                                          )
                                      : null,
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        children: [
                                          Container(
                                            padding: const EdgeInsets.all(9),
                                            decoration: BoxDecoration(
                                              color: accent.withValues(alpha: 0.14),
                                              borderRadius: BorderRadius.circular(11),
                                            ),
                                            child: Icon(
                                              r.isRecovered
                                                  ? Icons.inventory_rounded
                                                  : Icons.assignment_return_rounded,
                                              color: accent,
                                              size: 19,
                                            ),
                                          ),
                                          const SizedBox(width: 10),
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                Text(
                                                  r.customerName,
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                                                ),
                                                const SizedBox(height: 2),
                                                Text(
                                                  '${r.oltName ?? 'Network'} • ${r.ponPort ?? 'FTTH'} • FAT ${r.fatDisplay}',
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                                                ),
                                              ],
                                            ),
                                          ),
                                          const SizedBox(width: 8),
                                          StatusPill(label: r.status, color: accent),
                                        ],
                                      ),
                                      if (r.customerAddress != null && r.customerAddress!.isNotEmpty) ...[
                                        const SizedBox(height: 8),
                                        Text(
                                          r.customerAddress!,
                                          style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                                        ),
                                      ],
                                      const SizedBox(height: 10),
                                      Wrap(
                                        spacing: 6,
                                        runSpacing: 6,
                                        children: [
                                          ...r.requestedItems.map((itemLabel) => StatusPill(
                                                label: itemLabel,
                                                color: accent,
                                                icon: Icons.check_box_outlined,
                                              )),
                                          if (r.ontSerial != null && r.ontSerial!.isNotEmpty)
                                            StatusPill(
                                              label: 'SN: ${r.ontSerial}',
                                              color: AppTheme.indigo,
                                              icon: Icons.router_rounded,
                                            ),
                                          if (r.ontModel != null && r.ontModel!.isNotEmpty)
                                            StatusPill(
                                              label: r.ontModel!,
                                              color: AppTheme.mutedOf(context),
                                            ),
                                        ],
                                      ),
                                      if ((r.reason != null && r.reason!.isNotEmpty) ||
                                          (r.notes != null && r.notes!.isNotEmpty)) ...[
                                        const SizedBox(height: 8),
                                        Container(
                                          width: double.infinity,
                                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                                          decoration: BoxDecoration(
                                            color: accent.withValues(alpha: 0.08),
                                            borderRadius: BorderRadius.circular(10),
                                            border: Border.all(color: accent.withValues(alpha: 0.2)),
                                          ),
                                          child: Text(
                                            [
                                              if (r.reason != null && r.reason!.isNotEmpty) r.reason!,
                                              if (r.notes != null && r.notes!.isNotEmpty) r.notes!,
                                            ].join(' — '),
                                            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
                                          ),
                                        ),
                                      ],
                                      if (r.completionNotes != null && r.completionNotes!.isNotEmpty) ...[
                                        const SizedBox(height: 6),
                                        Text(
                                          'Collected Note: ${r.completionNotes}',
                                          style: const TextStyle(
                                            fontSize: 11.5,
                                            color: AppTheme.emerald,
                                            fontWeight: FontWeight.w700,
                                          ),
                                        ),
                                      ],
                                      const SizedBox(height: 10),
                                      Wrap(
                                        spacing: 8,
                                        runSpacing: 8,
                                        children: [
                                          if (r.customerPhone != null && r.customerPhone!.isNotEmpty)
                                            OutlinedButton.icon(
                                              style: OutlinedButton.styleFrom(
                                                minimumSize: const Size(0, 38),
                                                padding: const EdgeInsets.symmetric(horizontal: 12),
                                              ),
                                              onPressed: () => _callCustomer(r.customerPhone!),
                                              icon: const Icon(Icons.call_rounded, size: 15),
                                              label: const Text('Call', style: TextStyle(fontSize: 12)),
                                            ),
                                          if (r.isPending)
                                            OutlinedButton.icon(
                                              style: OutlinedButton.styleFrom(
                                                minimumSize: const Size(0, 38),
                                                padding: const EdgeInsets.symmetric(horizontal: 12),
                                              ),
                                              onPressed: () => _markInProgress(r),
                                              icon: const Icon(Icons.directions_run_rounded, size: 15),
                                              label: const Text('Start Pickup', style: TextStyle(fontSize: 12)),
                                            ),
                                          if (!r.isRecovered)
                                            ElevatedButton.icon(
                                              style: ElevatedButton.styleFrom(
                                                backgroundColor: AppTheme.emerald,
                                                minimumSize: const Size(0, 38),
                                                padding: const EdgeInsets.symmetric(horizontal: 14),
                                              ),
                                              onPressed: () => _openCompleteSheet(r),
                                              icon: const Icon(Icons.check_circle_outline_rounded, size: 16),
                                              label: const Text('Mark Recovered', style: TextStyle(fontSize: 12)),
                                            ),
                                        ],
                                      ),
                                    ],
                                  ),
                                );
                              },
                            ),
            ),
          ),
        ],
      ),
    );
  }
}

class _CompleteRecoverySheet extends StatefulWidget {
  final AppState appState;
  final OntRecoveryItem item;
  final VoidCallback onCompleted;

  const _CompleteRecoverySheet({
    required this.appState,
    required this.item,
    required this.onCompleted,
  });

  @override
  State<_CompleteRecoverySheet> createState() => _CompleteRecoverySheetState();
}

class _CompleteRecoverySheetState extends State<_CompleteRecoverySheet> {
  late bool _ont;
  late bool _adapter;
  late bool _patchCord;
  late bool _router;
  final _notesCtrl = TextEditingController();
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _ont = widget.item.recoverOnt;
    _adapter = widget.item.recoverAdapter;
    _patchCord = widget.item.recoverPatchCord;
    _router = widget.item.recoverRouter;
  }

  @override
  void dispose() {
    _notesCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    setState(() => _saving = true);
    try {
      await widget.appState.api.updateRecoveryStatus(
        recoveryId: widget.item.id,
        status: 'Recovered',
        collectedOnt: _ont,
        collectedAdapter: _adapter,
        collectedPatchCord: _patchCord,
        collectedRouter: _router,
        completionNotes: _notesCtrl.text.trim(),
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Recovery #${widget.item.id} completed and logged.'),
          backgroundColor: AppTheme.emerald,
        ),
      );
      Navigator.pop(context);
      widget.onCompleted();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
        );
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final r = widget.item;
    return Padding(
      padding: EdgeInsets.only(
        left: 20,
        right: 20,
        top: 12,
        bottom: MediaQuery.of(context).viewInsets.bottom + 24,
      ),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              'Confirm Recovered Hardware • #${r.id}',
              style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 4),
            Text(
              '${r.customerName} • ONT ${r.ontSerial ?? '-'} • FAT ${r.fatDisplay}',
              style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
            ),
            const Divider(height: 20),
            CheckboxListTile(
              contentPadding: EdgeInsets.zero,
              value: _ont,
              onChanged: (v) => setState(() => _ont = v ?? false),
              title: const Text('ONT / ONU Unit'),
              subtitle: Text(r.ontSerial != null ? 'Serial: ${r.ontSerial}' : 'Primary customer ONT'),
            ),
            CheckboxListTile(
              contentPadding: EdgeInsets.zero,
              value: _adapter,
              onChanged: (v) => setState(() => _adapter = v ?? false),
              title: const Text('Power Adapter (12V DC)'),
            ),
            CheckboxListTile(
              contentPadding: EdgeInsets.zero,
              value: _patchCord,
              onChanged: (v) => setState(() => _patchCord = v ?? false),
              title: const Text('Patch Cord / Drop Cable'),
            ),
            CheckboxListTile(
              contentPadding: EdgeInsets.zero,
              value: _router,
              onChanged: (v) => setState(() => _router = v ?? false),
              title: const Text('Wi-Fi Router / CPE'),
            ),
            if (r.otherAccessories != null && r.otherAccessories!.isNotEmpty)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: Text(
                  'Additional Requested: ${r.otherAccessories}',
                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: AppTheme.cyan),
                ),
              ),
            TextField(
              controller: _notesCtrl,
              maxLines: 2,
              decoration: const InputDecoration(
                labelText: 'Collection Notes (serial condition, missing adapter, etc.)',
              ),
            ),
            const SizedBox(height: 16),
            ElevatedButton.icon(
              style: ElevatedButton.styleFrom(backgroundColor: AppTheme.emerald),
              onPressed: _saving ? null : _submit,
              icon: const Icon(Icons.inventory_rounded),
              label: Text(_saving ? 'Saving...' : 'Confirm Hardware Recovered'),
            ),
          ],
        ),
      ),
    );
  }
}

class _FilterChip extends StatelessWidget {
  final String label;
  final bool selected;
  final Color color;
  final VoidCallback onTap;

  const _FilterChip({
    required this.label,
    required this.selected,
    required this.color,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: ChoiceChip(
        label: Text(label, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
        selected: selected,
        selectedColor: color.withValues(alpha: 0.22),
        onSelected: (_) => onTap(),
      ),
    );
  }
}
