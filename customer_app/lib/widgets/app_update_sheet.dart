import 'package:material_ui/material_ui.dart';
import '../core/app_config.dart';
import '../core/app_theme.dart';
import '../services/app_update_service.dart';

class AppUpdateSheet extends StatefulWidget {
  final AppUpdateRelease? initialRelease;

  const AppUpdateSheet({super.key, this.initialRelease});

  @override
  State<AppUpdateSheet> createState() => _AppUpdateSheetState();
}

class _AppUpdateSheetState extends State<AppUpdateSheet> {
  AppVersionInfo? _installed;
  AppUpdateRelease? _release;
  bool _checking = false;
  bool _updateAvailable = false;
  bool _downloading = false;
  double _progress = 0;
  String? _downloadedPath;
  String? _statusMsg;

  @override
  void initState() {
    super.initState();
    _release = widget.initialRelease;
    _load();
  }

  Future<void> _load() async {
    setState(() => _checking = true);
    final info = await AppUpdateService.getInstalledInfo();
    final rel = _release ?? await AppUpdateService.checkLatestRelease();
    final avail = rel != null ? await AppUpdateService.isUpdateAvailable(rel) : false;
    if (!mounted) return;
    setState(() {
      _installed = info;
      _release = rel;
      _updateAvailable = avail;
      _checking = false;
      _statusMsg = rel == null
          ? 'Could not reach GitHub Releases right now.'
          : (avail
              ? 'New version ${rel.version} (${rel.formattedSize}) is ready to install!'
              : 'You already have the latest version (${info.versionName}).');
    });
  }

  Future<void> _downloadAndInstall() async {
    final rel = _release;
    if (rel == null || _downloading) return;

    var path = _downloadedPath;
    if (path == null) {
      setState(() {
        _downloading = true;
        _progress = 0;
        _statusMsg = 'Downloading ${AppConfig.apkAssetName}...';
      });
      try {
        path = await AppUpdateService.downloadApk(
          rel,
          onProgress: (rec, tot) {
            if (!mounted || tot <= 0) return;
            setState(() => _progress = rec / tot);
          },
        );
        _downloadedPath = path;
      } catch (e) {
        if (!mounted) return;
        setState(() {
          _downloading = false;
          _statusMsg = 'Download error: $e';
        });
        return;
      }
    }

    if (!mounted) return;
    setState(() {
      _downloading = false;
      _statusMsg = 'Launching Android package installer...';
    });
    final launched = await AppUpdateService.installApk(path);
    if (!mounted) return;
    if (!launched) {
      setState(() {
        _statusMsg =
            'Enable "Allow from this source" in Android Settings, then tap Install Update again.';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final info = _installed;
    final rel = _release;
    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(11),
                  decoration: BoxDecoration(
                    gradient: AppTheme.accentGradient,
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: const Icon(Icons.system_update_rounded, color: Colors.white),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'ABSNET Customer App Update',
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.textOf(context),
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        info == null
                            ? 'Checking installed version...'
                            : 'Installed: v${info.versionName} (${info.packageName})',
                        style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: AppTheme.cardOf(context),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: AppTheme.borderOf(context)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        rel != null ? 'Latest: v${rel.version}' : 'Latest Release',
                        style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                      ),
                      if (rel != null)
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: (_updateAvailable ? AppTheme.emerald : AppTheme.cyan).withValues(alpha: 0.14),
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            _updateAvailable ? 'UPDATE READY' : 'UP TO DATE',
                            style: TextStyle(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w800,
                              color: _updateAvailable ? AppTheme.emerald : AppTheme.cyan,
                            ),
                          ),
                        ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    _statusMsg ?? 'Checking GitHub Release...',
                    style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
                  ),
                  if (_downloading) ...[
                    const SizedBox(height: 12),
                    ClipRRect(
                      borderRadius: BorderRadius.circular(8),
                      child: LinearProgressIndicator(
                        value: _progress > 0 ? _progress : null,
                        minHeight: 7,
                        color: AppTheme.cyan,
                      ),
                    ),
                  ],
                  if (rel?.releaseNotes != null && rel!.releaseNotes!.trim().isNotEmpty) ...[
                    const SizedBox(height: 10),
                    Text(
                      rel.releaseNotes!.trim(),
                      maxLines: 5,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                    ),
                  ],
                ],
              ),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: (_checking || _downloading) ? null : _load,
                    icon: const Icon(Icons.refresh_rounded, size: 18),
                    label: Text(_checking ? 'Checking...' : 'Check Again'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  flex: 2,
                  child: ElevatedButton.icon(
                    onPressed: (_updateAvailable && !_downloading && !_checking)
                        ? _downloadAndInstall
                        : null,
                    icon: const Icon(Icons.download_rounded, size: 18),
                    label: Text(_downloading ? 'Downloading...' : 'Install Update'),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
