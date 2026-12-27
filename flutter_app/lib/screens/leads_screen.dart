import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
import '../widgets/native_ui.dart';
import '../widgets/zone_selector_bar.dart';
import 'activation_wizard_screen.dart';
import 'kyc_form_screen.dart';

class LeadsScreen extends StatefulWidget {
  final AppState appState;

  const LeadsScreen({super.key, required this.appState});

  @override
  State<LeadsScreen> createState() => _LeadsScreenState();
}

class _LeadsScreenState extends State<LeadsScreen> {
  bool _loading = true;
  String? _statusFilter;
  String _search = '';
  Map<String, int> _counts = const {};
  List<LeadItem> _leads = const [];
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
      final res = await widget.appState.api.leads(
        zoneId: widget.appState.selectedZoneId,
        status: _statusFilter,
        q: _search,
      );
      if (!mounted) return;
      setState(() {
        _counts = Map<String, int>.from(res['counts'] as Map? ?? {});
        _leads = List<LeadItem>.from(res['leads'] as List? ?? const []);
      });
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Color _statusColor(String s) {
    switch (s.toLowerCase()) {
      case 'new':
        return AppTheme.cyan;
      case 'contacted':
        return AppTheme.amber;
      case 'feasible':
        return AppTheme.indigo;
      case 'converted':
        return AppTheme.emerald;
      case 'cancelled':
        return AppTheme.crimson;
      default:
        return AppTheme.cyan;
    }
  }

  Future<void> _callPhone(String phone) async {
    final uri = Uri(scheme: 'tel', path: phone.trim());
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri);
    }
  }

  Future<void> _copyBookingUrl() async {
    final base = widget.appState.api.baseUrl.trim().replaceAll(RegExp(r'/+$'), '');
    final url = '$base/book-connection';
    await Clipboard.setData(ClipboardData(text: url));
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Booking link copied: $url'), backgroundColor: AppTheme.cyan),
      );
    }
  }

  Future<void> _openStatusSheet(LeadItem lead) async {
    String selected = lead.status;
    final notesCtrl = TextEditingController(text: lead.notes ?? '');
    bool saving = false;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) => Padding(
          padding: EdgeInsets.fromLTRB(20, 4, 20, MediaQuery.of(ctx).viewInsets.bottom + 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text('Update Lead • ${lead.bookingCode}', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
              const SizedBox(height: 4),
              Text(
                '${lead.fullName} • ${lead.zoneName ?? lead.areaText ?? 'Area'}',
                style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(ctx)),
              ),
              const SizedBox(height: 14),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: ['new', 'contacted', 'feasible', 'cancelled'].map((s) {
                  final active = selected == s;
                  final col = _statusColor(s);
                  return ChoiceChip(
                    label: Text(s.toUpperCase()),
                    selected: active,
                    selectedColor: col.withValues(alpha: 0.22),
                    onSelected: (_) => setSheetState(() => selected = s),
                  );
                }).toList(),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: notesCtrl,
                maxLines: 2,
                decoration: const InputDecoration(labelText: 'Survey / Follow-up Notes'),
              ),
              const SizedBox(height: 14),
              ElevatedButton(
                onPressed: saving
                    ? null
                    : () async {
                        setSheetState(() => saving = true);
                        try {
                          await widget.appState.api.updateLeadStatus(
                            leadId: lead.id,
                            status: selected,
                            notes: notesCtrl.text.trim(),
                          );
                          if (ctx.mounted) Navigator.pop(ctx);
                          await _load();
                          widget.appState.refreshHome();
                        } catch (e) {
                          setSheetState(() => saving = false);
                          if (ctx.mounted) {
                            ScaffoldMessenger.of(ctx).showSnackBar(
                              SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
                            );
                          }
                        }
                      },
                child: saving ? const CircularProgressIndicator() : const Text('Save Lead Status'),
              ),
            ],
          ),
        ),
      ),
    );
    notesCtrl.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final newCount = _counts['new'] ?? 0;
    final contactedCount = _counts['contacted'] ?? 0;
    final feasibleCount = _counts['feasible'] ?? 0;
    final convertedCount = _counts['converted'] ?? 0;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Area Leads'),
        actions: [
          IconButton(
            tooltip: 'Copy Web Booking Link',
            onPressed: _copyBookingUrl,
            icon: const Icon(Icons.link_rounded),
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
            child: TextField(
              decoration: const InputDecoration(
                hintText: 'Search name, mobile, booking ID, address...',
                prefixIcon: Icon(Icons.search_rounded),
              ),
              onChanged: (v) {
                _search = v;
                _load();
              },
            ),
          ),
          SizedBox(
            height: 46,
            child: ListView(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              scrollDirection: Axis.horizontal,
              children: [
                _FilterChip(
                  label: 'All',
                  active: _statusFilter == null,
                  onTap: () {
                    setState(() => _statusFilter = null);
                    _load();
                  },
                ),
                _FilterChip(
                  label: 'New ($newCount)',
                  active: _statusFilter == 'new',
                  onTap: () {
                    setState(() => _statusFilter = 'new');
                    _load();
                  },
                ),
                _FilterChip(
                  label: 'Contacted ($contactedCount)',
                  active: _statusFilter == 'contacted',
                  onTap: () {
                    setState(() => _statusFilter = 'contacted');
                    _load();
                  },
                ),
                _FilterChip(
                  label: 'Feasible ($feasibleCount)',
                  active: _statusFilter == 'feasible',
                  onTap: () {
                    setState(() => _statusFilter = 'feasible');
                    _load();
                  },
                ),
                _FilterChip(
                  label: 'Converted ($convertedCount)',
                  active: _statusFilter == 'converted',
                  onTap: () {
                    setState(() => _statusFilter = 'converted');
                    _load();
                  },
                ),
              ],
            ),
          ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: _load,
              child: _loading
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                      ? ListView(
                          padding: const EdgeInsets.all(24),
                          children: [
                            Text(_error!, style: const TextStyle(color: AppTheme.crimson)),
                            const SizedBox(height: 12),
                            ElevatedButton(onPressed: _load, child: const Text('Retry')),
                          ],
                        )
                      : _leads.isEmpty
                          ? ListView(
                              padding: const EdgeInsets.all(32),
                              children: [
                                Icon(Icons.bolt_rounded, size: 50, color: AppTheme.mutedOf(context)),
                                const SizedBox(height: 12),
                                const Text(
                                  'No online leads in this area yet.',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                                ),
                                const SizedBox(height: 6),
                                Text(
                                  'Web connection bookings for your area appear here automatically.',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(color: AppTheme.mutedOf(context), fontSize: 12.5),
                                ),
                              ],
                            )
                          : ListView.builder(
                              padding: const EdgeInsets.fromLTRB(16, 4, 16, 28),
                              itemCount: _leads.length,
                              itemBuilder: (_, i) {
                                final l = _leads[i];
                                final sCol = _statusColor(l.status);
                                final isDone = l.status == 'converted' || l.status == 'cancelled';
                                return TactileCard(
                                  margin: const EdgeInsets.only(bottom: 12),
                                  borderColor: l.status == 'new' ? AppTheme.cyan.withValues(alpha: 0.45) : null,
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        children: [
                                          StatusPill(label: l.status.toUpperCase(), color: sCol),
                                          const SizedBox(width: 8),
                                          Text(
                                            l.bookingCode,
                                            style: TextStyle(
                                              fontSize: 11.5,
                                              fontFamily: 'monospace',
                                              fontWeight: FontWeight.w700,
                                              color: AppTheme.mutedOf(context),
                                            ),
                                          ),
                                          const Spacer(),
                                          StatusPill(
                                            label: l.connectionType,
                                            color: l.connectionType == 'Wireless' ? AppTheme.indigo : AppTheme.emerald,
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 10),
                                      Text(l.fullName, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                                      const SizedBox(height: 3),
                                      Text(
                                        '${l.phone} • ${l.zoneName ?? l.areaText ?? 'Area'}',
                                        style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context), fontWeight: FontWeight.w600),
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        l.address,
                                        style: const TextStyle(fontSize: 12.5),
                                      ),
                                      if (l.planName != null || (l.notes != null && l.notes!.isNotEmpty)) ...[
                                        const SizedBox(height: 6),
                                        Text(
                                          [
                                            if (l.planName != null) 'Plan: ${l.planName}',
                                            if (l.notes != null && l.notes!.isNotEmpty) l.notes!,
                                          ].join(' • '),
                                          style: const TextStyle(fontSize: 11.5, color: AppTheme.cyan),
                                        ),
                                      ],
                                      const SizedBox(height: 12),
                                      Row(
                                        children: [
                                          OutlinedButton.icon(
                                            style: OutlinedButton.styleFrom(
                                              minimumSize: const Size(44, 38),
                                              padding: const EdgeInsets.symmetric(horizontal: 10),
                                            ),
                                            onPressed: () => _callPhone(l.phone),
                                            icon: const Icon(Icons.call_rounded, size: 16),
                                            label: const Text('Call', style: TextStyle(fontSize: 12)),
                                          ),
                                          const SizedBox(width: 8),
                                          OutlinedButton(
                                            style: OutlinedButton.styleFrom(
                                              minimumSize: const Size(44, 38),
                                              padding: const EdgeInsets.symmetric(horizontal: 10),
                                            ),
                                            onPressed: () => _openStatusSheet(l),
                                            child: const Text('Status', style: TextStyle(fontSize: 12)),
                                          ),
                                          const Spacer(),
                                          if (!isDone)
                                            ElevatedButton.icon(
                                              style: ElevatedButton.styleFrom(
                                                minimumSize: const Size(96, 38),
                                                padding: const EdgeInsets.symmetric(horizontal: 12),
                                              ),
                                              onPressed: () async {
                                                await Navigator.push(
                                                  context,
                                                  MaterialPageRoute(
                                                    builder: (_) => ActivationWizardScreen(
                                                      appState: widget.appState,
                                                      initialLead: l,
                                                    ),
                                                  ),
                                                );
                                                await _load();
                                                widget.appState.refreshHome();
                                              },
                                              icon: const Icon(Icons.rocket_launch_rounded, size: 15),
                                              label: const Text('Install', style: TextStyle(fontSize: 12)),
                                            )
                                          else if (l.status != 'converted')
                                            TextButton(
                                              onPressed: () async {
                                                await Navigator.push(
                                                  context,
                                                  MaterialPageRoute(
                                                    builder: (_) => KycFormScreen(
                                                      appState: widget.appState,
                                                      initialLead: l,
                                                    ),
                                                  ),
                                                );
                                                await _load();
                                              },
                                              child: const Text('KYC'),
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

class _FilterChip extends StatelessWidget {
  final String label;
  final bool active;
  final VoidCallback onTap;

  const _FilterChip({required this.label, required this.active, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(999),
        onTap: onTap,
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
          decoration: BoxDecoration(
            color: active ? AppTheme.cyan.withValues(alpha: 0.16) : AppTheme.cardOf(context),
            borderRadius: BorderRadius.circular(999),
            border: Border.all(color: active ? AppTheme.cyan : AppTheme.borderOf(context)),
          ),
          child: Text(
            label,
            style: TextStyle(
              fontSize: 11.5,
              fontWeight: FontWeight.w700,
              color: active ? AppTheme.cyan : AppTheme.mutedOf(context),
            ),
          ),
        ),
      ),
    );
  }
}
