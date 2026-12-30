import 'dart:convert';
import 'package:http/http.dart' as http;
import '../models/engineer_models.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;

  ApiException(this.message, [this.statusCode]);

  @override
  String toString() => message;
}

class EngineerApiClient {
  String baseUrl;
  String? token;
  Map<String, dynamic>? latestAppTheme;
  void Function(Map<String, dynamic>)? onAppThemeReceived;
  final http.Client _http;

  EngineerApiClient({
    required this.baseUrl,
    this.token,
    http.Client? client,
  }) : _http = client ?? http.Client();

  Uri _uri(String path, [Map<String, String>? query]) {
    final cleanBase = baseUrl.trim().replaceAll(RegExp(r'/+$'), '');
    final uri = Uri.parse('$cleanBase$path');
    if (query == null || query.isEmpty) return uri;
    return uri.replace(queryParameters: query);
  }

  Map<String, String> _headers() => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        if (token != null && token!.isNotEmpty) 'Authorization': 'Bearer $token',
      };

  Map<String, dynamic> _decode(http.Response resp) {
    Map<String, dynamic> body = {};
    try {
      final parsed = jsonDecode(resp.body);
      if (parsed is Map<String, dynamic>) {
        body = parsed;
      }
    } catch (_) {}

    if (resp.statusCode >= 200 && resp.statusCode < 300) {
      if (body['app_theme'] is Map<String, dynamic>) {
        latestAppTheme = Map<String, dynamic>.from(body['app_theme'] as Map<String, dynamic>);
        onAppThemeReceived?.call(latestAppTheme!);
      }
      return body;
    }

    String msg = (body['message'] ?? 'Request failed (HTTP ${resp.statusCode})').toString();
    if (body['errors'] is Map) {
      final firstList = (body['errors'] as Map).values.first;
      if (firstList is List && firstList.isNotEmpty) {
        msg = firstList.first.toString();
      }
    }
    throw ApiException(msg, resp.statusCode);
  }

  Future<Map<String, dynamic>> login(String username, String password) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/login'),
          headers: _headers(),
          body: jsonEncode({'username': username.trim(), 'password': password}),
        )
        .timeout(const Duration(seconds: 20));
    final body = _decode(resp);
    token = body['token']?.toString();
    return body;
  }

  Future<Map<String, dynamic>> forgotUsername(String identifier) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/forgot/username'),
          headers: _headers(),
          body: jsonEncode({'identifier': identifier.trim()}),
        )
        .timeout(const Duration(seconds: 20));
    return _decode(resp);
  }

  Future<Map<String, dynamic>> forgotSendOtp({
    required String identifier,
    required String channel,
    String? phone,
    String? employeeCode,
  }) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/forgot/send-otp'),
          headers: _headers(),
          body: jsonEncode({
            'identifier': identifier.trim(),
            'channel': channel,
            if (phone != null && phone.trim().isNotEmpty) 'phone': phone.trim(),
            if (employeeCode != null && employeeCode.trim().isNotEmpty)
              'employee_code': employeeCode.trim(),
          }),
        )
        .timeout(const Duration(seconds: 20));
    return _decode(resp);
  }

  Future<Map<String, dynamic>> forgotResetPassword({
    String? challengeToken,
    String? otp,
    String? resetToken,
    required String newPassword,
    required String confirmPassword,
  }) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/forgot/reset'),
          headers: _headers(),
          body: jsonEncode({
            if (challengeToken != null && challengeToken.isNotEmpty)
              'challenge_token': challengeToken,
            if (otp != null && otp.trim().isNotEmpty) 'otp': otp.trim(),
            if (resetToken != null && resetToken.isNotEmpty)
              'reset_token': resetToken,
            'new_password': newPassword,
            'new_password_confirmation': confirmPassword,
          }),
        )
        .timeout(const Duration(seconds: 20));
    return _decode(resp);
  }

  Future<Map<String, dynamic>?> fetchAppTheme() async {
    try {
      final resp = await _http
          .get(_uri('/api/engineer/app-theme'), headers: _headers())
          .timeout(const Duration(seconds: 6));
      final body = _decode(resp);
      if (body['app_theme'] is Map<String, dynamic>) {
        return Map<String, dynamic>.from(body['app_theme'] as Map<String, dynamic>);
      }
    } catch (_) {}
    return null;
  }

  Future<EngineerUser> me() async {
    final resp = await _http
        .get(_uri('/api/engineer/me'), headers: _headers())
        .timeout(const Duration(seconds: 15));
    final body = _decode(resp);
    return EngineerUser.fromJson(Map<String, dynamic>.from(body['user'] as Map));
  }

  Future<EngineerUser> updateProfile({
    String? fullName,
    String? phone,
    String? currentPassword,
    String? newPassword,
    String? confirmPassword,
    String? photoBase64,
    bool removePhoto = false,
  }) async {
    final payload = <String, dynamic>{
      if (fullName != null) 'full_name': fullName.trim(),
      if (phone != null) 'phone': phone.trim(),
      if (currentPassword != null && currentPassword.isNotEmpty) 'current_password': currentPassword,
      if (newPassword != null && newPassword.isNotEmpty) 'new_password': newPassword,
      if (confirmPassword != null && confirmPassword.isNotEmpty) 'new_password_confirmation': confirmPassword,
      if (photoBase64 != null && photoBase64.isNotEmpty) 'photo_base64': photoBase64,
      if (removePhoto) 'remove_photo': true,
    };
    final resp = await _http
        .post(_uri('/api/engineer/profile'), headers: _headers(), body: jsonEncode(payload))
        .timeout(const Duration(seconds: 25));
    final body = _decode(resp);
    return EngineerUser.fromJson(Map<String, dynamic>.from(body['user'] as Map));
  }

  Future<void> logout() async {
    try {
      await _http
          .post(_uri('/api/engineer/logout'), headers: _headers())
          .timeout(const Duration(seconds: 10));
    } catch (_) {}
    token = null;
  }

  Future<DashboardData> dashboard({int? zoneId}) async {
    final resp = await _http
        .get(
          _uri('/api/engineer/dashboard', zoneId != null ? {'zone_id': '$zoneId'} : null),
          headers: _headers(),
        )
        .timeout(const Duration(seconds: 20));
    return DashboardData.fromJson(_decode(resp));
  }

  Future<Map<String, dynamic>> alerts({
    int? zoneId,
    int? oltId,
    String type = 'all',
    double minLoss = 27.0,
    String? q,
  }) async {
    final params = <String, String>{
      'type': type,
      'min_loss': minLoss.toStringAsFixed(1),
    };
    if (zoneId != null) params['zone_id'] = '$zoneId';
    if (oltId != null) params['olt_id'] = '$oltId';
    if (q != null && q.trim().isNotEmpty) params['q'] = q.trim();

    final resp = await _http
        .get(_uri('/api/engineer/alerts', params), headers: _headers())
        .timeout(const Duration(seconds: 20));
    final body = _decode(resp);
    final rawCounts = Map<String, dynamic>.from(body['counts'] as Map? ?? {});
    final counts = <String, int>{};
    rawCounts.forEach((k, v) => counts[k] = v is int ? v : int.tryParse(v.toString()) ?? 0);
    return {
      'counts': counts,
      'alerts': (body['alerts'] as List? ?? [])
          .map((e) => OntAlertItem.fromJson(Map<String, dynamic>.from(e as Map)))
          .toList(),
    };
  }

  Future<List<InstallJob>> installations({int? zoneId, String status = 'pending', String? q}) async {
    final params = <String, String>{'status': status};
    if (zoneId != null) params['zone_id'] = '$zoneId';
    if (q != null && q.trim().isNotEmpty) params['q'] = q.trim();
    final resp = await _http
        .get(_uri('/api/engineer/installations', params), headers: _headers())
        .timeout(const Duration(seconds: 20));
    final body = _decode(resp);
    return (body['installations'] as List? ?? [])
        .map((e) => InstallJob.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<InstallContext> installContext({int? zoneId, bool includeAllOlts = false}) async {
    final params = <String, String>{};
    if (zoneId != null) params['zone_id'] = '$zoneId';
    if (includeAllOlts) params['include_all_olts'] = '1';
    final resp = await _http
        .get(
          _uri('/api/engineer/install/context', params.isNotEmpty ? params : null),
          headers: _headers(),
        )
        .timeout(const Duration(seconds: 20));
    return InstallContext.fromJson(_decode(resp));
  }

  Future<List<FatSlot>> fatPorts(int odbId) async {
    final resp = await _http
        .get(_uri('/api/engineer/fats/$odbId/ports'), headers: _headers())
        .timeout(const Duration(seconds: 15));
    final body = _decode(resp);
    final fat = Map<String, dynamic>.from(body['fat'] as Map? ?? {});
    return (fat['slots'] as List? ?? [])
        .map((e) => FatSlot.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<FatBox> updateFatLocation({
    required int odbId,
    required double latitude,
    required double longitude,
    required double accuracyM,
    String? fatLocation,
    String? locationNotes,
  }) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/fats/$odbId/location'),
          headers: _headers(),
          body: jsonEncode({
            'latitude': latitude,
            'longitude': longitude,
            'accuracy_m': accuracyM,
            if (fatLocation != null && fatLocation.trim().isNotEmpty) 'fat_location': fatLocation.trim(),
            if (locationNotes != null && locationNotes.trim().isNotEmpty) 'location_notes': locationNotes.trim(),
          }),
        )
        .timeout(const Duration(seconds: 20));
    final body = _decode(resp);
    return FatBox.fromJson(Map<String, dynamic>.from(body['fat'] as Map));
  }

  Future<void> linkOnuSubscriber({required int onuId, required int subscriberId}) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/onus/$onuId/link-subscriber'),
          headers: _headers(),
          body: jsonEncode({'subscriber_id': subscriberId}),
        )
        .timeout(const Duration(seconds: 15));
    _decode(resp);
  }

  Future<OntProbeResult> checkUnprovisionedOnt({
    required int oltId,
    required String serialNumber,
    int? primaryId,
    int? odbId,
    String? ponPort,
    bool forceLiveProbe = true,
  }) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/olts/$oltId/check-unprovisioned-ont'),
          headers: _headers(),
          body: jsonEncode({
            'serial_number': serialNumber.trim(),
            'primary_id': ?primaryId,
            'odb_id': ?odbId,
            'pon_port': ?ponPort,
            'filter_by_pon': (primaryId != null || odbId != null || (ponPort != null && ponPort.isNotEmpty)),
            'force_live_probe': forceLiveProbe,
          }),
        )
        .timeout(const Duration(seconds: 25));
    return OntProbeResult.fromJson(_decode(resp));
  }

  Future<Map<String, dynamic>> activateInstall(Map<String, dynamic> payload) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/install/activate'),
          headers: _headers(),
          body: jsonEncode(payload),
        )
        .timeout(const Duration(seconds: 35));
    return _decode(resp);
  }

  Future<List<CustomerSummary>> customers({
    int? zoneId,
    String? q,
    String? status,
    String? connectionType,
  }) async {
    final params = <String, String>{};
    if (zoneId != null) params['zone_id'] = '$zoneId';
    if (q != null && q.trim().isNotEmpty) params['q'] = q.trim();
    if (status != null && status.isNotEmpty) params['status'] = status;
    if (connectionType != null && connectionType.isNotEmpty) params['connection_type'] = connectionType;

    final resp = await _http
        .get(_uri('/api/engineer/customers', params), headers: _headers())
        .timeout(const Duration(seconds: 20));
    final body = _decode(resp);
    return (body['customers'] as List? ?? [])
        .map((e) => CustomerSummary.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<Map<String, dynamic>> customerDetail(int subscriberId) async {
    final resp = await _http
        .get(_uri('/api/engineer/customers/$subscriberId'), headers: _headers())
        .timeout(const Duration(seconds: 20));
    return _decode(resp);
  }

  Future<CustomerSummary> updateCustomerLocation({
    required int subscriberId,
    required double latitude,
    required double longitude,
    required double accuracyM,
    String? landmark,
  }) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/customers/$subscriberId/location'),
          headers: _headers(),
          body: jsonEncode({
            'latitude': latitude,
            'longitude': longitude,
            'accuracy_m': accuracyM,
            if (landmark != null && landmark.trim().isNotEmpty) 'landmark': landmark.trim(),
          }),
        )
        .timeout(const Duration(seconds: 20));
    final body = _decode(resp);
    return CustomerSummary.fromJson(Map<String, dynamic>.from(body['customer'] as Map));
  }

  Future<InstallJob> submitKyc(Map<String, dynamic> fields, {Map<String, String>? filePaths}) async {
    final req = http.MultipartRequest('POST', _uri('/api/engineer/customers/kyc'));
    req.headers.addAll({
      'Accept': 'application/json',
      if (token != null && token!.isNotEmpty) 'Authorization': 'Bearer $token',
    });
    fields.forEach((k, v) {
      if (v != null) req.fields[k] = v.toString();
    });
    if (filePaths != null) {
      for (final entry in filePaths.entries) {
        if (entry.value.isNotEmpty) {
          req.files.add(await http.MultipartFile.fromPath(entry.key, entry.value));
        }
      }
    }
    final streamed = await req.send().timeout(const Duration(seconds: 30));
    final resp = await http.Response.fromStream(streamed);
    final body = _decode(resp);
    return InstallJob.fromJson(Map<String, dynamic>.from(body['job'] as Map));
  }

  Future<PaymentOrder> createPaymentOrder({
    required int subscriberId,
    int? planId,
    double? amount,
    String? gateway,
    bool includeInstallation = true,
    String purpose = 'installation',
  }) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/customers/$subscriberId/payment-order'),
          headers: _headers(),
          body: jsonEncode({
            'plan_id': ?planId,
            'amount': ?amount,
            'gateway': ?gateway,
            'include_installation': includeInstallation,
            'purpose': purpose,
          }),
        )
        .timeout(const Duration(seconds: 25));
    return PaymentOrder.fromJson(_decode(resp));
  }

  Future<Map<String, dynamic>> paymentOrderStatus(String orderToken) async {
    final resp = await _http
        .get(_uri('/api/engineer/payment-orders/$orderToken/status'), headers: _headers())
        .timeout(const Duration(seconds: 15));
    return _decode(resp);
  }

  Future<Map<String, dynamic>> paymentsHistory() async {
    final resp = await _http
        .get(_uri('/api/engineer/payments'), headers: _headers())
        .timeout(const Duration(seconds: 20));
    final body = _decode(resp);
    return {
      'today_total': (body['today_total'] as num?)?.toDouble() ?? 0.0,
      'payments': (body['payments'] as List? ?? [])
          .map((e) => PaymentRecord.fromJson(Map<String, dynamic>.from(e as Map)))
          .toList(),
    };
  }

  Future<List<TicketItem>> tickets({int? zoneId, String? status, String? category}) async {
    final params = <String, String>{};
    if (zoneId != null) params['zone_id'] = '$zoneId';
    if (status != null && status.isNotEmpty) params['status'] = status;
    if (category != null && category.isNotEmpty) params['category'] = category;

    final resp = await _http
        .get(_uri('/api/engineer/tickets', params), headers: _headers())
        .timeout(const Duration(seconds: 20));
    final body = _decode(resp);
    return (body['tickets'] as List? ?? [])
        .map((e) => TicketItem.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<TicketItem> createTicket({
    required int subscriberId,
    required String subject,
    required String description,
    String priority = 'Medium',
    String category = 'complaint',
  }) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/tickets'),
          headers: _headers(),
          body: jsonEncode({
            'subscriber_id': subscriberId,
            'subject': subject,
            'description': description,
            'priority': priority,
            'category': category,
          }),
        )
        .timeout(const Duration(seconds: 20));
    final body = _decode(resp);
    return TicketItem.fromJson(Map<String, dynamic>.from(body['ticket'] as Map));
  }

  Future<TicketItem> updateTicketStatus({
    required int ticketId,
    required String status,
    String? comment,
    String? closureNotes,
    double? opmDbm,
    String? happyCode,
    String? proofPhotoPath,
  }) async {
    final req = http.MultipartRequest('POST', _uri('/api/engineer/tickets/$ticketId/update-status'));
    req.headers.addAll({
      'Accept': 'application/json',
      if (token != null && token!.isNotEmpty) 'Authorization': 'Bearer $token',
    });
    req.fields['status'] = status;
    if (comment != null && comment.isNotEmpty) req.fields['comment'] = comment;
    if (closureNotes != null && closureNotes.isNotEmpty) req.fields['closure_notes'] = closureNotes;
    if (opmDbm != null) req.fields['opm_dbm'] = opmDbm.toString();
    if (happyCode != null && happyCode.isNotEmpty) req.fields['happy_code'] = happyCode.trim();
    if (proofPhotoPath != null && proofPhotoPath.isNotEmpty) {
      req.files.add(await http.MultipartFile.fromPath('proof_photo', proofPhotoPath));
    }
    final streamed = await req.send().timeout(const Duration(seconds: 30));
    final resp = await http.Response.fromStream(streamed);
    final body = _decode(resp);
    return TicketItem.fromJson(Map<String, dynamic>.from(body['ticket'] as Map));
  }

  Future<Map<String, dynamic>> subscriberDiagnostics(int subscriberId, {bool live = true}) async {
    final resp = await _http
        .get(
          _uri('/api/engineer/subscribers/$subscriberId/diagnostics', {'live': live ? '1' : '0'}),
          headers: _headers(),
        )
        .timeout(const Duration(seconds: 25));
    return _decode(resp);
  }

  Future<Map<String, dynamic>> leads({int? zoneId, String? status, String? q}) async {
    final params = <String, String>{};
    if (zoneId != null) params['zone_id'] = '$zoneId';
    if (status != null && status.isNotEmpty) params['status'] = status;
    if (q != null && q.trim().isNotEmpty) params['q'] = q.trim();

    final resp = await _http
        .get(_uri('/api/engineer/leads', params), headers: _headers())
        .timeout(const Duration(seconds: 20));
    final body = _decode(resp);
    final rawCounts = Map<String, dynamic>.from(body['counts'] as Map? ?? {});
    final counts = <String, int>{};
    rawCounts.forEach((k, v) => counts[k] = v is int ? v : int.tryParse(v.toString()) ?? 0);
    return {
      'counts': counts,
      'leads': (body['leads'] as List? ?? [])
          .map((e) => LeadItem.fromJson(Map<String, dynamic>.from(e as Map)))
          .toList(),
    };
  }

  Future<LeadItem> updateLeadStatus({
    required int leadId,
    required String status,
    String? notes,
    int? subscriberId,
  }) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/leads/$leadId/status'),
          headers: _headers(),
          body: jsonEncode({
            'status': status,
            'notes': ?notes,
            'subscriber_id': ?subscriberId,
          }),
        )
        .timeout(const Duration(seconds: 20));
    final body = _decode(resp);
    return LeadItem.fromJson(Map<String, dynamic>.from(body['lead'] as Map));
  }

  Future<void> updateWifi(int subscriberId, {int bandIndex = 1, String? ssid, String? password}) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/subscribers/$subscriberId/wifi'),
          headers: _headers(),
          body: jsonEncode({
            'band_index': bandIndex,
            if (ssid != null && ssid.isNotEmpty) 'ssid': ssid,
            if (password != null && password.isNotEmpty) 'password': password,
          }),
        )
        .timeout(const Duration(seconds: 25));
    _decode(resp);
  }

  Future<Map<String, dynamic>> hrStatus() async {
    final resp = await _http
        .get(_uri('/api/engineer/hr/status'), headers: _headers())
        .timeout(const Duration(seconds: 20));
    return _decode(resp);
  }

  Future<Map<String, dynamic>> hrCheckIn({
    required double latitude,
    required double longitude,
    required double accuracyM,
    String? notes,
  }) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/hr/check-in'),
          headers: _headers(),
          body: jsonEncode({
            'latitude': latitude,
            'longitude': longitude,
            'accuracy_m': accuracyM,
            if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
          }),
        )
        .timeout(const Duration(seconds: 20));
    return _decode(resp);
  }

  Future<Map<String, dynamic>> hrCheckOut({
    required double latitude,
    required double longitude,
    required double accuracyM,
    String? notes,
  }) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/hr/check-out'),
          headers: _headers(),
          body: jsonEncode({
            'latitude': latitude,
            'longitude': longitude,
            'accuracy_m': accuracyM,
            if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
          }),
        )
        .timeout(const Duration(seconds: 20));
    return _decode(resp);
  }

  Future<Map<String, dynamic>> hrPingLocation({
    required double latitude,
    required double longitude,
    double? accuracyM,
    String eventType = 'ping',
    String? note,
  }) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/hr/location'),
          headers: _headers(),
          body: jsonEncode({
            'latitude': latitude,
            'longitude': longitude,
            'accuracy_m': ?accuracyM,
            'event_type': eventType,
            if (note != null && note.trim().isNotEmpty) 'note': note.trim(),
          }),
        )
        .timeout(const Duration(seconds: 15));
    return _decode(resp);
  }

  Future<Map<String, dynamic>> hrSubmitLeave({
    required String leaveType,
    required String startDate,
    required String endDate,
    required String reason,
  }) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/hr/leaves'),
          headers: _headers(),
          body: jsonEncode({
            'leave_type': leaveType,
            'start_date': startDate,
            'end_date': endDate,
            'reason': reason.trim(),
          }),
        )
        .timeout(const Duration(seconds: 20));
    return _decode(resp);
  }

  Future<Map<String, dynamic>> recoveries({
    int? zoneId,
    String status = 'all',
    String? q,
  }) async {
    final params = <String, String>{};
    if (zoneId != null) params['zone_id'] = '$zoneId';
    if (status.isNotEmpty && status != 'all') params['status'] = status;
    if (q != null && q.trim().isNotEmpty) params['q'] = q.trim();

    final resp = await _http
        .get(_uri('/api/engineer/recoveries', params), headers: _headers())
        .timeout(const Duration(seconds: 25));
    final body = _decode(resp);
    final rawCounts = Map<String, dynamic>.from(body['counts'] as Map? ?? {});
    final counts = <String, int>{};
    rawCounts.forEach((k, v) => counts[k] = v is int ? v : int.tryParse(v.toString()) ?? 0);
    return {
      'counts': counts,
      'recoveries': (body['recoveries'] as List? ?? [])
          .map((e) => OntRecoveryItem.fromJson(Map<String, dynamic>.from(e as Map)))
          .toList(),
    };
  }

  Future<OntRecoveryItem> updateRecoveryStatus({
    required int recoveryId,
    required String status,
    bool? collectedOnt,
    bool? collectedAdapter,
    bool? collectedPatchCord,
    bool? collectedRouter,
    String? completionNotes,
  }) async {
    final resp = await _http
        .post(
          _uri('/api/engineer/recoveries/$recoveryId/status'),
          headers: _headers(),
          body: jsonEncode({
            'status': status,
            'collected_ont': ?collectedOnt,
            'collected_adapter': ?collectedAdapter,
            'collected_patch_cord': ?collectedPatchCord,
            'collected_router': ?collectedRouter,
            if (completionNotes != null && completionNotes.trim().isNotEmpty)
              'completion_notes': completionNotes.trim(),
          }),
        )
        .timeout(const Duration(seconds: 20));
    final body = _decode(resp);
    return OntRecoveryItem.fromJson(Map<String, dynamic>.from(body['recovery'] as Map));
  }
}
