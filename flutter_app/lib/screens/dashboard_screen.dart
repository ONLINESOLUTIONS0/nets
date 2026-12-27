import 'package:material_ui/material_ui.dart';
import '../core/app_config.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
import '../widgets/app_update_sheet.dart';
import '../widgets/native_ui.dart';
import '../widgets/zone_selector_bar.dart';
import 'activation_wizard_screen.dart';
import 'customers_screen.dart';
import 'installations_screen.dart';
import 'kyc_form_screen.dart';
import 'odn_checker_screen.dart';
import 'payments_screen.dart';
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
  Widget build(BuildContext context) {
    final pages = [
      _HomeCommandTab(
        appState: widget.appState,
        onNavigateTab: (idx) => setState(() => _tabIndex = idx),
      ),
      InstallationsScreen(appState: widget.appState),
      CustomersScreen(appState: widget.appState),
      TicketsScreen(appState: widget.appState),
    ];

    return Scaffold(
      body: IndexedStack(index: _tabIndex, children: pages),
      floatingActionButton: _tabIndex == 0 || _tabIndex == 1
          ? FloatingActionButton.extended(
              elevation: 3,
              backgroundColor: AppTheme.cyan,
              foregroundColor: Colors.white,
              shape: const StadiumBorder(),
              onPressed: () async {
                final updated = await Navigator.push<bool>(
                  context,
                  MaterialPageRoute(builder: (_) => ActivationWizardScreen(appState: widget.appState)),
                );
                if (updated == true) {
                  widget.appState.refreshHome();
                }
              },
              icon: const Icon(Icons.add_circle_outline_rounded),
              label: const Text('New Install', style: TextStyle(fontWeight: FontWeight.w800)),
            )
          : null,
      bottomNavigationBar: Container(
        decoration: BoxDecoration(
          border: Border(top: BorderSide(color: AppTheme.borderOf(context))),
        ),
        child: NavigationBar(
          selectedIndex: _tabIndex,
          onDestinationSelected: (i) => setState(() => _tabIndex = i),
          destinations: [
            const NavigationDestination(
              icon: Icon(Icons.space_dashboard_outlined),
              selectedIcon: Icon(Icons.space_dashboard_rounded),
              label: 'Home',
            ),
            NavigationDestination(
              icon: Badge.count(
                count: widget.appState.dashboard?.pendingKycInstalls ?? 0,
                isLabelVisible: (widget.appState.dashboard?.pendingKycInstalls ?? 0) > 0,
                child: const Icon(Icons.handyman_outlined),
              ),
              selectedIcon: const Icon(Icons.handyman_rounded),
              label: 'Installs',
            ),
            const NavigationDestination(
              icon: Icon(Icons.people_outline_rounded),
              selectedIcon: Icon(Icons.people_rounded),
              label: 'Customers',
            ),
            NavigationDestination(
              icon: Badge.count(
                count: widget.appState.dashboard?.openTickets ?? 0,
                isLabelVisible: (widget.appState.dashboard?.openTickets ?? 0) > 0,
                child: const Icon(Icons.support_agent_outlined),
              ),
              selectedIcon: const Icon(Icons.support_agent_rounded),
              label: 'Tickets',
            ),
          ],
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
              // Native Telecom Hero Header Banner
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  gradient: AppTheme.heroGradient,
                  borderRadius: BorderRadius.circular(22),
                  boxShadow: [
                    BoxShadow(
                      color: const Color(0xFF0F2A56).withValues(alpha: 0.32),
                      blurRadius: 18,
                      offset: const Offset(0, 8),
                    ),
                  ],
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Container(
                          width: 44,
                          height: 44,
                          decoration: BoxDecoration(
                            gradient: AppTheme.accentGradient,
                            borderRadius: BorderRadius.circular(14),
                          ),
                          child: Center(
                            child: Text(
                              _initials(engName),
                              style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 15),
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
                          tooltip: appState.isDark ? 'Sunlight Light Mode' : 'Dark NOC Mode',
                          icon: appState.isDark ? Icons.wb_sunny_outlined : Icons.dark_mode_outlined,
                          onTap: appState.toggleTheme,
                        ),
                        const SizedBox(width: 6),
                        _HeroIconButton(
                          tooltip: 'Refresh',
                          icon: Icons.refresh_rounded,
                          onTap: appState.refreshHome,
                        ),
                        const SizedBox(width: 6),
                        _HeroIconButton(
                          tooltip: 'Logout',
                          icon: Icons.logout_rounded,
                          onTap: () async {
                            final ok = await showDialog<bool>(
                              context: context,
                              builder: (ctx) => AlertDialog(
                                title: const Text('Sign Out'),
                                content: const Text('Disconnect from ABSNET Field Work?'),
                                actions: [
                                  TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
                                  ElevatedButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Logout')),
                                ],
                              ),
                            );
                            if (ok == true) {
                              await appState.logout();
                            }
                          },
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),
                    Row(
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
                        const SizedBox(width: 8),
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
                        const Spacer(),
                        InkWell(
                          borderRadius: BorderRadius.circular(999),
                          onTap: () => AppUpdateSheet.open(context, appState),
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                            decoration: BoxDecoration(
                              color: (appState.availableUpdate?.hasUpdate == true)
                                  ? AppTheme.emerald.withValues(alpha: 0.28)
                                  : Colors.white.withValues(alpha: 0.14),
                              borderRadius: BorderRadius.circular(999),
                              border: Border.all(
                                color: (appState.availableUpdate?.hasUpdate == true)
                                    ? AppTheme.emerald
                                    : Colors.white.withValues(alpha: 0.25),
                              ),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  Icons.system_update_rounded,
                                  size: 13,
                                  color: (appState.availableUpdate?.hasUpdate == true)
                                      ? AppTheme.emerald
                                      : Colors.white,
                                ),
                                const SizedBox(width: 5),
                                Text(
                                  (appState.availableUpdate?.hasUpdate == true)
                                      ? 'Update New'
                                      : 'Update',
                                  style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w800),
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
                    title: 'Area Active Users',
                    value: '${dash?.activeCustomers ?? 0}',
                    subtitle: '${dash?.expiringSoon ?? 0} expiring soon',
                    icon: Icons.router_outlined,
                    accent: AppTheme.cyan,
                    onTap: () => onNavigateTab(2),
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

              // Airtel Work 6-Tile Native Command Grid
              GridView.count(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisCount: 3,
                crossAxisSpacing: 10,
                mainAxisSpacing: 10,
                childAspectRatio: 0.96,
                children: [
                  _ActionTile(
                    icon: Icons.rocket_launch_rounded,
                    label: 'Activations\n& Installs',
                    color: AppTheme.cyan,
                    badgeCount: dash?.pendingKycInstalls ?? 0,
                    onTap: () => onNavigateTab(1),
                  ),
                  _ActionTile(
                    icon: Icons.settings_input_hdmi_rounded,
                    label: 'OLT & ONT\nChecker',
                    color: AppTheme.emerald,
                    badgeCount: dash?.unprovisionedOnus ?? 0,
                    onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => OdnCheckerScreen(appState: appState))),
                  ),
                  _ActionTile(
                    icon: Icons.cell_tower_rounded,
                    label: 'Wireless\nActivation',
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
                    label: 'Mobile\nNew KYC',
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
                    label: 'Faults &\nHappy Code',
                    color: AppTheme.crimson,
                    badgeCount: dash?.openTickets ?? 0,
                    onTap: () => onNavigateTab(3),
                  ),
                  _ActionTile(
                    icon: Icons.currency_rupee_rounded,
                    label: 'Online Pay\n& Ledger',
                    color: AppTheme.amber,
                    onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => PaymentsScreen(appState: appState))),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              TactileCard(
                onTap: () => AppUpdateSheet.open(context, appState),
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(9),
                      decoration: BoxDecoration(
                        color: AppTheme.cyan.withValues(alpha: 0.14),
                        borderRadius: BorderRadius.circular(11),
                      ),
                      child: const Icon(Icons.system_update_rounded, color: AppTheme.cyan, size: 20),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'App Version v${AppConfig.appVersion} (Build #${AppConfig.appBuildNumber})',
                            style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                          ),
                          Text(
                            'Tap to check GitHub for direct APK updates',
                            style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                          ),
                        ],
                      ),
                    ),
                    const StatusPill(label: 'Check Update', color: AppTheme.cyan),
                  ],
                ),
              ),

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
                      onTap: () => onNavigateTab(3),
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
                                  '${t.subscriberName ?? ''} • ${t.priority} • ${t.status}',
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

  const _HeroIconButton({
    required this.tooltip,
    required this.icon,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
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
          child: Icon(icon, color: Colors.white, size: 19),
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
  final Color color;
  final int badgeCount;
  final VoidCallback onTap;

  const _ActionTile({
    required this.icon,
    required this.label,
    required this.color,
    this.badgeCount = 0,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return TactileCard(
      onTap: onTap,
      padding: const EdgeInsets.all(10),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Badge.count(
            count: badgeCount,
            isLabelVisible: badgeCount > 0,
            child: Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [color.withValues(alpha: 0.22), color.withValues(alpha: 0.10)],
                ),
                borderRadius: BorderRadius.circular(14),
              ),
              child: Icon(icon, color: color, size: 24),
            ),
          ),
          const SizedBox(height: 8),
          Text(
            label,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, height: 1.15),
          ),
        ],
      ),
    );
  }
}
