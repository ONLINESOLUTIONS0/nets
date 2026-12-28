import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/app_config.dart';
import '../core/app_theme.dart';
import '../core/validators.dart';
import '../services/abs_tune_service.dart';
import '../state/customer_app_state.dart';
import '../widgets/app_update_sheet.dart';
import '../widgets/native_ui.dart';

class SettingsScreen extends StatefulWidget {
  final CustomerAppState state;

  const SettingsScreen({super.key, required this.state});

  @override
  State<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends State<SettingsScreen> {
  final _profileKey = GlobalKey<FormState>();
  late final TextEditingController _emailCtrl;
  final _newPassCtrl = TextEditingController();
  final _confirmPassCtrl = TextEditingController();
  bool _savingProfile = false;

  @override
  void initState() {
    super.initState();
    _emailCtrl = TextEditingController(text: widget.state.customer?.email ?? '');
  }

  @override
  void dispose() {
    _emailCtrl.dispose();
    _newPassCtrl.dispose();
    _confirmPassCtrl.dispose();
    super.dispose();
  }

  Future<void> _saveProfile() async {
    if (!(_profileKey.currentState?.validate() ?? false)) return;
    if (_newPassCtrl.text.isNotEmpty && _newPassCtrl.text != _confirmPassCtrl.text) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('New passwords do not match.'), backgroundColor: AppTheme.crimson),
      );
      return;
    }
    setState(() => _savingProfile = true);
    try {
      final updated = await widget.state.api.updateProfile(
        email: _emailCtrl.text.trim(),
        newPassword: _newPassCtrl.text.isNotEmpty ? _newPassCtrl.text : null,
        confirmation: _newPassCtrl.text.isNotEmpty ? _confirmPassCtrl.text : null,
      );
      widget.state.customer = updated;
      await widget.state.refreshDashboard();
      if (!mounted) return;
      _newPassCtrl.clear();
      _confirmPassCtrl.clear();
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Account settings saved.'),
          backgroundColor: AppTheme.emerald,
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
      );
    } finally {
      if (mounted) setState(() => _savingProfile = false);
    }
  }

  Future<void> _confirmSignOut() async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Sign Out?'),
        content: const Text('You will need your customer username or mobile password to sign back in.'),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Cancel')),
          ElevatedButton(onPressed: () => Navigator.of(ctx).pop(true), child: const Text('Sign Out')),
        ],
      ),
    );
    if (yes == true && mounted) {
      await widget.state.logout();
      if (mounted) Navigator.of(context).popUntil((r) => r.isFirst);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = widget.state.customer;
    return Scaffold(
      appBar: AppBar(title: const Text('Account & Security Settings')),
      body: AnimatedBuilder(
        animation: widget.state,
        builder: (context, _) {
          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
            children: [
              if (c != null)
                TactileCard(
                  gradient: AppTheme.heroGradient,
                  borderColor: AppTheme.cyan.withValues(alpha: 0.35),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Row(
                        children: [
                          CircleAvatar(
                            radius: 26,
                            backgroundColor: AppTheme.cyan.withValues(alpha: 0.2),
                            child: Text(
                              c.displayInitials,
                              style: const TextStyle(
                                color: AppTheme.cyan,
                                fontWeight: FontWeight.w900,
                                fontSize: 18,
                              ),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  c.fullName,
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontWeight: FontWeight.w900,
                                    fontSize: 17,
                                  ),
                                ),
                                Text(
                                  '@${c.username} • ${c.phone}',
                                  style: const TextStyle(color: Colors.white70, fontSize: 12.5),
                                ),
                              ],
                            ),
                          ),
                          StatusPill(label: c.status, color: AppTheme.statusColor(c.status)),
                        ],
                      ),
                      const SizedBox(height: 14),
                      _InfoLine('Connection Type', c.connectionType),
                      if (c.area != null) _InfoLine('Service Area', c.area!),
                      if (c.pppoeUsername != null) _InfoLine('PPPoE User', c.pppoeUsername!),
                      if (c.cafNumber != null) _InfoLine('CAF Number', c.cafNumber!),
                      if (c.ontSerial != null) _InfoLine('ONT Serial', c.ontSerial!),
                      if (c.fatCode != null) _InfoLine('FAT Box', c.fatCode!),
                      if (c.ontRxPower != null)
                        _InfoLine(
                          'Optical Signal',
                          c.ontRxPower!,
                          valueColor: AppTheme.opticalColor(c.ontRxPower),
                        ),
                      if (c.address != null) _InfoLine('Address', c.address!),
                    ],
                  ),
                ),
              const SizedBox(height: 16),
              TactileCard(
                child: Form(
                  key: _profileKey,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const SectionEyebrow(title: 'Email & Password'),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: _emailCtrl,
                        keyboardType: TextInputType.emailAddress,
                        decoration: const InputDecoration(
                          labelText: 'Email Address',
                          prefixIcon: Icon(Icons.email_outlined),
                        ),
                        validator: (v) => FormValidators.email(v, required: false),
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: _newPassCtrl,
                        obscureText: true,
                        decoration: const InputDecoration(
                          labelText: 'New Password (optional)',
                          prefixIcon: Icon(Icons.lock_outline_rounded),
                        ),
                        validator: (v) => FormValidators.password(v, required: false),
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: _confirmPassCtrl,
                        obscureText: true,
                        decoration: const InputDecoration(
                          labelText: 'Confirm New Password',
                          prefixIcon: Icon(Icons.lock_reset_rounded),
                        ),
                      ),
                      const SizedBox(height: 14),
                      ElevatedButton(
                        onPressed: _savingProfile ? null : _saveProfile,
                        child: Text(_savingProfile ? 'Saving...' : 'Update Account Details'),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 16),
              TactileCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const SectionEyebrow(title: 'Security, Sound & App Updates'),
                    const SizedBox(height: 8),
                    SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      secondary: const Icon(Icons.dark_mode_outlined),
                      title: const Text('Dark Theme'),
                      subtitle: const Text('OLED Obsidian dark appearance'),
                      value: widget.state.darkMode,
                      onChanged: (v) => widget.state.toggleDarkTheme(v),
                    ),
                    SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      secondary: const Icon(Icons.fingerprint_rounded, color: AppTheme.cyan),
                      title: const Text('Fingerprint / Screen Unlock'),
                      subtitle: Text(
                        widget.state.biometricAvailable
                            ? 'Protect account & billing on app launch'
                            : 'Enable device screen lock in Android Settings to use',
                      ),
                      value: widget.state.biometricEnabled,
                      onChanged: (v) async {
                        final ok = await widget.state.setBiometricEnabled(v);
                        if (!context.mounted) return;
                        if (!ok && v) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            const SnackBar(
                              content: Text('Biometric or device screen lock verification unavailable.'),
                              backgroundColor: AppTheme.amber,
                            ),
                          );
                        }
                      },
                    ),
                    if (widget.state.biometricEnabled)
                      Align(
                        alignment: Alignment.centerRight,
                        child: TextButton.icon(
                          onPressed: widget.state.lockApp,
                          icon: const Icon(Icons.lock_clock_outlined, size: 17),
                          label: const Text('Lock App Now'),
                        ),
                      ),
                    SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      secondary: const Icon(Icons.music_note_rounded, color: AppTheme.indigo),
                      title: const Text('ABS Alert Notification Tune'),
                      subtitle: const Text('Play custom ABS alert chime on due & expiry notices'),
                      value: widget.state.absTuneEnabled,
                      onChanged: (v) => widget.state.setAbsTuneEnabled(v),
                    ),
                    Align(
                      alignment: Alignment.centerRight,
                      child: TextButton.icon(
                        key: const ValueKey('test_abs_tune_btn'),
                        onPressed: () async {
                          final played = await AbsTuneService.playTune();
                          if (!context.mounted) return;
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                              content: Text(
                                played
                                    ? 'Playing ABS Alert Notification Tune'
                                    : 'ABS Tune ready (audio plays on Android device)',
                              ),
                            ),
                          );
                        },
                        icon: const Icon(Icons.volume_up_rounded, size: 17),
                        label: const Text('Test ABS Tune'),
                      ),
                    ),
                    ListTile(
                      key: const ValueKey('expiry_alert_schedule_tile'),
                      contentPadding: EdgeInsets.zero,
                      leading: const Icon(Icons.notifications_active_outlined, color: AppTheme.amber),
                      title: const Text('Pre-Expiry Alerts (7, 3, 2 & 1 Day)'),
                      subtitle: Text(
                        c?.expiryDate != null
                            ? 'Phone & WhatsApp/SMS reminders armed before ${c!.expiryDate}'
                            : 'Background phone alerts active 7, 3, 2 & 1 day before expiry',
                      ),
                      trailing: const StatusPill(label: 'Armed', color: AppTheme.emerald),
                      onTap: () async {
                        await AbsTuneService.ensureNotificationPermission();
                        if (widget.state.dashboard != null) {
                          await AbsTuneService.syncExpiryReminders(
                            expiryDate: c?.expiryDate,
                            planName: c?.planName,
                            fullName: c?.fullName,
                            unpaidDue: widget.state.dashboard?.billingSummary.unpaidTotal ?? 0,
                            playTune: widget.state.absTuneEnabled,
                          );
                        }
                        if (!context.mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                            content: Text('Background alerts armed for 7, 3, 2 & 1 day before expiry.'),
                            backgroundColor: AppTheme.emerald,
                          ),
                        );
                      },
                    ),
                    const Divider(height: 20),
                    ListTile(
                      key: const ValueKey('check_customer_update_tile'),
                      contentPadding: EdgeInsets.zero,
                      leading: const Icon(Icons.system_update_rounded, color: AppTheme.emerald),
                      title: const Text('Check for App Update'),
                      subtitle: Text(
                        'v${AppConfig.appVersion} (Build #${AppConfig.appBuildNumber} • ${AppConfig.appCommitSha})',
                      ),
                      trailing: widget.state.availableUpdate != null
                          ? const StatusPill(label: 'New APK', color: AppTheme.emerald)
                          : const Icon(Icons.chevron_right_rounded),
                      onTap: () => showModalBottomSheet<void>(
                        context: context,
                        isScrollControlled: true,
                        builder: (_) => AppUpdateSheet(initialRelease: widget.state.availableUpdate),
                      ),
                    ),
                    if (c?.supportPhone != null && c!.supportPhone!.isNotEmpty)
                      ListTile(
                        contentPadding: EdgeInsets.zero,
                        leading: const Icon(Icons.call_rounded, color: AppTheme.cyan),
                        title: const Text('Call Customer Helpline'),
                        subtitle: Text(c.supportPhone!),
                        trailing: const Icon(Icons.open_in_new_rounded, size: 18),
                        onTap: () {
                          final tel = Uri.parse('tel:${c.supportPhone}');
                          launchUrl(tel, mode: LaunchMode.externalApplication);
                        },
                      ),
                  ],
                ),
              ),
              const SizedBox(height: 18),
              OutlinedButton.icon(
                style: OutlinedButton.styleFrom(
                  foregroundColor: AppTheme.crimson,
                  side: BorderSide(color: AppTheme.crimson.withValues(alpha: 0.45)),
                ),
                onPressed: _confirmSignOut,
                icon: const Icon(Icons.logout_rounded),
                label: const Text('Sign Out'),
              ),
            ],
          );
        },
      ),
    );
  }
}

class _InfoLine extends StatelessWidget {
  final String label;
  final String value;
  final Color? valueColor;

  const _InfoLine(this.label, this.value, {this.valueColor});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 5),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 112,
            child: Text(label, style: const TextStyle(color: Colors.white60, fontSize: 12)),
          ),
          Expanded(
            child: Text(
              value,
              style: TextStyle(
                color: valueColor ?? Colors.white,
                fontWeight: FontWeight.w700,
                fontSize: 12.5,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
