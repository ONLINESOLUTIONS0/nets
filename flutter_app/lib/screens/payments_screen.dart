import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';

class PaymentsScreen extends StatefulWidget {
  final AppState appState;

  const PaymentsScreen({super.key, required this.appState});

  @override
  State<PaymentsScreen> createState() => _PaymentsScreenState();
}

class _PaymentsScreenState extends State<PaymentsScreen> {
  bool _loading = true;
  double _todayTotal = 0;
  List<PaymentRecord> _payments = [];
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
      final res = await widget.appState.api.paymentsHistory();
      if (mounted) {
        setState(() {
          _todayTotal = (res['today_total'] as num?)?.toDouble() ?? 0.0;
          _payments = res['payments'] as List<PaymentRecord>? ?? [];
        });
      }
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
        title: const Text('Online Collection Ledger', style: TextStyle(fontWeight: FontWeight.w800)),
        actions: [IconButton(onPressed: _load, icon: const Icon(Icons.refresh))],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: AppTheme.emerald.withValues(alpha: 0.14),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Icon(Icons.account_balance_wallet_outlined, color: AppTheme.emerald),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('TODAY ONLINE COLLECTION', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                          Text(
                            '₹${_todayTotal.toStringAsFixed(2)}',
                            style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, color: AppTheme.emerald),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)))
                    : _payments.isEmpty
                        ? const Center(child: Text('No payments recorded yet.'))
                        : ListView.builder(
                            padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
                            itemCount: _payments.length,
                            itemBuilder: (context, idx) {
                              final p = _payments[idx];
                              return Card(
                                margin: const EdgeInsets.only(bottom: 10),
                                child: ListTile(
                                  leading: const CircleAvatar(
                                    backgroundColor: Color(0x2210B981),
                                    child: Icon(Icons.receipt_long, color: AppTheme.emerald),
                                  ),
                                  title: Text(p.subscriberName, style: const TextStyle(fontWeight: FontWeight.w700)),
                                  subtitle: Text('${p.receiptNumber} • ${p.gateway ?? p.paymentMethod} • ${p.date}'),
                                  trailing: Text(
                                    '₹${p.amount.toStringAsFixed(0)}',
                                    style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppTheme.emerald),
                                  ),
                                ),
                              );
                            },
                          ),
          ),
        ],
      ),
    );
  }
}
