import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
import '../widgets/native_ui.dart';
import '../widgets/zone_selector_bar.dart';

class TicketsScreen extends StatefulWidget {
  final AppState appState;
  final VoidCallback? onBackToHome;

  const TicketsScreen({super.key, required this.appState, this.onBackToHome});

  @override
  State<TicketsScreen> createState() => _TicketsScreenState();
}

class _TicketsScreenState extends State<TicketsScreen> {
  bool _loading = true;
  String? _statusFilter;
  List<TicketItem> _tickets = [];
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
      final list = await widget.appState.api.tickets(
        zoneId: widget.appState.selectedZoneId,
        status: _statusFilter,
      );
      if (mounted) setState(() => _tickets = list);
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
        title: const Text('Complaints & Fault Jobs'),
        actions: [IconButton(onPressed: _load, icon: const Icon(Icons.refresh_rounded))],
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
            child: SegmentedButton<String?>(
              segments: const [
                ButtonSegment(value: null, label: Text('All')),
                ButtonSegment(value: 'Open', label: Text('Open')),
                ButtonSegment(value: 'Pending', label: Text('In Progress')),
                ButtonSegment(value: 'Closed', label: Text('Closed')),
              ],
              selected: {_statusFilter},
              onSelectionChanged: (v) {
                setState(() => _statusFilter = v.first);
                _load();
              },
            ),
          ),
          const SizedBox(height: 8),
          Expanded(
            child: RefreshIndicator(
              onRefresh: _load,
              child: _loading
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                      ? Center(child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)))
                      : _tickets.isEmpty
                          ? Center(child: Text('No tickets in this view.', style: TextStyle(color: AppTheme.mutedOf(context))))
                          : ListView.builder(
                              padding: const EdgeInsets.fromLTRB(16, 4, 16, 94),
                              itemCount: _tickets.length,
                              itemBuilder: (context, idx) {
                                final t = _tickets[idx];
                                final stCol = AppTheme.statusColor(t.status);
                                return TactileCard(
                                  margin: const EdgeInsets.only(bottom: 10),
                                  onTap: () => _openTicketActionSheet(t),
                                  child: Row(
                                    children: [
                                      Container(
                                        width: 44,
                                        height: 44,
                                        decoration: BoxDecoration(
                                          color: stCol.withValues(alpha: 0.14),
                                          borderRadius: BorderRadius.circular(13),
                                        ),
                                        child: Center(
                                          child: Text('#${t.id}', style: TextStyle(color: stCol, fontSize: 12, fontWeight: FontWeight.w800)),
                                        ),
                                      ),
                                      const SizedBox(width: 12),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(t.subject, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14.5)),
                                            const SizedBox(height: 2),
                                            Text(
                                              '${t.subscriberName ?? ''} • ${t.subscriberPhone ?? ''}',
                                              style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                                            ),
                                            const SizedBox(height: 2),
                                            Text(
                                              '${t.category.toUpperCase()} • ${t.priority} • ${t.zoneName ?? ''}',
                                              style: const TextStyle(fontSize: 11.5, color: AppTheme.cyan, fontWeight: FontWeight.w700),
                                            ),
                                            if (t.ontStatusLabel != null || t.ontRxPower != null) ...[
                                              const SizedBox(height: 3),
                                              Wrap(
                                                spacing: 6,
                                                runSpacing: 4,
                                                children: [
                                                  if (t.ontStatusLabel != null)
                                                    StatusPill(
                                                      label: 'ONT ${t.ontStatusLabel}',
                                                      color: t.ontIsUp == true ? AppTheme.emerald : AppTheme.crimson,
                                                    ),
                                                  if (t.ontRxPower != null && t.ontRxPower!.isNotEmpty)
                                                    StatusPill(
                                                      label: 'Rx ${t.ontRxPower}',
                                                      color: AppTheme.indigo,
                                                    ),
                                                ],
                                              ),
                                            ],
                                          ],
                                        ),
                                      ),
                                      const SizedBox(width: 8),
                                      StatusPill(label: t.status, color: stCol),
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

  Future<void> _openTicketActionSheet(TicketItem ticket) async {
    await showTicketDetailSheet(context, widget.appState, ticket);
    _load();
  }
}

Future<void> showTicketDetailSheet(BuildContext context, AppState appState, TicketItem ticket) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    builder: (ctx) => _TicketDetailSheet(appState: appState, ticket: ticket),
  );
}

class _TicketDetailSheet extends StatefulWidget {
  final AppState appState;
  final TicketItem ticket;

  const _TicketDetailSheet({required this.appState, required this.ticket});

  @override
  State<_TicketDetailSheet> createState() => _TicketDetailSheetState();
}

class _TicketDetailSheetState extends State<_TicketDetailSheet> {
  final _happyCtrl = TextEditingController();
  final _opmCtrl = TextEditingController();
  final _notesCtrl = TextEditingController();
  bool _saving = false;

  @override
  void dispose() {
    _happyCtrl.dispose();
    _opmCtrl.dispose();
    _notesCtrl.dispose();
    super.dispose();
  }

  Future<void> _updateStatus(String status) async {
    setState(() => _saving = true);
    try {
      await widget.appState.api.updateTicketStatus(
        ticketId: widget.ticket.id,
        status: status,
        opmDbm: double.tryParse(_opmCtrl.text.trim()),
        happyCode: _happyCtrl.text.trim(),
        closureNotes: _notesCtrl.text.trim(),
      );
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Ticket #${widget.ticket.id} updated to $status'), backgroundColor: AppTheme.emerald),
        );
        Navigator.pop(context);
      }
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
    final t = widget.ticket;
    return Padding(
      padding: EdgeInsets.only(
        left: 20,
        right: 20,
        top: 8,
        bottom: MediaQuery.of(context).viewInsets.bottom + 24,
      ),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('#${t.id} • ${t.subject}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
            const SizedBox(height: 4),
            Text(
              '${t.subscriberName ?? ''} • ${t.subscriberPhone ?? ''} • ${t.subscriberAddress ?? ''}',
              style: TextStyle(color: AppTheme.mutedOf(context)),
            ),
            if (t.ontSerial != null)
              Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text(
                  'ONT ${t.ontSerial} • FAT ${t.odbCode ?? ''}:${t.odbPort ?? ''} • Rx ${t.ontRxPower ?? '-'}',
                  style: const TextStyle(color: AppTheme.cyan, fontWeight: FontWeight.w700, fontSize: 12.5),
                ),
              ),
            if (t.ontStatusLabel != null || t.isAutoFault) ...[
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 6,
                children: [
                  if (t.ontStatusLabel != null)
                    StatusPill(
                      label: 'ONT ${t.ontStatusLabel}',
                      color: t.ontIsUp == true ? AppTheme.emerald : AppTheme.crimson,
                      icon: t.ontIsUp == true ? Icons.check_circle_outline : Icons.error_outline,
                    ),
                  if (t.isAutoFault)
                    const StatusPill(
                      label: 'Requires UP & Rx > -27 dBm to close',
                      color: AppTheme.amber,
                      icon: Icons.lock_outline_rounded,
                    ),
                ],
              ),
            ],
            const SizedBox(height: 10),
            Text(t.description, style: const TextStyle(fontSize: 13)),
            const Divider(height: 22),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _opmCtrl,
                    keyboardType: const TextInputType.numberWithOptions(decimal: true, signed: true),
                    decoration: const InputDecoration(labelText: 'OPM Power (dBm)', hintText: '-18.5'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: _happyCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'Happy Code OTP'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _notesCtrl,
              maxLines: 2,
              decoration: const InputDecoration(labelText: 'Resolution / Fault Work Notes'),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: _saving ? null : () => _updateStatus('Pending'),
                    child: const Text('Start Work'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: ElevatedButton(
                    style: ElevatedButton.styleFrom(backgroundColor: AppTheme.emerald),
                    onPressed: _saving ? null : () => _updateStatus('Closed'),
                    child: Text(_saving ? 'Saving...' : 'Verify & Close'),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
