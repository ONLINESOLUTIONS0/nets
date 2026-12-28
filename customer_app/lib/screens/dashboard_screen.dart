import 'dart:async';
import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/app_theme.dart';
import '../models/customer_models.dart';
import '../services/abs_tune_service.dart';
import '../state/customer_app_state.dart';
import '../widgets/app_update_sheet.dart';
import '../widgets/native_ui.dart';
import '../widgets/usage_bar_chart.dart';
import 'billing_screen.dart';
import 'plans_screen.dart';
import 'settings_screen.dart';
import 'support_screen.dart';
import 'usage_screen.dart';
import 'wifi_screen.dart';

class CustomerShellScreen extends StatefulWidget {
  final CustomerAppState state;
  final int initialTab;
  final bool enableLivePolling;

  const CustomerShellScreen({
    super.key,
    required this.state,
    this.initialTab = 0,
    this.enableLivePolling = true,
  });

  @override
  State<CustomerShellScreen> createState() => _CustomerShellScreenState();
}

class _CustomerShellScreenState extends State<CustomerShellScreen> {
  late int _tabIndex;
  Timer? _liveTimer;
  bool _livePollInFlight = false;

  @override
  void initState() {
    super.initState();
    _tabIndex = widget.initialTab.clamp(0, 4);
    if (widget.state.dashboard == null && widget.state.isLoggedIn) {
      widget.state.refreshDashboard().catchError((_) {});
    }
    if (widget.enableLivePolling) {
      _liveTimer = Timer.periodic(const Duration(seconds: 4), (_) {
        if (mounted && (_tabIndex == 0 || _tabIndex == 1) && widget.state.isLoggedIn) {
          _pollLiveSpeed();
        }
      });
    }
  }

  Future<void> _pollLiveSpeed() async {
    if (_livePollInFlight) return;
    _livePollInFlight = true;
    try {
      await widget.state.refreshLiveSpeedSilently();
    } finally {
      _livePollInFlight = false;
    }
  }

  @override
  void dispose() {
    _liveTimer?.cancel();
    super.dispose();
  }

  void _selectTab(int idx) {
    if (idx < 0 || idx > 4) return;
    setState(() => _tabIndex = idx);
    if ((idx == 0 || idx == 1) && widget.enableLivePolling && widget.state.isLoggedIn) {
      unawaited(_pollLiveSpeed());
    }
  }

  void _showNotificationsSheet() {
    final dash = widget.state.dashboard;
    final due = dash?.billingSummary.unpaidTotal ?? 0;
    final days = dash?.customer.daysRemaining;
    final tickets = dash?.openTicketsCount ?? 0;

    if (widget.state.absTuneEnabled && (due > 0 || (days != null && days <= 7))) {
      AbsTuneService.playTune();
    }

    showModalBottomSheet<void>(
      context: context,
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text(
                'Account Alerts & Notices',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.w900),
              ),
              const SizedBox(height: 12),
              if (due > 0)
                ListTile(
                  leading: const Icon(Icons.receipt_long_rounded, color: AppTheme.amber),
                  title: Text('Unpaid Dues: ₹${due.toStringAsFixed(0)}'),
                  subtitle: const Text('Tap Billing to pay securely via UPI/Card.'),
                  onTap: () {
                    Navigator.of(ctx).pop();
                    _selectTab(2);
                  },
                ),
              if (days != null && days <= 7)
                ListTile(
                  leading: Icon(
                    Icons.event_busy_rounded,
                    color: days <= 3 ? AppTheme.crimson : AppTheme.amber,
                  ),
                  title: Text(
                    days < 0
                        ? 'Plan Expired'
                        : (days == 0
                            ? 'Plan expires today!'
                            : (days == 1
                                ? 'Plan expires tomorrow!'
                                : (days == 7 ? 'Plan expiring in 1 week (7 days)' : 'Plan expiring in $days days'))),
                  ),
                  subtitle: const Text(
                    'Phone & WhatsApp/SMS reminders active at 7, 3, 2 & 1 day before expiry.',
                  ),
                  onTap: () {
                    Navigator.of(ctx).pop();
                    _selectTab(2);
                  },
                ),
              if (tickets > 0)
                ListTile(
                  leading: const Icon(Icons.support_agent_rounded, color: AppTheme.cyan),
                  title: Text('$tickets Open Support Ticket(s)'),
                  subtitle: const Text('Tap to view staff replies and live status.'),
                  onTap: () {
                    Navigator.of(ctx).pop();
                    _selectTab(4);
                  },
                ),
              if (due <= 0 && (days == null || days > 7) && tickets == 0)
                const ListTile(
                  leading: Icon(Icons.check_circle_outline_rounded, color: AppTheme.emerald),
                  title: Text('All Good! No urgent alerts.'),
                  subtitle: Text('Scheduled reminders active 7, 3, 2 & 1 day before plan expiry.'),
                ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final c = widget.state.customer;
    final dash = widget.state.dashboard;
    final firstName = (c?.fullName ?? 'Subscriber').split(' ').first;
    final openTickets = dash?.openTicketsCount ?? 0;
    final hasAlert = (dash?.billingSummary.unpaidTotal ?? 0) > 0 ||
        (c?.daysRemaining != null && c!.daysRemaining! <= 7);

    final tabTitles = const [
      'Home',
      'Usage & Speed',
      'Billing & Bills',
      'Wi-Fi Controls',
      'Support Helpdesk',
    ];

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (didPop) return;
        if (_tabIndex != 0) {
          setState(() => _tabIndex = 0);
        } else {
          SystemNavigator.pop();
        }
      },
      child: Scaffold(
        appBar: AppBar(
          title: _tabIndex == 0
              ? Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Hi, $firstName',
                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900),
                    ),
                    Text(
                      c?.area != null ? '${c!.companyName} • ${c.area}' : (c?.companyName ?? 'ABSNET Customer'),
                      style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                    ),
                  ],
                )
              : Text(tabTitles[_tabIndex]),
          actions: [
            if (widget.state.availableUpdate != null)
              IconButton(
                tooltip: 'Update Available',
                onPressed: () => showModalBottomSheet<void>(
                  context: context,
                  isScrollControlled: true,
                  builder: (_) => AppUpdateSheet(initialRelease: widget.state.availableUpdate),
                ),
                icon: const Icon(Icons.system_update_rounded, color: AppTheme.emerald),
              ),
            IconButton(
              tooltip: 'Alerts',
              onPressed: _showNotificationsSheet,
              icon: Badge(
                isLabelVisible: hasAlert,
                smallSize: 8,
                child: const Icon(Icons.notifications_none_rounded),
              ),
            ),
            IconButton(
              key: const ValueKey('open_settings_btn'),
              tooltip: 'Settings & Profile',
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => SettingsScreen(state: widget.state)),
              ),
              icon: const Icon(Icons.settings_outlined),
            ),
          ],
        ),
        body: IndexedStack(
          index: _tabIndex,
          children: [
            _HomeDashboardBody(state: widget.state, onNavigateTab: _selectTab),
            UsageScreen(state: widget.state),
            BillingScreen(state: widget.state),
            WifiScreen(state: widget.state),
            SupportScreen(state: widget.state),
          ],
        ),
        bottomNavigationBar: NavigationBar(
          selectedIndex: _tabIndex,
          onDestinationSelected: _selectTab,
          destinations: [
            const NavigationDestination(
              icon: Icon(Icons.home_outlined),
              selectedIcon: Icon(Icons.home_rounded, color: AppTheme.cyan),
              label: 'Home',
            ),
            const NavigationDestination(
              icon: Icon(Icons.bar_chart_outlined),
              selectedIcon: Icon(Icons.bar_chart_rounded, color: AppTheme.cyan),
              label: 'Usage',
            ),
            const NavigationDestination(
              icon: Icon(Icons.receipt_long_outlined),
              selectedIcon: Icon(Icons.receipt_long_rounded, color: AppTheme.cyan),
              label: 'Billing',
            ),
            const NavigationDestination(
              icon: Icon(Icons.wifi_outlined),
              selectedIcon: Icon(Icons.wifi_rounded, color: AppTheme.cyan),
              label: 'Wi-Fi',
            ),
            NavigationDestination(
              icon: Badge(
                isLabelVisible: openTickets > 0,
                label: Text('$openTickets'),
                child: const Icon(Icons.support_agent_outlined),
              ),
              selectedIcon: Badge(
                isLabelVisible: openTickets > 0,
                label: Text('$openTickets'),
                child: const Icon(Icons.support_agent_rounded, color: AppTheme.cyan),
              ),
              label: 'Support',
            ),
          ],
        ),
      ),
    );
  }
}

class _HomeDashboardBody extends StatelessWidget {
  final CustomerAppState state;
  final ValueChanged<int> onNavigateTab;

  const _HomeDashboardBody({
    required this.state,
    required this.onNavigateTab,
  });

  String _validityBadge(CustomerProfile? c) {
    final days = c?.daysRemaining;
    if (days == null) return c?.status ?? 'Active';
    if (days < 0) return 'Expired ${days.abs()}d ago';
    if (days == 0) return 'Expires Today';
    return '$days days left';
  }

  @override
  Widget build(BuildContext context) {
    final dash = state.dashboard;
    final c = dash?.customer ?? state.customer;
    final speed = dash?.speed;
    final usage = dash?.usageMonth;
    final billing = dash?.billingSummary;
    final spark = dash?.sparkline7d ?? const <SparklinePoint>[];
    final ads = dash?.advertisements ?? const <PromoAd>[];

    final daysLeft = c?.daysRemaining;
    final validityColor = daysLeft == null
        ? AppTheme.emerald
        : (daysLeft < 0 ? AppTheme.crimson : (daysLeft <= 3 ? AppTheme.amber : AppTheme.emerald));

    final unpaid = billing?.unpaidTotal ?? 0;
    final showDueBanner = unpaid > 0 || (c?.isExpired ?? false) || (c?.isExpiringSoon ?? false);

    return RefreshIndicator(
      onRefresh: state.refreshDashboard,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 28),
        children: [
          TactileCard(
            gradient: AppTheme.heroGradient,
            borderColor: AppTheme.cyan.withValues(alpha: 0.4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    StatusPill(
                      label: (dash?.isOnline ?? false) ? 'ONLINE' : 'STANDBY',
                      color: (dash?.isOnline ?? false) ? AppTheme.emerald : AppTheme.amber,
                      icon: Icons.circle,
                    ),
                    const SizedBox(width: 8),
                    StatusPill(
                      label: c?.connectionType ?? 'Optical Fiber',
                      color: AppTheme.cyan,
                    ),
                    const Spacer(),
                    StatusPill(
                      label: _validityBadge(c),
                      color: validityColor,
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                Text(
                  c?.planName ?? 'ABSNET Broadband Plan',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 22,
                    fontWeight: FontWeight.w900,
                    letterSpacing: -0.3,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  '↓ ${(c?.downloadMbps ?? 100).toStringAsFixed(0)} Mbps Download  •  ↑ ${(c?.uploadMbps ?? 100).toStringAsFixed(0)} Mbps Upload'
                  '${c?.expiryDate != null ? '  •  Valid till ${c!.expiryDate}' : ''}',
                  style: const TextStyle(color: Colors.white70, fontSize: 12.5),
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: () => onNavigateTab(2),
                        icon: const Icon(Icons.bolt_rounded, size: 18),
                        label: Text(
                          unpaid > 0
                              ? 'Pay ₹${unpaid.toStringAsFixed(0)}'
                              : 'Recharge ₹${(billing?.renewalTotal ?? c?.monthlyPrice ?? 0).toStringAsFixed(0)}',
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(
                          foregroundColor: Colors.white,
                          side: const BorderSide(color: Colors.white24),
                        ),
                        onPressed: () => Navigator.of(context).push(
                          MaterialPageRoute(builder: (_) => PlansScreen(state: state)),
                        ),
                        icon: const Icon(Icons.upgrade_rounded, size: 18),
                        label: const Text('Upgrade Plan'),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          if (showDueBanner) ...[
            const SizedBox(height: 12),
            TactileCard(
              borderColor: AppTheme.amber.withValues(alpha: 0.6),
              backgroundColor: AppTheme.amber.withValues(alpha: 0.1),
              onTap: () => onNavigateTab(2),
              child: Row(
                children: [
                  const Icon(Icons.warning_amber_rounded, color: AppTheme.amber, size: 26),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          unpaid > 0 ? 'Pending Bill: ₹${unpaid.toStringAsFixed(0)}' : 'Plan Renewal Attention',
                          style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                        ),
                        Text(
                          unpaid > 0
                              ? 'Tap here to pay instantly via UPI, Cards, or NetBanking.'
                              : 'Renew before expiry to keep seamless connectivity.',
                          style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                        ),
                      ],
                    ),
                  ),
                  const StatusPill(label: 'Pay Now', color: AppTheme.amber),
                ],
              ),
            ),
          ],
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: TactileCard(
                  onTap: () => onNavigateTab(1),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const SectionEyebrow(title: 'Live Router Speed'),
                      const SizedBox(height: 10),
                      Text(
                        speed?.formattedDownload ?? '0 Kbps',
                        style: const TextStyle(
                          fontSize: 20,
                          fontWeight: FontWeight.w900,
                          color: AppTheme.cyan,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        '↑ ${speed?.formattedUpload ?? '0 Kbps'} • ${(speed?.pingMs ?? 0) > 0 ? '${speed!.pingMs} ms' : ((dash?.isOnline ?? false) ? 'Online' : 'Standby')}',
                        style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                      ),
                      const SizedBox(height: 10),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(6),
                        child: LinearProgressIndicator(
                          value: ((speed?.utilizationPercent ?? 0) / 100).clamp(0.05, 1.0),
                          minHeight: 6,
                          color: AppTheme.cyan,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: TactileCard(
                  onTap: () => onNavigateTab(1),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const SectionEyebrow(title: 'This Month'),
                      const SizedBox(height: 10),
                      Text(
                        '${(usage?.totalGb ?? 0).toStringAsFixed(1)} GB',
                        style: const TextStyle(
                          fontSize: 20,
                          fontWeight: FontWeight.w900,
                          color: AppTheme.indigo,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        '↓ ${(usage?.downloadGb ?? 0).toStringAsFixed(1)}  •  ↑ ${(usage?.uploadGb ?? 0).toStringAsFixed(1)} GB',
                        style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                      ),
                      const SizedBox(height: 10),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(6),
                        child: LinearProgressIndicator(
                          value: usage?.dataLimitGb != null && usage!.dataLimitGb! > 0
                              ? (usage.totalGb / usage.dataLimitGb!).clamp(0.05, 1.0)
                              : 0.42,
                          minHeight: 6,
                          color: AppTheme.indigo,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          TactileCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                SectionEyebrow(
                  title: '7-Day Usage Activity',
                  trailing: TextButton(
                    onPressed: () => onNavigateTab(1),
                    child: const Text('Full Usage →', style: TextStyle(fontSize: 12)),
                  ),
                ),
                const SizedBox(height: 8),
                UsageBarChart(
                  height: 145,
                  labels: spark.map((e) => e.label).toList(),
                  downloadGb: spark.map((e) => e.downloadGb).toList(),
                  uploadGb: spark.map((e) => e.uploadGb).toList(),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          TactileCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const SectionEyebrow(title: 'Quick Services'),
                const SizedBox(height: 12),
                GridView.count(
                  crossAxisCount: 3,
                  mainAxisSpacing: 10,
                  crossAxisSpacing: 10,
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  childAspectRatio: 1.08,
                  children: [
                    _QuickTile(
                      icon: Icons.layers_rounded,
                      label: 'Our Plans',
                      color: AppTheme.cyan,
                      onTap: () => Navigator.of(context).push(
                        MaterialPageRoute(builder: (_) => PlansScreen(state: state)),
                      ),
                    ),
                    _QuickTile(
                      icon: Icons.speed_rounded,
                      label: 'Speed Test',
                      color: AppTheme.emerald,
                      onTap: () => onNavigateTab(1),
                    ),
                    _QuickTile(
                      icon: Icons.router_rounded,
                      label: 'Wi-Fi Setup',
                      color: AppTheme.indigo,
                      onTap: () => onNavigateTab(3),
                    ),
                    _QuickTile(
                      icon: Icons.receipt_rounded,
                      label: 'Bills & Pay',
                      color: AppTheme.amber,
                      onTap: () => onNavigateTab(2),
                    ),
                    _QuickTile(
                      icon: Icons.headset_mic_rounded,
                      label: 'Helpdesk',
                      color: AppTheme.crimson,
                      onTap: () => onNavigateTab(4),
                    ),
                    _QuickTile(
                      icon: Icons.chat_rounded,
                      label: 'WhatsApp',
                      color: AppTheme.emerald,
                      onTap: () async {
                        final rawPhone = (c?.whatsappPhone ?? c?.supportPhone ?? '7006706169')
                            .replaceAll(RegExp(r'[^0-9]'), '');
                        final num10 = rawPhone.length >= 10 ? rawPhone.substring(rawPhone.length - 10) : rawPhone;
                        final uri = Uri.parse(
                          'https://wa.me/91$num10?text=${Uri.encodeComponent('Hi ABSNET Support, my username is ${c?.username ?? ''} (${c?.fullName ?? ''}).')}',
                        );
                        await launchUrl(uri, mode: LaunchMode.externalApplication);
                      },
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          TactileCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const SectionEyebrow(title: 'Connection Overview'),
                const SizedBox(height: 10),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    StatusPill(
                      label: 'IP: ${c?.staticIp ?? c?.publicIp ?? 'Dynamic'}',
                      color: AppTheme.cyan,
                    ),
                    StatusPill(
                      label: 'Gateway: ${c?.routerName ?? 'Core Gateway'}',
                      color: AppTheme.indigo,
                    ),
                    if (c?.fatCode != null)
                      StatusPill(label: 'FAT: ${c!.fatCode!}', color: AppTheme.emerald),
                    if (c?.ontRxPower != null)
                      StatusPill(
                        label: 'RX: ${c!.ontRxPower!}',
                        color: AppTheme.opticalColor(c.ontRxPower),
                      ),
                  ],
                ),
              ],
            ),
          ),
          if (ads.isNotEmpty) ...[
            const SizedBox(height: 14),
            const SectionEyebrow(title: 'ABSNET Offers & Announcements'),
            const SizedBox(height: 10),
            SizedBox(
              height: 124,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: ads.length,
                separatorBuilder: (_, _) => const SizedBox(width: 12),
                itemBuilder: (ctx, i) {
                  final ad = ads[i];
                  return SizedBox(
                    width: 270,
                    child: TactileCard(
                      gradient: AppTheme.heroGradient,
                      onTap: () async {
                        if (ad.linkUrl != null && ad.linkUrl!.isNotEmpty) {
                          final uri = Uri.tryParse(ad.linkUrl!);
                          if (uri != null) {
                            await launchUrl(uri, mode: LaunchMode.externalApplication);
                          }
                        }
                      },
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Text(
                            ad.title,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.w800,
                              fontSize: 14.5,
                            ),
                          ),
                          const SizedBox(height: 5),
                          Text(
                            ad.description,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(color: Colors.white70, fontSize: 12),
                          ),
                        ],
                      ),
                    ),
                  );
                },
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _QuickTile extends StatelessWidget {
  final IconData icon;
  final String label;
  final Color color;
  final VoidCallback onTap;

  const _QuickTile({
    required this.icon,
    required this.label,
    required this.color,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      borderRadius: BorderRadius.circular(14),
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.all(10),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.08),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: color.withValues(alpha: 0.22)),
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, color: color, size: 24),
            const SizedBox(height: 7),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700),
            ),
          ],
        ),
      ),
    );
  }
}
