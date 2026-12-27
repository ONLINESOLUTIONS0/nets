import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
import '../widgets/native_ui.dart';
import '../widgets/zone_selector_bar.dart';
import 'activation_wizard_screen.dart';
import 'kyc_form_screen.dart';

class InstallationsScreen extends StatefulWidget {
  final AppState appState;
  final VoidCallback? onBackToHome;

  const InstallationsScreen({super.key, required this.appState, this.onBackToHome});

  @override
  State<InstallationsScreen> createState() => _InstallationsScreenState();
}

class _InstallationsScreenState extends State<InstallationsScreen> {
  String _statusTab = 'pending';
  String _search = '';
  bool _loading = true;
  List<InstallJob> _jobs = [];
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
      final list = await widget.appState.api.installations(
        zoneId: widget.appState.selectedZoneId,
        status: _statusTab,
        q: _search,
      );
      if (mounted) setState(() => _jobs = list);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        leading: widget.onBackToHome != null
            ? IconButton(
                tooltip: 'Back to Home',
                icon: const Icon(Icons.arrow_back_rounded),
                onPressed: widget.onBackToHome,
              )
            : null,
        title: const Text('KYC Installation Queue'),
        actions: [
          IconButton(
            tooltip: 'Mobile New KYC',
            onPressed: () async {
              final created = await Navigator.push<InstallJob>(
                context,
                MaterialPageRoute(builder: (_) => KycFormScreen(appState: widget.appState)),
              );
              if (created != null) {
                await _load();
              }
            },
            icon: const Icon(Icons.person_add_alt_1_outlined),
          ),
          IconButton(onPressed: _load, icon: const Icon(Icons.refresh_rounded)),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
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
            child: Row(
              children: [
                Expanded(
                  child: SegmentedButton<String>(
                    segments: const [
                      ButtonSegment(value: 'pending', label: Text('Pending KYC')),
                      ButtonSegment(value: 'installed', label: Text('Completed')),
                      ButtonSegment(value: 'all', label: Text('All')),
                    ],
                    selected: {_statusTab},
                    onSelectionChanged: (v) {
                      setState(() => _statusTab = v.first);
                      _load();
                    },
                  ),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 8),
            child: TextField(
              decoration: const InputDecoration(
                hintText: 'Search customer, CAF#, phone, address...',
                prefixIcon: Icon(Icons.search_rounded),
              ),
              onChanged: (val) {
                _search = val;
                _load();
              },
            ),
          ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: _load,
              child: _loading
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                      ? Center(child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)))
                      : _jobs.isEmpty
                          ? Center(
                              child: Text(
                                'No installations in this queue.',
                                style: TextStyle(color: AppTheme.mutedOf(context)),
                              ),
                            )
                          : ListView.builder(
                              padding: const EdgeInsets.fromLTRB(16, 4, 16, 94),
                              itemCount: _jobs.length,
                              itemBuilder: (context, idx) {
                                final job = _jobs[idx];
                                final stColor = AppTheme.statusColor(job.status);
                                return TactileCard(
                                  margin: const EdgeInsets.only(bottom: 12),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        children: [
                                          Container(
                                            padding: const EdgeInsets.all(8),
                                            decoration: BoxDecoration(
                                              color: AppTheme.cyan.withValues(alpha: 0.14),
                                              borderRadius: BorderRadius.circular(11),
                                            ),
                                            child: Icon(
                                              job.connectionType == 'Wireless'
                                                  ? Icons.cell_tower_rounded
                                                  : Icons.settings_input_component_rounded,
                                              color: AppTheme.cyan,
                                              size: 18,
                                            ),
                                          ),
                                          const SizedBox(width: 10),
                                          Expanded(
                                            child: Text(job.fullName, style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800)),
                                          ),
                                          StatusPill(label: job.status, color: stColor),
                                        ],
                                      ),
                                      const SizedBox(height: 8),
                                      Text(
                                        '${job.connectionType} • ${job.zoneName ?? job.area ?? 'Area'} • CAF ${job.cafNumber ?? '-'}',
                                        style: const TextStyle(color: AppTheme.cyan, fontSize: 12.5, fontWeight: FontWeight.w700),
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        '${job.phone} • ${job.address ?? 'No address'}',
                                        style: TextStyle(fontSize: 13, color: AppTheme.mutedOf(context)),
                                      ),
                                      if (job.planName != null) ...[
                                        const SizedBox(height: 6),
                                        Text(
                                          'Plan: ${job.planName} • Due: ₹${job.totalPayable.toStringAsFixed(0)} (${job.paymentStatus.toUpperCase()})',
                                          style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
                                        ),
                                      ],
                                      const SizedBox(height: 12),
                                      Row(
                                        children: [
                                          if (job.happyCode != null)
                                            const StatusPill(
                                              label: 'Happy Code',
                                              color: AppTheme.amber,
                                              icon: Icons.key_rounded,
                                            ),
                                          const Spacer(),
                                          ElevatedButton.icon(
                                            style: ElevatedButton.styleFrom(minimumSize: const Size(150, 40)),
                                            onPressed: () async {
                                              await Navigator.push(
                                                context,
                                                MaterialPageRoute(
                                                  builder: (_) => ActivationWizardScreen(appState: widget.appState, job: job),
                                                ),
                                              );
                                              await _load();
                                              await widget.appState.refreshHome();
                                            },
                                            icon: const Icon(Icons.play_arrow_rounded, size: 18),
                                            label: Text(job.installedAt == null ? 'Configure & Install' : 'View / Pay'),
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
