import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
import '../widgets/zone_selector_bar.dart';
import 'activation_wizard_screen.dart';
import 'kyc_form_screen.dart';

class InstallationsScreen extends StatefulWidget {
  final AppState appState;

  const InstallationsScreen({super.key, required this.appState});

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
        title: const Text('KYC Installation Queue', style: TextStyle(fontWeight: FontWeight.w800)),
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
          IconButton(onPressed: _load, icon: const Icon(Icons.refresh)),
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
                prefixIcon: Icon(Icons.search),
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
                          ? const Center(child: Text('No installations in this queue.'))
                          : ListView.builder(
                              padding: const EdgeInsets.fromLTRB(16, 4, 16, 90),
                              itemCount: _jobs.length,
                              itemBuilder: (context, idx) {
                                final job = _jobs[idx];
                                final stColor = AppTheme.statusColor(job.status);
                                return Card(
                                  margin: const EdgeInsets.only(bottom: 12),
                                  child: Padding(
                                    padding: const EdgeInsets.all(14),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          children: [
                                            Expanded(
                                              child: Text(job.fullName, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                                            ),
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                              decoration: BoxDecoration(
                                                color: stColor.withValues(alpha: 0.14),
                                                borderRadius: BorderRadius.circular(999),
                                              ),
                                              child: Text(job.status, style: TextStyle(color: stColor, fontSize: 11.5, fontWeight: FontWeight.w700)),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 6),
                                        Text(
                                          '${job.connectionType} • ${job.zoneName ?? job.area ?? 'Area'} • CAF ${job.cafNumber ?? '-'}',
                                          style: const TextStyle(color: AppTheme.cyan, fontSize: 12.5, fontWeight: FontWeight.w600),
                                        ),
                                        const SizedBox(height: 4),
                                        Text('${job.phone} • ${job.address ?? 'No address'}', style: const TextStyle(fontSize: 13)),
                                        if (job.planName != null) ...[
                                          const SizedBox(height: 4),
                                          Text(
                                            'Plan: ${job.planName} • Total Due: ₹${job.totalPayable.toStringAsFixed(0)} (${job.paymentStatus.toUpperCase()})',
                                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600),
                                          ),
                                        ],
                                        const SizedBox(height: 12),
                                        Row(
                                          children: [
                                            if (job.happyCode != null)
                                              Chip(
                                                avatar: const Icon(Icons.key, size: 15, color: AppTheme.amber),
                                                label: Text('Happy Code', style: const TextStyle(fontSize: 11.5)),
                                              ),
                                            const Spacer(),
                                            ElevatedButton.icon(
                                              style: ElevatedButton.styleFrom(minimumSize: const Size(140, 40)),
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
