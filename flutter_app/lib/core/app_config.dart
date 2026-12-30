import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

class AppConfig {
  static const String _keyBaseUrl = 'absnet_base_url';
  static const String _keyToken = 'absnet_api_token';
  static const String _keyDarkTheme = 'absnet_dark_theme';
  static const String _keyBiometricEnabled = 'absnet_biometric_enabled';
  static const String _keyBiometricToken = 'absnet_biometric_token';
  static const String _keyBiometricUsername = 'absnet_biometric_username';
  static const String _keyAbsTuneEnabled = 'absnet_abs_tune_enabled';
  static const String _keyRemoteThemeJson = 'absnet_engineer_remote_theme_v1';

  static const String appVersion = String.fromEnvironment('APP_VERSION', defaultValue: '1.0.1');
  static const int appBuildNumber = int.fromEnvironment('APP_BUILD_NUMBER', defaultValue: 1);
  static const String appCommitSha = String.fromEnvironment('APP_COMMIT_SHA', defaultValue: 'local');

  static const String githubRepo = 'ONLINESOLUTIONS0/nets';
  static const String githubReleaseTag = 'field-app-latest';
  static const String apkAssetName = 'absnet-field-engineer.apk';
  static const String versionAssetName = 'absnet-version.json';

  static String get defaultBaseUrl {
    if (kIsWeb && Uri.base.scheme.startsWith('http')) {
      return Uri.base.origin;
    }
    return 'https://user.absnet.in';
  }

  static Future<String> getBaseUrl() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_keyBaseUrl) ?? defaultBaseUrl;
  }

  static Future<void> setBaseUrl(String url) async {
    final prefs = await SharedPreferences.getInstance();
    final cleaned = url.trim().replaceAll(RegExp(r'/+$'), '');
    await prefs.setString(_keyBaseUrl, cleaned.isEmpty ? defaultBaseUrl : cleaned);
  }

  static Future<String?> getToken() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_keyToken);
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

  static Future<String?> getBiometricToken() async {
    final prefs = await SharedPreferences.getInstance();
    final t = prefs.getString(_keyBiometricToken);
    if (t == null || t.isEmpty) return null;
    return t;
  }

  static Future<String?> getBiometricUsername() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_keyBiometricUsername);
  }

  static Future<void> setBiometricCredentials({
    required String? token,
    required String? username,
  }) async {
    final prefs = await SharedPreferences.getInstance();
    if (token == null || token.isEmpty) {
      await prefs.remove(_keyBiometricToken);
      await prefs.remove(_keyBiometricUsername);
    } else {
      await prefs.setString(_keyBiometricToken, token);
      if (username != null && username.isNotEmpty) {
        await prefs.setString(_keyBiometricUsername, username);
      }
    }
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
