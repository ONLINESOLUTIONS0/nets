import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../services/abs_tune_service.dart';
import '../state/app_state.dart';
import '../widgets/app_update_sheet.dart';
import '../widgets/native_ui.dart';
import '../widgets/zone_selector_bar.dart';
import 'activation_wizard_screen.dart';
import 'customers_screen.dart';
import 'hr_screen.dart';
import 'installations_screen.dart';
import 'kyc_form_screen.dart';
import 'leads_screen.dart';
import 'odn_checker_screen.dart';
import 'ont_alerts_screen.dart';
import 'ont_recoveries_screen.dart';
import 'payments_screen.dart';
import 'profile_screen.dart';
import 'settings_screen.dart';
import 'tickets_screen.dart';

class EngineerShellScreen extends StatefulWidget {
  final AppState appState;

  const EngineerShellScreen({super.key, required this.appState});

  @override
  State<EngineerShellScreen> createState() => _EngineerShellScreenState();
}

class _EngineerShellScreenState extends State<EngineerShellScreen> {
  int _tabIndex = 0;

  @override
  void initState() {
    super.initState();
    widget.appState.addListener(_onStateChanged);
    WidgetsBinding.instance.addPostFrameCallback((_) => _announceNewAlerts());
  }

  @override
  void dispose() {
    widget.appState.removeListener(_onStateChanged);
    super.dispose();
  }

  void _onStateChanged() {
    if (!mounted) return;
    WidgetsBinding.instance.addPostFrameCallback((_) => _announceNewAlerts());
  }

  void _announceNewAlerts() {
    if (!mounted) return;
    final items = widget.appState.takePendingAlertBanners();
    final recItems = widget.appState.takePendingRecoveryBanners();
    if (items.isEmpty && recItems.isEmpty) return;

    if (items.isNotEmpty) {
      final top = items.first;
      final more = items.length > 1 ? ' (+${items.length - 1} more)' : '';
      if (widget.appState.absTuneEnabled) {
        AbsTuneService.showAlertNotification(
          title: top.title,
          body: '${top.message}$more',
          playTune: true,
        );
      }
      final messenger = ScaffoldMessenger.maybeOf(context);
      if (messenger == null) return;
      messenger.showSnackBar(
        SnackBar(
          duration: const Duration(seconds: 5),
          backgroundColor: top.isCritical || top.isDown ? AppTheme.crimson : AppTheme.amber,
          content: Text(
            'ONT Alert: ${top.title}$more',
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700),
          ),
          action: SnackBarAction(
            label: 'VIEW',
            textColor: Colors.white,
            onPressed: () {
              if (!mounted) return;
              Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => OntAlertsScreen(appState: widget.appState)),
              );
            },
          ),
        ),
      );
      return;
    }

    final topRec = recItems.first;
    final recMore = recItems.length > 1 ? ' (+${recItems.length - 1} more)' : '';
    if (widget.appState.absTuneEnabled) {
      AbsTuneService.showAlertNotification(
        title: 'ONT Recovery: ${topRec.customerName}',
        body: '${topRec.requestedItems.join(', ')}$recMore',
        playTune: true,
      );
    }
    final messenger = ScaffoldMessenger.maybeOf(context);
    if (messenger == null) return;
    messenger.showSnackBar(
      SnackBar(
        duration: const Duration(seconds: 5),
        backgroundColor: AppTheme.violet,
        content: Text(
          'Recovery ONT: ${topRec.customerName}$recMore',
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700),
        ),
        action: SnackBarAction(
          label: 'VIEW',
          textColor: Colors.white,
          onPressed: () {
            if (!mounted) return;
            Navigator.push(
              context,
              MaterialPageRoute(builder: (_) => OntRecoveriesScreen(appState: widget.appState)),
            );
          },
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final pages = [
      _HomeCommandTab(
        appState: widget.appState,
        onNavigateTab: (idx) => setState(() => _tabIndex = idx),
      ),
      InstallationsScreen(appState: widget.appState, onBackToHome: () => setState(() => _tabIndex = 0)),
      CustomersScreen(appState: widget.appState, onBackToHome: () => setState(() => _tabIndex = 0)),
      TicketsScreen(appState: widget.appState, onBackToHome: () => setState(() => _tabIndex = 0)),
    ];

    return PopScope(
      canPop: _tabIndex == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop && _tabIndex != 0 && mounted) {
          setState(() => _tabIndex = 0);
        }
      },
      child: Scaffold(
      body: IndexedStack(index: _tabIndex, children: pages),
      floatingActionButton: _tabIndex == 0 || _tabIndex == 1
          ? FloatingActionButton.extended(
              elevation: 2,
              backgroundColor: AppTheme.indigo,
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
              onPressed: () async {
                final updated = await Navigator.push<bool>(
                  context,
                  MaterialPageRoute(builder: (_) => ActivationWizardScreen(appState: widget.appState)),
                );
                if (updated == true) {
                  widget.appState.refreshHome();
                }
              },
              icon: const Icon(Icons.add_rounded, size: 20),
              label: const Text('New Install', style: TextStyle(fontWeight: FontWeight.w800, letterSpacing: -0.2)),
            )
          : null,
      bottomNavigationBar: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 4, 14, 10),
          child: Container(
            decoration: BoxDecoration(
              color: AppTheme.surfaceOf(context),
              borderRadius: BorderRadius.circular(22),
              border: Border.all(color: AppTheme.borderOf(context)),
              boxShadow: AppTheme.cardShadow(context),
            ),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(22),
              child: NavigationBar(
                height: 64,
                elevation: 0,
                backgroundColor: Colors.transparent,
                selectedIndex: _tabIndex,
                onDestinationSelected: (i) => setState(() => _tabIndex = i),
                destinations: [
                  const NavigationDestination(
                    icon: Icon(Icons.space_dashboard_outlined, size: 21),
                    selectedIcon: Icon(Icons.space_dashboard_rounded, size: 21),
                    label: 'Home',
                  ),
                  NavigationDestination(
                    icon: Badge.count(
                      count: widget.appState.dashboard?.pendingKycInstalls ?? 0,
                      isLabelVisible: (widget.appState.dashboard?.pendingKycInstalls ?? 0) > 0,
                      child: const Icon(Icons.handyman_outlined, size: 21),
                    ),
                    selectedIcon: const Icon(Icons.handyman_rounded, size: 21),
                    label: 'Installs',
                  ),
                  const NavigationDestination(
                    icon: Icon(Icons.people_outline_rounded, size: 21),
                    selectedIcon: Icon(Icons.people_rounded, size: 21),
                    label: 'Customers',
                  ),
                  NavigationDestination(
                    icon: Badge.count(
                      count: widget.appState.dashboard?.openTickets ?? 0,
                      isLabelVisible: (widget.appState.dashboard?.openTickets ?? 0) > 0,
                      child: const Icon(Icons.support_agent_outlined, size: 21),
                    ),
                    selectedIcon: const Icon(Icons.support_agent_rounded, size: 21),
                    label: 'Tickets',
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
      ),
    );
  }
}

class _HomeCommandTab extends StatelessWidget {
  final AppState appState;
  final ValueChanged<int> onNavigateTab;

  const _HomeCommandTab({required this.appState, required this.onNavigateTab});

  String _initials(String name) {
    final parts = name.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.isEmpty) return 'FE';
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return (parts.first.substring(0, 1) + parts.last.substring(0, 1)).toUpperCase();
  }

  @override
  Widget build(BuildContext context) {
    final user = appState.user;
    final dash = appState.dashboard;
    final zones = appState.availableZones;
    final engName = user?.fullName ?? 'Field Engineer';

    return Scaffold(
      body: SafeArea(
        child: RefreshIndicator(
          onRefresh: appState.refreshHome,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 98),
            children: [
              // Modern Obsidian Bento Header Banner
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  gradient: AppTheme.heroGradient,
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: Colors.white.withValues(alpha: 0.12)),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.25),
                      blurRadius: 16,
                      offset: const Offset(0, 6),
                    ),
                  ],
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        InkWell(
                          borderRadius: BorderRadius.circular(14),
                          onTap: () => Navigator.push(
                            context,
                            MaterialPageRoute(builder: (_) => ProfileScreen(appState: appState)),
                          ),
                          child: Container(
                            width: 44,
                            height: 44,
                            decoration: BoxDecoration(
                              gradient: AppTheme.accentGradient,
                              borderRadius: BorderRadius.circular(14),
                            ),
                            clipBehavior: Clip.antiAlias,
                            child: user?.resolvedPhotoUrl(appState.api.baseUrl) != null
                                ? Image.network(
                                    user!.resolvedPhotoUrl(appState.api.baseUrl)!,
                                    fit: BoxFit.cover,
                                    errorBuilder: (_, _, _) => Center(
                                      child: Text(
                                        _initials(engName),
                                        style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 15),
                                      ),
                                    ),
                                  )
                                : Center(
                                    child: Text(
                                      _initials(engName),
                                      style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 15),
                                    ),
                                  ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                engName,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Colors.white),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                '${user?.role ?? 'Engineer'}${user?.employeeCode != null ? ' • ${user!.employeeCode}' : ''}',
                                style: TextStyle(fontSize: 12, color: Colors.blueGrey.shade200, fontWeight: FontWeight.w600),
                              ),
                            ],
                          ),
                        ),
                        _HeroIconButton(
                          tooltip: 'ONT Power & LOS Alerts',
                          icon: Icons.notifications_active_rounded,
                          badgeCount: dash?.ontAlertsCount ?? 0,
                          onTap: () => Navigator.push(
                            context,
                            MaterialPageRoute(builder: (_) => OntAlertsScreen(appState: appState)),
                          ),
                        ),
                        const SizedBox(width: 6),
                        _HeroIconButton(
                          tooltip: 'Refresh',
                          icon: Icons.refresh_rounded,
                          onTap: appState.refreshHome,
                        ),
                        const SizedBox(width: 6),
                        _HeroIconButton(
                          tooltip: 'Settings',
                          icon: Icons.settings_rounded,
                          onTap: () => Navigator.push(
                            context,
                            MaterialPageRoute(builder: (_) => SettingsScreen(appState: appState)),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.11),
                            borderRadius: BorderRadius.circular(999),
                            border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Container(
                                width: 8,
                                height: 8,
                                decoration: BoxDecoration(
                                  color: (dash?.oltsOnline ?? 0) > 0 ? AppTheme.emerald : AppTheme.amber,
                                  shape: BoxShape.circle,
                                ),
                              ),
                              const SizedBox(width: 6),
                              Text(
                                '${dash?.oltsOnline ?? 0}/${dash?.oltsTotal ?? 0} OLTs Online',
                                style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w700),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                          decoration: BoxDecoration(
                            color: AppTheme.cyan.withValues(alpha: 0.22),
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            '${dash?.unprovisionedOnus ?? 0} Waiting ONT',
                            style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w700),
                          ),
                        ),
                        InkWell(
                          borderRadius: BorderRadius.circular(999),
                          onTap: () => Navigator.push(
                            context,
                            MaterialPageRoute(builder: (_) => HrScreen(appState: appState)),
                          ).then((_) => appState.refreshHome()),
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                            decoration: BoxDecoration(
                              color: (user?.isOnDuty == true ? AppTheme.emerald : AppTheme.amber).withValues(alpha: 0.22),
                              borderRadius: BorderRadius.circular(999),
                              border: Border.all(
                                color: (user?.isOnDuty == true ? AppTheme.emerald : AppTheme.amber).withValues(alpha: 0.55),
                              ),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  user?.isOnDuty == true ? Icons.gps_fixed_rounded : Icons.fingerprint_rounded,
                                  size: 13,
                                  color: Colors.white,
                                ),
                                const SizedBox(width: 5),
                                Text(
                                  user?.isOnDuty == true ? 'ON DUTY • Tracked' : 'Duty / HRMS',
                                  style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w700),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              if (appState.availableUpdate?.hasUpdate == true) ...[
                const SizedBox(height: 12),
                TactileCard(
                  onTap: () => AppUpdateSheet.open(context, appState),
                  borderColor: AppTheme.emerald.withValues(alpha: 0.55),
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(9),
                        decoration: BoxDecoration(
                          color: AppTheme.emerald.withValues(alpha: 0.16),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: const Icon(Icons.new_releases_rounded, color: AppTheme.emerald, size: 20),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'App Update Ready • v${appState.availableUpdate!.latestVersion}',
                              style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5, color: AppTheme.emerald),
                            ),
                            Text(
                              'Tap to download & install (${appState.availableUpdate!.apkSizeMb}) from GitHub',
                              style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                            ),
                          ],
                        ),
                      ),
                      const Icon(Icons.download_for_offline_rounded, color: AppTheme.emerald),
                    ],
                  ),
                ),
              ],
              const SizedBox(height: 14),
              ZoneSelectorBar(
                zones: zones,
                selectedZoneId: appState.selectedZoneId,
                onChanged: appState.selectZone,
              ),
              if ((dash?.ontAlertsCount ?? 0) > 0 || (dash?.urgentAlerts ?? []).isNotEmpty) ...[
                const SizedBox(height: 14),
                TactileCard(
                  onTap: () => Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => OntAlertsScreen(appState: appState)),
                  ),
                  borderColor: AppTheme.crimson.withValues(alpha: 0.48),
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(9),
                            decoration: BoxDecoration(
                              color: AppTheme.crimson.withValues(alpha: 0.16),
                              borderRadius: BorderRadius.circular(11),
                            ),
                            child: const Icon(Icons.notifications_active_rounded, color: AppTheme.crimson, size: 20),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'Direct ONT Alerts (${dash?.ontAlertsCount ?? dash!.urgentAlerts.length})',
                                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: AppTheme.crimson),
                                ),
                                Text(
                                  '${dash?.highPowerAlertsCount ?? 0} Power <= -27 dBm • ${dash?.losDownAlertsCount ?? 0} LOS${(dash?.fatDownAlertsCount ?? 0) > 0 ? ' • ${dash!.fatDownAlertsCount} FAT Down' : ''}',
                                  style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context), fontWeight: FontWeight.w600),
                                ),
                              ],
                            ),
                          ),
                          const Icon(Icons.chevron_right_rounded, color: AppTheme.crimson),
                        ],
                      ),
                      if (dash!.urgentAlerts.isNotEmpty) ...[
                        const SizedBox(height: 10),
                        ...dash.urgentAlerts.take(2).map((alert) {
                          final col = alert.isCritical || alert.isDown ? AppTheme.crimson : AppTheme.amber;
                          return Padding(
                            padding: const EdgeInsets.only(top: 6),
                            child: InkWell(
                              borderRadius: BorderRadius.circular(10),
                              onTap: alert.subscriberId != null
                                  ? () => CustomerDetailSheet.open(
                                        context,
                                        appState: appState,
                                        subscriberId: alert.subscriberId!,
                                        initialName: alert.customerName,
                                        initialPhone: alert.customerPhone,
                                      )
                                  : null,
                              child: Container(
                                width: double.infinity,
                                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                                decoration: BoxDecoration(
                                  color: col.withValues(alpha: 0.09),
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(color: col.withValues(alpha: 0.25)),
                                ),
                                child: Row(
                                  children: [
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            alert.title,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800),
                                          ),
                                          const SizedBox(height: 2),
                                          Text(
                                            alert.message,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context)),
                                          ),
                                        ],
                                      ),
                                    ),
                                    const SizedBox(width: 8),
                                    StatusPill(
                                      label: alert.isDown
                                          ? (alert.isLos ? 'LOS' : 'DOWN')
                                          : (alert.rxPower ?? 'HIGH LOSS'),
                                      color: col,
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          );
                        }),
                      ],
                    ],
                  ),
                ),
              ],
              const SizedBox(height: 16),

              // 4 High-Contrast Engineer KPI Cards
              GridView.count(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisCount: 2,
                crossAxisSpacing: 12,
                mainAxisSpacing: 12,
                childAspectRatio: 1.62,
                children: [
                  _KpiCard(
                    title: 'Pending KYC Installs',
                    value: '${dash?.pendingKycInstalls ?? 0}',
                    subtitle: 'Tap to configure',
                    icon: Icons.fiber_new_rounded,
                    accent: AppTheme.amber,
                    onTap: () => onNavigateTab(1),
                  ),
                  _KpiCard(
                    title: 'Open Complaints',
                    value: '${dash?.openTickets ?? 0}',
                    subtitle: 'LOS / Fault dispatch',
                    icon: Icons.report_problem_outlined,
                    accent: AppTheme.crimson,
                    onTap: () => onNavigateTab(3),
                  ),
                  _KpiCard(
                    title: 'Area Leads',
                    value: '${dash?.openLeads ?? 0}',
                    subtitle: 'Online web bookings',
                    icon: Icons.bolt_rounded,
                    accent: AppTheme.cyan,
                    onTap: () => Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => LeadsScreen(appState: appState)),
                    ).then((_) => appState.refreshHome()),
                  ),
                  _KpiCard(
                    title: 'Today Online Pay',
                    value: '₹${(dash?.todayOnlineCollected ?? 0).toStringAsFixed(0)}',
                    subtitle: 'View ledger receipts',
                    icon: Icons.qr_code_2_rounded,
                    accent: AppTheme.emerald,
                    onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => PaymentsScreen(appState: appState))),
                  ),
                ],
              ),

              const SizedBox(height: 22),
              const SectionEyebrow(title: 'Engineer Workflows'),
              const SizedBox(height: 10),

              // Modern 2-Column Bento Workflow Cards
              GridView.count(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisCount: 2,
                crossAxisSpacing: 10,
                mainAxisSpacing: 10,
                childAspectRatio: 2.08,
                children: [
                  _ActionTile(
                    icon: Icons.rocket_launch_rounded,
                    label: 'Activations & Installs',
                    subtitle: 'FTTH & ONT setup',
                    color: AppTheme.cyan,
                    badgeCount: dash?.pendingKycInstalls ?? 0,
                    onTap: () => onNavigateTab(1),
                  ),
                  _ActionTile(
                    icon: Icons.settings_input_hdmi_rounded,
                    label: 'OLT & ODN Checker',
                    subtitle: 'FAT ports, ONT & signal',
                    color: AppTheme.emerald,
                    badgeCount: dash?.unprovisionedOnus ?? 0,
                    onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => OdnCheckerScreen(appState: appState))),
                  ),
                  _ActionTile(
                    icon: Icons.cell_tower_rounded,
                    label: 'Wireless Activation',
                    subtitle: 'AirFiber & tower AP',
                    color: AppTheme.indigo,
                    onTap: () async {
                      await Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => ActivationWizardScreen(appState: appState, initialConnectionType: 'Wireless'),
                        ),
                      );
                      appState.refreshHome();
                    },
                  ),
                  _ActionTile(
                    icon: Icons.badge_rounded,
                    label: 'Mobile New KYC',
                    subtitle: 'CAF & docs capture',
                    color: AppTheme.violet,
                    onTap: () async {
                      final created = await Navigator.push<InstallJob>(
                        context,
                        MaterialPageRoute(builder: (_) => KycFormScreen(appState: appState)),
                      );
                      if (created != null && context.mounted) {
                        appState.refreshHome();
                        await Navigator.push(
                          context,
                          MaterialPageRoute(builder: (_) => ActivationWizardScreen(appState: appState, job: created)),
                        );
                        appState.refreshHome();
                      }
                    },
                  ),
                  _ActionTile(
                    icon: Icons.build_circle_rounded,
                    label: 'Faults & Happy Code',
                    subtitle: 'Tickets & closure',
                    color: AppTheme.crimson,
                    badgeCount: dash?.openTickets ?? 0,
                    onTap: () => onNavigateTab(3),
                  ),
                  _ActionTile(
                    icon: Icons.currency_rupee_rounded,
                    label: 'Online Pay & Ledger',
                    subtitle: 'UPI / QR receipts',
                    color: AppTheme.amber,
                    onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => PaymentsScreen(appState: appState))),
                  ),
                  _ActionTile(
                    icon: Icons.assignment_return_rounded,
                    label: 'Recovery ONT',
                    subtitle: 'ONT, adapter & cable',
                    color: AppTheme.violet,
                    badgeCount: dash?.pendingOntRecoveries ?? 0,
                    onTap: () => Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => OntRecoveriesScreen(appState: appState)),
                    ).then((_) => appState.refreshHome()),
                  ),
                  _ActionTile(
                    icon: Icons.notifications_active_rounded,
                    label: 'ONT & FAT Alerts',
                    subtitle: 'LOS, <= -27 dBm, FAT',
                    color: AppTheme.crimson,
                    badgeCount: dash?.ontAlertsCount ?? 0,
                    onTap: () => Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => OntAlertsScreen(appState: appState)),
                    ).then((_) => appState.refreshHome()),
                  ),
                ],
              ),

              if ((dash?.urgentLeads ?? []).isNotEmpty) ...[
                const SizedBox(height: 22),
                SectionEyebrow(
                  title: 'Online Area Leads',
                  badge: '${dash!.urgentLeads.length}',
                  badgeColor: AppTheme.cyan,
                  trailing: TextButton(
                    onPressed: () => Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => LeadsScreen(appState: appState)),
                    ).then((_) => appState.refreshHome()),
                    child: const Text('All Leads'),
                  ),
                ),
                const SizedBox(height: 8),
                ...dash.urgentLeads.map((lead) => TactileCard(
                      margin: const EdgeInsets.only(bottom: 10),
                      padding: const EdgeInsets.all(14),
                      borderColor: AppTheme.cyan.withValues(alpha: 0.35),
                      child: Row(
                        children: [
                          Container(
                            width: 44,
                            height: 44,
                            decoration: BoxDecoration(
                              color: AppTheme.cyan.withValues(alpha: 0.14),
                              borderRadius: BorderRadius.circular(13),
                            ),
                            child: const Icon(Icons.bolt_rounded, color: AppTheme.cyan),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(lead.fullName, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14.5)),
                                const SizedBox(height: 2),
                                Text(
                                  '${lead.bookingCode} • ${lead.zoneName ?? lead.areaText ?? 'Area'} • ${lead.phone}',
                                  style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),
                          ElevatedButton(
                            style: ElevatedButton.styleFrom(
                              minimumSize: const Size(76, 38),
                              padding: const EdgeInsets.symmetric(horizontal: 14),
                            ),
                            onPressed: () async {
                              await Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder: (_) => ActivationWizardScreen(appState: appState, initialLead: lead),
                                ),
                              );
                              appState.refreshHome();
                            },
                            child: const Text('Install', style: TextStyle(fontSize: 12.5)),
                          ),
                        ],
                      ),
                    )),
              ],

              if ((dash?.urgentInstalls ?? []).isNotEmpty) ...[
                const SizedBox(height: 22),
                SectionEyebrow(
                  title: 'Urgent KYC Installations',
                  badge: '${dash!.urgentInstalls.length}',
                  badgeColor: AppTheme.amber,
                  trailing: TextButton(onPressed: () => onNavigateTab(1), child: const Text('See All')),
                ),
                const SizedBox(height: 8),
                ...dash.urgentInstalls.map((job) => TactileCard(
                      margin: const EdgeInsets.only(bottom: 10),
                      padding: const EdgeInsets.all(14),
                      child: Row(
                        children: [
                          Container(
                            width: 44,
                            height: 44,
                            decoration: BoxDecoration(
                              color: AppTheme.cyan.withValues(alpha: 0.14),
                              borderRadius: BorderRadius.circular(13),
                            ),
                            child: Icon(
                              job.connectionType == 'Wireless' ? Icons.cell_tower_rounded : Icons.settings_input_component_rounded,
                              color: AppTheme.cyan,
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(job.fullName, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14.5)),
                                const SizedBox(height: 2),
                                Text(
                                  '${job.connectionType} • ${job.zoneName ?? job.area ?? 'Zone'} • ${job.phone}',
                                  style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),
                          ElevatedButton(
                            style: ElevatedButton.styleFrom(
                              minimumSize: const Size(76, 38),
                              padding: const EdgeInsets.symmetric(horizontal: 14),
                            ),
                            onPressed: () async {
                              await Navigator.push(
                                context,
                                MaterialPageRoute(builder: (_) => ActivationWizardScreen(appState: appState, job: job)),
                              );
                              appState.refreshHome();
                            },
                            child: const Text('Install', style: TextStyle(fontSize: 12.5)),
                          ),
                        ],
                      ),
                    )),
              ],

              if ((dash?.urgentTickets ?? []).isNotEmpty) ...[
                const SizedBox(height: 16),
                SectionEyebrow(
                  title: 'Priority Tickets',
                  badge: '${dash!.urgentTickets.length}',
                  badgeColor: AppTheme.crimson,
                  trailing: TextButton(onPressed: () => onNavigateTab(3), child: const Text('See All')),
                ),
                const SizedBox(height: 8),
                ...dash.urgentTickets.map((t) => TactileCard(
                      margin: const EdgeInsets.only(bottom: 10),
                      padding: const EdgeInsets.all(14),
                      onTap: () => showTicketDetailSheet(context, appState, t).then((_) => appState.refreshHome()),
                      child: Row(
                        children: [
                          Container(
                            width: 42,
                            height: 42,
                            decoration: BoxDecoration(
                              color: AppTheme.crimson.withValues(alpha: 0.14),
                              borderRadius: BorderRadius.circular(13),
                            ),
                            child: Center(
                              child: Text('#${t.id}', style: const TextStyle(color: AppTheme.crimson, fontWeight: FontWeight.w800, fontSize: 12)),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(t.subject, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w800)),
                                const SizedBox(height: 2),
                                Text(
                                  [
                                    t.subscriberName ?? '',
                                    t.priority,
                                    t.status,
                                    if (t.ontStatusLabel != null) 'ONT ${t.ontStatusLabel}',
                                    if (t.ontRxPower != null && t.ontRxPower!.isNotEmpty) t.ontRxPower!,
                                  ].where((s) => s.isNotEmpty).join(' • '),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                                ),
                              ],
                            ),
                          ),
                          const Icon(Icons.chevron_right_rounded, color: AppTheme.crimson),
                        ],
                      ),
                    )),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _HeroIconButton extends StatelessWidget {
  final String tooltip;
  final IconData icon;
  final VoidCallback onTap;
  final int badgeCount;

  const _HeroIconButton({
    required this.tooltip,
    required this.icon,
    required this.onTap,
    this.badgeCount = 0,
  });

  @override
  Widget build(BuildContext context) {
    final iconWidget = Icon(icon, color: Colors.white, size: 19);
    return Tooltip(
      message: tooltip,
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        child: Container(
          padding: const EdgeInsets.all(8),
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.11),
            borderRadius: BorderRadius.circular(12),
          ),
          child: badgeCount > 0
              ? Badge.count(
                  count: badgeCount,
                  backgroundColor: AppTheme.crimson,
                  textColor: Colors.white,
                  child: iconWidget,
                )
              : iconWidget,
        ),
      ),
    );
  }
}

class _KpiCard extends StatelessWidget {
  final String title;
  final String value;
  final String? subtitle;
  final IconData icon;
  final Color accent;
  final VoidCallback onTap;

  const _KpiCard({
    required this.title,
    required this.value,
    this.subtitle,
    required this.icon,
    required this.accent,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return TactileCard(
      onTap: onTap,
      padding: const EdgeInsets.all(14),
      borderColor: accent.withValues(alpha: 0.25),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  title,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: AppTheme.mutedOf(context)),
                ),
              ),
              Container(
                padding: const EdgeInsets.all(5),
                decoration: BoxDecoration(
                  color: accent.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(icon, color: accent, size: 15),
              ),
            ],
          ),
          Text(value, style: TextStyle(fontSize: 23, fontWeight: FontWeight.w900, color: accent, height: 1.05)),
          if (subtitle != null)
            Text(
              subtitle!,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(fontSize: 10.5, color: AppTheme.mutedOf(context), fontWeight: FontWeight.w600),
            ),
        ],
      ),
    );
  }
}

class _ActionTile extends StatelessWidget {
  final IconData icon;
  final String label;
  final String subtitle;
  final Color color;
  final int badgeCount;
  final VoidCallback onTap;

  const _ActionTile({
    required this.icon,
    required this.label,
    required this.subtitle,
    required this.color,
    this.badgeCount = 0,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return TactileCard(
      onTap: onTap,
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      child: Row(
        children: [
          Badge.count(
            count: badgeCount,
            isLabelVisible: badgeCount > 0,
            child: Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: color.withValues(alpha: 0.24)),
              ),
              child: Icon(icon, color: color, size: 20),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, letterSpacing: -0.2),
                ),
                const SizedBox(height: 2),
                Text(
                  subtitle,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(fontSize: 10.5, color: AppTheme.mutedOf(context), fontWeight: FontWeight.w500),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
