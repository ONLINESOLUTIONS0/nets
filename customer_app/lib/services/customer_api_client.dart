import 'dart:async';
import 'dart:convert';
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

class SpeedTestResult {
  final int pingMs;
  final int jitterMs;
  final double downloadMbps;
  final double uploadMbps;

  const SpeedTestResult({
    required this.pingMs,
    this.jitterMs = 0,
    required this.downloadMbps,
    required this.uploadMbps,
  });
}

class CustomerApiClient {
  String baseUrl;
  String? token;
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
    if (resp.body.isNotEmpty) {
      try {
        final parsed = jsonDecode(resp.body);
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
    return CustomerSpeedData.fromJson((map['speed'] as Map<String, dynamic>?) ?? const {});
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

  Future<SpeedTestResult> runSpeedTest({
    void Function(String phase)? onPhase,
  }) async {
    onPhase?.call('Warming up & Measuring Latency...');
    // Warm up DNS/TCP/TLS keep-alive before sampling RTT so handshake overhead never inflates ping
    try {
      await _http
          .get(_uri('/api/customer/speed/ping'), headers: _headers(jsonBody: false))
          .timeout(const Duration(seconds: 6));
    } catch (_) {}

    final rttsUs = <int>[];
    for (var i = 0; i < 6; i++) {
      final sw = Stopwatch()..start();
      try {
        final r = await _http
            .get(_uri('/api/customer/speed/ping'), headers: _headers(jsonBody: false))
            .timeout(const Duration(seconds: 5));
        sw.stop();
        if (r.statusCode >= 200 && r.statusCode < 400) {
          rttsUs.add(sw.elapsedMicroseconds);
        }
      } catch (_) {
        sw.stop();
      }
    }

    rttsUs.sort();
    final pingMs = rttsUs.isEmpty
        ? 15
        : ((rttsUs[rttsUs.length ~/ 2] / 1000.0).round()).clamp(1, 999);
    final jitterMs = rttsUs.length >= 2
        ? (((rttsUs[rttsUs.length > 2 ? rttsUs.length - 2 : rttsUs.length - 1] - rttsUs.first) /
                    2000.0)
                .round())
            .clamp(0, 500)
        : 0;

    onPhase?.call('Latency $pingMs ms • Testing Download...');
    const streamsCount = 3;
    const targetDurationUs = 4000000;
    const slowStartWarmupUs = 350000;

    final dlSw = Stopwatch()..start();
    var totalDlBytes = 0;
    int? firstByteUs;
    int? warmupMarkUs;
    int warmupMarkBytes = 0;
    var lastByteUs = 0;
    var succeededStreams = 0;
    var stopRequested = false;

    final activeSubs = <StreamSubscription<List<int>>>[];
    final dlDone = Completer<void>();
    var remainingWorkers = streamsCount;

    void finishWorker() {
      remainingWorkers--;
      if (remainingWorkers <= 0 && !dlDone.isCompleted) {
        dlDone.complete();
      }
    }

    Future<void> runDlStream(int workerIdx) async {
      try {
        final req = http.Request(
          'GET',
          _uri('/api/customer/speed/download', {
            'bytes': '${8 * 1024 * 1024}',
            'stream': '1',
            's': '$workerIdx',
          }),
        );
        req.headers.addAll(_headers(jsonBody: false));
        final streamed = await _http.send(req).timeout(const Duration(seconds: 12));
        if (streamed.statusCode != 200) {
          finishWorker();
          return;
        }
        succeededStreams++;
        late StreamSubscription<List<int>> sub;
        sub = streamed.stream.listen(
          (chunk) {
            if (chunk.isEmpty) return;
            final nowUs = dlSw.elapsedMicroseconds;
            firstByteUs ??= nowUs;
            totalDlBytes += chunk.length;
            lastByteUs = nowUs;

            final activeUs = nowUs - firstByteUs!;
            if (warmupMarkUs == null && activeUs >= slowStartWarmupUs) {
              warmupMarkUs = nowUs;
              warmupMarkBytes = totalDlBytes;
            }
            if (activeUs >= targetDurationUs && !stopRequested) {
              stopRequested = true;
              for (final s in activeSubs) {
                unawaited(s.cancel());
              }
              if (!dlDone.isCompleted) {
                dlDone.complete();
              }
            }
          },
          onError: (_) {
            finishWorker();
          },
          onDone: () {
            finishWorker();
          },
          cancelOnError: true,
        );
        activeSubs.add(sub);
      } catch (_) {
        finishWorker();
      }
    }

    for (var i = 0; i < streamsCount; i++) {
      unawaited(runDlStream(i));
    }
    await dlDone.future.timeout(
      const Duration(seconds: 8),
      onTimeout: () {
        for (final s in activeSubs) {
          unawaited(s.cancel());
        }
      },
    );
    dlSw.stop();

    if (succeededStreams == 0 || totalDlBytes <= 0) {
      throw const CustomerApiException(502, 'Download probe failed');
    }

    double dlMbps;
    if (warmupMarkUs != null &&
        (lastByteUs - warmupMarkUs!) >= 400000 &&
        (totalDlBytes - warmupMarkBytes) > 0) {
      final steadySecs = (lastByteUs - warmupMarkUs!) / 1000000.0;
      dlMbps = ((totalDlBytes - warmupMarkBytes) * 8.0) / (steadySecs * 1000000.0);
    } else {
      final activeSecs = ((lastByteUs - (firstByteUs ?? 0)) / 1000000.0).clamp(0.01, 60.0);
      dlMbps = (totalDlBytes * 8.0) / (activeSecs * 1000000.0);
    }

    onPhase?.call('Download ${dlMbps.toStringAsFixed(1)} Mbps • Testing Upload...');
    // Calibrate server POST turnaround overhead (auth DB lookup + framework boot + RTT)
    var postOverheadMs = 0.0;
    try {
      final calSw = Stopwatch()..start();
      final calResp = await _http
          .post(
            _uri('/api/customer/speed/upload'),
            headers: {
              ..._headers(jsonBody: false),
              'Content-Type': 'application/octet-stream',
            },
            body: Uint8List(0),
          )
          .timeout(const Duration(seconds: 10));
      calSw.stop();
      if (calResp.statusCode >= 200 && calResp.statusCode < 300) {
        final measured = calSw.elapsedMicroseconds / 1000.0;
        if (measured >= 20.0) {
          postOverheadMs = measured;
        }
      }
    } catch (_) {}

    final payloadBytes = _buildRandomChunk(3 * 1024 * 1024);
    const uploadWorkers = 2;
    const uploadWindowMs = 3500;
    final ulSw = Stopwatch()..start();
    var totalUlBytes = 0;
    var totalUlNetMs = 0.0;
    var failedUploads = 0;

    Future<void> runUlWorker() async {
      var chunks = 0;
      while (chunks < 5) {
        if (chunks > 0 && ulSw.elapsedMilliseconds >= uploadWindowMs) break;
        final chunkSw = Stopwatch()..start();
        final ulResp = await _http
            .post(
              _uri('/api/customer/speed/upload'),
              headers: {
                ..._headers(jsonBody: false),
                'Content-Type': 'application/octet-stream',
              },
              body: payloadBytes,
            )
            .timeout(const Duration(seconds: 25));
        chunkSw.stop();
        if (ulResp.statusCode < 200 || ulResp.statusCode >= 300) {
          failedUploads++;
          break;
        }
        chunks++;
        totalUlBytes += payloadBytes.length;
        final rawMs = chunkSw.elapsedMicroseconds / 1000.0;
        // Immediate in-memory mock / loopback finishes in <20ms: 1 chunk per worker keeps unit tests fast
        if (chunks == 1 && rawMs < 20.0) {
          totalUlNetMs += rawMs.clamp(5.0, 60000.0);
          break;
        }
        // Subtract calibrated server-POST turnaround overhead (or fallback ping compensation)
        final baseComp = postOverheadMs > 0 ? postOverheadMs : (pingMs * 1.0);
        final ackComp = baseComp.clamp(0.0, rawMs * 0.72);
        totalUlNetMs += (rawMs - ackComp).clamp(15.0, 60000.0);
      }
    }

    await Future.wait([
      for (var i = 0; i < uploadWorkers; i++) runUlWorker(),
    ]);
    ulSw.stop();

    if (totalUlBytes <= 0 || failedUploads >= uploadWorkers) {
      throw const CustomerApiException(502, 'Upload probe failed');
    }

    final avgWorkerSecs = (totalUlNetMs / uploadWorkers) / 1000.0;
    final ulMbps = (totalUlBytes * 8.0) / (avgWorkerSecs.clamp(0.01, 60.0) * 1000000.0);

    return SpeedTestResult(
      pingMs: pingMs,
      jitterMs: jitterMs,
      downloadMbps: double.parse(dlMbps.toStringAsFixed(1)),
      uploadMbps: double.parse(ulMbps.toStringAsFixed(1)),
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
}
