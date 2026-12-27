import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';

/// Native Android helper for App Settings, Notification Permissions, ABS Tune playback, and Priority Alerts.
class AbsTuneService {
  static const MethodChannel _channel =
      MethodChannel('in.absnet.absnet_customer/device');

  @visibleForTesting
  static Future<bool> Function()? playTuneOverride;

  @visibleForTesting
  static Future<bool> Function(String title, String body, bool playTune)? alertOverride;

  static Future<void> openAppSettings() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return;
    try {
      await _channel.invokeMethod<bool>('openAppSettings');
    } catch (_) {}
  }

  static Future<bool> ensureNotificationPermission() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return true;
    }
    try {
      final ok = await _channel.invokeMethod<bool>('ensureNotificationPermission');
      return ok ?? true;
    } catch (_) {
      return true;
    }
  }

  static Future<bool> playTune() async {
    if (playTuneOverride != null) {
      return playTuneOverride!();
    }
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return false;
    }
    try {
      final ok = await _channel.invokeMethod<bool>('playAbsTune');
      return ok ?? false;
    } catch (_) {
      return false;
    }
  }

  static Future<bool> showAlertNotification({
    required String title,
    required String body,
    bool playTune = true,
  }) async {
    if (alertOverride != null) {
      return alertOverride!(title, body, playTune);
    }
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return false;
    }
    try {
      final ok = await _channel.invokeMethod<bool>('showAlertNotification', {
        'title': title,
        'body': body,
        'playTune': playTune,
      });
      return ok ?? false;
    } catch (_) {
      return false;
    }
  }
}
