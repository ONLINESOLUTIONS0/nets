import 'package:material_ui/material_ui.dart';
import '../core/app_config.dart';
import '../core/app_theme.dart';
import '../services/abs_tune_service.dart';
import '../state/app_state.dart';
import '../widgets/app_update_sheet.dart';
import '../widgets/native_ui.dart';
import 'profile_screen.dart';

class SettingsScreen extends StatefulWidget {
  final AppState appState;

  const SettingsScreen({super.key, required this.appState});

  @override
  State<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends State<SettingsScreen> {
  bool _checkingUpdate = false;

  Future<void> _checkAndOpenUpdate() async {
    setState(() => _checkingUpdate = true);
    try {
      await widget.appState.checkAppUpdate();
    } catch (_) {} finally {
      if (mounted) setState(() => _checkingUpdate = false);
    }
    if (mounted) {
      await AppUpdateSheet.open(context, widget.appState);
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = widget.appState.user;
    final upd = widget.appState.availableUpdate;
    final hasUpdate = upd?.hasUpdate == true;

    return Scaffold(
      appBar: AppBar(title: const Text('App Settings')),
      body: ListenableBuilder(
        listenable: widget.appState,
        builder: (context, _) {
          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 30),
            children: [
              // 1. App Updates (GitHub OTA)
              const SectionEyebrow(title: 'App Updates'),
              const SizedBox(height: 8),
              TactileCard(
                onTap: _checkingUpdate ? null : _checkAndOpenUpdate,
                borderColor: hasUpdate ? AppTheme.emerald.withValues(alpha: 0.5) : null,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            gradient: hasUpdate ? null : AppTheme.accentGradient,
                            color: hasUpdate ? AppTheme.emerald.withValues(alpha: 0.16) : null,
                            borderRadius: BorderRadius.circular(13),
                          ),
                          child: Icon(
                            Icons.system_update_rounded,
                            color: hasUpdate ? AppTheme.emerald : Colors.white,
                            size: 22,
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'ABSNET Field Work v${AppConfig.appVersion} (Build #${AppConfig.appBuildNumber})',
                                style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                hasUpdate
                                    ? 'New GitHub release v${upd!.latestVersion} is ready'
                                    : 'GitHub Release Auto-Updater',
                                style: TextStyle(fontSize: 12, color: hasUpdate ? AppTheme.emerald : AppTheme.mutedOf(context)),
                              ),
                            ],
                          ),
                        ),
                        StatusPill(
                          label: hasUpdate ? 'Update Available' : 'Check Update',
                          color: hasUpdate ? AppTheme.emerald : AppTheme.cyan,
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    ElevatedButton.icon(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: hasUpdate ? AppTheme.emerald : AppTheme.cyan,
                      ),
                      onPressed: _checkingUpdate ? null : _checkAndOpenUpdate,
                      icon: _checkingUpdate
                          ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                          : const Icon(Icons.system_update_alt_rounded, size: 18),
                      label: Text(_checkingUpdate ? 'Checking GitHub...' : 'App Update (GitHub Release)'),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // 2. Display & Theme
              const SectionEyebrow(title: 'Display & Preferences'),
              const SizedBox(height: 8),
              TactileCard(
                child: Column(
                  children: [
                    SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      secondary: Icon(
                        widget.appState.isDark ? Icons.dark_mode_rounded : Icons.wb_sunny_rounded,
                        color: AppTheme.cyan,
                      ),
                      title: const Text('Dark NOC Mode', style: TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text(
                        widget.appState.isDark ? 'Optimized for low-light field & NOC use' : 'Sunlight Outdoor Mode enabled',
                        style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                      ),
                      value: widget.appState.isDark,
                      onChanged: (_) => widget.appState.toggleTheme(),
                    ),
                    const Divider(),
                    SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      secondary: Icon(
                        Icons.fingerprint_rounded,
                        color: widget.appState.biometricEnabled ? AppTheme.emerald : AppTheme.cyan,
                      ),
                      title: const Text('Fingerprint / Screen Unlock', style: TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text(
                        widget.appState.biometricEnabled
                            ? 'Protected with device biometric / lock on startup'
                            : 'Require fingerprint when opening ABSNET app',
                        style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                      ),
                      value: widget.appState.biometricEnabled,
                      onChanged: (val) async {
                        if (val) {
                          final ok = await widget.appState.enableBiometric();
                          if (!context.mounted) return;
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                              content: Text(
                                ok
                                    ? 'Fingerprint unlock enabled!'
                                    : 'Set up fingerprint or screen lock in phone Settings first.',
                              ),
                              backgroundColor: ok ? AppTheme.emerald : AppTheme.amber,
                            ),
                          );
                        } else {
                          await widget.appState.disableBiometric();
                        }
                      },
                    ),
                    if (widget.appState.biometricEnabled && widget.appState.isAuthenticated)
                      Align(
                        alignment: Alignment.centerRight,
                        child: TextButton.icon(
                          onPressed: () {
                            widget.appState.lockApp();
                            Navigator.of(context).popUntil((r) => r.isFirst);
                          },
                          icon: const Icon(Icons.lock_rounded, size: 16),
                          label: const Text('Lock App Now'),
                        ),
                      ),
                    const Divider(),
                    SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      secondary: Icon(
                        Icons.music_note_rounded,
                        color: widget.appState.absTuneEnabled ? AppTheme.emerald : AppTheme.mutedOf(context),
                      ),
                      title: const Text('ABS Alert Notification Tune', style: TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text(
                        widget.appState.absTuneEnabled
                            ? 'Signature ABS chime plays for urgent ONT & lead alerts'
                            : 'Silent notifications only',
                        style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                      ),
                      value: widget.appState.absTuneEnabled,
                      onChanged: (v) => widget.appState.toggleAbsTune(v),
                    ),
                    Align(
                      alignment: Alignment.centerRight,
                      child: OutlinedButton.icon(
                        onPressed: () async {
                          final played = await AbsTuneService.playTune();
                          if (!context.mounted) return;
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                              content: Text(
                                played
                                    ? 'Playing ABS Alert Notification Tune'
                                    : 'ABS Tune channel active on Android devices',
                              ),
                            ),
                          );
                        },
                        icon: const Icon(Icons.volume_up_rounded, size: 17),
                        label: const Text('Test ABS Tune'),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // 3. Profile, Areas & Account
              if (user != null) ...[
                const SectionEyebrow(title: 'Engineer Profile'),
                const SizedBox(height: 8),
                TactileCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Row(
                        children: [
                          _SettingsAvatar(
                            name: user.fullName,
                            photoUrl: user.resolvedPhotoUrl(widget.appState.api.baseUrl),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(user.fullName, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                                const SizedBox(height: 2),
                                Text(
                                  '${user.role}${user.employeeCode != null ? ' • ${user.employeeCode}' : ''}${user.phone != null ? ' • ${user.phone}' : ''}',
                                  style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                      if (user.zones.isNotEmpty) ...[
                        const SizedBox(height: 10),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: user.zones
                              .map((z) => StatusPill(label: '${z.name} (${z.code})', color: AppTheme.cyan))
                              .toList(),
                        ),
                      ],
                      const SizedBox(height: 14),
                      ElevatedButton.icon(
                        onPressed: () => Navigator.push(
                          context,
                          MaterialPageRoute(builder: (_) => ProfileScreen(appState: widget.appState)),
                        ),
                        icon: const Icon(Icons.manage_accounts_rounded, size: 19),
                        label: const Text('My Profile (Photo, Mobile & Password)'),
                      ),
                      const SizedBox(height: 10),
                      OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppTheme.crimson,
                          side: BorderSide(color: AppTheme.crimson.withValues(alpha: 0.45)),
                        ),
                        onPressed: () async {
                          await widget.appState.logout();
                          if (context.mounted) Navigator.pop(context);
                        },
                        icon: const Icon(Icons.logout_rounded),
                        label: const Text('Sign Out'),
                      ),
                    ],
                  ),
                ),
              ],
            ],
          );
        },
      ),
    );
  }
}

class _SettingsAvatar extends StatelessWidget {
  final String name;
  final String? photoUrl;

  const _SettingsAvatar({required this.name, this.photoUrl});

  String _initials() {
    final parts = name.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.isEmpty) return 'FE';
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return (parts.first.substring(0, 1) + parts.last.substring(0, 1)).toUpperCase();
  }

  @override
  Widget build(BuildContext context) {
    final init = _initials();
    return Container(
      width: 48,
      height: 48,
      decoration: BoxDecoration(
        gradient: AppTheme.accentGradient,
        borderRadius: BorderRadius.circular(15),
      ),
      clipBehavior: Clip.antiAlias,
      child: photoUrl != null
          ? Image.network(
              photoUrl!,
              fit: BoxFit.cover,
              errorBuilder: (_, _, _) => Center(
                child: Text(init, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 16)),
              ),
            )
          : Center(
              child: Text(init, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 16)),
            ),
    );
  }
}
