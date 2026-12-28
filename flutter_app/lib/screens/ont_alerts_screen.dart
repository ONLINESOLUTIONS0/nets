import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
import '../widgets/native_ui.dart';
import '../widgets/zone_selector_bar.dart';
import 'customers_screen.dart';
import 'odn_checker_screen.dart';

class OntAlertsScreen extends StatefulWidget {
  final AppState appState;
  final String initialType;

  const OntAlertsScreen({
    super.key,
    required this.appState,
    this.initialType = 'all',
  });

  @override
  State<OntAlertsScreen> createState() => _OntAlertsScreenState();
}

class _OntAlertsScreenState extends State<OntAlertsScreen> {
  bool _loading = true;
  late String _typeFilter;
  String _search = '';
  Map<String, int> _counts = const {};
  List<OntAlertItem> _alerts = const [];
  String? _error;

  @override
  void initState() {
    super.initState();
    _typeFilter = widget.initialType;
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await widget.appState.api.alerts(
        zoneId: widget.appState.selectedZoneId,
        type: _typeFilter,
        minLoss: 27.0,
        q: _search,
      );
      if (!mounted) return;
      setState(() {
        _counts = Map<String, int>.from(res['counts'] as Map? ?? {});
        _alerts = List<OntAlertItem>.from(res['alerts'] as List? ?? const []);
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

  Color _accentFor(OntAlertItem a) {
    if (a.isCritical || a.isDown) return AppTheme.crimson;
    return AppTheme.amber;
  }

  String _badgeFor(OntAlertItem a) {
    if (a.isFatDown || a.isPonOutage) {
      return a.statusLabel.isNotEmpty ? a.statusLabel : (a.isFatDown ? 'FAT DOWN' : 'PON LOS');
    }
    if (a.isDown) return a.statusLabel.isNotEmpty ? a.statusLabel : 'DOWN / LOS';
    if (a.isCriticalPower) return 'LOW RX <= -27 dBm';
    return 'HIGH LOSS >27 dBm';
  }

  @override
  Widget build(BuildContext context) {
    final total = _counts['total'] ?? _alerts.length;
    final highPowerCount = _counts['high_power'] ?? 0;
    final losDownCount = _counts['los_down'] ?? 0;
    final fatDownCount = _counts['fat_down'] ?? 0;

    return Scaffold(
      appBar: AppBar(
        title: const Text('ONT Power & LOS Alerts'),
        actions: [
          IconButton(
            tooltip: 'Refresh alerts',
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
                hintText: 'Search customer, PON, OLT, FAT port, ONT serial...',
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
                _AlertFilterChip(
                  label: 'All Alerts ($total)',
                  selected: _typeFilter == 'all',
                  color: AppTheme.cyan,
                  onTap: () {
                    setState(() => _typeFilter = 'all');
                    _load();
                  },
                ),
                _AlertFilterChip(
                  label: 'FAT Down ($fatDownCount)',
                  selected: _typeFilter == 'fat_down',
                  color: AppTheme.crimson,
                  onTap: () {
                    setState(() => _typeFilter = 'fat_down');
                    _load();
                  },
                ),
                _AlertFilterChip(
                  label: 'Power <= -27 dBm ($highPowerCount)',
                  selected: _typeFilter == 'high_power',
                  color: AppTheme.amber,
                  onTap: () {
                    setState(() => _typeFilter = 'high_power');
                    _load();
                  },
                ),
                _AlertFilterChip(
                  label: 'Down / LOS ($losDownCount)',
                  selected: _typeFilter == 'los_down',
                  color: AppTheme.crimson,
                  onTap: () {
                    setState(() => _typeFilter = 'los_down');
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
                      : _alerts.isEmpty
                          ? ListView(
                              padding: const EdgeInsets.all(24),
                              children: [
                                TactileCard(
                                  borderColor: AppTheme.emerald.withValues(alpha: 0.4),
                                  child: Column(
                                    children: [
                                      const Icon(Icons.verified_rounded, color: AppTheme.emerald, size: 42),
                                      const SizedBox(height: 10),
                                      const Text(
                                        'All Assigned ONTs Healthy',
                                        style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        'No ONT on your assigned OLTs has optical power <= -27 dBm, Red LOS alarm, or multi-customer FAT Down right now.',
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
                              itemCount: _alerts.length,
                              itemBuilder: (context, idx) {
                                final a = _alerts[idx];
                                final accent = _accentFor(a);
                                final badge = _badgeFor(a);
                                final rxStr = a.rxDbm != null
                                    ? '${a.rxDbm!.toStringAsFixed(2)} dBm'
                                    : (a.rxPower ?? 'N/A');

                                return TactileCard(
                                  margin: const EdgeInsets.only(bottom: 10),
                                  padding: const EdgeInsets.all(14),
                                  borderColor: accent.withValues(alpha: 0.45),
                                  onTap: (a.isFatDown || a.isPonOutage)
                                      ? () => Navigator.push(
                                            context,
                                            MaterialPageRoute(builder: (_) => OdnCheckerScreen(appState: widget.appState)),
                                          )
                                      : (a.subscriberId != null
                                          ? () => CustomerDetailSheet.open(
                                                context,
                                                appState: widget.appState,
                                                subscriberId: a.subscriberId!,
                                                initialName: a.customerName,
                                                initialPhone: a.customerPhone,
                                              )
                                          : null),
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
                                              a.isFatDown
                                                  ? Icons.hub_rounded
                                                  : (a.isPonOutage
                                                      ? Icons.cable_rounded
                                                      : (a.isDown ? Icons.link_off_rounded : Icons.signal_cellular_alt_rounded)),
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
                                                  a.customerName,
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                                                ),
                                                const SizedBox(height: 2),
                                                Text(
                                                  '${a.oltName} • ${a.ponLabel}',
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                                                ),
                                              ],
                                            ),
                                          ),
                                          const SizedBox(width: 8),
                                          StatusPill(label: badge, color: accent),
                                        ],
                                      ),
                                      const SizedBox(height: 10),
                                      Container(
                                        width: double.infinity,
                                        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                                        decoration: BoxDecoration(
                                          color: accent.withValues(alpha: 0.08),
                                          borderRadius: BorderRadius.circular(10),
                                          border: Border.all(color: accent.withValues(alpha: 0.22)),
                                        ),
                                        child: Text(
                                          a.message,
                                          style: TextStyle(
                                            fontSize: 12,
                                            fontWeight: FontWeight.w600,
                                            color: AppTheme.textOf(context),
                                          ),
                                        ),
                                      ),
                                      const SizedBox(height: 10),
                                      Wrap(
                                        spacing: 8,
                                        runSpacing: 6,
                                        children: [
                                          if (a.rxDbm != null || (a.rxPower != null && a.rxPower!.isNotEmpty))
                                            StatusPill(
                                              label: 'Rx $rxStr',
                                              color: a.isHighPower ? accent : AppTheme.cyan,
                                              icon: Icons.bolt_rounded,
                                            ),
                                          if (a.ticketId != null)
                                            StatusPill(
                                              label: 'Complaint #${a.ticketId}',
                                              color: AppTheme.crimson,
                                              icon: Icons.confirmation_number_outlined,
                                            ),
                                          if (a.fatPortCode != null && a.fatPortCode!.isNotEmpty)
                                            StatusPill(
                                              label: 'FAT ${a.fatPortCode}',
                                              color: AppTheme.indigo,
                                              icon: Icons.account_tree_rounded,
                                            ),
                                          if (a.serialNumber != null && a.serialNumber!.isNotEmpty)
                                            StatusPill(
                                              label: a.serialNumber!,
                                              color: AppTheme.mutedOf(context),
                                              icon: Icons.router_rounded,
                                            ),
                                          if (a.statusDuration != null && a.statusDuration!.isNotEmpty && a.isDown)
                                            StatusPill(
                                              label: a.statusDuration!,
                                              color: accent,
                                              icon: Icons.schedule_rounded,
                                            ),
                                        ],
                                      ),
                                      if (a.subscriberId != null || (a.customerPhone != null && a.customerPhone!.isNotEmpty)) ...[
                                        const SizedBox(height: 10),
                                        Row(
                                          children: [
                                            if (a.customerPhone != null && a.customerPhone!.isNotEmpty)
                                              OutlinedButton.icon(
                                                style: OutlinedButton.styleFrom(
                                                  minimumSize: const Size(0, 38),
                                                  padding: const EdgeInsets.symmetric(horizontal: 12),
                                                ),
                                                onPressed: () => _callCustomer(a.customerPhone!),
                                                icon: const Icon(Icons.call_rounded, size: 15),
                                                label: const Text('Call', style: TextStyle(fontSize: 12)),
                                              ),
                                            const Spacer(),
                                            if (a.subscriberId != null)
                                              ElevatedButton.icon(
                                                style: ElevatedButton.styleFrom(
                                                  minimumSize: const Size(0, 38),
                                                  padding: const EdgeInsets.symmetric(horizontal: 14),
                                                ),
                                                onPressed: () => CustomerDetailSheet.open(
                                                  context,
                                                  appState: widget.appState,
                                                  subscriberId: a.subscriberId!,
                                                  initialName: a.customerName,
                                                  initialPhone: a.customerPhone,
                                                ),
                                                icon: const Icon(Icons.analytics_outlined, size: 15),
                                                label: const Text('Inspect Signal & Usage', style: TextStyle(fontSize: 12)),
                                              ),
                                          ],
                                        ),
                                      ],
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

class _AlertFilterChip extends StatelessWidget {
  final String label;
  final bool selected;
  final Color color;
  final VoidCallback onTap;

  const _AlertFilterChip({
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
