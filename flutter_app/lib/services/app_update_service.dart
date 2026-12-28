import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import '../core/app_config.dart';
import 'apk_file_writer.dart';

class AppUpdateInfo {
  final String currentVersion;
  final int currentBuildNumber;
  final String currentCommitSha;
  final String latestVersion;
  final int latestBuildNumber;
  final String latestCommitSha;
  final String apkUrl;
  final int apkSizeBytes;
  final String releaseNotes;
  final String? publishedAt;
  final bool hasUpdate;

  const AppUpdateInfo({
    required this.currentVersion,
    required this.currentBuildNumber,
    required this.currentCommitSha,
    required this.latestVersion,
    required this.latestBuildNumber,
    required this.latestCommitSha,
    required this.apkUrl,
    required this.apkSizeBytes,
    required this.releaseNotes,
    this.publishedAt,
    required this.hasUpdate,
  });

  String get apkSizeMb {
    if (apkSizeBytes <= 0) return 'APK';
    return '${(apkSizeBytes / (1024 * 1024)).toStringAsFixed(1)} MB';
  }
}

class AppUpdateService {
  static const MethodChannel _channel = MethodChannel('in.absnet.absnet_engineer/updater');

  final http.Client _client;
  final bool Function()? isAndroidOverride;

  AppUpdateService({http.Client? client, this.isAndroidOverride}) : _client = client ?? http.Client();

  bool get isAndroidNative =>
      isAndroidOverride != null ? isAndroidOverride!() : (!kIsWeb && defaultTargetPlatform == TargetPlatform.android);

  Future<Map<String, dynamic>> getInstalledAppInfo() async {
    if (!isAndroidNative) {
      return {
        'versionName': AppConfig.appVersion,
        'versionCode': AppConfig.appBuildNumber,
        'cacheDir': '',
        'canRequestPackageInstalls': false,
      };
    }
    try {
      final raw = await _channel.invokeMapMethod<String, dynamic>('getAppInfo');
      return raw ??
          {
            'versionName': AppConfig.appVersion,
            'versionCode': AppConfig.appBuildNumber,
            'cacheDir': '',
            'canRequestPackageInstalls': false,
          };
    } catch (_) {
      return {
        'versionName': AppConfig.appVersion,
        'versionCode': AppConfig.appBuildNumber,
        'cacheDir': '',
        'canRequestPackageInstalls': false,
      };
    }
  }

  Future<AppUpdateInfo> checkForUpdate() async {
    final installed = await getInstalledAppInfo();
    final localBuild = (installed['versionCode'] as num?)?.toInt() ?? AppConfig.appBuildNumber;
    final effectiveLocalBuild = localBuild > AppConfig.appBuildNumber ? localBuild : AppConfig.appBuildNumber;
    final localVersion = (installed['versionName']?.toString().isNotEmpty == true)
        ? installed['versionName'].toString()
        : AppConfig.appVersion;
    final localCommit = AppConfig.appCommitSha;

    final ts = DateTime.now().millisecondsSinceEpoch;
    final uri = Uri.parse(
      'https://api.github.com/repos/${AppConfig.githubRepo}/releases/tags/${AppConfig.githubReleaseTag}?t=$ts',
    );
    final res = await _client.get(
      uri,
      headers: const {
        'Accept': 'application/vnd.github+json',
        'Cache-Control': 'no-cache',
      },
    ).timeout(const Duration(seconds: 20));

    if (res.statusCode != 200) {
      throw Exception('GitHub Release check failed (HTTP ${res.statusCode}).');
    }

    final json = Map<String, dynamic>.from(jsonDecode(res.body) as Map);
    final assets = (json['assets'] as List? ?? [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();

    Map<String, dynamic>? apkAsset;
    Map<String, dynamic>? versionAsset;
    for (final a in assets) {
      final name = (a['name'] ?? '').toString();
      if (name == AppConfig.apkAssetName || name.endsWith('.apk')) {
        apkAsset ??= a;
      } else if (name == AppConfig.versionAssetName) {
        versionAsset ??= a;
      }
    }

    final bodyText = (json['body'] ?? '').toString();
    var remoteBuild = 0;
    var remoteVersion = (json['name'] ?? '').toString();
    var remoteCommit = '';

    if (versionAsset != null && versionAsset['browser_download_url'] != null) {
      try {
        final vUri = Uri.parse(versionAsset['browser_download_url'].toString()).replace(
          queryParameters: {'t': '$ts'},
        );
        final vRes = await _client
            .get(vUri, headers: const {'Cache-Control': 'no-cache'})
            .timeout(const Duration(seconds: 10));
        if (vRes.statusCode == 200) {
          final vMap = Map<String, dynamic>.from(jsonDecode(vRes.body) as Map);
          remoteBuild = (vMap['build_number'] as num?)?.toInt() ?? 0;
          remoteVersion = (vMap['version'] ?? remoteVersion).toString();
          remoteCommit = (vMap['commit_sha'] ?? '').toString();
        }
      } catch (_) {}
    }

    if (remoteBuild == 0) {
      final buildMatch = RegExp(r'Build:\s*#?(\d+)', caseSensitive: false).firstMatch(bodyText);
      if (buildMatch != null) {
        remoteBuild = int.tryParse(buildMatch.group(1)!) ?? 0;
      }
    }
    if (remoteCommit.isEmpty) {
      final commitMatch = RegExp(r'commit\s+([0-9a-f]{7,40})', caseSensitive: false).firstMatch(bodyText);
      if (commitMatch != null) {
        remoteCommit = commitMatch.group(1)!;
      }
    }
    if (remoteVersion.isEmpty || remoteVersion.startsWith('ABSNET')) {
      final verMatch = RegExp(r'Version:\s*([0-9]+\.[0-9]+\.[0-9]+)', caseSensitive: false).firstMatch(bodyText);
      remoteVersion = verMatch?.group(1) ?? (remoteBuild > 0 ? '1.0.$remoteBuild' : AppConfig.appVersion);
    }

    final apkUrl = (apkAsset?['browser_download_url'] ??
            'https://github.com/${AppConfig.githubRepo}/releases/download/${AppConfig.githubReleaseTag}/${AppConfig.apkAssetName}')
        .toString();
    final apkSize = (apkAsset?['size'] as num?)?.toInt() ?? 0;

    final buildNewer = remoteBuild > effectiveLocalBuild;
    final commitNewer = remoteBuild <= 0 &&
        remoteCommit.isNotEmpty &&
        localCommit != 'local' &&
        !remoteCommit.toLowerCase().startsWith(localCommit.toLowerCase()) &&
        !localCommit.toLowerCase().startsWith(remoteCommit.toLowerCase());

    return AppUpdateInfo(
      currentVersion: localVersion,
      currentBuildNumber: effectiveLocalBuild,
      currentCommitSha: localCommit,
      latestVersion: remoteVersion,
      latestBuildNumber: remoteBuild,
      latestCommitSha: remoteCommit,
      apkUrl: apkUrl,
      apkSizeBytes: apkSize,
      releaseNotes: bodyText.isNotEmpty ? bodyText : 'Latest automated release from GitHub.',
      publishedAt: json['published_at']?.toString(),
      hasUpdate: buildNewer || commitNewer,
    );
  }

  String _releaseKey(AppUpdateInfo info) =>
      '${info.latestVersion}+${info.latestBuildNumber}+${info.latestCommitSha}';

  Future<bool> canRequestPackageInstalls() async {
    if (!isAndroidNative) return true;
    try {
      return (await _channel.invokeMethod<bool>('canRequestPackageInstalls')) ?? true;
    } catch (_) {
      return true;
    }
  }

  Future<bool> openInstallPermissionSettings() async {
    if (!isAndroidNative) return false;
    try {
      return (await _channel.invokeMethod<bool>('openInstallPermissionSettings')) ?? false;
    } catch (_) {
      return false;
    }
  }

  Future<String?> findCachedApk(AppUpdateInfo info) async {
    if (!isAndroidNative) return null;
    final installed = await getInstalledAppInfo();
    final cacheDir = (installed['cacheDir'] ?? '').toString();
    if (cacheDir.isEmpty) return null;
    return findVerifiedCachedApk(
      directoryPath: cacheDir,
      fileName: AppConfig.apkAssetName,
      releaseKey: _releaseKey(info),
      expectedBytes: info.apkSizeBytes > 0 ? info.apkSizeBytes : null,
    );
  }

  /// Downloads APK cleanly on Android (or reuses verified cached APK) and triggers native Package Installer.
  /// Returns `'started'`, `'permission_needed'`, or `'opened_browser'`.
  Future<String> downloadAndInstall({
    required AppUpdateInfo info,
    required void Function(int received, int total) onProgress,
  }) async {
    if (!isAndroidNative) {
      await openInBrowser(info.apkUrl);
      return 'opened_browser';
    }

    final hasPerm = await canRequestPackageInstalls();
    if (!hasPerm) {
      await openInstallPermissionSettings();
      return 'permission_needed';
    }

    final installed = await getInstalledAppInfo();
    final cacheDir = (installed['cacheDir'] ?? '').toString();
    if (cacheDir.isEmpty) {
      await openInBrowser(info.apkUrl);
      return 'opened_browser';
    }

    final ts = DateTime.now().millisecondsSinceEpoch;
    final dlUri = Uri.parse(info.apkUrl).replace(
      queryParameters: {
        ...Uri.parse(info.apkUrl).queryParameters,
        'v': '${info.latestVersion}_${info.latestBuildNumber}_$ts',
      },
    );
    final apkPath = await streamUrlToFile(
      client: _client,
      url: dlUri,
      directoryPath: cacheDir,
      fileName: AppConfig.apkAssetName,
      onProgress: onProgress,
      releaseKey: _releaseKey(info),
      expectedBytes: info.apkSizeBytes > 0 ? info.apkSizeBytes : null,
    );

    final status = await _channel.invokeMethod<String>('installApk', {'path': apkPath});
    return status ?? 'started';
  }

  Future<void> openInBrowser(String url) async {
    await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
  }
}
