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

  @visibleForTesting
  static Future<int> Function(
    String expiryDate,
    String? planName,
    String? fullName,
    double unpaidDue,
    bool playTune,
  )? scheduleOverride;

  @visibleForTesting
  static Future<void> Function()? cancelOverride;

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

  static Future<int> syncExpiryReminders({
    required String? expiryDate,
    String? planName,
    String? fullName,
    double unpaidDue = 0,
    bool playTune = true,
  }) async {
    final cleanDate = expiryDate?.trim() ?? '';
    if (cleanDate.isEmpty) {
      await cancelExpiryReminders();
      return 0;
    }
    if (scheduleOverride != null) {
      return scheduleOverride!(cleanDate, planName, fullName, unpaidDue, playTune);
    }
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return 0;
    }
    try {
      final count = await _channel.invokeMethod<int>('syncExpiryReminders', {
        'expiryDate': cleanDate,
        'planName': planName,
        'fullName': fullName,
        'unpaidDue': unpaidDue,
        'playTune': playTune,
      });
      return count ?? 0;
    } catch (_) {
      return 0;
    }
  }

  static Future<void> cancelExpiryReminders() async {
    if (cancelOverride != null) {
      await cancelOverride!();
      return;
    }
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return;
    }
    try {
      await _channel.invokeMethod<bool>('cancelExpiryReminders');
    } catch (_) {}
  }
}
