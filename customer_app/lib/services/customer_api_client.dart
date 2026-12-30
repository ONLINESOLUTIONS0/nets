import 'dart:async';
import 'dart:convert';
import 'dart:io' show HttpClient, HttpHeaders;
import 'dart:math' as math;
import 'dart:typed_data';
import 'package:http/http.dart' as http;
import '../core/app_config.dart';
import '../models/customer_models.dart';

class CustomerApiException implements Exception {
  final int statusCode;
  final String message;

  const CustomerApiException(this.statusCode, this.message);

  @override
  String toString() => message;
}

class SpeedTestProgress {
  final String phaseKey;
  final String phaseLabel;
  final double liveDownloadMbps;
  final double liveUploadMbps;
  final int? pingMs;
  final int? loadedPingMs;
  final int? jitterMs;
  final String? serverLabel;
  final String? clientIp;
  final double progress;
  final List<double> samples;

  const SpeedTestProgress({
    required this.phaseKey,
    required this.phaseLabel,
    this.liveDownloadMbps = 0,
    this.liveUploadMbps = 0,
    this.pingMs,
    this.loadedPingMs,
    this.jitterMs,
    this.serverLabel,
    this.clientIp,
    this.progress = 0,
    this.samples = const [],
  });
}

class SpeedTestResult {
  final int pingMs;
  final int loadedPingMs;
  final int jitterMs;
  final double downloadMbps;
  final double uploadMbps;
  final String serverLabel;
  final String clientIp;
  final String ispAsn;
  final bool usedFastCom;
  final List<double> downloadSamples;
  final List<double> uploadSamples;

  const SpeedTestResult({
    required this.pingMs,
    this.loadedPingMs = 0,
    this.jitterMs = 0,
    required this.downloadMbps,
    required this.uploadMbps,
    this.serverLabel = 'Fast.com Server',
    this.clientIp = '',
    this.ispAsn = '',
    this.usedFastCom = true,
    this.downloadSamples = const [],
    this.uploadSamples = const [],
  });
}

class _FastComTargets {
  final List<Uri> targets;
  final String serverLabel;
  final String clientIp;
  final String ispAsn;

  const _FastComTargets({
    required this.targets,
    required this.serverLabel,
    required this.clientIp,
    required this.ispAsn,
  });
}

class _ThroughputSnapshot {
  final int bytes;
  final int timeUs;

  const _ThroughputSnapshot(this.bytes, this.timeUs);
}

class CustomerApiClient {
  String baseUrl;
  String? token;
  Map<String, dynamic>? latestAppTheme;
  void Function(Map<String, dynamic>)? onAppThemeReceived;
  final http.Client _http;
  final bool _ownsHttp;

  CustomerApiClient({
    required this.baseUrl,
    this.token,
    http.Client? httpClient,
  })  : _http = httpClient ?? http.Client(),
        _ownsHttp = httpClient == null;

  void dispose() {
    if (_ownsHttp) _http.close();
  }

  Uri _uri(String path, [Map<String, String>? query]) {
    final cleanBase = AppConfig.normalizeBaseUrl(baseUrl);
    final cleanPath = path.startsWith('/') ? path : '/$path';
    final u = Uri.parse('$cleanBase$cleanPath');
    if (query == null || query.isEmpty) return u;
    return u.replace(queryParameters: query);
  }

  Map<String, String> _headers({bool jsonBody = true}) {
    final h = <String, String>{'Accept': 'application/json'};
    if (jsonBody) h['Content-Type'] = 'application/json';
    if (token != null && token!.isNotEmpty) {
      h['Authorization'] = 'Bearer $token';
    }
    return h;
  }

  Map<String, dynamic> _decodeResponse(http.Response resp) {
    Map<String, dynamic> map = const {};
    final rawBody = utf8.decode(resp.bodyBytes, allowMalformed: true);
    if (rawBody.isNotEmpty) {
      try {
        final parsed = jsonDecode(rawBody);
        if (parsed is Map<String, dynamic>) map = parsed;
      } catch (_) {}
    }
    if (resp.statusCode >= 200 && resp.statusCode < 300) {
      if (map['status'] == 'error') {
        throw CustomerApiException(
          resp.statusCode,
          (map['message'] ?? 'Request rejected').toString(),
        );
      }
      if (map['app_theme'] is Map<String, dynamic>) {
        latestAppTheme = Map<String, dynamic>.from(map['app_theme'] as Map<String, dynamic>);
        onAppThemeReceived?.call(latestAppTheme!);
      }
      return map;
    }
    String msg = (map['message'] ?? '').toString();
    if (msg.isEmpty && map['errors'] is Map) {
      final firstVal = (map['errors'] as Map).values.first;
      if (firstVal is List && firstVal.isNotEmpty) {
        msg = firstVal.first.toString();
      }
    }
    if (msg.isEmpty) {
      msg = 'Server returned HTTP ${resp.statusCode}';
    }
    throw CustomerApiException(resp.statusCode, msg);
  }

  Future<Map<String, dynamic>> _get(String path, [Map<String, String>? query]) async {
    final resp = await _http.get(_uri(path, query), headers: _headers(jsonBody: false)).timeout(const Duration(seconds: 22));
    return _decodeResponse(resp);
  }

  Future<Map<String, dynamic>> _post(String path, Map<String, dynamic> body) async {
    final resp = await _http
        .post(_uri(path), headers: _headers(jsonBody: true), body: jsonEncode(body))
        .timeout(const Duration(seconds: 25));
    return _decodeResponse(resp);
  }

  Uri printableInvoiceUrl(int invoiceId) {
    return _uri('/customer/invoice/$invoiceId', {
      if (token != null && token!.isNotEmpty) 'token': token!,
    });
  }

  Uri printableReceiptUrl(int paymentId) {
    return _uri('/customer/receipt/$paymentId', {
      if (token != null && token!.isNotEmpty) 'token': token!,
    });
  }

  Future<CustomerProfile> login(String username, String password) async {
    final map = await _post('/api/customer/login', {
      'username': username.trim(),
      'password': password,
    });
    final tok = (map['token'] ?? '').toString();
    if (tok.isNotEmpty) {
      token = tok;
    }
    return CustomerProfile.fromJson((map['customer'] as Map<String, dynamic>?) ?? const {});
  }

  Future<Map<String, dynamic>> forgotSendOtp({
    required String identifier,
    required String channel,
    String? phone,
  }) {
    return _post('/api/customer/forgot/send-otp', {
      'identifier': identifier.trim(),
      'channel': channel,
      if (phone != null && phone.trim().isNotEmpty) 'phone': phone.trim(),
    });
  }

  Future<Map<String, dynamic>> forgotResetPassword({
    String? challengeToken,
    String? otp,
    String? resetToken,
    required String newPassword,
    required String confirmation,
  }) {
    return _post('/api/customer/forgot/reset', {
      'challenge_token': ?challengeToken,
      'otp': ?otp,
      'reset_token': ?resetToken,
      'new_password': newPassword,
      'new_password_confirmation': confirmation,
    });
  }

  Future<void> logout() async {
    try {
      await _post('/api/customer/logout', {});
    } catch (_) {}
    token = null;
  }

  Future<Map<String, dynamic>?> fetchAppTheme() async {
    try {
      final resp = await _http
          .get(_uri('/api/customer/app-theme'), headers: _headers(jsonBody: false))
          .timeout(const Duration(seconds: 6));
      final map = _decodeResponse(resp);
      if (map['app_theme'] is Map<String, dynamic>) {
        return Map<String, dynamic>.from(map['app_theme'] as Map<String, dynamic>);
      }
    } catch (_) {}
    return null;
  }

  Future<CustomerProfile> fetchMe() async {
    final map = await _get('/api/customer/me');
    return CustomerProfile.fromJson((map['customer'] as Map<String, dynamic>?) ?? const {});
  }

  Future<CustomerProfile> updateProfile({
    String? email,
    String? newPassword,
    String? confirmation,
  }) async {
    final map = await _post('/api/customer/profile', {
      if (email != null) 'email': email.trim(),
      if (newPassword != null && newPassword.isNotEmpty) ...{
        'new_password': newPassword,
        'new_password_confirmation': confirmation ?? newPassword,
      },
    });
    return CustomerProfile.fromJson((map['customer'] as Map<String, dynamic>?) ?? const {});
  }

  Future<DashboardPayload> fetchDashboard() async {
    final map = await _get('/api/customer/dashboard');
    return DashboardPayload.fromJson(map);
  }

  Future<UsageReport> fetchUsage(String period) async {
    final map = await _get('/api/customer/usage', {'period': period});
    return UsageReport.fromJson(map);
  }

  Future<CustomerSpeedData> fetchLiveSpeed() async {
    final map = await _get('/api/customer/speed/live');
    final speedMap = Map<String, dynamic>.from((map['speed'] as Map<String, dynamic>?) ?? const {});
    if (!speedMap.containsKey('connection_state') && map['connection_state'] is Map<String, dynamic>) {
      speedMap['connection_state'] = map['connection_state'];
    }
    return CustomerSpeedData.fromJson(speedMap);
  }

  Uint8List _buildRandomChunk(int length) {
    final bytes = Uint8List(length);
    var seed = 0x9E3779B9;
    for (var i = 0; i < length; i++) {
      seed ^= (seed << 13) & 0xFFFFFFFF;
      seed ^= (seed >> 17) & 0xFFFFFFFF;
      seed ^= (seed << 5) & 0xFFFFFFFF;
      bytes[i] = seed & 0xFF;
    }
    return bytes;
  }

  static const String _defaultFastComToken = 'YXNkZmFzZGxmbnNkYWZoYXNkZmhrYWxm';

  /// Port of Fast.com's `stableMovingAverage` aggregator (discards TCP slow-start ramp automatically).
  double _stableMovingAverage(
    List<_ThroughputSnapshot> snapshots, {
    int windowSize = 5,
    int resetThreshold = 5,
  }) {
    if (snapshots.isEmpty) return 0;
    var startInd = 0;
    var curSpeed = 0.0;
    var accBytes = 0;
    var accTimeUs = 0;
    var fixedStartInd = false;

    for (var len = 1; len <= snapshots.length; len++) {
      if (len < resetThreshold) {
        startInd = 0;
        curSpeed = 0;
        accBytes = 0;
        accTimeUs = 0;
        fixedStartInd = false;
      }
      if (!fixedStartInd) {
        var sumBytes = 0;
        var sumTime = 0;
        final start = len - 1;
        final end = math.max(0, len - windowSize);
        for (var i = start; i >= end; i--) {
          sumBytes += snapshots[i].bytes;
          sumTime += snapshots[i].timeUs;
        }
        final speed = sumTime > 0 ? (sumBytes / sumTime) : 0.0;
        if (speed >= curSpeed) {
          startInd = start + 1;
          curSpeed = speed;
          accBytes = sumBytes;
          accTimeUs = sumTime;
        } else {
          fixedStartInd = true;
        }
      }
      for (var i = startInd; i < len; i++) {
        accBytes += snapshots[i].bytes;
        accTimeUs += snapshots[i].timeUs;
      }
      startInd = len;
    }
    return accTimeUs > 0 ? (accBytes * 8.0) / accTimeUs : 0.0;
  }

  /// Port of Fast.com's `stableDeltaMeasurementsStopper` (stops after minDuration once tail readings stabilize).
  bool _isMeasurementStable(
    double curMbps,
    List<double> series,
    double elapsedSecs, {
    required double minSecs,
    required double maxSecs,
    double deltaPct = 2.5,
    int minPoints = 6,
  }) {
    if (elapsedSecs >= maxSecs) return true;
    if (elapsedSecs < minSecs || series.length < minPoints || curMbps <= 0) {
      return false;
    }
    final tail = series.sublist(series.length - minPoints);
    var maxIdx = 0;
    var maxVal = 0.0;
    final half = (minPoints / 2).ceil();
    for (var i = tail.length - 1; i >= math.max(0, tail.length - half); i--) {
      if (tail[i] >= maxVal) {
        maxVal = tail[i];
        maxIdx = i;
      }
    }
    // Wait if speed reached a fresh peak on the very last tick
    if (tail.length - 1 - maxIdx == 0 && elapsedSecs < maxSecs - 1.5) {
      return false;
    }
    var maxDelta = 0.0;
    for (final s in tail) {
      final d = 100.0 * (s - curMbps).abs() / curMbps;
      if (d > maxDelta) maxDelta = d;
    }
    return maxDelta <= deltaPct;
  }

  double _percentileUs(List<int> sortedUs, double p) {
    if (sortedUs.isEmpty) return 0;
    final idx = ((sortedUs.length - 1) * p).clamp(0.0, (sortedUs.length - 1).toDouble());
    final lo = idx.floor();
    final hi = idx.ceil();
    if (lo == hi) return sortedUs[lo].toDouble();
    return sortedUs[lo] + (sortedUs[hi] - sortedUs[lo]) * (idx - lo);
  }

  Uri _fastRangeUri(Uri target, int start, int end) {
    final p = target.path.endsWith('/speedtest')
        ? '${target.path}/range/$start-$end'
        : target.path;
    return target.replace(path: p);
  }

  Uri _fastPingUri(Uri target) => _fastRangeUri(target, 0, 0);

  Future<String> _resolveFastComToken() async {
    try {
      final cfg = await _http
          .get(_uri('/api/customer/speed/fast-config'), headers: _headers(jsonBody: false))
          .timeout(const Duration(seconds: 4));
      if (cfg.statusCode >= 200 && cfg.statusCode < 300 && cfg.body.isNotEmpty) {
        final decoded = jsonDecode(utf8.decode(cfg.bodyBytes, allowMalformed: true));
        if (decoded is Map<String, dynamic>) {
          final tok = (decoded['token'] ?? '').toString().trim();
          if (tok.isNotEmpty) return tok;
        }
      }
    } catch (_) {}

    try {
      final htmlResp = await _http
          .get(Uri.parse('https://fast.com/'))
          .timeout(const Duration(seconds: 4));
      if (htmlResp.statusCode == 200) {
        final jsMatch = RegExp(r'app-[a-z0-9]+\.js', caseSensitive: false).firstMatch(htmlResp.body);
        if (jsMatch != null) {
          final jsResp = await _http
              .get(Uri.parse('https://fast.com/${jsMatch.group(0)}'))
              .timeout(const Duration(seconds: 4));
          if (jsResp.statusCode == 200) {
            final tokMatch = RegExp('token\\s*:\\s*["\']([^"\']+)["\']').firstMatch(jsResp.body);
            final tok = (tokMatch?.group(1) ?? '').trim();
            if (tok.isNotEmpty) return tok;
          }
        }
      }
    } catch (_) {}

    return _defaultFastComToken;
  }

  Future<_FastComTargets?> _discoverFastComTargets() async {
    try {
      final token = await _resolveFastComToken();
      final discoveryUri = Uri.https('api.fast.com', '/netflix/speedtest/v2', {
        'https': 'true',
        'token': token,
        'urlCount': '5',
      });
      final resp = await _http
          .get(discoveryUri, headers: const {'Accept': 'application/json'})
          .timeout(const Duration(seconds: 5));
      if (resp.statusCode != 200 || resp.body.isEmpty) return null;

      final decoded = jsonDecode(utf8.decode(resp.bodyBytes, allowMalformed: true));
      if (decoded is! Map<String, dynamic>) return null;

      final rawTargets = decoded['targets'];
      if (rawTargets is! List || rawTargets.isEmpty) return null;

      final uris = <Uri>[];
      var city = '';
      var country = '';
      for (final item in rawTargets) {
        if (item is! Map) continue;
        final rawUrl = (item['url'] ?? '').toString().trim();
        final parsed = Uri.tryParse(rawUrl);
        if (parsed != null && (parsed.scheme == 'https' || parsed.scheme == 'http')) {
          uris.add(parsed);
          if (city.isEmpty && item['location'] is Map) {
            final loc = item['location'] as Map;
            city = (loc['city'] ?? '').toString().trim();
            country = (loc['country'] ?? '').toString().trim();
          }
        }
      }
      if (uris.isEmpty) return null;

      final clientMap = decoded['client'] is Map ? (decoded['client'] as Map) : const {};
      final clientIp = (clientMap['ip'] ?? '').toString().trim();
      final ispAsn = (clientMap['asn'] ?? '').toString().trim();
      if (city.isEmpty && clientMap['location'] is Map) {
        final loc = clientMap['location'] as Map;
        city = (loc['city'] ?? '').toString().trim();
        country = (loc['country'] ?? '').toString().trim();
      }
      final place = [
        if (city.isNotEmpty) city[0].toUpperCase() + city.substring(1),
        if (country.isNotEmpty) country,
      ].join(', ');
      final serverLabel = place.isNotEmpty ? 'Fast.com • $place' : 'Fast.com (Netflix OCA)';

      return _FastComTargets(
        targets: uris,
        serverLabel: serverLabel,
        clientIp: clientIp,
        ispAsn: ispAsn,
      );
    } catch (_) {
      return null;
    }
  }

  Future<SpeedTestResult> runSpeedTest({
    void Function(String phase)? onPhase,
    void Function(SpeedTestProgress progress)? onProgress,
  }) async {
    onPhase?.call('Connecting to Fast.com servers...');
    onProgress?.call(const SpeedTestProgress(
      phaseKey: 'connecting',
      phaseLabel: 'Connecting to Fast.com servers...',
      progress: 0.05,
    ));

    final fastTargets = await _discoverFastComTargets();
    var usingFastCom = fastTargets != null && fastTargets.targets.isNotEmpty;
    var serverLabel = usingFastCom ? fastTargets.serverLabel : 'ABSNET Edge';
    final clientIp = fastTargets?.clientIp ?? '';
    final ispAsn = fastTargets?.ispAsn ?? '';

    if (_ownsHttp) {
      return _runNativeSocketSpeedTest(
        fastTargets: fastTargets,
        usingFastCom: usingFastCom,
        serverLabel: serverLabel,
        clientIp: clientIp,
        ispAsn: ispAsn,
        onPhase: onPhase,
        onProgress: onProgress,
      );
    }
    return _runMockSafeSpeedTest(
      fastTargets: fastTargets,
      usingFastCom: usingFastCom,
      serverLabel: serverLabel,
      clientIp: clientIp,
      ispAsn: ispAsn,
      onPhase: onPhase,
      onProgress: onProgress,
    );
  }

  /// High-precision Fast.com measurement engine using persistent `dart:io` keep-alive sockets,
  /// adaptive 3->8 concurrent workers, 200ms delta buckets, TCP slow-start elimination, and streaming upload flush.
  Future<SpeedTestResult> _runNativeSocketSpeedTest({
    required _FastComTargets? fastTargets,
    required bool usingFastCom,
    required String serverLabel,
    required String clientIp,
    required String ispAsn,
    void Function(String phase)? onPhase,
    void Function(SpeedTestProgress progress)? onProgress,
  }) async {
    final socketClient = HttpClient()
      ..maxConnectionsPerHost = 8
      ..idleTimeout = const Duration(seconds: 12)
      ..connectionTimeout = const Duration(seconds: 6);

    Uri pingUriFor(int idx) => usingFastCom
        ? _fastPingUri(fastTargets!.targets[idx % fastTargets.targets.length])
        : _uri('/api/customer/speed/ping');

    Uri uploadUriFor(int idx) => usingFastCom
        ? fastTargets!.targets[idx % fastTargets.targets.length]
        : _uri('/api/customer/speed/upload');

    Map<String, String> authHeaders(bool isFast) =>
        isFast ? const {'Accept': '*/*'} : _headers(jsonBody: false);

    Future<int?> timedProbeUs(Uri uri, Map<String, String> hdrs) async {
      final sw = Stopwatch()..start();
      try {
        final req = await socketClient.getUrl(uri).timeout(const Duration(seconds: 4));
        hdrs.forEach(req.headers.set);
        final resp = await req.close().timeout(const Duration(seconds: 4));
        await resp.drain<void>();
        sw.stop();
        if (resp.statusCode >= 200 && resp.statusCode < 400) {
          return sw.elapsedMicroseconds;
        }
      } catch (_) {
        sw.stop();
      }
      return null;
    }

    try {
      onPhase?.call(usingFastCom ? 'Warming up $serverLabel...' : 'Warming up & Measuring Latency...');
      onProgress?.call(SpeedTestProgress(
        phaseKey: 'ping',
        phaseLabel: 'Measuring Unloaded Latency ($serverLabel)...',
        serverLabel: serverLabel,
        clientIp: clientIp,
        progress: 0.10,
      ));

      // Warm TLS sockets across all discovered targets before RTT sampling
      if (usingFastCom) {
        await Future.wait(
          fastTargets!.targets.map((t) => timedProbeUs(_fastPingUri(t), const {'Accept': '*/*'})),
        );
      } else {
        await timedProbeUs(_uri('/api/customer/speed/ping'), _headers(jsonBody: false));
      }

      final rttsUs = <int>[];
      for (var i = 0; i < 10; i++) {
        final rtt = await timedProbeUs(pingUriFor(i), authHeaders(usingFastCom));
        if (rtt != null) rttsUs.add(rtt);
      }

      if (usingFastCom && rttsUs.isEmpty) {
        usingFastCom = false;
        serverLabel = 'ABSNET Edge';
        for (var i = 0; i < 8; i++) {
          final rtt = await timedProbeUs(_uri('/api/customer/speed/ping'), _headers(jsonBody: false));
          if (rtt != null) rttsUs.add(rtt);
        }
      }

      rttsUs.sort();
      final pingMs = rttsUs.isEmpty
          ? 15
          : ((_percentileUs(rttsUs, 0.10) / 1000.0).round()).clamp(1, 999);
      final jitterMs = rttsUs.length >= 2
          ? (((_percentileUs(rttsUs, 0.75) - _percentileUs(rttsUs, 0.10)) / 1000.0).round()).clamp(0, 500)
          : 0;

      onPhase?.call('Latency $pingMs ms • Stabilizing Download...');
      onProgress?.call(SpeedTestProgress(
        phaseKey: 'download',
        phaseLabel: 'Latency $pingMs ms • Measuring Download...',
        pingMs: pingMs,
        jitterMs: jitterMs,
        serverLabel: serverLabel,
        clientIp: clientIp,
        progress: 0.18,
      ));

      // Adaptive Download: 3 -> 5 -> 8 parallel continuous workers matching Fast.com stabilization
      final dlSw = Stopwatch()..start();
      var runningDl = true;
      var dlActive = 0;
      var dlBucketBytes = 0;
      var dlTotalBytes = 0;
      var dlLastTickUs = 0;
      final dlSnapshots = <_ThroughputSnapshot>[];
      final dlSamples = <double>[];
      final loadedRttsUs = <int>[];
      var lastLoadedPingUs = 0;

      Future<void> spawnDlWorker(int workerIdx) async {
        dlActive++;
        var chunkSize = 2097152; // 2 MB -> doubles to 25 MB max
        var seq = 0;
        while (runningDl) {
          try {
            final uri = usingFastCom
                ? _fastRangeUri(
                    fastTargets!.targets[workerIdx % fastTargets.targets.length],
                    0,
                    chunkSize - 1,
                  )
                : _uri('/api/customer/speed/download', {
                    'bytes': '${chunkSize.clamp(2097152, 16777216)}',
                    'stream': '1',
                    's': '${workerIdx}_$seq',
                  });
            seq++;
            final req = await socketClient.getUrl(uri).timeout(const Duration(seconds: 6));
            authHeaders(usingFastCom).forEach(req.headers.set);
            final resp = await req.close().timeout(const Duration(seconds: 8));
            if (resp.statusCode < 200 || resp.statusCode >= 300) {
              await resp.drain<void>();
              break;
            }
            await for (final chunk in resp) {
              if (!runningDl) {
                break;
              }
              dlBucketBytes += chunk.length;
              dlTotalBytes += chunk.length;
            }
            if (chunkSize < 26214400) {
              chunkSize = math.min(26214400, chunkSize * 2);
            }
          } catch (_) {
            if (!runningDl) break;
            await Future<void>.delayed(const Duration(milliseconds: 50));
          }
        }
        dlActive--;
      }

      for (var i = 0; i < 3; i++) {
        unawaited(spawnDlWorker(i));
      }

      final dlDone = Completer<void>();
      Timer? dlTimer;
      dlTimer = Timer.periodic(const Duration(milliseconds: 200), (t) {
        final nowUs = dlSw.elapsedMicroseconds;
        final dtUs = nowUs - dlLastTickUs;
        dlLastTickUs = nowUs;
        final b = dlBucketBytes;
        dlBucketBytes = 0;
        if (dtUs > 0 && b > 0) {
          dlSnapshots.add(_ThroughputSnapshot(b, dtUs));
        }

        final avgMbps = _stableMovingAverage(dlSnapshots, windowSize: 5, resetThreshold: 5);
        if (avgMbps > 0) {
          dlSamples.add(double.parse(avgMbps.toStringAsFixed(1)));
          if (dlSamples.length > 48) dlSamples.removeAt(0);
          final desiredWorkers = avgMbps > 50 ? 8 : (avgMbps > 10 ? 5 : 3);
          while (dlActive < desiredWorkers && dlActive < 8 && runningDl) {
            unawaited(spawnDlWorker(dlActive));
          }
        }

        if (nowUs - lastLoadedPingUs >= 600000 && runningDl) {
          lastLoadedPingUs = nowUs;
          unawaited(() async {
            final rtt = await timedProbeUs(pingUriFor(loadedRttsUs.length), authHeaders(usingFastCom));
            if (rtt != null) loadedRttsUs.add(rtt);
          }());
        }

        final secs = nowUs / 1000000.0;
        final frac = (secs / 13.0).clamp(0.0, 1.0);
        final curLoadedMs = loadedRttsUs.isNotEmpty
            ? ((_percentileUs(List<int>.from(loadedRttsUs)..sort(), 0.75) / 1000.0).round()).clamp(1, 999)
            : null;
        onPhase?.call('Download ${avgMbps.toStringAsFixed(1)} Mbps ($serverLabel)...');
        onProgress?.call(SpeedTestProgress(
          phaseKey: 'download',
          phaseLabel: 'Download • ${avgMbps.toStringAsFixed(1)} Mbps',
          liveDownloadMbps: double.parse(avgMbps.toStringAsFixed(1)),
          pingMs: pingMs,
          loadedPingMs: curLoadedMs,
          jitterMs: jitterMs,
          serverLabel: serverLabel,
          clientIp: clientIp,
          progress: 0.18 + (frac * 0.42),
          samples: List<double>.from(dlSamples),
        ));

        if (_isMeasurementStable(avgMbps, dlSamples, secs, minSecs: 7.0, maxSecs: 15.0, deltaPct: 2.5, minPoints: 6)) {
          runningDl = false;
          t.cancel();
          if (!dlDone.isCompleted) dlDone.complete();
        }
      });

      await dlDone.future;
      dlTimer.cancel();
      dlSw.stop();

      if (dlTotalBytes <= 0) {
        throw const CustomerApiException(502, 'Download probe failed');
      }
      final dlMbps = _stableMovingAverage(dlSnapshots, windowSize: 5, resetThreshold: 5);
      if (dlSamples.isEmpty) {
        dlSamples.add(double.parse(dlMbps.toStringAsFixed(1)));
      }

      onPhase?.call('Download ${dlMbps.toStringAsFixed(1)} Mbps • Testing Streaming Upload...');
      onProgress?.call(SpeedTestProgress(
        phaseKey: 'upload',
        phaseLabel: 'Download ${dlMbps.toStringAsFixed(1)} Mbps • Testing Upload...',
        liveDownloadMbps: double.parse(dlMbps.toStringAsFixed(1)),
        pingMs: pingMs,
        loadedPingMs: loadedRttsUs.isNotEmpty
            ? ((_percentileUs(List<int>.from(loadedRttsUs)..sort(), 0.75) / 1000.0).round()).clamp(1, 999)
            : null,
        jitterMs: jitterMs,
        serverLabel: serverLabel,
        clientIp: clientIp,
        progress: 0.62,
        samples: List<double>.from(dlSamples),
      ));

      // Verify Fast.com OCA POST support cleanly
      var uploadUsingFastCom = usingFastCom;
      if (uploadUsingFastCom) {
        try {
          final calReq = await socketClient.postUrl(fastTargets!.targets.first).timeout(const Duration(seconds: 5));
          calReq.headers.set(HttpHeaders.contentTypeHeader, 'application/octet-stream');
          calReq.contentLength = 0;
          final calResp = await calReq.close().timeout(const Duration(seconds: 5));
          await calResp.drain<void>();
          if (calResp.statusCode < 200 || calResp.statusCode >= 300) {
            uploadUsingFastCom = false;
          }
        } catch (_) {
          uploadUsingFastCom = false;
        }
      }

      // Adaptive Streaming Upload: 4 -> 6 -> 8 workers pushing 64 KB flushed slices (skips 750ms OS buffer fill!)
      final chunk64k = _buildRandomChunk(65536);
      final ulSw = Stopwatch()..start();
      var runningUl = true;
      var ulActive = 0;
      var ulBucketBytes = 0;
      var ulConfirmedBytes = 0;
      var ulLastTickUs = 0;
      var lastUlLoadedPingUs = 0;
      final ulSnapshots = <_ThroughputSnapshot>[];
      final ulSamples = <double>[];

      Future<void> spawnUlWorker(int workerIdx) async {
        ulActive++;
        var payloadSize = uploadUsingFastCom ? 1048576 : 1572864;
        final targetUri = uploadUsingFastCom ? uploadUriFor(workerIdx) : _uri('/api/customer/speed/upload');
        while (runningUl) {
          try {
            final req = await socketClient.postUrl(targetUri).timeout(const Duration(seconds: 6));
            if (!uploadUsingFastCom) {
              _headers(jsonBody: false).forEach(req.headers.set);
            }
            req.headers.set(HttpHeaders.contentTypeHeader, 'application/octet-stream');
            req.contentLength = payloadSize;
            var sent = 0;
            while (sent < payloadSize && runningUl) {
              final step = math.min(chunk64k.length, payloadSize - sent);
              req.add(step == chunk64k.length ? chunk64k : Uint8List.sublistView(chunk64k, 0, step));
              await req.flush();
              sent += step;
              ulBucketBytes += step;
            }
            if (!runningUl) {
              req.abort();
              break;
            }
            final resp = await req.close().timeout(const Duration(seconds: 10));
            await resp.drain<void>();
            if (resp.statusCode >= 200 && resp.statusCode < 300) {
              ulConfirmedBytes += payloadSize;
            }
            final maxSize = uploadUsingFastCom ? 6291456 : 4194304;
            if (payloadSize < maxSize) {
              payloadSize = math.min(maxSize, payloadSize * 2);
            }
          } catch (_) {
            if (!runningUl) break;
            await Future<void>.delayed(const Duration(milliseconds: 40));
          }
        }
        ulActive--;
      }

      for (var i = 0; i < 4; i++) {
        unawaited(spawnUlWorker(i));
      }

      final ulDone = Completer<void>();
      Timer? ulTimer;
      ulTimer = Timer.periodic(const Duration(milliseconds: 200), (t) {
        final nowUs = ulSw.elapsedMicroseconds;
        final dtUs = nowUs - ulLastTickUs;
        ulLastTickUs = nowUs;
        final b = ulBucketBytes;
        ulBucketBytes = 0;

        // Discard initial 750ms OS TCP send-buffer fill so upload speed stays purely wire-accurate
        if (nowUs > 750000 && dtUs > 0 && b > 0) {
          ulSnapshots.add(_ThroughputSnapshot(b, dtUs));
        }

        final avgUl = _stableMovingAverage(ulSnapshots, windowSize: 5, resetThreshold: 5);
        if (avgUl > 0) {
          ulSamples.add(double.parse(avgUl.toStringAsFixed(1)));
          if (ulSamples.length > 48) ulSamples.removeAt(0);
          final desiredWorkers = avgUl > 50 ? 8 : (avgUl > 15 ? 6 : 4);
          while (ulActive < desiredWorkers && ulActive < 8 && runningUl) {
            unawaited(spawnUlWorker(ulActive));
          }
        }

        if (nowUs - lastUlLoadedPingUs >= 750000 && runningUl) {
          lastUlLoadedPingUs = nowUs;
          unawaited(() async {
            final rtt = await timedProbeUs(pingUriFor(loadedRttsUs.length), authHeaders(usingFastCom));
            if (rtt != null) loadedRttsUs.add(rtt);
          }());
        }

        final secs = nowUs / 1000000.0;
        final frac = (secs / 11.0).clamp(0.0, 1.0);
        final curLoadedMs = loadedRttsUs.isNotEmpty
            ? ((_percentileUs(List<int>.from(loadedRttsUs)..sort(), 0.75) / 1000.0).round()).clamp(1, 999)
            : null;

        onPhase?.call(avgUl > 0
            ? 'Upload ${avgUl.toStringAsFixed(1)} Mbps ($serverLabel)...'
            : 'Ramping Upload Streams...');
        onProgress?.call(SpeedTestProgress(
          phaseKey: 'upload',
          phaseLabel: avgUl > 0 ? 'Upload • ${avgUl.toStringAsFixed(1)} Mbps' : 'Testing Upload...',
          liveDownloadMbps: double.parse(dlMbps.toStringAsFixed(1)),
          liveUploadMbps: double.parse(avgUl.toStringAsFixed(1)),
          pingMs: pingMs,
          loadedPingMs: curLoadedMs,
          jitterMs: jitterMs,
          serverLabel: serverLabel,
          clientIp: clientIp,
          progress: 0.62 + (frac * 0.36),
          samples: List<double>.from(ulSamples),
        ));

        if (_isMeasurementStable(avgUl, ulSamples, secs, minSecs: 6.0, maxSecs: 12.0, deltaPct: 3.0, minPoints: 6)) {
          runningUl = false;
          t.cancel();
          if (!ulDone.isCompleted) ulDone.complete();
        }
      });

      await ulDone.future;
      ulTimer.cancel();
      ulSw.stop();

      if (ulConfirmedBytes <= 0 && ulSnapshots.isEmpty) {
        throw const CustomerApiException(502, 'Upload probe failed');
      }

      var ulMbps = _stableMovingAverage(ulSnapshots, windowSize: 5, resetThreshold: 5);
      if (ulMbps <= 0 && ulConfirmedBytes > 0) {
        ulMbps = (ulConfirmedBytes * 8.0) / math.max(0.1, ulSw.elapsedMilliseconds / 1000.0) / 1000000.0;
      }
      if (ulSamples.isEmpty) {
        ulSamples.add(double.parse(ulMbps.toStringAsFixed(1)));
      }

      final sortedLoaded = List<int>.from(loadedRttsUs)..sort();
      final finalLoadedPingMs = sortedLoaded.isEmpty
          ? pingMs
          : ((_percentileUs(sortedLoaded, 0.75) / 1000.0).round()).clamp(1, 999);

      return SpeedTestResult(
        pingMs: pingMs,
        loadedPingMs: finalLoadedPingMs,
        jitterMs: jitterMs,
        downloadMbps: double.parse(dlMbps.toStringAsFixed(1)),
        uploadMbps: double.parse(ulMbps.toStringAsFixed(1)),
        serverLabel: serverLabel,
        clientIp: clientIp,
        ispAsn: ispAsn,
        usedFastCom: usingFastCom,
        downloadSamples: dlSamples,
        uploadSamples: ulSamples,
      );
    } finally {
      socketClient.close(force: true);
    }
  }

  /// Compatibility path used when an injected `http.Client` (such as `MockClient`) is supplied in tests.
  Future<SpeedTestResult> _runMockSafeSpeedTest({
    required _FastComTargets? fastTargets,
    required bool usingFastCom,
    required String serverLabel,
    required String clientIp,
    required String ispAsn,
    void Function(String phase)? onPhase,
    void Function(SpeedTestProgress progress)? onProgress,
  }) async {
    Uri pingUriFor(int idx) => usingFastCom
        ? _fastPingUri(fastTargets!.targets[idx % fastTargets.targets.length])
        : _uri('/api/customer/speed/ping');

    Map<String, String> headersForTarget(bool isFast) =>
        isFast ? const {'Accept': '*/*'} : _headers(jsonBody: false);

    onPhase?.call(usingFastCom ? 'Measuring latency on $serverLabel...' : 'Warming up & Measuring Latency...');
    onProgress?.call(SpeedTestProgress(
      phaseKey: 'ping',
      phaseLabel: 'Measuring Latency ($serverLabel)...',
      serverLabel: serverLabel,
      clientIp: clientIp,
      progress: 0.12,
    ));

    try {
      await _http.get(pingUriFor(0), headers: headersForTarget(usingFastCom)).timeout(const Duration(seconds: 5));
    } catch (_) {}

    final rttsUs = <int>[];
    for (var i = 0; i < 6; i++) {
      final sw = Stopwatch()..start();
      try {
        final r = await _http.get(pingUriFor(i), headers: headersForTarget(usingFastCom)).timeout(const Duration(seconds: 4));
        sw.stop();
        if (r.statusCode >= 200 && r.statusCode < 400) rttsUs.add(sw.elapsedMicroseconds);
      } catch (_) {
        sw.stop();
      }
    }

    if (usingFastCom && rttsUs.isEmpty) {
      usingFastCom = false;
      serverLabel = 'ABSNET Edge';
      for (var i = 0; i < 5; i++) {
        final sw = Stopwatch()..start();
        try {
          final r = await _http.get(_uri('/api/customer/speed/ping'), headers: _headers(jsonBody: false)).timeout(const Duration(seconds: 4));
          sw.stop();
          if (r.statusCode >= 200 && r.statusCode < 400) rttsUs.add(sw.elapsedMicroseconds);
        } catch (_) {
          sw.stop();
        }
      }
    }

    rttsUs.sort();
    final pingMs = rttsUs.isEmpty ? 15 : ((_percentileUs(rttsUs, 0.10) / 1000.0).round()).clamp(1, 999);
    final jitterMs = rttsUs.length >= 2
        ? (((_percentileUs(rttsUs, 0.75) - _percentileUs(rttsUs, 0.10)) / 1000.0).round()).clamp(0, 500)
        : 0;

    onPhase?.call('Latency $pingMs ms • Testing Download ($serverLabel)...');
    onProgress?.call(SpeedTestProgress(
      phaseKey: 'download',
      phaseLabel: 'Latency $pingMs ms • Testing Download...',
      pingMs: pingMs,
      jitterMs: jitterMs,
      serverLabel: serverLabel,
      clientIp: clientIp,
      progress: 0.22,
    ));

    final dlSw = Stopwatch()..start();
    var totalDlBytes = 0;
    var succeededStreams = 0;
    final streamsCount = usingFastCom ? fastTargets!.targets.length.clamp(3, 5) : 3;

    await Future.wait(List.generate(streamsCount, (workerIdx) async {
      try {
        final dlUri = usingFastCom
            ? _fastRangeUri(fastTargets!.targets[workerIdx % fastTargets.targets.length], 0, 26214399)
            : _uri('/api/customer/speed/download', {'bytes': '${8 * 1024 * 1024}', 'stream': '1', 's': '$workerIdx'});
        final req = http.Request('GET', dlUri);
        req.headers.addAll(headersForTarget(usingFastCom));
        final streamed = await _http.send(req).timeout(const Duration(seconds: 12));
        if (streamed.statusCode < 200 || streamed.statusCode >= 300) return;
        succeededStreams++;
        await for (final chunk in streamed.stream) {
          totalDlBytes += chunk.length;
        }
      } catch (_) {}
    }));
    dlSw.stop();

    if (succeededStreams == 0 || totalDlBytes <= 0) {
      throw const CustomerApiException(502, 'Download probe failed');
    }
    final dlSecs = (dlSw.elapsedMicroseconds / 1000000.0).clamp(0.01, 60.0);
    final dlMbps = (totalDlBytes * 8.0) / (dlSecs * 1000000.0);
    final dlSamples = [double.parse(dlMbps.toStringAsFixed(1))];

    onPhase?.call('Download ${dlMbps.toStringAsFixed(1)} Mbps • Testing Upload...');
    onProgress?.call(SpeedTestProgress(
      phaseKey: 'upload',
      phaseLabel: 'Download ${dlMbps.toStringAsFixed(1)} Mbps • Testing Upload...',
      liveDownloadMbps: double.parse(dlMbps.toStringAsFixed(1)),
      pingMs: pingMs,
      jitterMs: jitterMs,
      serverLabel: serverLabel,
      clientIp: clientIp,
      progress: 0.65,
      samples: dlSamples,
    ));

    var uploadUsingFastCom = usingFastCom;
    final payloadBytes = _buildRandomChunk(512 * 1024);
    final ulSw = Stopwatch()..start();
    var totalUlBytes = 0;
    var failedUploads = 0;
    const uploadWorkers = 3;

    await Future.wait(List.generate(uploadWorkers, (workerIdx) async {
      final ulUri = uploadUsingFastCom
          ? fastTargets!.targets[workerIdx % fastTargets.targets.length]
          : _uri('/api/customer/speed/upload');
      final hdrs = {
        if (!uploadUsingFastCom) ..._headers(jsonBody: false),
        'Content-Type': 'application/octet-stream',
      };
      final ulResp = await _http.post(ulUri, headers: hdrs, body: payloadBytes).timeout(const Duration(seconds: 20));
      if (ulResp.statusCode >= 200 && ulResp.statusCode < 300) {
        totalUlBytes += payloadBytes.length;
      } else {
        failedUploads++;
      }
    }));
    ulSw.stop();

    if (totalUlBytes <= 0 || failedUploads >= uploadWorkers) {
      throw const CustomerApiException(502, 'Upload probe failed');
    }
    final ulSecs = (ulSw.elapsedMicroseconds / 1000000.0).clamp(0.01, 60.0);
    final ulMbps = (totalUlBytes * 8.0) / (ulSecs * 1000000.0);

    return SpeedTestResult(
      pingMs: pingMs,
      loadedPingMs: pingMs,
      jitterMs: jitterMs,
      downloadMbps: double.parse(dlMbps.toStringAsFixed(1)),
      uploadMbps: double.parse(ulMbps.toStringAsFixed(1)),
      serverLabel: serverLabel,
      clientIp: clientIp,
      ispAsn: ispAsn,
      usedFastCom: usingFastCom,
      downloadSamples: dlSamples,
      uploadSamples: [double.parse(ulMbps.toStringAsFixed(1))],
    );
  }

  Future<List<PlanItem>> fetchPlans() async {
    final map = await _get('/api/customer/plans');
    return ((map['plans'] as List?) ?? const [])
        .whereType<Map<String, dynamic>>()
        .map(PlanItem.fromJson)
        .toList();
  }

  Future<String> requestPlanChange(int planId, {String? notes}) async {
    final map = await _post('/api/customer/plans/request-change', {
      'plan_id': planId,
      if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
    });
    return (map['message'] ?? 'Plan change request submitted.').toString();
  }

  Future<BillingOverview> fetchBilling() async {
    final map = await _get('/api/customer/billing');
    return BillingOverview.fromJson(map);
  }

  Future<InvoiceItem> fetchInvoiceDetail(int invoiceId) async {
    final map = await _get('/api/customer/billing/invoices/$invoiceId');
    return InvoiceItem.fromJson((map['invoice'] as Map<String, dynamic>?) ?? const {});
  }

  Future<Map<String, dynamic>> fetchReceiptDetail(int paymentId) {
    return _get('/api/customer/billing/receipts/$paymentId');
  }

  Future<CustomerPaymentOrder> createPaymentOrder({
    required String mode,
    int? invoiceId,
    int? planId,
    String? gateway,
  }) async {
    final map = await _post('/api/customer/billing/order', {
      'mode': mode,
      'invoice_id': ?invoiceId,
      'plan_id': ?planId,
      'gateway': ?gateway,
    });
    return CustomerPaymentOrder.fromJson(
      (map['order'] as Map<String, dynamic>?) ?? const {},
      checkoutUrl: (map['checkout_url'] ?? '').toString(),
    );
  }

  Future<CustomerPaymentOrder> fetchOrderStatus(String orderToken) async {
    final map = await _get('/api/customer/billing/orders/$orderToken/status');
    return CustomerPaymentOrder.fromJson((map['order'] as Map<String, dynamic>?) ?? const {});
  }

  Future<WifiOverview> fetchWifi() async {
    final map = await _get('/api/customer/wifi');
    return WifiOverview.fromJson(map);
  }

  Future<String> updateWifi(String command, Map<String, dynamic>? payload) async {
    final map = await _post('/api/customer/wifi/update', {
      'command': command,
      'payload': ?payload,
    });
    return (map['message'] ?? 'Wi-Fi command queued.').toString();
  }

  Future<String> rebootRouter() async {
    final map = await _post('/api/customer/wifi/reboot', {});
    return (map['message'] ?? 'Router reboot command sent!').toString();
  }

  Future<String> toggleHostBlock({
    required String mac,
    required String action,
    String? name,
    String? ip,
  }) async {
    final map = await _post('/api/customer/wifi/block-host', {
      'mac': mac,
      'action': action,
      if (name != null && name.isNotEmpty) 'name': name,
      if (ip != null && ip.isNotEmpty) 'ip': ip,
    });
    return (map['message'] ?? (action == 'block' ? 'Device blocked.' : 'Device unblocked.')).toString();
  }

  Future<String> testWifi() async {
    final map = await _post('/api/customer/wifi/test', {});
    return (map['message'] ?? 'Router connectivity check queued.').toString();
  }

  Future<List<CustomerTicket>> fetchTickets() async {
    final map = await _get('/api/customer/tickets');
    return ((map['tickets'] as List?) ?? const [])
        .whereType<Map<String, dynamic>>()
        .map(CustomerTicket.fromJson)
        .toList();
  }

  Future<CustomerTicket> createTicket({
    required String subject,
    required String description,
    String priority = 'Medium',
    String? attachmentBase64,
  }) async {
    final map = await _post('/api/customer/tickets', {
      'subject': subject.trim(),
      'description': description.trim(),
      'priority': priority,
      if (attachmentBase64 != null && attachmentBase64.isNotEmpty) 'attachment_base64': attachmentBase64,
    });
    return CustomerTicket.fromJson((map['ticket'] as Map<String, dynamic>?) ?? const {});
  }

  Future<({CustomerTicket? ticket, List<TicketChatMessage> messages})> fetchTicketThread(int ticketId) async {
    final map = await _get('/api/customer/tickets/$ticketId/messages');
    final ticketRaw = map['ticket'];
    final messages = ((map['messages'] as List?) ?? const [])
        .whereType<Map<String, dynamic>>()
        .map(TicketChatMessage.fromJson)
        .toList();
    return (
      ticket: ticketRaw is Map<String, dynamic> ? CustomerTicket.fromJson(ticketRaw) : null,
      messages: messages,
    );
  }

  Future<List<TicketChatMessage>> fetchTicketMessages(int ticketId) async {
    final thread = await fetchTicketThread(ticketId);
    return thread.messages;
  }

  Future<CustomerTicket> reopenTicket(int ticketId, {String? reason}) async {
    final trimmedReason = reason?.trim();
    final map = await _post('/api/customer/tickets/$ticketId/reopen', {
      if (trimmedReason != null && trimmedReason.isNotEmpty) 'reason': trimmedReason,
    });
    return CustomerTicket.fromJson((map['ticket'] as Map<String, dynamic>?) ?? const {});
  }

  Future<TicketChatMessage> replyTicket(
    int ticketId,
    String comment, {
    String? attachmentBase64,
  }) async {
    final map = await _post('/api/customer/tickets/$ticketId/reply', {
      'comment': comment.trim(),
      'attachment_base64': ?attachmentBase64,
    });
    return TicketChatMessage.fromJson((map['message'] as Map<String, dynamic>?) ?? const {});
  }

  Future<SupportBotResponse> askSupportBot([
    String message = '',
    List<Map<String, String>> history = const [],
  ]) async {
    final map = await _post('/api/customer/support/assistant', {
      if (message.trim().isNotEmpty) 'message': message.trim(),
      if (history.isNotEmpty) 'history': history,
    });
    return SupportBotResponse.fromJson(map);
  }
}

class SupportBotCheck {
  final String layer;
  final String status; // 'ok' | 'warning' | 'critical' | 'info'
  final String detail;

  const SupportBotCheck({
    required this.layer,
    required this.status,
    required this.detail,
  });

  factory SupportBotCheck.fromJson(Map<String, dynamic> j) => SupportBotCheck(
        layer: (j['layer'] ?? 'Layer').toString(),
        status: (j['status'] ?? 'ok').toString(),
        detail: (j['detail'] ?? '').toString(),
      );
}

class SupportBotAction {
  final String action;
  final String label;
  final Map<String, dynamic> payload;

  const SupportBotAction({
    required this.action,
    required this.label,
    this.payload = const {},
  });

  factory SupportBotAction.fromJson(Map<String, dynamic> j) => SupportBotAction(
        action: (j['action'] ?? '').toString(),
        label: (j['label'] ?? '').toString(),
        payload: j['payload'] is Map<String, dynamic>
            ? (j['payload'] as Map<String, dynamic>)
            : (j['payload'] is Map ? Map<String, dynamic>.from(j['payload'] as Map) : const {}),
      );
}

class SupportBotResponse {
  final String botName;
  final String agentName;
  final String agentRole;
  final String agentStatus;
  final String overallHealth; // 'healthy' | 'warning' | 'critical'
  final String rootCause;
  final String reply;
  final List<SupportBotCheck> checks;
  final List<SupportBotAction> suggestedActions;
  final List<String> followUpPrompts;

  const SupportBotResponse({
    required this.botName,
    this.agentName = 'Aarav • ABSNET Care Desk',
    this.agentRole = 'Live Network Support Desk',
    this.agentStatus = 'Online • Checking your line live',
    required this.overallHealth,
    required this.rootCause,
    required this.reply,
    this.checks = const [],
    this.suggestedActions = const [],
    this.followUpPrompts = const [],
  });

  factory SupportBotResponse.fromJson(Map<String, dynamic> j) => SupportBotResponse(
        botName: (j['bot_name'] ?? 'ABSNET Live Care Desk').toString(),
        agentName: (j['agent_name'] ?? j['bot_name'] ?? 'Aarav • ABSNET Care Desk').toString(),
        agentRole: (j['agent_role'] ?? 'Live Network Support Desk').toString(),
        agentStatus: (j['agent_status'] ?? 'Online • Checking your line live').toString(),
        overallHealth: (j['overall_health'] ?? 'healthy').toString(),
        rootCause: (j['root_cause'] ?? 'Line & Gateway Healthy').toString(),
        reply: (j['reply'] ?? '').toString(),
        checks: ((j['checks'] as List?) ?? const [])
            .whereType<Map>()
            .map((e) => SupportBotCheck.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
        suggestedActions: ((j['suggested_actions'] as List?) ?? const [])
            .whereType<Map>()
            .map((e) => SupportBotAction.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
        followUpPrompts: ((j['follow_up_prompts'] as List?) ?? const [])
            .map((e) => e.toString())
            .where((s) => s.trim().isNotEmpty)
            .toList(),
      );
}
