import 'package:shared_preferences/shared_preferences.dart';

class AppConfig {
  static const String _keyBaseUrl = 'absnet_customer_base_url';
  static const String _keyToken = 'absnet_customer_api_token';
  static const String _keyDarkTheme = 'absnet_customer_dark_theme';
  static const String _keyBiometricEnabled = 'absnet_customer_biometric_enabled';
  static const String _keyAbsTuneEnabled = 'absnet_customer_abs_tune_enabled';
  static const String _keyRemoteThemeJson = 'absnet_customer_remote_theme_v1';

  static const String defaultBaseUrl = 'https://user.absnet.in';

  static const String appVersion = String.fromEnvironment('APP_VERSION', defaultValue: '1.0.1');
  static const int appBuildNumber = int.fromEnvironment('APP_BUILD_NUMBER', defaultValue: 1);
  static const String appCommitSha = String.fromEnvironment('APP_COMMIT_SHA', defaultValue: 'local');

  static const String githubRepo = 'ONLINESOLUTIONS0/nets';
  static const String githubReleaseTag = 'customer-app-latest';
  static const String apkAssetName = 'absnet-customer-app.apk';
  static const String versionAssetName = 'customer-version.json';

  static String normalizeBaseUrl(String raw) {
    var trimmed = raw.trim();
    if (trimmed.isEmpty) return defaultBaseUrl;
    if (!trimmed.startsWith('http://') && !trimmed.startsWith('https://')) {
      trimmed = 'https://$trimmed';
    }
    while (trimmed.endsWith('/')) {
      trimmed = trimmed.substring(0, trimmed.length - 1);
    }
    return trimmed;
  }

  static Future<String> getBaseUrl() async {
    final prefs = await SharedPreferences.getInstance();
    return normalizeBaseUrl(prefs.getString(_keyBaseUrl) ?? defaultBaseUrl);
  }

  static Future<void> setBaseUrl(String url) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_keyBaseUrl, normalizeBaseUrl(url));
  }

  static Future<String?> getToken() async {
    final prefs = await SharedPreferences.getInstance();
    final t = prefs.getString(_keyToken);
    if (t == null || t.isEmpty) return null;
    return t;
  }

  static Future<void> setToken(String? token) async {
    final prefs = await SharedPreferences.getInstance();
    if (token == null || token.isEmpty) {
      await prefs.remove(_keyToken);
    } else {
      await prefs.setString(_keyToken, token);
    }
  }

  static Future<bool> getDarkTheme() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_keyDarkTheme) ?? false;
  }

  static Future<void> setDarkTheme(bool enabled) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_keyDarkTheme, enabled);
  }

  static Future<bool> getBiometricEnabled() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_keyBiometricEnabled) ?? false;
  }

  static Future<void> setBiometricEnabled(bool enabled) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_keyBiometricEnabled, enabled);
  }

  static Future<bool> getAbsTuneEnabled() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_keyAbsTuneEnabled) ?? true;
  }

  static Future<void> setAbsTuneEnabled(bool enabled) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_keyAbsTuneEnabled, enabled);
  }

  static Future<String?> getRemoteThemeJson() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_keyRemoteThemeJson);
    return (raw == null || raw.isEmpty) ? null : raw;
  }

  static Future<void> setRemoteThemeJson(String? jsonStr) async {
    final prefs = await SharedPreferences.getInstance();
    if (jsonStr == null || jsonStr.isEmpty) {
      await prefs.remove(_keyRemoteThemeJson);
    } else {
      await prefs.setString(_keyRemoteThemeJson, jsonStr);
    }
  }
}
