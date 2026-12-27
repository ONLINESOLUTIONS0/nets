import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';

/// Native Android BiometricPrompt / Keyguard device unlock bridge (zero FragmentActivity dependency).
class BiometricService {
  static const MethodChannel _channel =
      MethodChannel('in.absnet.absnet_engineer/biometric');

  @visibleForTesting
  static Future<bool> Function()? availableOverride;

  @visibleForTesting
  static Future<bool> Function(String title, String subtitle)? authOverride;

  static Future<bool> canAuthenticate() async {
    if (availableOverride != null) {
      return availableOverride!();
    }
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return false;
    }
    try {
      final res = await _channel.invokeMethod<bool>('canAuthenticate');
      return res ?? false;
    } on MissingPluginException {
      return false;
    } on PlatformException {
      return false;
    }
  }

  static Future<bool> authenticate({
    String title = 'Unlock ABSNET Field App',
    String subtitle = 'Use fingerprint or screen lock to continue',
  }) async {
    if (authOverride != null) {
      return authOverride!(title, subtitle);
    }
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return false;
    }
    try {
      final res = await _channel.invokeMethod<bool>('authenticate', {
        'title': title,
        'subtitle': subtitle,
      });
      return res ?? false;
    } on MissingPluginException {
      return false;
    } on PlatformException {
      return false;
    }
  }
}
