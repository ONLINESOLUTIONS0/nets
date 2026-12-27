import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
import '../widgets/zone_selector_bar.dart';

class TicketsScreen extends StatefulWidget {
  final AppState appState;

  const TicketsScreen({super.key, required this.appState});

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
        title: const Text('Complaints & Fault Jobs', style: TextStyle(fontWeight: FontWeight.w800)),
        actions: [IconButton(onPressed: _load, icon: const Icon(Icons.refresh))],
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
                          ? const Center(child: Text('No tickets in this view.'))
                          : ListView.builder(
                              padding: const EdgeInsets.fromLTRB(16, 4, 16, 90),
                              itemCount: _tickets.length,
                              itemBuilder: (context, idx) {
                                final t = _tickets[idx];
                                final stCol = AppTheme.statusColor(t.status);
                                return Card(
                                  margin: const EdgeInsets.only(bottom: 10),
                                  child: ListTile(
                                    onTap: () => _openTicketActionSheet(t),
                                    leading: CircleAvatar(
                                      backgroundColor: stCol.withValues(alpha: 0.14),
                                      child: Text('#${t.id}', style: TextStyle(color: stCol, fontSize: 12, fontWeight: FontWeight.w800)),
                                    ),
                                    title: Text(t.subject, style: const TextStyle(fontWeight: FontWeight.w700)),
                                    subtitle: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text('${t.subscriberName ?? ''} • ${t.subscriberPhone ?? ''}'),
                                        Text('${t.category.toUpperCase()} • ${t.priority} • ${t.zoneName ?? ''}',
                                            style: const TextStyle(fontSize: 11.5, color: AppTheme.cyan)),
                                      ],
                                    ),
                                    trailing: Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                      decoration: BoxDecoration(
                                        color: stCol.withValues(alpha: 0.14),
                                        borderRadius: BorderRadius.circular(999),
                                      ),
                                      child: Text(t.status, style: TextStyle(color: stCol, fontSize: 11.5, fontWeight: FontWeight.w700)),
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

  Future<void> _openTicketActionSheet(TicketItem ticket) async {
    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => _TicketDetailSheet(appState: widget.appState, ticket: ticket),
    );
    _load();
  }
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
        top: 20,
        bottom: MediaQuery.of(context).viewInsets.bottom + 20,
      ),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('#${t.id} • ${t.subject}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
            const SizedBox(height: 4),
            Text('${t.subscriberName ?? ''} • ${t.subscriberPhone ?? ''} • ${t.subscriberAddress ?? ''}'),
            if (t.ontSerial != null) Text('ONT ${t.ontSerial} • FAT ${t.odbCode ?? ''}:${t.odbPort ?? ''} • Rx ${t.ontRxPower ?? '-'}'),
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
            const SizedBox(height: 14),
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
