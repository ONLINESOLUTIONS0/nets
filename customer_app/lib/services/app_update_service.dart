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

  const AppVersionInfo({
    required this.versionName,
    required this.versionCode,
    required this.packageName,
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
      final metaUrl = Uri.parse(
        'https://github.com/${AppConfig.githubRepo}/releases/download/${AppConfig.githubReleaseTag}/${AppConfig.versionAssetName}',
      );
      final metaResp = await c.get(metaUrl).timeout(const Duration(seconds: 12));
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
      final dirPath = kIsWeb ? '/tmp' : Directory.systemTemp.path;
      return await streamUrlToFile(
        client: c,
        url: Uri.parse(urlStr),
        directoryPath: dirPath,
        fileName: 'absnet-customer-update.apk',
        onProgress: onProgress,
      );
    } finally {
      if (client == null) c.close();
    }
  }

  static Future<bool> installApk(String filePath) async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return false;
    try {
      final ok = await _channel.invokeMethod<bool>('installApk', {'path': filePath});
      return ok ?? false;
    } catch (_) {
      return false;
    }
  }
}
