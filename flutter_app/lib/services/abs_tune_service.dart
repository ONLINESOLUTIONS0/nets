import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';

/// Native Android device helper for Camera permission, App Settings, ABS Tune playback, and Alert Notifications.
class AbsTuneService {
  static const MethodChannel _channel =
      MethodChannel('in.absnet.absnet_engineer/device');

  @visibleForTesting
  static Future<bool> Function()? cameraPermissionOverride;

  @visibleForTesting
  static Future<bool> Function()? playTuneOverride;

  static Future<bool> ensureCameraPermission() async {
    if (cameraPermissionOverride != null) {
      return cameraPermissionOverride!();
    }
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return true;
    }
    try {
      final ok = await _channel.invokeMethod<bool>('ensureCameraPermission');
      return ok ?? false;
    } on MissingPluginException {
      return true;
    } on PlatformException {
      return false;
    }
  }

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
