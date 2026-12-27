import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
import '../widgets/zone_selector_bar.dart';
import 'kyc_form_screen.dart';
import 'online_payment_screen.dart';

class CustomersScreen extends StatefulWidget {
  final AppState appState;

  const CustomersScreen({super.key, required this.appState});

  @override
  State<CustomersScreen> createState() => _CustomersScreenState();
}

class _CustomersScreenState extends State<CustomersScreen> {
  bool _loading = true;
  String _search = '';
  String? _statusFilter;
  List<CustomerSummary> _customers = [];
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
      final list = await widget.appState.api.customers(
        zoneId: widget.appState.selectedZoneId,
        q: _search,
        status: _statusFilter,
      );
      if (mounted) setState(() => _customers = list);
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
        title: const Text('Area Customers', style: TextStyle(fontWeight: FontWeight.w800)),
        actions: [
          IconButton(
            tooltip: 'New Customer KYC',
            onPressed: () async {
              final created = await Navigator.push<InstallJob>(
                context,
                MaterialPageRoute(builder: (_) => KycFormScreen(appState: widget.appState)),
              );
              if (created != null) _load();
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
                  child: TextField(
                    decoration: const InputDecoration(
                      hintText: 'Search name, mobile, PPPoE ID...',
                      prefixIcon: Icon(Icons.search),
                    ),
                    onChanged: (v) {
                      _search = v;
                      _load();
                    },
                  ),
                ),
                const SizedBox(width: 8),
                DropdownButton<String?>(
                  value: _statusFilter,
                  hint: const Text('All'),
                  items: const [
                    DropdownMenuItem(value: null, child: Text('All')),
                    DropdownMenuItem(value: 'Active', child: Text('Active')),
                    DropdownMenuItem(value: 'Not Activated', child: Text('Pending KYC')),
                    DropdownMenuItem(value: 'Expired', child: Text('Expired')),
                  ],
                  onChanged: (v) {
                    setState(() => _statusFilter = v);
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
                      ? Center(child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)))
                      : _customers.isEmpty
                          ? const Center(child: Text('No subscribers in this area.'))
                          : ListView.builder(
                              padding: const EdgeInsets.fromLTRB(16, 4, 16, 90),
                              itemCount: _customers.length,
                              itemBuilder: (context, idx) {
                                final c = _customers[idx];
                                final stColor = AppTheme.statusColor(c.status);
                                return Card(
                                  margin: const EdgeInsets.only(bottom: 10),
                                  child: ListTile(
                                    onTap: () => _openCustomerSheet(c),
                                    leading: CircleAvatar(
                                      backgroundColor: stColor.withValues(alpha: 0.14),
                                      child: Icon(
                                        c.connectionType == 'Wireless' ? Icons.wifi : Icons.settings_input_component,
                                        color: stColor,
                                      ),
                                    ),
                                    title: Text(c.fullName, style: const TextStyle(fontWeight: FontWeight.w700)),
                                    subtitle: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text('${c.phone} • ${c.planName ?? 'No Plan'} • ${c.zoneName ?? ''}'),
                                        if (c.ontSerial != null || c.wirelessApName != null)
                                          Text(
                                            c.ontSerial != null
                                                ? 'ONT: ${c.ontSerial} (${c.odbCode ?? ''}:${c.odbPort ?? ''}) • Rx ${c.ontRxPower ?? '-'}'
                                                : 'AP: ${c.wirelessApName} • ${c.wirelessSignal ?? ''}',
                                            style: TextStyle(fontSize: 11.5, color: AppTheme.opticalColor(c.ontRxPower), fontWeight: FontWeight.w600),
                                          ),
                                      ],
                                    ),
                                    trailing: Text(c.status, style: TextStyle(color: stColor, fontWeight: FontWeight.w700, fontSize: 12)),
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

  Future<void> _openCustomerSheet(CustomerSummary c) async {
    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => _CustomerDetailSheet(appState: widget.appState, customer: c),
    );
    _load();
  }
}

class _CustomerDetailSheet extends StatefulWidget {
  final AppState appState;
  final CustomerSummary customer;

  const _CustomerDetailSheet({required this.appState, required this.customer});

  @override
  State<_CustomerDetailSheet> createState() => _CustomerDetailSheetState();
}

class _CustomerDetailSheetState extends State<_CustomerDetailSheet> {
  Map<String, dynamic>? _diag;
  bool _loadingDiag = false;
  bool _paying = false;

  Future<void> _runDiagnostics() async {
    setState(() => _loadingDiag = true);
    try {
      final d = await widget.appState.api.subscriberDiagnostics(widget.customer.id);
      if (mounted) setState(() => _diag = d);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson));
      }
    } finally {
      if (mounted) setState(() => _loadingDiag = false);
    }
  }

  Future<void> _collectPayment() async {
    setState(() => _paying = true);
    try {
      final order = await widget.appState.api.createPaymentOrder(
        subscriberId: widget.customer.id,
        includeInstallation: false,
        purpose: 'renewal',
      );
      if (!mounted) return;
      final ok = await Navigator.push<bool>(
        context,
        MaterialPageRoute(builder: (_) => OnlinePaymentScreen(appState: widget.appState, order: order)),
      );
      if (ok == true && mounted) Navigator.pop(context);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson));
      }
    } finally {
      if (mounted) setState(() => _paying = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = widget.customer;
    return Padding(
      padding: const EdgeInsets.all(20),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(c.fullName, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800)),
          const SizedBox(height: 4),
          Text('${c.phone} • ${c.address ?? c.zoneName ?? ''}', style: const TextStyle(fontSize: 13)),
          const Divider(height: 22),
          Text('Plan: ${c.planName ?? 'N/A'} (₹${c.monthlyPrice.toStringAsFixed(0)}/mo)'),
          Text('Expiry: ${c.expiryDate ?? 'Not Activated'} • Balance: ₹${c.balance.toStringAsFixed(2)}'),
          if (c.pppoeUsername != null) Text('PPPoE: ${c.pppoeUsername}', style: const TextStyle(fontFamily: 'monospace')),
          if (c.staticIp != null) Text('Static IP: ${c.staticIp}', style: const TextStyle(fontFamily: 'monospace')),
          if (_diag != null) ...[
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppTheme.cyan.withValues(alpha: 0.10),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Live Line & Wi-Fi Diagnostics', style: TextStyle(fontWeight: FontWeight.w700, color: AppTheme.cyan)),
                  if (_diag!['onu'] is Map) ...[
                    Text('ONT Rx Power: ${(_diag!['onu'] as Map)['rx_power'] ?? 'N/A'} • Tx: ${(_diag!['onu'] as Map)['tx_power'] ?? 'N/A'}'),
                    Text('FAT: ${(_diag!['onu'] as Map)['odb_code'] ?? ''} Port ${(_diag!['onu'] as Map)['odb_port'] ?? ''} • Status: ${(_diag!['onu'] as Map)['oper_status'] ?? ''}'),
                  ],
                  if (_diag!['acs'] is Map) ...[
                    Text('TR-069 Wi-Fi 2.4G SSID: ${(_diag!['acs'] as Map)['ssid_2g'] ?? 'N/A'}'),
                  ],
                ],
              ),
            ),
          ],
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: _loadingDiag ? null : _runDiagnostics,
                  icon: _loadingDiag
                      ? const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2))
                      : const Icon(Icons.network_check),
                  label: const Text('Live Signal'),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(backgroundColor: AppTheme.emerald),
                  onPressed: _paying ? null : _collectPayment,
                  icon: const Icon(Icons.payment),
                  label: Text(_paying ? 'Creating...' : 'Pay / Renew Online'),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
