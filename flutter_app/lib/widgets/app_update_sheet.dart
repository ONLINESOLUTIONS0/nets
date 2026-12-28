import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../services/app_update_service.dart';
import '../state/app_state.dart';
import 'native_ui.dart';

class AppUpdateSheet extends StatefulWidget {
  final AppState appState;
  final AppUpdateInfo? initialInfo;

  const AppUpdateSheet({
    super.key,
    required this.appState,
    this.initialInfo,
  });

  static Future<void> open(BuildContext context, AppState appState) {
    return showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (_) => AppUpdateSheet(
        appState: appState,
        initialInfo: appState.availableUpdate,
      ),
    );
  }

  @override
  State<AppUpdateSheet> createState() => _AppUpdateSheetState();
}

class _AppUpdateSheetState extends State<AppUpdateSheet> with WidgetsBindingObserver {
  AppUpdateInfo? _info;
  bool _checking = false;
  bool _downloading = false;
  bool _waitingForPermission = false;
  bool _hasCachedApk = false;
  int _received = 0;
  int _total = 0;
  String? _statusMsg;
  String? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _info = widget.initialInfo;
    if (_info == null) {
      _check();
    } else {
      _refreshCacheFlag();
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed &&
        _waitingForPermission &&
        !_downloading &&
        mounted) {
      _resumeInstallIfPermitted();
    }
  }

  Future<void> _resumeInstallIfPermitted() async {
    final ok = await widget.appState.updateService.canRequestPackageInstalls();
    if (!mounted) return;
    if (ok) {
      _waitingForPermission = false;
      await _downloadAndInstall();
    }
  }

  Future<void> _refreshCacheFlag() async {
    final info = _info;
    if (info == null || !info.hasUpdate) return;
    final cached = await widget.appState.updateService.findCachedApk(info);
    if (mounted) {
      setState(() => _hasCachedApk = cached != null);
    }
  }

  Future<void> _check() async {
    setState(() {
      _checking = true;
      _error = null;
      _statusMsg = null;
    });
    try {
      final info = await widget.appState.checkAppUpdate();
      final cached = (info != null && info.hasUpdate)
          ? await widget.appState.updateService.findCachedApk(info)
          : null;
      if (mounted) {
        setState(() {
          _info = info;
          _hasCachedApk = cached != null;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _checking = false);
    }
  }

  Future<void> _downloadAndInstall() async {
    final info = _info;
    if (info == null) return;
    final cached = await widget.appState.updateService.findCachedApk(info);
    if (!mounted) return;
    setState(() {
      _hasCachedApk = cached != null;
      _downloading = true;
      _received = 0;
      _total = info.apkSizeBytes;
      _error = null;
      _statusMsg = cached != null
          ? 'Verified APK ready — launching Android installer...'
          : 'Downloading release APK...';
    });
    try {
      final result = await widget.appState.updateService.downloadAndInstall(
        info: info,
        onProgress: (r, t) {
          if (!mounted) return;
          setState(() {
            _received = r;
            _total = t > 0 ? t : info.apkSizeBytes;
          });
        },
      );
      if (!mounted) return;
      final cachedAfter = await widget.appState.updateService.findCachedApk(info);
      if (!mounted) return;
      _hasCachedApk = cachedAfter != null;
      if (result == 'permission_needed') {
        _waitingForPermission = true;
        setState(() {
          _statusMsg =
              'Allow "Install unknown apps" for ABSNET Field Work in Settings — download & install will start automatically when you return.';
        });
      } else if (result == 'opened_browser') {
        setState(() => _statusMsg = 'APK download opened in your browser.');
      } else {
        setState(() => _statusMsg = 'Installer launched! Tap Update on the Android prompt.');
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _hasCachedApk = false;
          _error = e.toString();
        });
      }
    } finally {
      if (mounted) setState(() => _downloading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final info = _info;
    final progress = (_total > 0) ? (_received / _total).clamp(0.0, 1.0) : null;
    final recMb = (_received / (1024 * 1024)).toStringAsFixed(1);
    final totMb = _total > 0 ? (_total / (1024 * 1024)).toStringAsFixed(1) : '?';

    return Padding(
      padding: EdgeInsets.fromLTRB(20, 8, 20, MediaQuery.of(context).viewInsets.bottom + 26),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  gradient: AppTheme.accentGradient,
                  borderRadius: BorderRadius.circular(14),
                ),
                child: const Icon(Icons.system_update_rounded, color: Colors.white, size: 22),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('App Update (GitHub OTA)', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                    Text('Direct APK sync from GitHub Releases', style: TextStyle(fontSize: 12, color: AppTheme.cyan)),
                  ],
                ),
              ),
              IconButton(
                tooltip: 'Re-check GitHub',
                onPressed: (_checking || _downloading) ? null : _check,
                icon: _checking
                    ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                    : const Icon(Icons.refresh_rounded),
              ),
            ],
          ),
          const SizedBox(height: 16),
          if (info != null) ...[
            TactileCard(
              borderColor: (info.hasUpdate ? AppTheme.emerald : AppTheme.cyan).withValues(alpha: 0.45),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      StatusPill(
                        label: info.hasUpdate ? 'NEW UPDATE AVAILABLE' : 'UP TO DATE',
                        color: info.hasUpdate ? AppTheme.emerald : AppTheme.cyan,
                      ),
                      Text(info.apkSizeMb, style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context), fontWeight: FontWeight.w700)),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: _VersionBox(
                          label: 'Installed',
                          version: 'v${info.currentVersion}',
                          sub: 'Build #${info.currentBuildNumber}',
                        ),
                      ),
                      const Padding(
                        padding: EdgeInsets.symmetric(horizontal: 8),
                        child: Icon(Icons.arrow_forward_rounded, color: AppTheme.cyan, size: 18),
                      ),
                      Expanded(
                        child: _VersionBox(
                          label: 'GitHub Latest',
                          version: 'v${info.latestVersion}',
                          sub: info.latestBuildNumber > 0 ? 'Build #${info.latestBuildNumber}' : 'Latest Tag',
                          highlight: info.hasUpdate,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Text(
                    info.releaseNotes,
                    maxLines: 3,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                  ),
                ],
              ),
            ),
          ] else if (_checking)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 28),
              child: Center(child: CircularProgressIndicator()),
            ),
          if (_downloading) ...[
            const SizedBox(height: 14),
            LinearProgressIndicator(
              value: progress,
              minHeight: 8,
              borderRadius: BorderRadius.circular(999),
              color: AppTheme.emerald,
            ),
            const SizedBox(height: 6),
            Text(
              progress != null
                  ? 'Downloading $recMb MB / $totMb MB (${(progress * 100).round()}%)'
                  : 'Downloading $recMb MB...',
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: AppTheme.emerald),
            ),
          ],
          if (_statusMsg != null && !_downloading) ...[
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: AppTheme.emerald.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppTheme.emerald.withValues(alpha: 0.4)),
              ),
              child: Text(_statusMsg!, style: const TextStyle(color: AppTheme.emerald, fontSize: 12.5, fontWeight: FontWeight.w600)),
            ),
          ],
          if (_error != null) ...[
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: AppTheme.crimson.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppTheme.crimson.withValues(alpha: 0.4)),
              ),
              child: Text(_error!, style: const TextStyle(color: AppTheme.crimson, fontSize: 12.5, fontWeight: FontWeight.w600)),
            ),
          ],
          const SizedBox(height: 16),
          ElevatedButton.icon(
            style: ElevatedButton.styleFrom(
              backgroundColor: (info?.hasUpdate ?? false) ? AppTheme.emerald : AppTheme.surfaceOf(context),
            ),
            onPressed: (_checking || _downloading || info == null || !info.hasUpdate) ? null : _downloadAndInstall,
            icon: Icon(
              _downloading
                  ? Icons.downloading_rounded
                  : (info?.hasUpdate ?? false)
                      ? Icons.install_mobile_rounded
                      : Icons.check_circle_outline_rounded,
            ),
            label: Text(
              _downloading
                  ? 'Downloading Update...'
                  : (info?.hasUpdate ?? false)
                      ? (_hasCachedApk ? 'Install Downloaded APK' : 'Download & Install Update')
                      : 'Up to Date — Already Latest APK',
            ),
          ),
          if (info != null && info.hasUpdate) ...[
            const SizedBox(height: 8),
            TextButton.icon(
              onPressed: () => widget.appState.updateService.openInBrowser(info.apkUrl),
              icon: const Icon(Icons.open_in_new_rounded, size: 16),
              label: const Text('Download via Browser Instead'),
            ),
          ],
        ],
      ),
    );
  }
}

class _VersionBox extends StatelessWidget {
  final String label;
  final String version;
  final String sub;
  final bool highlight;

  const _VersionBox({
    required this.label,
    required this.version,
    required this.sub,
    this.highlight = false,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: highlight ? AppTheme.emerald.withValues(alpha: 0.12) : AppTheme.surfaceOf(context),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: highlight ? AppTheme.emerald.withValues(alpha: 0.45) : AppTheme.borderOf(context)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: TextStyle(fontSize: 10.5, color: AppTheme.mutedOf(context), fontWeight: FontWeight.w700)),
          const SizedBox(height: 2),
          Text(version, style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: highlight ? AppTheme.emerald : null)),
          Text(sub, style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context))),
        ],
      ),
    );
  }
}
