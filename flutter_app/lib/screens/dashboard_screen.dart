import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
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
              backgroundColor: AppTheme.cyan,
              foregroundColor: Colors.white,
              onPressed: () async {
                final updated = await Navigator.push<bool>(
                  context,
                  MaterialPageRoute(builder: (_) => ActivationWizardScreen(appState: widget.appState)),
                );
                if (updated == true) {
                  widget.appState.refreshHome();
                }
              },
              icon: const Icon(Icons.add_circle_outline),
              label: const Text('New Install', style: TextStyle(fontWeight: FontWeight.w700)),
            )
          : null,
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tabIndex,
        onDestinationSelected: (i) => setState(() => _tabIndex = i),
        destinations: [
          const NavigationDestination(icon: Icon(Icons.dashboard_outlined), selectedIcon: Icon(Icons.dashboard), label: 'Home'),
          NavigationDestination(
            icon: Badge.count(
              count: widget.appState.dashboard?.pendingKycInstalls ?? 0,
              isLabelVisible: (widget.appState.dashboard?.pendingKycInstalls ?? 0) > 0,
              child: const Icon(Icons.handyman_outlined),
            ),
            selectedIcon: const Icon(Icons.handyman),
            label: 'Installs',
          ),
          const NavigationDestination(icon: Icon(Icons.people_outline), selectedIcon: Icon(Icons.people), label: 'Customers'),
          NavigationDestination(
            icon: Badge.count(
              count: widget.appState.dashboard?.openTickets ?? 0,
              isLabelVisible: (widget.appState.dashboard?.openTickets ?? 0) > 0,
              child: const Icon(Icons.support_agent_outlined),
            ),
            selectedIcon: const Icon(Icons.support_agent),
            label: 'Tickets',
          ),
        ],
      ),
    );
  }
}

class _HomeCommandTab extends StatelessWidget {
  final AppState appState;
  final ValueChanged<int> onNavigateTab;

  const _HomeCommandTab({required this.appState, required this.onNavigateTab});

  @override
  Widget build(BuildContext context) {
    final user = appState.user;
    final dash = appState.dashboard;
    final zones = appState.availableZones;

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              user?.fullName ?? 'Field Engineer',
              style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
            ),
            Text(
              '${user?.role ?? 'Engineer'}${user?.employeeCode != null ? ' • ${user!.employeeCode}' : ''}',
              style: TextStyle(fontSize: 12, color: Theme.of(context).textTheme.bodySmall?.color),
            ),
          ],
        ),
        actions: [
          IconButton(
            tooltip: appState.isDark ? 'Sunlight Light Mode' : 'Dark NOC Mode',
            onPressed: appState.toggleTheme,
            icon: Icon(appState.isDark ? Icons.wb_sunny_outlined : Icons.dark_mode_outlined),
          ),
          IconButton(
            tooltip: 'Refresh',
            onPressed: appState.refreshHome,
            icon: const Icon(Icons.refresh),
          ),
          IconButton(
            tooltip: 'Logout',
            onPressed: () async {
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
            icon: const Icon(Icons.logout),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: appState.refreshHome,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 96),
          children: [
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
              childAspectRatio: 1.75,
              children: [
                _KpiCard(
                  title: 'Pending KYC Installs',
                  value: '${dash?.pendingKycInstalls ?? 0}',
                  icon: Icons.fiber_new_rounded,
                  accent: AppTheme.amber,
                  onTap: () => onNavigateTab(1),
                ),
                _KpiCard(
                  title: 'Open Complaints',
                  value: '${dash?.openTickets ?? 0}',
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
                  subtitle: '${dash?.oltsOnline ?? 0}/${dash?.oltsTotal ?? 0} OLTs Online',
                  icon: Icons.qr_code_2_rounded,
                  accent: AppTheme.emerald,
                  onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => PaymentsScreen(appState: appState))),
                ),
              ],
            ),

            const SizedBox(height: 20),
            const Text('ENGINEER WORKFLOWS', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, letterSpacing: 1.1)),
            const SizedBox(height: 10),

            // Airtel Work 6-Tile Command Grid
            GridView.count(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              crossAxisCount: 3,
              crossAxisSpacing: 10,
              mainAxisSpacing: 10,
              childAspectRatio: 1.0,
              children: [
                _ActionTile(
                  icon: Icons.rocket_launch_outlined,
                  label: 'Activations\n& Installs',
                  color: AppTheme.cyan,
                  badgeCount: dash?.pendingKycInstalls ?? 0,
                  onTap: () => onNavigateTab(1),
                ),
                _ActionTile(
                  icon: Icons.settings_input_hdmi_outlined,
                  label: 'OLT & ONT\nChecker',
                  color: AppTheme.emerald,
                  badgeCount: dash?.unprovisionedOnus ?? 0,
                  onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => OdnCheckerScreen(appState: appState))),
                ),
                _ActionTile(
                  icon: Icons.wifi_tethering,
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
                  icon: Icons.badge_outlined,
                  label: 'Mobile\nNew KYC',
                  color: const Color(0xFF8B5CF6),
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
                  icon: Icons.build_circle_outlined,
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

            if ((dash?.urgentInstalls ?? []).isNotEmpty) ...[
              const SizedBox(height: 22),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('URGENT KYC INSTALLATIONS', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, letterSpacing: 1.1)),
                  TextButton(onPressed: () => onNavigateTab(1), child: const Text('See All')),
                ],
              ),
              ...dash!.urgentInstalls.map((job) => Card(
                    margin: const EdgeInsets.only(bottom: 10),
                    child: ListTile(
                      leading: CircleAvatar(
                        backgroundColor: AppTheme.cyan.withValues(alpha: 0.14),
                        child: Icon(
                          job.connectionType == 'Wireless' ? Icons.wifi : Icons.settings_input_component,
                          color: AppTheme.cyan,
                        ),
                      ),
                      title: Text(job.fullName, style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text('${job.connectionType} • ${job.zoneName ?? job.area ?? 'Zone'} • ${job.phone}'),
                      trailing: ElevatedButton(
                        style: ElevatedButton.styleFrom(minimumSize: const Size(74, 36), padding: const EdgeInsets.symmetric(horizontal: 12)),
                        onPressed: () async {
                          await Navigator.push(
                            context,
                            MaterialPageRoute(builder: (_) => ActivationWizardScreen(appState: appState, job: job)),
                          );
                          appState.refreshHome();
                        },
                        child: const Text('Install', style: TextStyle(fontSize: 12.5)),
                      ),
                    ),
                  )),
            ],

            if ((dash?.urgentTickets ?? []).isNotEmpty) ...[
              const SizedBox(height: 16),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('PRIORITY TICKETS', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, letterSpacing: 1.1)),
                  TextButton(onPressed: () => onNavigateTab(3), child: const Text('See All')),
                ],
              ),
              ...dash!.urgentTickets.map((t) => Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      leading: CircleAvatar(
                        backgroundColor: AppTheme.crimson.withValues(alpha: 0.14),
                        child: Text('#${t.id}', style: const TextStyle(color: AppTheme.crimson, fontWeight: FontWeight.w800, fontSize: 12)),
                      ),
                      title: Text(t.subject, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text('${t.subscriberName ?? ''} • ${t.priority} • ${t.status}'),
                      onTap: () => onNavigateTab(3),
                    ),
                  )),
            ],
          ],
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
    return Card(
      margin: EdgeInsets.zero,
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Text(title, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
                  ),
                  Icon(icon, color: accent, size: 18),
                ],
              ),
              Text(value, style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: accent)),
              if (subtitle != null)
                Text(subtitle!, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11)),
            ],
          ),
        ),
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
    return Card(
      margin: EdgeInsets.zero,
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(10),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Badge.count(
                count: badgeCount,
                isLabelVisible: badgeCount > 0,
                child: Container(
                  padding: const EdgeInsets.all(11),
                  decoration: BoxDecoration(
                    color: color.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(12),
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
        ),
      ),
    );
  }
}
