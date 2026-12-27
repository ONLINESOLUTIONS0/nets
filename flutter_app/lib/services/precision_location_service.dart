import 'dart:async';
import 'package:flutter/services.dart';

class PrecisionGpsReading {
  final bool hasPermission;
  final bool gpsEnabled;
  final bool hasFix;
  final double? latitude;
  final double? longitude;
  final double? accuracyMeters;
  final double? rawAccuracyMeters;
  final String provider;
  final int sampleCount;

  const PrecisionGpsReading({
    required this.hasPermission,
    required this.gpsEnabled,
    required this.hasFix,
    this.latitude,
    this.longitude,
    this.accuracyMeters,
    this.rawAccuracyMeters,
    this.provider = 'gps',
    this.sampleCount = 0,
  });

  static const double maxAllowedAccuracyMeters = 4.0;

  bool get isLockedBelowTarget =>
      hasFix &&
      latitude != null &&
      longitude != null &&
      accuracyMeters != null &&
      accuracyMeters! <= maxAllowedAccuracyMeters;

  String get coordinatesText =>
      (latitude != null && longitude != null)
          ? '${latitude!.toStringAsFixed(6)}, ${longitude!.toStringAsFixed(6)}'
          : '';

  String? get googleMapsUrl =>
      (latitude != null && longitude != null)
          ? 'https://maps.google.com/?q=$latitude,$longitude'
          : null;

  factory PrecisionGpsReading.fromMap(Map<dynamic, dynamic> raw) {
    final lat = raw['latitude'];
    final lng = raw['longitude'];
    final acc = raw['accuracy'];
    final rawAcc = raw['rawAccuracy'];
    final samples = raw['sampleCount'];
    return PrecisionGpsReading(
      hasPermission: raw['hasFinePermission'] == true,
      gpsEnabled: raw['gpsEnabled'] == true,
      hasFix: raw['hasFix'] == true && lat != null && lng != null,
      latitude: lat is num ? lat.toDouble() : double.tryParse(lat?.toString() ?? ''),
      longitude: lng is num ? lng.toDouble() : double.tryParse(lng?.toString() ?? ''),
      accuracyMeters: acc is num ? acc.toDouble() : double.tryParse(acc?.toString() ?? ''),
      rawAccuracyMeters: rawAcc is num ? rawAcc.toDouble() : double.tryParse(rawAcc?.toString() ?? ''),
      provider: (raw['provider'] ?? 'gps').toString(),
      sampleCount: samples is int ? samples : int.tryParse(samples?.toString() ?? '0') ?? 0,
    );
  }
}

class PrecisionLocationService {
  static const MethodChannel _channel = MethodChannel('in.absnet.absnet_engineer/location');

  final Future<PrecisionGpsReading> Function()? pollOverride;

  PrecisionLocationService({this.pollOverride});

  Future<bool> requestPermission() async {
    if (pollOverride != null) return (await pollOverride!()).hasPermission;
    final res = await _channel.invokeMethod<bool>('requestPermission');
    return res == true;
  }

  Future<void> openLocationSettings() async {
    if (pollOverride != null) return;
    await _channel.invokeMethod('openLocationSettings');
  }

  Future<PrecisionGpsReading> startTracking() async {
    if (pollOverride != null) return pollOverride!();
    final map = await _channel.invokeMethod<Map<dynamic, dynamic>>('startPrecisionTracking');
    return PrecisionGpsReading.fromMap(map ?? const {});
  }

  Future<PrecisionGpsReading> getCurrentSample() async {
    if (pollOverride != null) return pollOverride!();
    final map = await _channel.invokeMethod<Map<dynamic, dynamic>>('getCurrentSample');
    return PrecisionGpsReading.fromMap(map ?? const {});
  }

  Future<void> stopTracking() async {
    if (pollOverride != null) return;
    try {
      await _channel.invokeMethod('stopPrecisionTracking');
    } catch (_) {}
  }
}
