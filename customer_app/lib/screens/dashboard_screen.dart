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
import '../widgets/promo_ad_popup.dart';
import '../widgets/speedometer_gauge.dart';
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
  bool _wifiPollInFlight = false;
  int _pollTick = 0;

  @override
  void initState() {
    super.initState();
    _tabIndex = widget.initialTab.clamp(0, 5);
    if (widget.state.dashboard == null && widget.state.isLoggedIn) {
      widget.state.refreshDashboard().catchError((_) {});
    }
    if (widget.enableLivePolling && widget.state.wifi == null && widget.state.isLoggedIn) {
      unawaited(widget.state.refreshWifiSilently());
    }
    if (widget.enableLivePolling) {
      _liveTimer = Timer.periodic(const Duration(seconds: 4), (_) {
        if (!mounted || !widget.state.isLoggedIn) return;
        _pollTick++;
        if (_tabIndex == 0 || _tabIndex == 1) {
          _pollLiveSpeed();
        }
        if (_tabIndex == 4 || (_tabIndex == 0 && _pollTick % 2 == 0)) {
          _pollLiveWifi();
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

  Future<void> _pollLiveWifi() async {
    if (_wifiPollInFlight) return;
    _wifiPollInFlight = true;
    try {
      await widget.state.refreshWifiSilently();
    } finally {
      _wifiPollInFlight = false;
    }
  }

  List<PromoAd> get _popupAds {
    final ads = widget.state.dashboard?.advertisements ?? const <PromoAd>[];
    final filtered = ads
        .where((a) => a.hasImage && !widget.state.dismissedAdIds.contains(a.id))
        .toList();
    filtered.sort(
      (a, b) => (b.position == 'popup' ? 1 : 0).compareTo(a.position == 'popup' ? 1 : 0),
    );
    return filtered;
  }

  @override
  void dispose() {
    _liveTimer?.cancel();
    super.dispose();
  }

  void _selectTab(int idx) {
    if (idx < 0 || idx > 5) return;
    setState(() => _tabIndex = idx);
    if ((idx == 0 || idx == 1) && widget.enableLivePolling && widget.state.isLoggedIn) {
      unawaited(_pollLiveSpeed());
    }
    if ((idx == 4 || idx == 0) && widget.enableLivePolling && widget.state.isLoggedIn) {
      unawaited(_pollLiveWifi());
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
                    _selectTab(3);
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
                    _selectTab(3);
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
      'Plans & Upgrades',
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
          bottom: PreferredSize(
            preferredSize: const Size.fromHeight(1),
            child: Container(height: 1, color: AppTheme.borderOf(context)),
          ),
          title: _tabIndex == 0
              ? Row(
                  children: [
                    Container(
                      width: 36,
                      height: 36,
                      decoration: BoxDecoration(
                        color: AppTheme.indigo.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(11),
                        border: Border.all(color: AppTheme.indigo.withValues(alpha: 0.25)),
                      ),
                      alignment: Alignment.center,
                      child: Text(
                        firstName.isNotEmpty ? firstName[0].toUpperCase() : 'A',
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.isDark(context) ? const Color(0xFFA5B4FC) : AppTheme.indigo,
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Hi, $firstName',
                            style: TextStyle(
                              fontSize: 17,
                              fontWeight: FontWeight.w700,
                              letterSpacing: -0.3,
                              color: AppTheme.textOf(context),
                            ),
                          ),
                          Text(
                            c?.area != null ? '${c!.companyName} • ${c.area}' : (c?.companyName ?? 'ABSNET Customer'),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w500,
                              color: AppTheme.mutedOf(context),
                            ),
                          ),
                        ],
                      ),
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
        body: ListenableBuilder(
          listenable: widget.state,
          builder: (context, _) {
            final popupAds = _popupAds;
            final showPopup = !widget.state.promoPopupDismissed && popupAds.isNotEmpty;
            return Stack(
              children: [
                IndexedStack(
                  index: _tabIndex,
                  children: [
                    _HomeDashboardBody(state: widget.state, onNavigateTab: _selectTab),
                    UsageScreen(state: widget.state, onOpenPlans: () => _selectTab(2)),
                    PlansScreen(state: widget.state, embedded: true),
                    BillingScreen(state: widget.state, onOpenPlans: () => _selectTab(2)),
                    WifiScreen(state: widget.state),
                    SupportScreen(state: widget.state, onNavigateTab: _selectTab),
                  ],
                ),
                if (showPopup)
                  Positioned.fill(
                    child: PromoAdPopupOverlay(
                      ads: popupAds,
                      onDismiss: widget.state.dismissPromoPopup,
                    ),
                  ),
              ],
            );
          },
        ),
        bottomNavigationBar: Container(
          decoration: BoxDecoration(
            border: Border(top: BorderSide(color: AppTheme.borderOf(context))),
          ),
          child: NavigationBarTheme(
            data: const NavigationBarThemeData(
              labelTextStyle: WidgetStatePropertyAll(
                TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, overflow: TextOverflow.ellipsis),
              ),
            ),
            child: NavigationBar(
              selectedIndex: _tabIndex,
              onDestinationSelected: _selectTab,
              labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
              destinations: [
                const NavigationDestination(
                  icon: Icon(Icons.home_outlined),
                  selectedIcon: Icon(Icons.home_rounded, color: AppTheme.indigo),
                  label: 'Home',
                ),
                const NavigationDestination(
                  icon: Icon(Icons.bar_chart_outlined),
                  selectedIcon: Icon(Icons.bar_chart_rounded, color: AppTheme.indigo),
                  label: 'Usage',
                ),
                const NavigationDestination(
                  icon: Icon(Icons.layers_outlined),
                  selectedIcon: Icon(Icons.layers_rounded, color: AppTheme.indigo),
                  label: 'Plan',
                ),
                const NavigationDestination(
                  icon: Icon(Icons.receipt_long_outlined),
                  selectedIcon: Icon(Icons.receipt_long_rounded, color: AppTheme.indigo),
                  label: 'Billing',
                ),
                const NavigationDestination(
                  icon: Icon(Icons.wifi_outlined),
                  selectedIcon: Icon(Icons.wifi_rounded, color: AppTheme.indigo),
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
                    child: const Icon(Icons.support_agent_rounded, color: AppTheme.indigo),
                  ),
                  label: 'Support',
                ),
              ],
            ),
          ),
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
    final wifi = state.wifi;
    final c = dash?.customer ?? state.customer;
    final speed = dash?.speed;
    final usage = dash?.usageMonth;
    final billing = dash?.billingSummary;
    final spark = dash?.sparkline7d ?? const <SparklinePoint>[];
    final ads = dash?.advertisements ?? const <PromoAd>[];
    final ont = dash?.assignedOnt ?? wifi?.assignedOnt ?? AssignedOntInfo.fromProfileFallback(c);
    final ap = dash?.wirelessAp ?? wifi?.wirelessAp ?? WirelessApInfo.fromProfileFallback(c);
    final routerDev = dash?.router ?? wifi?.device;
    final connState = dash?.connectionState ?? wifi?.connectionState;
    final isWireless = (c?.isWireless ?? false) || ap != null;
    final isOnline = dash?.isOnline ?? false;
    final rxPower = ont?.rxPower ?? c?.ontRxPower;
    final fallbackRouterBadgeStatus = routerDev?.status ?? ont?.badgeStatus ?? 'unlinked';
    final routerBadgeStatus = (connState != null &&
            (connState.statusKey != 'unlinked' || fallbackRouterBadgeStatus == 'unlinked'))
        ? connState.statusKey
        : fallbackRouterBadgeStatus;
    final routerReasonLabel = connState?.reasonLabel ??
        switch (routerBadgeStatus.toLowerCase()) {
          'fiber_los' || 'los' => 'Fiber LOS',
          'power_issue' || 'power_fail' || 'dying_gasp' => 'Power Issue',
          'power_high' || 'weak_signal' => 'Power High',
          'ap_offline' => 'AP Offline',
          'rebooting' => 'Rebooting',
          'unlinked' => 'Not Linked',
          'online' || 'available' || 'connected' => 'Online & Active',
          _ => 'Router Offline',
        };
    final routerStatusColor = (routerBadgeStatus == 'power_high' ||
            routerBadgeStatus == 'rebooting' ||
            routerBadgeStatus == 'unlinked')
        ? AppTheme.amber
        : (isOnline && routerBadgeStatus != 'fiber_los' && routerBadgeStatus != 'power_issue'
            ? AppTheme.emerald
            : AppTheme.crimson);
    final friendlyRouterName = (routerDev?.model?.isNotEmpty == true)
        ? routerDev!.model!
        : (ont?.model?.isNotEmpty == true
            ? ont!.model!
            : (isWireless ? (ap?.name ?? 'Wireless CPE') : 'ABSNET Wi-Fi Router'));
    final routerSubtitle = connState != null
        ? '$friendlyRouterName • ${connState.reasonLabel}'
        : (routerDev != null
            ? (routerDev.isOnline ? '$friendlyRouterName Online' : '$friendlyRouterName Offline')
            : (ont != null
                ? (ont.isOnline ? '$friendlyRouterName Connected' : '$friendlyRouterName Offline')
                : 'Router Setup Pending'));
    final activeHostCount = wifi?.hosts.where((h) => h.active && !h.blocked).length ?? 0;
    final fiberHealthLabel = (rxPower != null && rxPower.isNotEmpty)
        ? '${AppTheme.opticalLabel(rxPower)} Signal'
        : (isOnline ? 'Good Signal' : 'Checking');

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
            borderColor: const Color(0xFF1E3A8A),
            padding: const EdgeInsets.all(18),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Wrap(
                  spacing: 8,
                  runSpacing: 6,
                  alignment: WrapAlignment.spaceBetween,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    Wrap(
                      spacing: 6,
                      runSpacing: 6,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        StatusPill(
                          key: const ValueKey('home_connection_status_badge'),
                          label: isOnline ? 'ONLINE' : 'OFFLINE',
                          color: isOnline ? AppTheme.emerald : AppTheme.crimson,
                          icon: Icons.circle,
                          onDark: true,
                        ),
                        LiveStatusBadge(
                          key: const ValueKey('home_router_status_badge'),
                          prefix: 'Router',
                          status: routerBadgeStatus,
                          onDark: true,
                        ),
                      ],
                    ),
                    StatusPill(
                      label: _validityBadge(c),
                      color: validityColor,
                      onDark: true,
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                Text(
                  isOnline ? 'Connection Online' : 'Connection Offline',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 21,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.4,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  '${c?.connectionType ?? 'Optical Fiber'} • $routerSubtitle',
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(color: Color(0xFFDBEAFE), fontSize: 12.5, fontWeight: FontWeight.w500),
                ),
                const SizedBox(height: 12),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.11),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text(
                              'ROUTER STATUS',
                              style: TextStyle(
                                color: Color(0xFFBAE6FD),
                                fontSize: 10,
                                fontWeight: FontWeight.w700,
                                letterSpacing: 0.6,
                              ),
                            ),
                            const SizedBox(height: 3),
                            Text(
                              routerBadgeStatus == 'unlinked' && connState == null
                                  ? 'Not Linked'
                                  : routerReasonLabel,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 13.5,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                          ],
                        ),
                      ),
                      Container(
                        width: 1,
                        height: 28,
                        margin: const EdgeInsets.symmetric(horizontal: 10),
                        color: Colors.white.withValues(alpha: 0.2),
                      ),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              isWireless ? 'WIRELESS AP' : 'OPTICAL POWER',
                              style: const TextStyle(
                                color: Color(0xFFBAE6FD),
                                fontSize: 10,
                                fontWeight: FontWeight.w700,
                                letterSpacing: 0.6,
                              ),
                            ),
                            const SizedBox(height: 3),
                            Text(
                              isWireless
                                  ? (ap?.available == true
                                      ? 'Available${ap?.name != null ? ' • ${ap!.name}' : ''}'
                                      : (ap?.assigned == true ? 'Offline' : 'AP Not Assigned'))
                                  : fiberHealthLabel,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 13.5,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                if (!isOnline || (connState?.isFault == true)) ...[
                  const SizedBox(height: 10),
                  Container(
                    key: const ValueKey('home_router_reason_banner'),
                    padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                    decoration: BoxDecoration(
                      color: (routerBadgeStatus == 'power_high' || routerBadgeStatus == 'rebooting'
                              ? AppTheme.amber
                              : AppTheme.crimson)
                          .withValues(alpha: 0.22),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                        color: (routerBadgeStatus == 'power_high' || routerBadgeStatus == 'rebooting'
                                ? AppTheme.amber
                                : AppTheme.crimson)
                            .withValues(alpha: 0.52),
                      ),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          routerBadgeStatus == 'power_issue'
                              ? Icons.power_off_rounded
                              : (routerBadgeStatus == 'power_high' || routerBadgeStatus == 'fiber_los'
                                  ? Icons.warning_amber_rounded
                                  : Icons.wifi_off_rounded),
                          size: 16,
                          color: routerBadgeStatus == 'power_high' || routerBadgeStatus == 'rebooting'
                              ? const Color(0xFFFCD34D)
                              : const Color(0xFFFCA5A5),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            connState?.reasonDetail.isNotEmpty == true
                                ? '$routerReasonLabel: ${connState!.reasonDetail}'
                                : '$routerReasonLabel: Check power adapter & fiber patch cord.',
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 11.5,
                              fontWeight: FontWeight.w600,
                              height: 1.25,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 14),
                Row(
                  children: [
                    Expanded(
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.white,
                          foregroundColor: const Color(0xFF0F172A),
                        ),
                        onPressed: () => onNavigateTab(unpaid > 0 ? 3 : 4),
                        icon: Icon(unpaid > 0 ? Icons.bolt_rounded : Icons.router_rounded, size: 18),
                        label: Text(
                          unpaid > 0 ? 'Pay ₹${unpaid.toStringAsFixed(0)}' : 'Router & Wi-Fi',
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(
                          foregroundColor: Colors.white,
                          side: const BorderSide(color: Color(0x55FFFFFF)),
                          backgroundColor: Colors.white.withValues(alpha: 0.1),
                        ),
                        onPressed: () => onNavigateTab(1),
                        icon: const Icon(Icons.speed_rounded, size: 18),
                        label: const Text('Speed Test'),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          SectionOptionStrip(
            key: const ValueKey('home_section_strip'),
            items: [
              SectionOptionItem(
                label: 'Fast.com Speed',
                icon: Icons.bolt_rounded,
                color: AppTheme.cyan,
                onTap: () => onNavigateTab(1),
              ),
              SectionOptionItem(
                label: 'Data Usage',
                icon: Icons.bar_chart_rounded,
                color: AppTheme.indigo,
                onTap: () => onNavigateTab(1),
              ),
              SectionOptionItem(
                label: 'All Plans',
                icon: Icons.layers_rounded,
                color: AppTheme.cyan,
                onTap: () => onNavigateTab(2),
              ),
              SectionOptionItem(
                label: 'Pay & Bills',
                icon: Icons.receipt_long_rounded,
                color: AppTheme.amber,
                badge: unpaid > 0 ? '₹${unpaid.toStringAsFixed(0)}' : null,
                onTap: () => onNavigateTab(3),
              ),
              SectionOptionItem(
                label: 'ONT & Wi-Fi',
                icon: Icons.router_rounded,
                color: AppTheme.violet,
                onTap: () => onNavigateTab(4),
              ),
              SectionOptionItem(
                label: 'Care Desk',
                icon: Icons.support_agent_rounded,
                color: AppTheme.emerald,
                badge: (dash?.openTicketsCount ?? 0) > 0 ? '${dash!.openTicketsCount}' : null,
                onTap: () => onNavigateTab(5),
              ),
              SectionOptionItem(
                label: 'Settings',
                icon: Icons.tune_rounded,
                color: AppTheme.mutedOf(context),
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => SettingsScreen(state: state)),
                ),
              ),
            ],
          ),
          if (showDueBanner) ...[
            const SizedBox(height: 12),
            TactileCard(
              borderColor: AppTheme.amber.withValues(alpha: 0.6),
              backgroundColor: AppTheme.amber.withValues(alpha: 0.1),
              onTap: () => onNavigateTab(3),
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
          if ((dash?.activeComplaints ?? const []).isNotEmpty) ...[
            for (final cmp in dash!.activeComplaints) ...[
              const SizedBox(height: 12),
              TactileCard(
                borderColor: AppTheme.crimson.withValues(alpha: 0.55),
                backgroundColor: AppTheme.crimson.withValues(alpha: 0.08),
                onTap: () => onNavigateTab(5),
                child: Row(
                  children: [
                    const Icon(Icons.report_problem_rounded, color: AppTheme.crimson, size: 26),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Complaint ${cmp.complaintNumber} • ${cmp.status}',
                            style: const TextStyle(
                              fontWeight: FontWeight.w900,
                              fontSize: 13.5,
                              color: AppTheme.crimson,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            cmp.subject,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            [
                              if (cmp.assignedEngineerName != null && cmp.assignedEngineerName!.isNotEmpty)
                                'Engineer: ${cmp.assignedEngineerName}',
                              if (cmp.createdHuman != null && cmp.createdHuman!.isNotEmpty) cmp.createdHuman!,
                            ].join(' • '),
                            style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),
                    const StatusPill(label: 'Active', color: AppTheme.crimson),
                  ],
                ),
              ),
            ],
          ],
          const SizedBox(height: 14),
          // 2x2 Status & Telemetry KPI Grid (Account, Optical Power / Wireless AP, Month Usage, Renewal)
          SmoothReveal(
            child: Column(
              children: [
                Row(
                  children: [
                    Expanded(
                      child: _HomeKpiCard(
                        title: 'Account',
                        value: (c?.status ?? 'Active'),
                        valueColor: (c?.status.toLowerCase() ?? 'active') == 'active'
                            ? AppTheme.emerald
                            : AppTheme.crimson,
                        subtitle: isOnline ? 'Online Now' : 'Offline',
                        onTap: () => onNavigateTab(5),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: isWireless
                          ? _HomeKpiCard(
                              title: 'Wireless AP',
                              value: ap?.available == true
                                  ? 'Available'
                                  : (ap?.assigned == true ? 'Offline' : 'Not Assigned'),
                              valueColor: ap?.available == true ? AppTheme.emerald : AppTheme.amber,
                              subtitle: ap?.name ?? ap?.ssid ?? 'Sector Link Check',
                              onTap: () => onNavigateTab(4),
                            )
                          : _HomeKpiCard(
                              title: 'Fiber Health',
                              value: (rxPower != null && rxPower.isNotEmpty)
                                  ? AppTheme.opticalLabel(rxPower)
                                  : (isOnline ? 'Optimal' : 'Standby'),
                              valueColor: (rxPower != null && rxPower.isNotEmpty)
                                  ? AppTheme.opticalColor(rxPower)
                                  : (isOnline ? AppTheme.emerald : AppTheme.amber),
                              subtitle: (rxPower != null && AppTheme.opticalLabel(rxPower) == 'Weak')
                                  ? 'Check fiber patch cord'
                                  : 'Home Fiber Line Status',
                              onTap: () => onNavigateTab(4),
                            ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: _HomeKpiCard(
                        title: 'Month Usage',
                        value: '${(usage?.totalGb ?? 0).toStringAsFixed(1)} GB',
                        valueColor: AppTheme.textOf(context),
                        subtitle: '↓ ${(usage?.downloadGb ?? 0).toStringAsFixed(1)} • ↑ ${(usage?.uploadGb ?? 0).toStringAsFixed(1)} GB',
                        progressValue: usage?.dataLimitGb != null && usage!.dataLimitGb! > 0
                            ? (usage.totalGb / usage.dataLimitGb!).clamp(0.05, 1.0)
                            : null,
                        onTap: () => onNavigateTab(1),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: _HomeKpiCard(
                        title: 'Renewal',
                        value: c?.expiryDate ?? 'Auto',
                        valueColor: (c?.isExpired ?? false)
                            ? AppTheme.crimson
                            : AppTheme.textOf(context),
                        subtitle: '${_validityBadge(c)} • ${(billing?.unpaidTotal ?? 0) > 0 ? 'Due ₹${billing!.unpaidTotal.toStringAsFixed(0)}' : 'Up to date'}',
                        subtitleColor: (c?.isExpired ?? false)
                            ? AppTheme.crimson
                            : AppTheme.amber,
                        onTap: () => onNavigateTab(3),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          // Crisp Daylight Live Speedometer Card right on Home
          SmoothReveal(
            child: TactileCard(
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
                            Text(
                              'Live Speedometer',
                              style: TextStyle(
                                color: AppTheme.textOf(context),
                                fontSize: 15.5,
                                fontWeight: FontWeight.w700,
                                letterSpacing: -0.2,
                              ),
                            ),
                            Text(
                              'Auto-updates every 4s',
                              style: TextStyle(
                                color: AppTheme.mutedOf(context),
                                fontSize: 11.5,
                                fontWeight: FontWeight.w500,
                              ),
                            ),
                          ],
                        ),
                      ),
                      StatusPill(
                        label: (dash?.isOnline ?? false) ? 'LIVE' : 'STANDBY',
                        color: (dash?.isOnline ?? false) ? AppTheme.emerald : AppTheme.amber,
                        icon: Icons.circle,
                      ),
                      const SizedBox(width: 8),
                      TextButton.icon(
                        style: TextButton.styleFrom(
                          backgroundColor: AppTheme.indigo.withValues(alpha: 0.1),
                          foregroundColor: AppTheme.isDark(context) ? const Color(0xFFA5B4FC) : AppTheme.indigo,
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                          minimumSize: Size.zero,
                          tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                        onPressed: () => onNavigateTab(1),
                        icon: const Icon(Icons.bolt_rounded, size: 15),
                        label: const Text(
                          'Test',
                          style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(
                        child: CarSpeedometerGauge(
                          title: 'Download',
                          valueMbps: speed?.currentDownload ?? 0,
                          valueBps: speed?.currentDownloadBps ?? 0,
                          maxScaleMbps: speed != null && speed.maxDownload > 0
                              ? speed.maxDownload
                              : (c?.downloadMbps ?? 100),
                          gradientColors: const [Color(0xFF38BDF8), AppTheme.indigo],
                          icon: Icons.arrow_downward_rounded,
                          dialHeight: 136,
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: CarSpeedometerGauge(
                          title: 'Upload',
                          valueMbps: speed?.currentUpload ?? 0,
                          valueBps: speed?.currentUploadBps ?? 0,
                          maxScaleMbps: speed != null && speed.maxUpload > 0
                              ? speed.maxUpload
                              : (c?.uploadMbps ?? 100),
                          gradientColors: const [AppTheme.emerald, Color(0xFF0D9488)],
                          icon: Icons.arrow_upward_rounded,
                          dialHeight: 136,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Flexible(
                        child: Text(
                          'Live Line Activity',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            color: AppTheme.mutedOf(context),
                            fontSize: 11.5,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'Live: ↓ ${speed?.formattedDownload ?? '0 Kbps'}  •  ↑ ${speed?.formattedUpload ?? '0 Kbps'}'
                          '${(speed?.pingMs ?? 0) > 0 ? '  •  ${speed!.pingMs} ms' : ''}',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          textAlign: TextAlign.end,
                          style: TextStyle(
                            color: AppTheme.isDark(context) ? const Color(0xFF38BDF8) : AppTheme.indigo,
                            fontSize: 11.5,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          style: OutlinedButton.styleFrom(
                            padding: const EdgeInsets.symmetric(vertical: 8),
                            side: BorderSide(color: AppTheme.cyan.withValues(alpha: 0.45)),
                          ),
                          onPressed: () => onNavigateTab(1),
                          icon: const Icon(Icons.bolt_rounded, size: 16),
                          label: const Text('Fast.com Test', style: TextStyle(fontSize: 12)),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          style: OutlinedButton.styleFrom(
                            padding: const EdgeInsets.symmetric(vertical: 8),
                            side: BorderSide(color: AppTheme.indigo.withValues(alpha: 0.45)),
                          ),
                          onPressed: () => onNavigateTab(4),
                          icon: const Icon(Icons.wifi_rounded, size: 16),
                          label: const Text('Router Setup', style: TextStyle(fontSize: 12)),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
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
                      onTap: () => onNavigateTab(2),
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
                      onTap: () => onNavigateTab(4),
                    ),
                    _QuickTile(
                      icon: Icons.receipt_rounded,
                      label: 'Bills & Pay',
                      color: AppTheme.amber,
                      onTap: () => onNavigateTab(3),
                    ),
                    _QuickTile(
                      icon: Icons.headset_mic_rounded,
                      label: 'Helpdesk',
                      color: AppTheme.crimson,
                      onTap: () => onNavigateTab(5),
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
                SectionEyebrow(
                  title: isWireless ? 'My Wireless Hub' : 'My Wi-Fi & Device Health',
                  badge: routerBadgeStatus == 'power_high'
                      ? 'POWER HIGH'
                      : (routerBadgeStatus == 'fiber_los'
                          ? 'FIBER LOS'
                          : (routerBadgeStatus == 'power_issue'
                              ? 'POWER ISSUE'
                              : ((routerDev?.isOnline == true || ont?.isOnline == true || ap?.available == true || isOnline)
                                  ? 'HEALTHY'
                                  : 'OFFLINE'))),
                  badgeColor: routerBadgeStatus == 'power_high'
                      ? AppTheme.amber
                      : ((routerBadgeStatus == 'fiber_los' || routerBadgeStatus == 'power_issue' || !isOnline)
                          ? AppTheme.crimson
                          : AppTheme.emerald),
                ),
                const SizedBox(height: 10),
                Text(
                  friendlyRouterName,
                  style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 3),
                Text(
                  connState?.reasonDetail.isNotEmpty == true
                      ? connState!.reasonDetail
                      : (isWireless
                          ? (ap?.available == true
                              ? 'Connected to ${ap?.name ?? 'Wireless AP'} • Internet Ready'
                              : 'Sector connection offline — run self-help or contact care.')
                          : (routerBadgeStatus == 'unlinked'
                              ? 'Manage Wi-Fi name, password, and connected devices from Wi-Fi Hub.'
                              : (routerDev?.isOnline == true || ont?.isOnline == true
                                  ? 'Your home broadband router is active and serving Wi-Fi.'
                                  : 'Router is offline — check power adapter or fiber patch cord.'))),
                  style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
                ),
                const SizedBox(height: 10),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    StatusPill(
                      key: const ValueKey('home_device_health_router_pill'),
                      label: routerBadgeStatus == 'unlinked' && connState == null
                          ? 'Router: Sync Pending'
                          : 'Router: $routerReasonLabel',
                      color: routerStatusColor,
                      icon: routerBadgeStatus == 'power_issue'
                          ? Icons.power_off_rounded
                          : (routerBadgeStatus == 'fiber_los' || routerBadgeStatus == 'power_high'
                              ? Icons.warning_amber_rounded
                              : Icons.router_rounded),
                    ),
                    if (isWireless)
                      StatusPill(
                        label: ap?.available == true ? 'Wireless AP: Available' : 'Wireless AP: Offline',
                        color: ap?.available == true ? AppTheme.emerald : AppTheme.amber,
                        icon: Icons.cell_tower_rounded,
                      )
                    else
                      StatusPill(
                        label: 'Line: $fiberHealthLabel',
                        color: (rxPower != null && rxPower.isNotEmpty)
                            ? AppTheme.opticalColor(rxPower)
                            : AppTheme.emerald,
                        icon: Icons.verified_rounded,
                      ),
                    if (wifi?.wifi2g?.ssid.isNotEmpty == true)
                      StatusPill(
                        label: 'Wi-Fi: ${wifi!.wifi2g!.ssid}',
                        color: AppTheme.indigo,
                        icon: Icons.wifi_rounded,
                      ),
                    if ((wifi?.hosts.length ?? 0) > 0)
                      StatusPill(
                        label: '$activeHostCount Devices Active',
                        color: AppTheme.cyan,
                        icon: Icons.devices_rounded,
                      ),
                  ],
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(padding: const EdgeInsets.symmetric(vertical: 10)),
                        onPressed: () => onNavigateTab(4),
                        icon: const Icon(Icons.wifi_rounded, size: 16),
                        label: const Text('Manage Wi-Fi', style: TextStyle(fontSize: 12.5)),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(padding: const EdgeInsets.symmetric(vertical: 10)),
                        onPressed: () => onNavigateTab(5),
                        icon: const Icon(Icons.support_agent_rounded, size: 16),
                        label: const Text('Troubleshoot', style: TextStyle(fontSize: 12.5)),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          Builder(
            builder: (context) {
              final visibleAds = ads
                  .where((a) => !state.dismissedAdIds.contains(a.id))
                  .toList();
              if (visibleAds.isEmpty) return const SizedBox.shrink();
              return SmoothReveal(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const SizedBox(height: 14),
                    const SectionEyebrow(title: 'ABSNET Offers & Announcements'),
                    const SizedBox(height: 10),
                    SizedBox(
                      height: 158,
                      child: ListView.separated(
                        scrollDirection: Axis.horizontal,
                        itemCount: visibleAds.length,
                        separatorBuilder: (_, _) => const SizedBox(width: 12),
                        itemBuilder: (ctx, i) {
                          final ad = visibleAds[i];
                          return SizedBox(
                            width: 280,
                            child: Dismissible(
                              key: ValueKey('home_ad_dismiss_${ad.id}'),
                              direction: DismissDirection.vertical,
                              onDismissed: (_) => state.dismissAdBanner(ad.id),
                              child: TactileCard(
                                padding: EdgeInsets.zero,
                                gradient: AppTheme.heroGradient,
                                borderColor: AppTheme.cyan.withValues(alpha: 0.35),
                                onTap: () async {
                                  if (ad.linkUrl != null && ad.linkUrl!.isNotEmpty) {
                                    final uri = Uri.tryParse(ad.linkUrl!);
                                    if (uri != null) {
                                      await launchUrl(uri, mode: LaunchMode.externalApplication);
                                    }
                                  }
                                },
                                child: ClipRRect(
                                  borderRadius: BorderRadius.circular(16),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.stretch,
                                    children: [
                                      if (ad.hasImage)
                                        SizedBox(
                                          height: 82,
                                          child: Stack(
                                            fit: StackFit.expand,
                                            children: [
                                              Image.network(
                                                ad.imageUrl!,
                                                fit: BoxFit.cover,
                                                loadingBuilder: (_, child, progress) =>
                                                    progress == null
                                                        ? child
                                                        : Container(
                                                            decoration: const BoxDecoration(
                                                              gradient: AppTheme.heroGradient,
                                                            ),
                                                          ),
                                                errorBuilder: (_, _, _) => Container(
                                                  decoration: const BoxDecoration(
                                                    gradient: AppTheme.heroGradient,
                                                  ),
                                                  child: const Center(
                                                    child: Icon(
                                                      Icons.campaign_rounded,
                                                      color: AppTheme.cyan,
                                                      size: 28,
                                                    ),
                                                  ),
                                                ),
                                              ),
                                              Positioned(
                                                top: 6,
                                                right: 6,
                                                child: Material(
                                                  color: Colors.black.withValues(alpha: 0.58),
                                                  shape: const CircleBorder(),
                                                  child: InkWell(
                                                    key: ValueKey('home_ad_close_${ad.id}'),
                                                    customBorder: const CircleBorder(),
                                                    onTap: () => state.dismissAdBanner(ad.id),
                                                    child: const Padding(
                                                      padding: EdgeInsets.all(5),
                                                      child: Icon(
                                                        Icons.close_rounded,
                                                        size: 14,
                                                        color: Colors.white,
                                                      ),
                                                    ),
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                      Expanded(
                                        child: Padding(
                                          padding: const EdgeInsets.fromLTRB(14, 10, 14, 10),
                                          child: Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            mainAxisAlignment: MainAxisAlignment.center,
                                            children: [
                                              Row(
                                                children: [
                                                  Expanded(
                                                    child: Text(
                                                      ad.title,
                                                      maxLines: 1,
                                                      overflow: TextOverflow.ellipsis,
                                                      style: const TextStyle(
                                                        color: Colors.white,
                                                        fontWeight: FontWeight.w800,
                                                        fontSize: 13.5,
                                                      ),
                                                    ),
                                                  ),
                                                  if (!ad.hasImage)
                                                    GestureDetector(
                                                      key: ValueKey('home_ad_close_${ad.id}'),
                                                      onTap: () => state.dismissAdBanner(ad.id),
                                                      child: const Icon(
                                                        Icons.close_rounded,
                                                        size: 16,
                                                        color: Colors.white54,
                                                      ),
                                                    ),
                                                ],
                                              ),
                                              const SizedBox(height: 3),
                                              Text(
                                                ad.description,
                                                maxLines: ad.hasImage ? 1 : 2,
                                                overflow: TextOverflow.ellipsis,
                                                style: const TextStyle(
                                                  color: Colors.white70,
                                                  fontSize: 11.5,
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            ),
                          );
                        },
                      ),
                    ),
                  ],
                ),
              );
            },
          ),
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
    final isDark = AppTheme.isDark(context);
    final fgColor = isDark ? color : (Color.lerp(color, Colors.black, 0.18) ?? color);
    return InkWell(
      borderRadius: BorderRadius.circular(16),
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.all(10),
        decoration: BoxDecoration(
          color: AppTheme.cardOf(context),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AppTheme.borderOf(context)),
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 36,
              height: 36,
              decoration: BoxDecoration(
                color: color.withValues(alpha: isDark ? 0.18 : 0.1),
                borderRadius: BorderRadius.circular(11),
              ),
              child: Icon(icon, color: fgColor, size: 20),
            ),
            const SizedBox(height: 7),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w600,
                color: AppTheme.textOf(context),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _HomeKpiCard extends StatelessWidget {
  final String title;
  final String value;
  final Color valueColor;
  final String subtitle;
  final Color? subtitleColor;
  final double? progressValue;
  final VoidCallback? onTap;

  const _HomeKpiCard({
    required this.title,
    required this.value,
    required this.valueColor,
    required this.subtitle,
    this.subtitleColor,
    this.progressValue,
    this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = AppTheme.isDark(context);
    final resolvedValColor = valueColor == AppTheme.textOf(context) || isDark
        ? valueColor
        : (Color.lerp(valueColor, Colors.black, 0.18) ?? valueColor);
    return TactileCard(
      padding: const EdgeInsets.all(14),
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title.toUpperCase(),
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              letterSpacing: 0.65,
              color: AppTheme.mutedOf(context),
            ),
          ),
          const SizedBox(height: 6),
          Text(
            value,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w800,
              letterSpacing: -0.3,
              color: resolvedValColor,
            ),
          ),
          const SizedBox(height: 5),
          if (progressValue != null)
            ClipRRect(
              borderRadius: BorderRadius.circular(5),
              child: LinearProgressIndicator(
                value: progressValue,
                minHeight: 5,
                color: AppTheme.indigo,
                backgroundColor: AppTheme.borderOf(context),
              ),
            )
          else
            Text(
              subtitle,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w600,
                color: subtitleColor ?? AppTheme.mutedOf(context),
              ),
            ),
        ],
      ),
    );
  }
}
