import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
import '../widgets/native_ui.dart';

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
        title: const Text('Online Collection Ledger'),
        actions: [IconButton(onPressed: _load, icon: const Icon(Icons.refresh_rounded))],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: TactileCard(
              gradient: AppTheme.heroGradient,
              borderColor: AppTheme.emerald.withValues(alpha: 0.4),
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(13),
                    decoration: BoxDecoration(
                      color: AppTheme.emerald.withValues(alpha: 0.2),
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: const Icon(Icons.account_balance_wallet_rounded, color: AppTheme.emerald, size: 26),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'TODAY ONLINE COLLECTION',
                          style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Colors.blueGrey.shade200, letterSpacing: 0.8),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          '₹${_todayTotal.toStringAsFixed(2)}',
                          style: const TextStyle(fontSize: 25, fontWeight: FontWeight.w900, color: Colors.white),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)))
                    : _payments.isEmpty
                        ? Center(child: Text('No payments recorded yet.', style: TextStyle(color: AppTheme.mutedOf(context))))
                        : ListView.builder(
                            padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
                            itemCount: _payments.length,
                            itemBuilder: (context, idx) {
                              final p = _payments[idx];
                              return TactileCard(
                                margin: const EdgeInsets.only(bottom: 10),
                                child: Row(
                                  children: [
                                    Container(
                                      width: 42,
                                      height: 42,
                                      decoration: BoxDecoration(
                                        color: AppTheme.emerald.withValues(alpha: 0.14),
                                        borderRadius: BorderRadius.circular(12),
                                      ),
                                      child: const Icon(Icons.receipt_long_rounded, color: AppTheme.emerald, size: 20),
                                    ),
                                    const SizedBox(width: 12),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text(p.subscriberName, style: const TextStyle(fontWeight: FontWeight.w800)),
                                          const SizedBox(height: 2),
                                          Text(
                                            '${p.receiptNumber} • ${p.gateway ?? p.paymentMethod} • ${p.date}',
                                            style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                                          ),
                                        ],
                                      ),
                                    ),
                                    Text(
                                      '₹${p.amount.toStringAsFixed(0)}',
                                      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w900, color: AppTheme.emerald),
                                    ),
                                  ],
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
