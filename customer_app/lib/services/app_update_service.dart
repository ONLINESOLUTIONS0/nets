import 'dart:convert';
import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import '../core/app_config.dart';
import 'apk_file_writer.dart';

class AppVersionInfo {
  final String versionName;
  final int versionCode;
  final String packageName;
  final String cacheDir;
  final bool canRequestPackageInstalls;

  const AppVersionInfo({
    required this.versionName,
    required this.versionCode,
    required this.packageName,
    this.cacheDir = '',
    this.canRequestPackageInstalls = true,
  });
}

class AppUpdateRelease {
  final String version;
  final int buildNumber;
  final String tag;
  final String? downloadUrl;
  final String? releaseNotes;
  final String? publishedAt;
  final int? apkSizeBytes;

  const AppUpdateRelease({
    required this.version,
    required this.buildNumber,
    required this.tag,
    this.downloadUrl,
    this.releaseNotes,
    this.publishedAt,
    this.apkSizeBytes,
  });

  String get formattedSize {
    final b = apkSizeBytes;
    if (b == null || b <= 0) return 'Android APK';
    return '${(b / (1024 * 1024)).toStringAsFixed(1)} MB';
  }
}

class AppUpdateService {
  static const MethodChannel _channel =
      MethodChannel('in.absnet.absnet_customer/updater');

  @visibleForTesting
  static Future<AppUpdateRelease?> Function()? checkOverride;

  static Future<AppVersionInfo> getInstalledInfo() async {
    if (!kIsWeb && defaultTargetPlatform == TargetPlatform.android) {
      try {
        final raw = await _channel.invokeMapMethod<String, dynamic>('getAppInfo');
        if (raw != null) {
          return AppVersionInfo(
            versionName: (raw['versionName'] ?? AppConfig.appVersion).toString(),
            versionCode: (raw['versionCode'] as num?)?.toInt() ?? AppConfig.appBuildNumber,
            packageName: (raw['packageName'] ?? 'in.absnet.absnet_customer').toString(),
            cacheDir: (raw['cacheDir'] ?? '').toString(),
            canRequestPackageInstalls: raw['canRequestPackageInstalls'] != false,
          );
        }
      } catch (_) {}
    }
    return const AppVersionInfo(
      versionName: AppConfig.appVersion,
      versionCode: AppConfig.appBuildNumber,
      packageName: 'in.absnet.absnet_customer',
    );
  }

  static Future<bool> canRequestPackageInstalls() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return true;
    try {
      return (await _channel.invokeMethod<bool>('canRequestPackageInstalls')) ?? true;
    } catch (_) {
      return true;
    }
  }

  static Future<bool> openInstallPermissionSettings() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return false;
    try {
      return (await _channel.invokeMethod<bool>('openInstallPermissionSettings')) ?? false;
    } catch (_) {
      return false;
    }
  }

  static int compareVersions(String a, String b) {
    final pa = a.split('.').map((e) => int.tryParse(e.replaceAll(RegExp(r'[^0-9]'), '')) ?? 0).toList();
    final pb = b.split('.').map((e) => int.tryParse(e.replaceAll(RegExp(r'[^0-9]'), '')) ?? 0).toList();
    final maxLen = pa.length > pb.length ? pa.length : pb.length;
    for (var i = 0; i < maxLen; i++) {
      final va = i < pa.length ? pa[i] : 0;
      final vb = i < pb.length ? pb[i] : 0;
      if (va != vb) return va.compareTo(vb);
    }
    return 0;
  }

  static Future<AppUpdateRelease?> checkLatestRelease({http.Client? client}) async {
    if (checkOverride != null) {
      return checkOverride!();
    }
    final c = client ?? http.Client();
    final shouldClose = client == null;
    try {
      final ts = DateTime.now().millisecondsSinceEpoch;
      final metaUrl = Uri.parse(
        'https://github.com/${AppConfig.githubRepo}/releases/download/${AppConfig.githubReleaseTag}/${AppConfig.versionAssetName}?t=$ts',
      );
      final metaResp = await c
          .get(metaUrl, headers: const {'Cache-Control': 'no-cache'})
          .timeout(const Duration(seconds: 12));
      if (metaResp.statusCode == 200) {
        final decoded = jsonDecode(metaResp.body);
        if (decoded is Map<String, dynamic>) {
          final ver = (decoded['version'] ?? AppConfig.appVersion).toString();
          final build = (decoded['build_number'] as num?)?.toInt() ?? 0;
          final apkUrl = (decoded['apk_url'] ??
                  'https://github.com/${AppConfig.githubRepo}/releases/download/${AppConfig.githubReleaseTag}/${AppConfig.apkAssetName}')
              .toString();
          return AppUpdateRelease(
            version: ver,
            buildNumber: build,
            tag: AppConfig.githubReleaseTag,
            downloadUrl: apkUrl,
            releaseNotes: decoded['notes']?.toString(),
            publishedAt: decoded['published_at']?.toString(),
            apkSizeBytes: (decoded['apk_size_bytes'] as num?)?.toInt(),
          );
        }
      }

      final apiUri = Uri.parse(
        'https://api.github.com/repos/${AppConfig.githubRepo}/releases/tags/${AppConfig.githubReleaseTag}',
      );
      final relResp = await c.get(apiUri, headers: {'Accept': 'application/vnd.github+json'}).timeout(const Duration(seconds: 12));
      if (relResp.statusCode == 200) {
        final rel = jsonDecode(relResp.body) as Map<String, dynamic>;
        final assets = (rel['assets'] as List?)?.whereType<Map<String, dynamic>>() ?? const [];
        Map<String, dynamic>? apkAsset;
        for (final a in assets) {
          if (a['name'] == AppConfig.apkAssetName || a['name'].toString().endsWith('.apk')) {
            apkAsset = a;
            break;
          }
        }
        final nameStr = (rel['name'] ?? '').toString();
        final verMatch = RegExp(r'(\d+\.\d+\.\d+)').firstMatch(nameStr);
        return AppUpdateRelease(
          version: verMatch?.group(1) ?? AppConfig.appVersion,
          buildNumber: 0,
          tag: AppConfig.githubReleaseTag,
          downloadUrl: apkAsset?['browser_download_url']?.toString(),
          releaseNotes: rel['body']?.toString(),
          publishedAt: rel['published_at']?.toString(),
          apkSizeBytes: (apkAsset?['size'] as num?)?.toInt(),
        );
      }
    } catch (_) {
      // Ignore network errors on background OTA check
    } finally {
      if (shouldClose) c.close();
    }
    return null;
  }

  static Future<bool> isUpdateAvailable(AppUpdateRelease release) async {
    final installed = await getInstalledInfo();
    final cmp = compareVersions(release.version, installed.versionName);
    if (cmp > 0) return true;
    if (cmp == 0 && release.buildNumber > 0 && release.buildNumber > installed.versionCode) {
      return true;
    }
    return false;
  }

  static String _releaseKey(AppUpdateRelease r) => '${r.version}+${r.buildNumber}';

  static Future<String> _resolveUpdateCacheDir() async {
    if (kIsWeb) return '/tmp';
    final info = await getInstalledInfo();
    if (info.cacheDir.isNotEmpty) return info.cacheDir;
    return Directory.systemTemp.path;
  }

  static Future<String?> findCachedApk(AppUpdateRelease release) async {
    if (kIsWeb) return null;
    final dirPath = await _resolveUpdateCacheDir();
    return findVerifiedCachedApk(
      directoryPath: dirPath,
      fileName: 'absnet-customer-update.apk',
      releaseKey: _releaseKey(release),
      expectedBytes: release.apkSizeBytes,
    );
  }

  static Future<String> downloadApk(
    AppUpdateRelease release, {
    required void Function(int received, int total) onProgress,
    http.Client? client,
  }) async {
    final urlStr = release.downloadUrl;
    if (urlStr == null || urlStr.isEmpty) {
      throw Exception('APK download URL missing in release.');
    }
    final c = client ?? http.Client();
    try {
      final dirPath = await _resolveUpdateCacheDir();
      final ts = DateTime.now().millisecondsSinceEpoch;
      final dlUri = Uri.parse(urlStr).replace(
        queryParameters: {
          ...Uri.parse(urlStr).queryParameters,
          'v': '${release.version}_${release.buildNumber}_$ts',
        },
      );
      return await streamUrlToFile(
        client: c,
        url: dlUri,
        directoryPath: dirPath,
        fileName: 'absnet-customer-update.apk',
        onProgress: onProgress,
        releaseKey: _releaseKey(release),
        expectedBytes: release.apkSizeBytes,
      );
    } finally {
      if (client == null) c.close();
    }
  }

  static Future<String> installApk(String filePath) async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return 'unsupported';
    try {
      final res = await _channel.invokeMethod<dynamic>('installApk', {'path': filePath});
      if (res is String) return res;
      if (res == true) return 'started';
      return 'permission_needed';
    } on PlatformException catch (e) {
      throw Exception(e.message ?? e.code);
    }
  }
}
