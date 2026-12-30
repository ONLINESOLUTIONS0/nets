import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/customer_models.dart';
import '../state/customer_app_state.dart';
import '../widgets/native_ui.dart';
import 'checkout_screen.dart';

class PlansScreen extends StatefulWidget {
  final CustomerAppState state;
  final bool embedded;

  const PlansScreen({
    super.key,
    required this.state,
    this.embedded = false,
  });

  @override
  State<PlansScreen> createState() => _PlansScreenState();
}

class _PlansScreenState extends State<PlansScreen> {
  bool _loading = false;
  String? _error;
  String _selectedCategory = 'All';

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
      await Future.wait([
        widget.state.refreshPlans(),
        if (widget.state.billing == null) widget.state.refreshBilling(),
      ]);
    } catch (e) {
      _error = e.toString();
    }
    if (mounted) setState(() => _loading = false);
  }

  Future<void> _payForPlan(PlanItem plan) async {
    final gateways = widget.state.billing?.summary.enabledGatewayKeys ?? const [];
    if (gateways.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Online payment gateway is currently disabled. Submit a Plan Change Request instead.'),
          backgroundColor: AppTheme.amber,
        ),
      );
      return;
    }

    String chosenGateway = gateways.first;
    if (gateways.length > 1) {
      final picked = await showModalBottomSheet<String>(
        context: context,
        builder: (ctx) => SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 8, 20, 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  'Choose Payment Gateway',
                  style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: AppTheme.textOf(ctx)),
                ),
                const SizedBox(height: 6),
                Text(
                  '${plan.planName} • ₹${plan.totalWithGst.toStringAsFixed(2)} (incl. GST)',
                  style: TextStyle(fontSize: 13, color: AppTheme.mutedOf(ctx)),
                ),
                const SizedBox(height: 14),
                for (final g in gateways)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: ElevatedButton.icon(
                      onPressed: () => Navigator.of(ctx).pop(g),
                      icon: const Icon(Icons.account_balance_wallet_outlined),
                      label: Text('Pay via ${g.toUpperCase()}'),
                    ),
                  ),
              ],
            ),
          ),
        ),
      );
      if (picked == null) return;
      chosenGateway = picked;
    }

    if (!mounted) return;
    try {
      final order = await widget.state.api.createPaymentOrder(
        mode: 'recharge',
        planId: plan.id,
        gateway: chosenGateway,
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

  Future<void> _requestChange(PlanItem plan) async {
    final res = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _RequestPlanSheet(state: widget.state, plan: plan),
    );
    if (!mounted || res == null) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(res), backgroundColor: AppTheme.emerald),
    );
    widget.state.refreshTickets().catchError((_) {});
  }

  @override
  Widget build(BuildContext context) {
    final allPlans = widget.state.plans;
    final categories = <String>{'All', ...allPlans.map((p) => p.category)}.toList();
    final filtered = _selectedCategory == 'All'
        ? allPlans
        : allPlans.where((p) => p.category == _selectedCategory).toList();

    final body = RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 28),
        children: [
          Builder(
            builder: (context) {
              final c = widget.state.customer;
              if (c == null) return const SizedBox.shrink();
              return Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: TactileCard(
                  gradient: AppTheme.heroGradient,
                  borderColor: const Color(0xFF1E3A8A),
                  padding: const EdgeInsets.all(16),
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
                                  'CURRENT ACTIVE PLAN',
                                  style: TextStyle(
                                    color: Color(0xFFBAE6FD),
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w800,
                                    letterSpacing: 0.7,
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  c.planName ?? 'ABSNET Broadband Plan',
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 19,
                                    fontWeight: FontWeight.w900,
                                    letterSpacing: -0.3,
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  '${c.connectionType} • ↓ ${c.downloadMbps.toStringAsFixed(0)} / ↑ ${c.uploadMbps.toStringAsFixed(0)} Mbps',
                                  style: const TextStyle(
                                    color: Color(0xFFDBEAFE),
                                    fontSize: 12.5,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              Text(
                                '₹${c.monthlyPrice.toStringAsFixed(0)}/mo',
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 18,
                                  fontWeight: FontWeight.w900,
                                ),
                              ),
                              if (c.expiryDate != null) ...[
                                const SizedBox(height: 3),
                                Text(
                                  'Valid till ${c.expiryDate}',
                                  style: const TextStyle(color: Color(0xFFBAE6FD), fontSize: 11),
                                ),
                              ],
                            ],
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
          if (categories.length > 1) ...[
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    for (final c in categories)
                      Padding(
                        padding: const EdgeInsets.only(right: 8),
                        child: ChoiceChip(
                          label: Text(c),
                          selected: _selectedCategory == c,
                          onSelected: (_) => setState(() => _selectedCategory = c),
                        ),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
            ],
            if (_loading && allPlans.isEmpty)
              const Padding(
                padding: EdgeInsets.all(40),
                child: Center(child: CircularProgressIndicator()),
              )
            else if (_error != null && allPlans.isEmpty)
              TactileCard(
                child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)),
              )
            else if (filtered.isEmpty)
              const TactileCard(
                child: Padding(
                  padding: EdgeInsets.all(24),
                  child: Text('No plans available in this category.', textAlign: TextAlign.center),
                ),
              )
            else
              for (final p in filtered)
                Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: TactileCard(
                    borderColor: p.isCurrent
                        ? AppTheme.emerald.withValues(alpha: 0.7)
                        : AppTheme.borderOf(context),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      Flexible(
                                        child: Text(
                                          p.planName,
                                          style: const TextStyle(
                                            fontSize: 16.5,
                                            fontWeight: FontWeight.w900,
                                          ),
                                        ),
                                      ),
                                      if (p.isCurrent) ...[
                                        const SizedBox(width: 8),
                                        const StatusPill(
                                          label: 'Current Plan',
                                          color: AppTheme.emerald,
                                        ),
                                      ],
                                    ],
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    '${p.category} • ${p.durationMonths} Month${p.durationMonths > 1 ? 's' : ''} • ${p.dataLimit != null ? '${p.dataLimit!.toStringAsFixed(0)} GB Cap' : 'Unlimited Data'}',
                                    style: TextStyle(
                                      fontSize: 12,
                                      color: AppTheme.mutedOf(context),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            Column(
                              crossAxisAlignment: CrossAxisAlignment.end,
                              children: [
                                Text(
                                  '₹${p.monthlyPrice.toStringAsFixed(0)}',
                                  style: const TextStyle(
                                    fontSize: 20,
                                    fontWeight: FontWeight.w900,
                                    color: AppTheme.cyan,
                                  ),
                                ),
                                Text(
                                  '+ ${p.gstPercent.toStringAsFixed(0)}% GST (₹${p.totalWithGst.toStringAsFixed(0)})',
                                  style: TextStyle(fontSize: 10.5, color: AppTheme.mutedOf(context)),
                                ),
                              ],
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            StatusPill(
                              label: '↓ ${p.downloadMbps.toStringAsFixed(0)} Mbps',
                              color: AppTheme.cyan,
                            ),
                            const SizedBox(width: 8),
                            StatusPill(
                              label: '↑ ${p.uploadMbps.toStringAsFixed(0)} Mbps',
                              color: AppTheme.indigo,
                            ),
                            if (p.burstDownload != null && p.burstDownload! > 0) ...[
                              const SizedBox(width: 8),
                              StatusPill(
                                label: 'Burst ${p.burstDownload!.toStringAsFixed(0)}M',
                                color: AppTheme.amber,
                              ),
                            ],
                          ],
                        ),
                        const SizedBox(height: 8),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: [
                            StatusPill(
                              label: p.dataLimit != null
                                  ? '${p.dataLimit!.toStringAsFixed(0)} GB Data'
                                  : 'True Unlimited Data',
                              color: AppTheme.emerald,
                            ),
                            StatusPill(
                              label: '24x7 Priority Care',
                              color: AppTheme.indigo,
                            ),
                          ],
                        ),
                        if (p.description != null && p.description!.isNotEmpty) ...[
                          const SizedBox(height: 10),
                          Text(
                            p.description!,
                            style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
                          ),
                        ],
                        const SizedBox(height: 14),
                        Row(
                          children: [
                            Expanded(
                              child: ElevatedButton.icon(
                                onPressed: () => _payForPlan(p),
                                icon: const Icon(Icons.flash_on_rounded, size: 18),
                                label: Text(p.isCurrent ? 'Renew Now' : 'Pay & Switch'),
                              ),
                            ),
                            if (!p.isCurrent) ...[
                              const SizedBox(width: 10),
                              Expanded(
                                child: OutlinedButton.icon(
                                  onPressed: () => _requestChange(p),
                                  icon: const Icon(Icons.swap_horiz_rounded, size: 18),
                                  label: const Text('Request Change'),
                                ),
                              ),
                            ],
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
          ],
      ),
    );

    if (widget.embedded) {
      return body;
    }

    return Scaffold(
      appBar: AppBar(title: const Text('Broadband Plans & Upgrades')),
      body: body,
    );
  }
}

class _RequestPlanSheet extends StatefulWidget {
  final CustomerAppState state;
  final PlanItem plan;

  const _RequestPlanSheet({required this.state, required this.plan});

  @override
  State<_RequestPlanSheet> createState() => _RequestPlanSheetState();
}

class _RequestPlanSheetState extends State<_RequestPlanSheet> {
  final _notesCtrl = TextEditingController();
  bool _submitting = false;
  String? _err;

  @override
  void dispose() {
    _notesCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    setState(() {
      _submitting = true;
      _err = null;
    });
    try {
      final msg = await widget.state.api.requestPlanChange(
        widget.plan.id,
        notes: _notesCtrl.text.trim(),
      );
      if (!mounted) return;
      Navigator.of(context).pop(msg);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _submitting = false;
        _err = e.toString();
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final inset = MediaQuery.viewInsetsOf(context).bottom;
    return SafeArea(
      child: Padding(
        padding: EdgeInsets.fromLTRB(20, 8, 20, inset + 22),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              'Request Change to ${widget.plan.planName}',
              style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: AppTheme.textOf(context)),
            ),
            const SizedBox(height: 6),
            Text(
              '${widget.plan.downloadMbps.toStringAsFixed(0)} Mbps • ₹${widget.plan.totalWithGst.toStringAsFixed(0)} incl. GST',
              style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
            ),
            const SizedBox(height: 14),
            if (_err != null) ...[
              Text(_err!, style: const TextStyle(color: AppTheme.crimson, fontSize: 12.5)),
              const SizedBox(height: 8),
            ],
            TextField(
              controller: _notesCtrl,
              maxLines: 3,
              decoration: const InputDecoration(
                labelText: 'Optional scheduling notes',
                hintText: 'e.g. Activate from next billing cycle',
              ),
            ),
            const SizedBox(height: 14),
            ElevatedButton(
              onPressed: _submitting ? null : _submit,
              child: Text(_submitting ? 'Submitting...' : 'Submit Plan Request'),
            ),
          ],
        ),
      ),
    );
  }
}
