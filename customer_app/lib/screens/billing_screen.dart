import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/app_theme.dart';
import '../models/customer_models.dart';
import '../state/customer_app_state.dart';
import '../widgets/native_ui.dart';
import 'checkout_screen.dart';
import 'plans_screen.dart';

class BillingScreen extends StatefulWidget {
  final CustomerAppState state;
  final VoidCallback? onOpenPlans;

  const BillingScreen({super.key, required this.state, this.onOpenPlans});

  @override
  State<BillingScreen> createState() => _BillingScreenState();
}

class _BillingScreenState extends State<BillingScreen> {
  bool _loading = false;
  String? _error;
  int _subTab = 0; // 0 = Invoices, 1 = Receipts
  String _invoiceStatusFilter = 'all'; // 'all' | 'unpaid' | 'paid'
  String? _selectedGateway;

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
      await widget.state.refreshBilling();
      final gws = widget.state.billing?.summary.enabledGatewayKeys ?? const [];
      if (_selectedGateway == null || !gws.contains(_selectedGateway)) {
        _selectedGateway = gws.isNotEmpty ? gws.first : null;
      }
    } catch (e) {
      _error = e.toString();
    }
    if (mounted) setState(() => _loading = false);
  }

  Future<void> _startPayment({required String mode, int? invoiceId}) async {
    final gws = widget.state.billing?.summary.enabledGatewayKeys ?? const [];
    final gateway = _selectedGateway ?? (gws.isNotEmpty ? gws.first : null);
    if (gateway == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Online payment gateway is currently unavailable.'),
          backgroundColor: AppTheme.amber,
        ),
      );
      return;
    }
    try {
      final order = await widget.state.api.createPaymentOrder(
        mode: mode,
        invoiceId: invoiceId,
        gateway: gateway,
      );
      if (!mounted) return;
      await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => CheckoutScreen(state: widget.state, order: order),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
      );
    }
  }

  Future<void> _openInvoiceDetail(InvoiceItem item) async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _InvoiceDetailSheet(state: widget.state, summary: item),
    );
  }

  Future<void> _openReceiptDetail(PaymentItem item) async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _ReceiptDetailSheet(state: widget.state, summary: item),
    );
  }

  @override
  Widget build(BuildContext context) {
    final billing = widget.state.billing;
    final summary = billing?.summary ?? widget.state.dashboard?.billingSummary;
    final customer = widget.state.customer;
    final gateways = summary?.enabledGatewayKeys ?? const [];

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
        children: [
          TactileCard(
            gradient: AppTheme.heroGradient,
            borderColor: AppTheme.cyan.withValues(alpha: 0.35),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'OUTSTANDING BALANCE',
                            style: TextStyle(
                              color: Colors.white60,
                              fontSize: 10.5,
                              fontWeight: FontWeight.w800,
                              letterSpacing: 1.0,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            '₹${(summary?.unpaidTotal ?? 0).toStringAsFixed(2)}',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 28,
                              fontWeight: FontWeight.w900,
                            ),
                          ),
                        ],
                      ),
                    ),
                    StatusPill(
                      label: (summary?.unpaidTotal ?? 0) > 0 ? 'Due Pending' : 'All Cleared',
                      color: (summary?.unpaidTotal ?? 0) > 0 ? AppTheme.amber : AppTheme.emerald,
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.06),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              customer?.planName ?? 'Active Broadband Plan',
                              style: const TextStyle(
                                color: Colors.white,
                                fontWeight: FontWeight.w800,
                                fontSize: 13.5,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              'Base ₹${(summary?.monthlyBase ?? 0).toStringAsFixed(0)} + ${summary?.gstPercent.toStringAsFixed(0) ?? '18'}% GST = ₹${(summary?.renewalTotal ?? 0).toStringAsFixed(0)}',
                              style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                            ),
                          ],
                        ),
                      ),
                      TextButton(
                        onPressed: () {
                          if (widget.onOpenPlans != null) {
                            widget.onOpenPlans!();
                          } else {
                            Navigator.of(context).push(
                              MaterialPageRoute(builder: (_) => PlansScreen(state: widget.state)),
                            );
                          }
                        },
                        child: const Text('Change Plan'),
                      ),
                    ],
                  ),
                ),
                if (gateways.isNotEmpty) ...[
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      for (final g in gateways)
                        ChoiceChip(
                          label: Text(g.toUpperCase()),
                          selected: (_selectedGateway ?? gateways.first) == g,
                          onSelected: (_) => setState(() => _selectedGateway = g),
                        ),
                    ],
                  ),
                ],
                const SizedBox(height: 14),
                Row(
                  children: [
                    if ((summary?.unpaidTotal ?? 0) > 0) ...[
                      Expanded(
                        child: ElevatedButton.icon(
                          onPressed: () => _startPayment(mode: 'all_outstanding'),
                          icon: const Icon(Icons.payment_rounded, size: 18),
                          label: const Text('Pay Dues'),
                        ),
                      ),
                      const SizedBox(width: 10),
                    ],
                    Expanded(
                      child: OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(
                          foregroundColor: Colors.white,
                          side: BorderSide(color: AppTheme.cyan.withValues(alpha: 0.6)),
                        ),
                        onPressed: (summary?.monthlyBase ?? 0) > 0
                            ? () => _startPayment(mode: 'recharge')
                            : () {
                                if (widget.onOpenPlans != null) {
                                  widget.onOpenPlans!();
                                } else {
                                  Navigator.of(context).push(
                                    MaterialPageRoute(builder: (_) => PlansScreen(state: widget.state)),
                                  );
                                }
                              },
                        icon: const Icon(Icons.autorenew_rounded, size: 18),
                        label: Text((summary?.monthlyBase ?? 0) > 0 ? 'Recharge Plan' : 'Select Plan'),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          SectionOptionStrip(
            key: const ValueKey('billing_section_strip'),
            items: [
              SectionOptionItem(
                label: 'Invoices',
                icon: Icons.receipt_long_rounded,
                color: AppTheme.indigo,
                badge: '${billing?.invoices.length ?? 0}',
                selected: _subTab == 0,
                onTap: () => setState(() => _subTab = 0),
              ),
              SectionOptionItem(
                label: 'Receipts',
                icon: Icons.verified_rounded,
                color: AppTheme.emerald,
                badge: '${billing?.payments.length ?? 0}',
                selected: _subTab == 1,
                onTap: () => setState(() => _subTab = 1),
              ),
              SectionOptionItem(
                label: 'Browse Plans',
                icon: Icons.layers_rounded,
                color: AppTheme.cyan,
                onTap: () {
                  if (widget.onOpenPlans != null) {
                    widget.onOpenPlans!();
                  } else {
                    Navigator.of(context).push(
                      MaterialPageRoute(builder: (_) => PlansScreen(state: widget.state)),
                    );
                  }
                },
              ),
              if ((summary?.unpaidTotal ?? 0) > 0)
                SectionOptionItem(
                  label: 'Pay Pending',
                  icon: Icons.bolt_rounded,
                  color: AppTheme.amber,
                  badge: '₹${summary!.unpaidTotal.toStringAsFixed(0)}',
                  onTap: () => _startPayment(mode: 'all_outstanding'),
                ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: ChoiceChip(
                  label: Center(
                    child: Text('Invoices (${billing?.invoices.length ?? 0})'),
                  ),
                  selected: _subTab == 0,
                  onSelected: (_) => setState(() => _subTab = 0),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: ChoiceChip(
                  label: Center(
                    child: Text('Receipts (${billing?.payments.length ?? 0})'),
                  ),
                  selected: _subTab == 1,
                  onSelected: (_) => setState(() => _subTab = 1),
                ),
              ),
            ],
          ),
          if (_subTab == 0 && (billing?.invoices.isNotEmpty ?? false)) ...[
            const SizedBox(height: 10),
            Wrap(
              spacing: 8,
              runSpacing: 6,
              children: [
                for (final f in const [('all', 'All Invoices'), ('unpaid', 'Unpaid Only'), ('paid', 'Paid Only')])
                  ChoiceChip(
                    label: Text(f.$2, style: const TextStyle(fontSize: 12)),
                    selected: _invoiceStatusFilter == f.$1,
                    onSelected: (_) => setState(() => _invoiceStatusFilter = f.$1),
                  ),
              ],
            ),
          ],
          const SizedBox(height: 12),
          if (_loading && billing == null)
            const Padding(
              padding: EdgeInsets.all(36),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_error != null && billing == null)
            TactileCard(
              child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)),
            )
          else if (_subTab == 0) ...[
            Builder(
              builder: (context) {
                final invoices = (billing?.invoices ?? const <InvoiceItem>[]).where((inv) {
                  if (_invoiceStatusFilter == 'unpaid') return !inv.isPaid;
                  if (_invoiceStatusFilter == 'paid') return inv.isPaid;
                  return true;
                }).toList();
                if (invoices.isEmpty) {
                  return const TactileCard(
                    child: Padding(
                      padding: EdgeInsets.all(22),
                      child: Text('No invoices match this filter.', textAlign: TextAlign.center),
                    ),
                  );
                }
                return Column(
                  children: [
                    for (final inv in invoices)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: TactileCard(
                          onTap: () => _openInvoiceDetail(inv),
                          child: Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.all(10),
                                decoration: BoxDecoration(
                                  color: AppTheme.statusColor(inv.status).withValues(alpha: 0.14),
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: Icon(
                                  Icons.receipt_long_rounded,
                                  color: AppTheme.statusColor(inv.status),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      inv.invoiceNumber,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      'Issued ${inv.issueDate} • Due ${inv.dueDate}',
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(width: 8),
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.end,
                                children: [
                                  Text(
                                    '₹${inv.totalAmount.toStringAsFixed(0)}',
                                    style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 15),
                                  ),
                                  const SizedBox(height: 4),
                                  inv.isPaid
                                      ? const StatusPill(label: 'Paid', color: AppTheme.emerald)
                                      : GestureDetector(
                                          onTap: () => _startPayment(mode: 'invoice', invoiceId: inv.id),
                                          child: const StatusPill(label: 'Pay Now', color: AppTheme.amber),
                                        ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ),
                  ],
                );
              },
            ),
          ] else ...[
            if (billing == null || billing.payments.isEmpty)
              const TactileCard(
                child: Padding(
                  padding: EdgeInsets.all(22),
                  child: Text('No payment receipts recorded yet.', textAlign: TextAlign.center),
                ),
              )
            else
              for (final p in billing.payments)
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: TactileCard(
                    onTap: () => _openReceiptDetail(p),
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: AppTheme.emerald.withValues(alpha: 0.14),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: const Icon(Icons.verified_rounded, color: AppTheme.emerald),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                p.receiptNumber,
                                style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                '${p.date} • ${p.paymentMethod.toUpperCase()}',
                                style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                              ),
                            ],
                          ),
                        ),
                        Text(
                          '₹${p.amount.toStringAsFixed(0)}',
                          style: const TextStyle(
                            fontWeight: FontWeight.w900,
                            fontSize: 15.5,
                            color: AppTheme.emerald,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
          ],
        ],
      ),
    );
  }
}

class _InvoiceDetailSheet extends StatefulWidget {
  final CustomerAppState state;
  final InvoiceItem summary;

  const _InvoiceDetailSheet({required this.state, required this.summary});

  @override
  State<_InvoiceDetailSheet> createState() => _InvoiceDetailSheetState();
}

class _InvoiceDetailSheetState extends State<_InvoiceDetailSheet> {
  InvoiceItem? _detail;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final d = await widget.state.api.fetchInvoiceDetail(widget.summary.id);
      if (mounted) setState(() => _detail = d);
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    final inv = _detail ?? widget.summary;
    return SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    'Invoice ${inv.invoiceNumber}',
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900),
                  ),
                ),
                StatusPill(label: inv.status, color: AppTheme.statusColor(inv.status)),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              'Issued: ${inv.issueDate}  •  Due: ${inv.dueDate}',
              style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
            ),
            const SizedBox(height: 16),
            if (inv.items.isNotEmpty) ...[
              for (final li in inv.items)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 6),
                  child: Row(
                    children: [
                      Expanded(child: Text('${li.description} (x${li.quantity})')),
                      Text('₹${li.total.toStringAsFixed(2)}', style: const TextStyle(fontWeight: FontWeight.w700)),
                    ],
                  ),
                ),
              const Divider(height: 22),
            ],
            _AmountRow('Subtotal', '₹${inv.subtotal.toStringAsFixed(2)}'),
            _AmountRow('GST / Tax', '₹${inv.taxAmount.toStringAsFixed(2)}'),
            const Divider(height: 18),
            _AmountRow('Grand Total', '₹${inv.totalAmount.toStringAsFixed(2)}', bold: true),
            const SizedBox(height: 16),
            OutlinedButton.icon(
              onPressed: () => launchUrl(
                widget.state.api.printableInvoiceUrl(inv.id),
                mode: LaunchMode.externalApplication,
              ),
              icon: const Icon(Icons.print_rounded, size: 18),
              label: const Text('Open Printable GST Invoice'),
            ),
          ],
        ),
      ),
    );
  }
}

class _ReceiptDetailSheet extends StatefulWidget {
  final CustomerAppState state;
  final PaymentItem summary;

  const _ReceiptDetailSheet({required this.state, required this.summary});

  @override
  State<_ReceiptDetailSheet> createState() => _ReceiptDetailSheetState();
}

class _ReceiptDetailSheetState extends State<_ReceiptDetailSheet> {
  Map<String, dynamic>? _receipt;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final d = await widget.state.api.fetchReceiptDetail(widget.summary.id);
      if (mounted) setState(() => _receipt = (d['receipt'] as Map<String, dynamic>?) ?? const {});
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    final p = widget.summary;
    final rec = _receipt;
    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                const Icon(Icons.verified_rounded, color: AppTheme.emerald, size: 28),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'Payment Receipt ${p.receiptNumber}',
                    style: const TextStyle(fontSize: 17.5, fontWeight: FontWeight.w900),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            _AmountRow('Amount Paid', '₹${p.amount.toStringAsFixed(2)}', bold: true),
            _AmountRow('Payment Date', (rec?['date'] ?? p.date).toString()),
            _AmountRow('Method', (rec?['payment_method'] ?? p.paymentMethod).toString().toUpperCase()),
            if ((rec?['reference_number'] ?? p.referenceNumber) != null)
              _AmountRow('Reference ID', (rec?['reference_number'] ?? p.referenceNumber).toString()),
            if (rec?['customer_name'] != null)
              _AmountRow('Subscriber', rec!['customer_name'].toString()),
            const SizedBox(height: 16),
            OutlinedButton.icon(
              onPressed: () => launchUrl(
                widget.state.api.printableReceiptUrl(p.id),
                mode: LaunchMode.externalApplication,
              ),
              icon: const Icon(Icons.print_rounded, size: 18),
              label: const Text('Open Printable Official Receipt'),
            ),
          ],
        ),
      ),
    );
  }
}

class _AmountRow extends StatelessWidget {
  final String label;
  final String value;
  final bool bold;

  const _AmountRow(this.label, this.value, {this.bold = false});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: TextStyle(
              fontWeight: bold ? FontWeight.w800 : FontWeight.w500,
              color: bold ? AppTheme.textOf(context) : AppTheme.mutedOf(context),
            ),
          ),
          Text(
            value,
            style: TextStyle(
              fontWeight: bold ? FontWeight.w900 : FontWeight.w700,
              fontSize: bold ? 16 : 13.5,
            ),
          ),
        ],
      ),
    );
  }
}
