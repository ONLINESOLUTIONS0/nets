int _asInt(dynamic v, [int fallback = 0]) {
  if (v is int) return v;
  if (v is num) return v.toInt();
  if (v is String) return int.tryParse(v.trim()) ?? fallback;
  return fallback;
}

int? _asNullableInt(dynamic v) {
  if (v == null) return null;
  if (v is int) return v;
  if (v is num) return v.toInt();
  if (v is String) return int.tryParse(v.trim());
  return null;
}

double _asDouble(dynamic v, [double fallback = 0.0]) {
  if (v is double) return v;
  if (v is num) return v.toDouble();
  if (v is String) return double.tryParse(v.trim()) ?? fallback;
  return fallback;
}

double? _asNullableDouble(dynamic v) {
  if (v == null) return null;
  if (v is double) return v;
  if (v is num) return v.toDouble();
  if (v is String) return double.tryParse(v.trim());
  return null;
}

bool _asBool(dynamic v, [bool fallback = false]) {
  if (v is bool) return v;
  if (v is num) return v != 0;
  if (v is String) {
    final lower = v.trim().toLowerCase();
    if (lower == '1' || lower == 'true' || lower == 'yes' || lower == 'online' || lower == 'active') {
      return true;
    }
    if (lower == '0' || lower == 'false' || lower == 'no' || lower == 'offline') {
      return false;
    }
  }
  return fallback;
}

String _asString(dynamic v, [String fallback = '']) {
  if (v == null) return fallback;
  return v.toString();
}

String? _asNullableString(dynamic v) {
  if (v == null) return null;
  final s = v.toString().trim();
  return s.isEmpty ? null : s;
}

class CustomerProfile {
  final int id;
  final String username;
  final String fullName;
  final String phone;
  final String? email;
  final String status;
  final String connectionType;
  final int? wirelessApId;
  final String? wirelessApName;
  final String? wirelessApSsid;
  final String? wirelessApStatus;
  final bool? wirelessApAvailable;
  final String? wirelessSignal;
  final String? wirelessCpeIp;
  final int? planId;
  final String? planName;
  final double downloadMbps;
  final double uploadMbps;
  final double monthlyPrice;
  final String? expiryDate;
  final int? daysRemaining;
  final double balance;
  final String? pppoeUsername;
  final String? staticIp;
  final String? publicIp;
  final String? macAddress;
  final String? routerName;
  final String? area;
  final String? address;
  final String? district;
  final String? state;
  final String? cafNumber;
  final String? ontSerial;
  final String? ontVendor;
  final String? ontModel;
  final String? ontRxPower;
  final String? ontTxPower;
  final String? ontStatus;
  final String? ontPonPort;
  final String? ontOltName;
  final String? fatCode;
  final String companyName;
  final String? supportPhone;
  final String? whatsappPhone;

  const CustomerProfile({
    required this.id,
    required this.username,
    required this.fullName,
    required this.phone,
    this.email,
    required this.status,
    required this.connectionType,
    this.wirelessApId,
    this.wirelessApName,
    this.wirelessApSsid,
    this.wirelessApStatus,
    this.wirelessApAvailable,
    this.wirelessSignal,
    this.wirelessCpeIp,
    this.planId,
    this.planName,
    required this.downloadMbps,
    required this.uploadMbps,
    required this.monthlyPrice,
    this.expiryDate,
    this.daysRemaining,
    required this.balance,
    this.pppoeUsername,
    this.staticIp,
    this.publicIp,
    this.macAddress,
    this.routerName,
    this.area,
    this.address,
    this.district,
    this.state,
    this.cafNumber,
    this.ontSerial,
    this.ontVendor,
    this.ontModel,
    this.ontRxPower,
    this.ontTxPower,
    this.ontStatus,
    this.ontPonPort,
    this.ontOltName,
    this.fatCode,
    required this.companyName,
    this.supportPhone,
    this.whatsappPhone,
  });

  factory CustomerProfile.fromJson(Map<String, dynamic> j) => CustomerProfile(
        id: _asInt(j['id']),
        username: _asString(j['username']),
        fullName: _asString(j['full_name'], _asString(j['username'])),
        phone: _asString(j['phone']),
        email: _asNullableString(j['email']),
        status: _asString(j['status'], 'Active'),
        connectionType: _asString(j['connection_type'], 'Optical Fiber'),
        wirelessApId: _asNullableInt(j['wireless_ap_id']),
        wirelessApName: _asNullableString(j['wireless_ap_name']),
        wirelessApSsid: _asNullableString(j['wireless_ap_ssid']),
        wirelessApStatus: _asNullableString(j['wireless_ap_status']),
        wirelessApAvailable: j['wireless_ap_available'] == null ? null : _asBool(j['wireless_ap_available']),
        wirelessSignal: _asNullableString(j['wireless_signal']),
        wirelessCpeIp: _asNullableString(j['wireless_cpe_ip']),
        planId: _asNullableInt(j['plan_id']),
        planName: _asNullableString(j['plan_name']),
        downloadMbps: _asDouble(j['download_mbps'], 100),
        uploadMbps: _asDouble(j['upload_mbps'], 100),
        monthlyPrice: _asDouble(j['monthly_price']),
        expiryDate: _asNullableString(j['expiry_date']),
        daysRemaining: _asNullableInt(j['days_remaining']),
        balance: _asDouble(j['balance']),
        pppoeUsername: _asNullableString(j['pppoe_username']),
        staticIp: _asNullableString(j['static_ip']),
        publicIp: _asNullableString(j['public_ip']),
        macAddress: _asNullableString(j['mac_address']),
        routerName: _asNullableString(j['router_name']),
        area: _asNullableString(j['area']),
        address: _asNullableString(j['address']),
        district: _asNullableString(j['district']),
        state: _asNullableString(j['state']),
        cafNumber: _asNullableString(j['caf_number']),
        ontSerial: _asNullableString(j['ont_serial']),
        ontVendor: _asNullableString(j['ont_vendor']),
        ontModel: _asNullableString(j['ont_model']),
        ontRxPower: _asNullableString(j['ont_rx_power']),
        ontTxPower: _asNullableString(j['ont_tx_power']),
        ontStatus: _asNullableString(j['ont_status']),
        ontPonPort: _asNullableString(j['ont_pon_port']),
        ontOltName: _asNullableString(j['ont_olt_name']),
        fatCode: _asNullableString(j['fat_code']),
        companyName: _asString(j['company_name'], 'ABSNET Broadband'),
        supportPhone: _asNullableString(j['support_phone']),
        whatsappPhone: _asNullableString(j['whatsapp_phone']),
      );

  bool get isExpired => daysRemaining != null && daysRemaining! < 0;
  bool get isExpiringSoon => daysRemaining != null && daysRemaining! >= 0 && daysRemaining! <= 3;
  bool get isWireless {
    final ct = connectionType.trim().toLowerCase();
    return ct.contains('wireless') ||
        ct.contains('airfiber') ||
        ct.contains('ptp') ||
        ct.contains('wisp') ||
        wirelessApId != null ||
        (wirelessApName != null && wirelessApName!.isNotEmpty) ||
        (wirelessCpeIp != null && wirelessCpeIp!.isNotEmpty);
  }
  bool get isFiber => !isWireless;

  String get displayInitials {
    final parts = fullName.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.isEmpty) return 'AB';
    if (parts.length == 1) return parts.first.substring(0, parts.first.length.clamp(0, 2)).toUpperCase();
    return '${parts.first[0]}${parts.last[0]}'.toUpperCase();
  }
}

class ConnectionStateInfo {
  final bool isOnline;
  final String statusKey;
  final String reasonCode;
  final String reasonLabel;
  final String badgeLabel;
  final String reasonDetail;
  final String severity;

  const ConnectionStateInfo({
    required this.isOnline,
    this.statusKey = 'offline',
    this.reasonCode = 'router_offline',
    this.reasonLabel = 'Offline',
    this.badgeLabel = 'OFFLINE',
    this.reasonDetail = '',
    this.severity = 'danger',
  });

  bool get isFault =>
      statusKey == 'fiber_los' ||
      statusKey == 'power_issue' ||
      statusKey == 'power_high' ||
      statusKey == 'ap_offline';

  factory ConnectionStateInfo.fromJson(Map<String, dynamic> j) => ConnectionStateInfo(
        isOnline: _asBool(j['is_online']),
        statusKey: _asString(j['status_key'], 'offline'),
        reasonCode: _asString(j['reason_code'], 'router_offline'),
        reasonLabel: _asString(j['reason_label'], 'Offline'),
        badgeLabel: _asString(j['badge_label'], 'OFFLINE'),
        reasonDetail: _asString(j['reason_detail']),
        severity: _asString(j['severity'], 'danger'),
      );
}

class CustomerSpeedData {
  final String status;
  final double downloadMbps;
  final double uploadMbps;
  final double currentDownload;
  final double currentUpload;
  final int currentDownloadBps;
  final int currentUploadBps;
  final int sessionDownloadBytes;
  final int sessionUploadBytes;
  final int pingMs;
  final double maxDownload;
  final double maxUpload;
  final double utilizationPercent;
  final ConnectionStateInfo? connectionState;

  const CustomerSpeedData({
    required this.status,
    required this.downloadMbps,
    required this.uploadMbps,
    required this.currentDownload,
    required this.currentUpload,
    this.currentDownloadBps = 0,
    this.currentUploadBps = 0,
    this.sessionDownloadBytes = 0,
    this.sessionUploadBytes = 0,
    required this.pingMs,
    required this.maxDownload,
    required this.maxUpload,
    required this.utilizationPercent,
    this.connectionState,
  });

  bool get isOnline => status.toLowerCase() == 'online';

  static String formatRate(double mbps, [int bps = 0]) {
    final effectiveBps = bps > 0 ? bps : (mbps * 1000000).round();
    if (effectiveBps <= 0) return '0 Kbps';
    if (effectiveBps < 1000) return '$effectiveBps bps';
    if (effectiveBps < 1000000) {
      final kbps = effectiveBps / 1000.0;
      return '${kbps >= 100 ? kbps.toStringAsFixed(0) : kbps.toStringAsFixed(1)} Kbps';
    }
    final m = effectiveBps / 1000000.0;
    return '${m.toStringAsFixed(1)} Mbps';
  }

  String get formattedDownload => formatRate(currentDownload, currentDownloadBps);
  String get formattedUpload => formatRate(currentUpload, currentUploadBps);

  factory CustomerSpeedData.fromJson(Map<String, dynamic> j) {
    final curDl = _asDouble(j['current_download']);
    final curUl = _asDouble(j['current_upload']);
    final dlBps = j.containsKey('current_download_bps')
        ? _asInt(j['current_download_bps'])
        : (curDl * 1000000).round();
    final ulBps = j.containsKey('current_upload_bps')
        ? _asInt(j['current_upload_bps'])
        : (curUl * 1000000).round();
    return CustomerSpeedData(
      status: _asString(j['status'], 'offline'),
      downloadMbps: _asDouble(j['download_mbps'], 100),
      uploadMbps: _asDouble(j['upload_mbps'], 100),
      currentDownload: curDl,
      currentUpload: curUl,
      currentDownloadBps: dlBps,
      currentUploadBps: ulBps,
      sessionDownloadBytes: _asInt(j['session_download_bytes']),
      sessionUploadBytes: _asInt(j['session_upload_bytes']),
      pingMs: _asInt(j['ping_ms']),
      maxDownload: _asDouble(j['max_download'], _asDouble(j['download_mbps'], 100)),
      maxUpload: _asDouble(j['max_upload'], _asDouble(j['upload_mbps'], 100)),
      utilizationPercent: _asDouble(j['utilization_percent']),
      connectionState: j['connection_state'] is Map<String, dynamic>
          ? ConnectionStateInfo.fromJson(j['connection_state'] as Map<String, dynamic>)
          : null,
    );
  }
}

class UsageMonth {
  final String month;
  final int downloadBytes;
  final int uploadBytes;
  final int totalBytes;
  final double downloadGb;
  final double uploadGb;
  final double totalGb;
  final double? dataLimitGb;

  const UsageMonth({
    required this.month,
    required this.downloadBytes,
    required this.uploadBytes,
    required this.totalBytes,
    required this.downloadGb,
    required this.uploadGb,
    required this.totalGb,
    this.dataLimitGb,
  });

  factory UsageMonth.fromJson(Map<String, dynamic> j) => UsageMonth(
        month: _asString(j['month']),
        downloadBytes: _asInt(j['download_bytes']),
        uploadBytes: _asInt(j['upload_bytes']),
        totalBytes: _asInt(j['total_bytes']),
        downloadGb: _asDouble(j['download_gb']),
        uploadGb: _asDouble(j['upload_gb']),
        totalGb: _asDouble(j['total_gb']),
        dataLimitGb: j['data_limit_gb'] == null ? null : _asDouble(j['data_limit_gb']),
      );
}

class SparklinePoint {
  final String date;
  final String label;
  final double downloadGb;
  final double uploadGb;

  const SparklinePoint({
    required this.date,
    required this.label,
    required this.downloadGb,
    required this.uploadGb,
  });

  double get totalGb => downloadGb + uploadGb;

  factory SparklinePoint.fromJson(Map<String, dynamic> j) => SparklinePoint(
        date: _asString(j['date']),
        label: _asString(j['label']),
        downloadGb: _asDouble(j['download_gb']),
        uploadGb: _asDouble(j['upload_gb']),
      );
}

class UsageChartData {
  final List<String> labels;
  final List<double> download;
  final List<double> upload;

  const UsageChartData({
    required this.labels,
    required this.download,
    required this.upload,
  });

  factory UsageChartData.fromJson(Map<String, dynamic> j) {
    final labelsRaw = (j['labels'] as List?) ?? const [];
    final dlRaw = (j['download'] as List?) ?? const [];
    final ulRaw = (j['upload'] as List?) ?? const [];
    return UsageChartData(
      labels: labelsRaw.map((e) => _asString(e)).toList(),
      download: dlRaw.map((e) => _asDouble(e)).toList(),
      upload: ulRaw.map((e) => _asDouble(e)).toList(),
    );
  }
}

class DailyUsageRecord {
  final String date;
  final double downloadGb;
  final double uploadGb;
  final double totalGb;

  const DailyUsageRecord({
    required this.date,
    required this.downloadGb,
    required this.uploadGb,
    required this.totalGb,
  });

  factory DailyUsageRecord.fromJson(Map<String, dynamic> j) => DailyUsageRecord(
        date: _asString(j['date']),
        downloadGb: _asDouble(j['download_gb']),
        uploadGb: _asDouble(j['upload_gb']),
        totalGb: _asDouble(j['total_gb']),
      );
}

class UsageReport {
  final String period;
  final String month;
  final UsageChartData chart;
  final double monthDownloadGb;
  final double monthUploadGb;
  final double monthTotalGb;
  final List<DailyUsageRecord> dailyRecords;

  const UsageReport({
    required this.period,
    required this.month,
    required this.chart,
    required this.monthDownloadGb,
    required this.monthUploadGb,
    required this.monthTotalGb,
    required this.dailyRecords,
  });

  factory UsageReport.fromJson(Map<String, dynamic> j) {
    final totals = (j['month_totals'] as Map<String, dynamic>?) ?? const {};
    final recs = (j['daily_records'] as List?) ?? const [];
    return UsageReport(
      period: _asString(j['period'], 'daily'),
      month: _asString(j['month']),
      chart: UsageChartData.fromJson((j['chart'] as Map<String, dynamic>?) ?? const {}),
      monthDownloadGb: _asDouble(totals['download_gb']),
      monthUploadGb: _asDouble(totals['upload_gb']),
      monthTotalGb: _asDouble(totals['total_gb']),
      dailyRecords: recs.whereType<Map<String, dynamic>>().map(DailyUsageRecord.fromJson).toList(),
    );
  }
}

class BillingSummary {
  final int unpaidCount;
  final double unpaidTotal;
  final double monthlyBase;
  final double gstPercent;
  final double taxAmount;
  final double renewalTotal;
  final Map<String, bool> activeGateways;

  const BillingSummary({
    required this.unpaidCount,
    required this.unpaidTotal,
    required this.monthlyBase,
    required this.gstPercent,
    required this.taxAmount,
    required this.renewalTotal,
    required this.activeGateways,
  });

  List<String> get enabledGatewayKeys => activeGateways.entries
      .where((e) => e.value)
      .map((e) => e.key)
      .toList();

  factory BillingSummary.fromJson(Map<String, dynamic> j) {
    final rawGw = (j['active_gateways'] as Map?) ?? const {};
    final gw = <String, bool>{};
    for (final entry in rawGw.entries) {
      gw[entry.key.toString()] = _asBool(entry.value);
    }
    return BillingSummary(
      unpaidCount: _asInt(j['unpaid_count']),
      unpaidTotal: _asDouble(j['unpaid_total']),
      monthlyBase: _asDouble(j['monthly_base']),
      gstPercent: _asDouble(j['gst_percent'], 18),
      taxAmount: _asDouble(j['tax_amount']),
      renewalTotal: _asDouble(j['renewal_total'], _asDouble(j['renewal_total_with_gst'])),
      activeGateways: gw,
    );
  }
}

class InvoiceLineItem {
  final String description;
  final int quantity;
  final double unitPrice;
  final double total;

  const InvoiceLineItem({
    required this.description,
    required this.quantity,
    required this.unitPrice,
    required this.total,
  });

  factory InvoiceLineItem.fromJson(Map<String, dynamic> j) => InvoiceLineItem(
        description: _asString(j['description']),
        quantity: _asInt(j['quantity'], 1),
        unitPrice: _asDouble(j['unit_price']),
        total: _asDouble(j['total']),
      );
}

class InvoiceItem {
  final int id;
  final String invoiceNumber;
  final String issueDate;
  final String dueDate;
  final double subtotal;
  final double taxAmount;
  final double totalAmount;
  final String status;
  final String? notes;
  final List<InvoiceLineItem> items;

  const InvoiceItem({
    required this.id,
    required this.invoiceNumber,
    required this.issueDate,
    required this.dueDate,
    required this.subtotal,
    required this.taxAmount,
    required this.totalAmount,
    required this.status,
    this.notes,
    this.items = const [],
  });

  bool get isPaid => status.toLowerCase() == 'paid';

  factory InvoiceItem.fromJson(Map<String, dynamic> j) {
    final rawItems = (j['items'] as List?) ?? const [];
    return InvoiceItem(
      id: _asInt(j['id']),
      invoiceNumber: _asString(j['invoice_number']),
      issueDate: _asString(j['issue_date']),
      dueDate: _asString(j['due_date']),
      subtotal: _asDouble(j['subtotal']),
      taxAmount: _asDouble(j['tax_amount']),
      totalAmount: _asDouble(j['total_amount']),
      status: _asString(j['status'], 'Unpaid'),
      notes: _asNullableString(j['notes']),
      items: rawItems.whereType<Map<String, dynamic>>().map(InvoiceLineItem.fromJson).toList(),
    );
  }
}

class PaymentItem {
  final int id;
  final String receiptNumber;
  final double amount;
  final String paymentMethod;
  final String? referenceNumber;
  final String date;
  final int? invoiceId;

  const PaymentItem({
    required this.id,
    required this.receiptNumber,
    required this.amount,
    required this.paymentMethod,
    this.referenceNumber,
    required this.date,
    this.invoiceId,
  });

  factory PaymentItem.fromJson(Map<String, dynamic> j) => PaymentItem(
        id: _asInt(j['id']),
        receiptNumber: _asString(j['receipt_number']),
        amount: _asDouble(j['amount']),
        paymentMethod: _asString(j['payment_method'], 'ONLINE'),
        referenceNumber: _asNullableString(j['reference_number']),
        date: _asString(j['date']),
        invoiceId: _asNullableInt(j['invoice_id']),
      );
}

class BillingOverview {
  final BillingSummary summary;
  final List<InvoiceItem> invoices;
  final List<PaymentItem> payments;

  const BillingOverview({
    required this.summary,
    required this.invoices,
    required this.payments,
  });

  factory BillingOverview.fromJson(Map<String, dynamic> j) => BillingOverview(
        summary: BillingSummary.fromJson((j['summary'] as Map<String, dynamic>?) ?? const {}),
        invoices: ((j['invoices'] as List?) ?? const [])
            .whereType<Map<String, dynamic>>()
            .map(InvoiceItem.fromJson)
            .toList(),
        payments: ((j['payments'] as List?) ?? const [])
            .whereType<Map<String, dynamic>>()
            .map(PaymentItem.fromJson)
            .toList(),
      );
}

class PlanItem {
  final int id;
  final String planName;
  final String category;
  final double downloadMbps;
  final double uploadMbps;
  final double? dataLimit;
  final int durationMonths;
  final double monthlyPrice;
  final double gstPercent;
  final double totalWithGst;
  final double? burstDownload;
  final double? burstUpload;
  final String? addressPool;
  final String? description;
  final bool isCurrent;

  const PlanItem({
    required this.id,
    required this.planName,
    required this.category,
    required this.downloadMbps,
    required this.uploadMbps,
    this.dataLimit,
    required this.durationMonths,
    required this.monthlyPrice,
    required this.gstPercent,
    required this.totalWithGst,
    this.burstDownload,
    this.burstUpload,
    this.addressPool,
    this.description,
    required this.isCurrent,
  });

  factory PlanItem.fromJson(Map<String, dynamic> j) => PlanItem(
        id: _asInt(j['id']),
        planName: _asString(j['plan_name']),
        category: _asString(j['category'], 'Broadband'),
        downloadMbps: _asDouble(j['download_mbps']),
        uploadMbps: _asDouble(j['upload_mbps']),
        dataLimit: j['data_limit'] == null ? null : _asDouble(j['data_limit']),
        durationMonths: _asInt(j['duration_months'], 1).clamp(1, 60),
        monthlyPrice: _asDouble(j['monthly_price']),
        gstPercent: _asDouble(j['gst_percent'], 18),
        totalWithGst: _asDouble(j['total_with_gst']),
        burstDownload: j['burst_download'] == null ? null : _asDouble(j['burst_download']),
        burstUpload: j['burst_upload'] == null ? null : _asDouble(j['burst_upload']),
        addressPool: _asNullableString(j['address_pool']),
        description: _asNullableString(j['description']),
        isCurrent: _asBool(j['is_current']),
      );
}

class PromoAd {
  final int id;
  final String title;
  final String description;
  final String? imageUrl;
  final String? linkUrl;
  final String position;

  const PromoAd({
    required this.id,
    required this.title,
    required this.description,
    this.imageUrl,
    this.linkUrl,
    this.position = 'dashboard',
  });

  bool get hasImage => imageUrl != null && imageUrl!.trim().isNotEmpty;

  factory PromoAd.fromJson(Map<String, dynamic> j) => PromoAd(
        id: _asInt(j['id']),
        title: _asString(j['title']),
        description: _asString(j['description']),
        imageUrl: _asNullableString(j['image_url']),
        linkUrl: _asNullableString(j['link_url']),
        position: _asString(j['position'], 'dashboard'),
      );
}

class AcsDeviceSummary {
  final int id;
  final String serialNumber;
  final String? model;
  final String? manufacturer;
  final String status;
  final String? ipAddress;
  final int? latencyMs;
  final String? lastInformHuman;

  const AcsDeviceSummary({
    required this.id,
    required this.serialNumber,
    this.model,
    this.manufacturer,
    required this.status,
    this.ipAddress,
    this.latencyMs,
    this.lastInformHuman,
  });

  bool get isOnline {
    final s = status.toLowerCase();
    return s == 'online' || s == 'power_high';
  }
  bool get isRebooting => status.toLowerCase() == 'rebooting';
  bool get isOffline => !isOnline && !isRebooting;

  factory AcsDeviceSummary.fromJson(Map<String, dynamic> j) => AcsDeviceSummary(
        id: _asInt(j['id']),
        serialNumber: _asString(j['serial_number']),
        model: _asNullableString(j['model']),
        manufacturer: _asNullableString(j['manufacturer']),
        status: _asString(j['status'], 'offline'),
        ipAddress: _asNullableString(j['ip_address']),
        latencyMs: _asNullableInt(j['latency_ms']),
        lastInformHuman: _asNullableString(j['last_inform_human']),
      );
}

class WifiBandConfig {
  final int idx;
  final String enable;
  final String ssid;
  final String password;
  final bool isOpen;
  final bool passwordHiddenByRouter;
  final String standard;
  final String hidden;
  final String channel;
  final String power;
  final String beaconType;
  final String wpaCipher;

  const WifiBandConfig({
    required this.idx,
    required this.enable,
    required this.ssid,
    required this.password,
    this.isOpen = false,
    this.passwordHiddenByRouter = false,
    required this.standard,
    required this.hidden,
    required this.channel,
    required this.power,
    required this.beaconType,
    required this.wpaCipher,
  });

  bool get isEnabled => enable == '1' || enable.toLowerCase() == 'true';
  bool get isHidden => hidden == '1' || hidden.toLowerCase() == 'true';
  bool get isOpenNetwork => isOpen || beaconType.trim().toLowerCase() == 'none';
  bool get isPasswordHiddenByRouter =>
      passwordHiddenByRouter || (!isOpenNetwork && password.trim().isEmpty);

  factory WifiBandConfig.fromJson(Map<String, dynamic> j, {int defaultIdx = 1}) {
    final rawCh = _asString(j['channel'], '0').trim();
    final normCh = rawCh.toLowerCase() == 'auto' || rawCh.isEmpty ? '0' : rawCh;
    final beacon = _asString(j['beacon_type'], '11i');
    final pw = _asString(j['password']);
    final open = j.containsKey('is_open')
        ? _asBool(j['is_open'])
        : beacon.trim().toLowerCase() == 'none';
    final hiddenByRouter = j.containsKey('password_hidden_by_router')
        ? _asBool(j['password_hidden_by_router'])
        : (!open && pw.trim().isEmpty);

    return WifiBandConfig(
      idx: _asInt(j['idx'], defaultIdx),
      enable: _asBool(j['enable'], true) ? '1' : '0',
      ssid: _asString(j['ssid']),
      password: pw,
      isOpen: open,
      passwordHiddenByRouter: hiddenByRouter,
      standard: _asString(j['standard'], defaultIdx == 1 ? 'b,g,n' : 'a,n,ac'),
      hidden: _asBool(j['hidden'], false) ? '1' : '0',
      channel: normCh,
      power: _asString(j['power'], '100'),
      beaconType: beacon,
      wpaCipher: _asString(j['wpa_cipher'], 'AESEncryption'),
    );
  }
}

class ConnectedHost {
  final String name;
  final String ip;
  final String mac;
  final bool active;
  final bool blocked;
  final String interfaceType;

  const ConnectedHost({
    required this.name,
    required this.ip,
    required this.mac,
    required this.active,
    this.blocked = false,
    this.interfaceType = '',
  });

  factory ConnectedHost.fromJson(Map<String, dynamic> j) => ConnectedHost(
        name: _asString(j['name'], 'Connected Device'),
        ip: _asString(j['ip'], '-'),
        mac: _asString(j['mac'], '-'),
        active: _asBool(j['active']),
        blocked: _asBool(j['blocked']),
        interfaceType: _asString(j['interface_type']),
      );
}

class AssignedOntInfo {
  final String? serialNumber;
  final String? vendor;
  final String? model;
  final String status;
  final bool isOnline;
  final String? rxPower;
  final String? txPower;
  final bool losAlarm;
  final bool dyingGasp;
  final String? oltName;
  final String? ponPort;
  final String? fatCode;
  final String? macAddress;
  final String? ipAddress;
  final bool tr069Linked;

  const AssignedOntInfo({
    this.serialNumber,
    this.vendor,
    this.model,
    required this.status,
    required this.isOnline,
    this.rxPower,
    this.txPower,
    this.losAlarm = false,
    this.dyingGasp = false,
    this.oltName,
    this.ponPort,
    this.fatCode,
    this.macAddress,
    this.ipAddress,
    this.tr069Linked = false,
  });

  String get badgeStatus {
    if (dyingGasp) return 'power_fail';
    if (losAlarm) return 'los';
    if (isOnline) return 'online';
    return status.isNotEmpty ? status : 'offline';
  }

  factory AssignedOntInfo.fromJson(Map<String, dynamic> j) => AssignedOntInfo(
        serialNumber: _asNullableString(j['serial_number']),
        vendor: _asNullableString(j['vendor']),
        model: _asNullableString(j['model']),
        status: _asString(j['status'], 'offline'),
        isOnline: _asBool(j['is_online']),
        rxPower: _asNullableString(j['rx_power']),
        txPower: _asNullableString(j['tx_power']),
        losAlarm: _asBool(j['los_alarm']),
        dyingGasp: _asBool(j['dying_gasp']),
        oltName: _asNullableString(j['olt_name']),
        ponPort: _asNullableString(j['pon_port']),
        fatCode: _asNullableString(j['fat_code']),
        macAddress: _asNullableString(j['mac_address']),
        ipAddress: _asNullableString(j['ip_address']),
        tr069Linked: _asBool(j['tr069_linked']),
      );

  static AssignedOntInfo? fromProfileFallback(CustomerProfile? c) {
    if (c == null || c.ontSerial == null || c.ontSerial!.isEmpty) return null;
    final st = (c.ontStatus ?? 'online').toLowerCase();
    return AssignedOntInfo(
      serialNumber: c.ontSerial,
      vendor: c.ontVendor ?? 'Fiber ONT',
      model: c.ontModel ?? 'Optical ONT',
      status: st,
      isOnline: st == 'online' || st == 'up' || st == 'active',
      rxPower: c.ontRxPower,
      txPower: c.ontTxPower,
      oltName: c.ontOltName,
      ponPort: c.ontPonPort,
      fatCode: c.fatCode,
      macAddress: c.macAddress,
      ipAddress: c.staticIp ?? c.publicIp,
      tr069Linked: false,
    );
  }
}

class WirelessApInfo {
  final bool assigned;
  final bool available;
  final String status;
  final String statusLabel;
  final String? name;
  final String? ssid;
  final String? frequency;
  final String? signalDbm;
  final String? cpeIp;
  final String? cpeMac;
  final String? location;
  final String? lastSeenHuman;

  const WirelessApInfo({
    this.assigned = false,
    this.available = false,
    this.status = 'unavailable',
    this.statusLabel = 'Wireless AP Not Assigned',
    this.name,
    this.ssid,
    this.frequency,
    this.signalDbm,
    this.cpeIp,
    this.cpeMac,
    this.location,
    this.lastSeenHuman,
  });

  factory WirelessApInfo.fromJson(Map<String, dynamic> j) => WirelessApInfo(
        assigned: _asBool(j['assigned']),
        available: _asBool(j['available']),
        status: _asString(j['status'], 'unavailable'),
        statusLabel: _asString(j['status_label'], 'Wireless AP'),
        name: _asNullableString(j['name']),
        ssid: _asNullableString(j['ssid']),
        frequency: _asNullableString(j['frequency']),
        signalDbm: _asNullableString(j['signal_dbm']),
        cpeIp: _asNullableString(j['cpe_ip']),
        cpeMac: _asNullableString(j['cpe_mac']),
        location: _asNullableString(j['location']),
        lastSeenHuman: _asNullableString(j['last_seen_human']),
      );

  static WirelessApInfo? fromProfileFallback(CustomerProfile? c) {
    if (c == null || !c.isWireless) return null;
    final rawStatus = (c.wirelessApStatus ?? '').trim().toLowerCase();
    final hasAp = c.wirelessApId != null || (c.wirelessApName != null && c.wirelessApName!.isNotEmpty);
    final isAvail = c.wirelessApAvailable ??
        (hasAp && (rawStatus == 'online' || rawStatus == 'up' || rawStatus == 'active' || rawStatus == 'available'));
    return WirelessApInfo(
      assigned: hasAp,
      available: isAvail,
      status: hasAp ? (isAvail ? 'available' : (rawStatus.isNotEmpty ? rawStatus : 'offline')) : 'unavailable',
      statusLabel: hasAp
          ? (isAvail ? 'Wireless AP Available' : 'Wireless AP Offline')
          : 'Wireless AP Not Assigned',
      name: c.wirelessApName,
      ssid: c.wirelessApSsid,
      signalDbm: c.wirelessSignal,
      cpeIp: c.wirelessCpeIp,
    );
  }
}

class WifiOverview {
  final bool hasRouter;
  final bool hasOnt;
  final ConnectionStateInfo? connectionState;
  final AssignedOntInfo? assignedOnt;
  final WirelessApInfo? wirelessAp;
  final AcsDeviceSummary? device;
  final WifiBandConfig? wifi2g;
  final WifiBandConfig? wifi5g;
  final List<ConnectedHost> hosts;

  const WifiOverview({
    required this.hasRouter,
    this.hasOnt = false,
    this.connectionState,
    this.assignedOnt,
    this.wirelessAp,
    this.device,
    this.wifi2g,
    this.wifi5g,
    required this.hosts,
  });

  factory WifiOverview.fromJson(Map<String, dynamic> j) {
    final ont = j['assigned_ont'] is Map<String, dynamic>
        ? AssignedOntInfo.fromJson(j['assigned_ont'] as Map<String, dynamic>)
        : null;
    final ap = j['wireless_ap'] is Map<String, dynamic>
        ? WirelessApInfo.fromJson(j['wireless_ap'] as Map<String, dynamic>)
        : null;
    final dev = j['device'] is Map<String, dynamic>
        ? AcsDeviceSummary.fromJson(j['device'] as Map<String, dynamic>)
        : null;
    final conn = j['connection_state'] is Map<String, dynamic>
        ? ConnectionStateInfo.fromJson(j['connection_state'] as Map<String, dynamic>)
        : null;
    return WifiOverview(
      hasRouter: _asBool(j['has_router']),
      hasOnt: j.containsKey('has_ont') ? _asBool(j['has_ont']) : (ont != null || dev != null),
      connectionState: conn,
      assignedOnt: ont,
      wirelessAp: ap,
      device: dev,
      wifi2g: j['wifi_2g'] is Map<String, dynamic>
          ? WifiBandConfig.fromJson(j['wifi_2g'] as Map<String, dynamic>, defaultIdx: 1)
          : null,
      wifi5g: j['wifi_5g'] is Map<String, dynamic>
          ? WifiBandConfig.fromJson(j['wifi_5g'] as Map<String, dynamic>, defaultIdx: 5)
          : null,
      hosts: ((j['hosts'] as List?) ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(ConnectedHost.fromJson)
          .toList(),
    );
  }
}

class CustomerTicket {
  final int id;
  final String subject;
  final String description;
  final String status;
  final String priority;
  final String? category;
  final int commentsCount;
  final String? happyCode;
  final double? opmDbm;
  final String? closureNotes;
  final String? updatedHuman;

  const CustomerTicket({
    required this.id,
    required this.subject,
    required this.description,
    required this.status,
    required this.priority,
    this.category,
    required this.commentsCount,
    this.happyCode,
    this.opmDbm,
    this.closureNotes,
    this.updatedHuman,
  });

  bool get isClosed => status.toLowerCase() == 'closed';
  bool get isResolvedOrClosed => isClosed || status.toLowerCase() == 'resolved';

  factory CustomerTicket.fromJson(Map<String, dynamic> j) => CustomerTicket(
        id: _asInt(j['id']),
        subject: _asString(j['subject']),
        description: _asString(j['description']),
        status: _asString(j['status'], 'Open'),
        priority: _asString(j['priority'], 'Medium'),
        category: _asNullableString(j['category']),
        commentsCount: _asInt(j['comments_count']),
        happyCode: _asNullableString(j['happy_code']),
        opmDbm: _asNullableDouble(j['opm_dbm']),
        closureNotes: _asNullableString(j['closure_notes']),
        updatedHuman: _asNullableString(j['updated_human']),
      );
}

class TicketChatMessage {
  final String id;
  final bool isStaff;
  final String senderName;
  final String comment;
  final String? time;
  final String? dateChip;

  const TicketChatMessage({
    required this.id,
    required this.isStaff,
    required this.senderName,
    required this.comment,
    this.time,
    this.dateChip,
  });

  factory TicketChatMessage.fromJson(Map<String, dynamic> j) => TicketChatMessage(
        id: _asString(j['id']),
        isStaff: _asBool(j['is_staff']),
        senderName: _asString(j['sender_name'], 'User'),
        comment: _asString(j['comment']),
        time: _asNullableString(j['time']),
        dateChip: _asNullableString(j['date_chip']),
      );
}

class CustomerPaymentOrder {
  final String orderToken;
  final String mode;
  final String planName;
  final String gateway;
  final String gatewayOrderId;
  final String receipt;
  final double amount;
  final double subtotal;
  final double taxAmount;
  final String status;
  final String checkoutUrl;

  const CustomerPaymentOrder({
    required this.orderToken,
    required this.mode,
    required this.planName,
    required this.gateway,
    required this.gatewayOrderId,
    required this.receipt,
    required this.amount,
    required this.subtotal,
    required this.taxAmount,
    required this.status,
    required this.checkoutUrl,
  });

  bool get isPaid => status.toLowerCase() == 'paid' || status.toLowerCase() == 'captured';
  bool get isFailed => status.toLowerCase() == 'failed' || status.toLowerCase() == 'cancelled';

  factory CustomerPaymentOrder.fromJson(Map<String, dynamic> j, {String checkoutUrl = ''}) => CustomerPaymentOrder(
        orderToken: _asString(j['order_token']),
        mode: _asString(j['mode'], 'recharge'),
        planName: _asString(j['plan_name'], 'Broadband Plan'),
        gateway: _asString(j['gateway'], 'razorpay'),
        gatewayOrderId: _asString(j['gateway_order_id']),
        receipt: _asString(j['receipt']),
        amount: _asDouble(j['amount']),
        subtotal: _asDouble(j['subtotal']),
        taxAmount: _asDouble(j['tax_amount']),
        status: _asString(j['status'], 'created'),
        checkoutUrl: checkoutUrl,
      );
}

class CustomerActiveComplaint {
  final int id;
  final String complaintNumber;
  final String subject;
  final String status;
  final String priority;
  final String category;
  final bool isAutoFault;
  final String? assignedEngineerName;
  final String? assignedEngineerPhone;
  final String? createdHuman;

  const CustomerActiveComplaint({
    required this.id,
    required this.complaintNumber,
    required this.subject,
    required this.status,
    required this.priority,
    required this.category,
    this.isAutoFault = false,
    this.assignedEngineerName,
    this.assignedEngineerPhone,
    this.createdHuman,
  });

  factory CustomerActiveComplaint.fromJson(Map<String, dynamic> j) => CustomerActiveComplaint(
        id: _asInt(j['id']),
        complaintNumber: _asString(j['complaint_number'], '#${_asInt(j['id'])}'),
        subject: _asString(j['subject']),
        status: _asString(j['status'], 'Open'),
        priority: _asString(j['priority'], 'High'),
        category: _asString(j['category'], 'complaint'),
        isAutoFault: _asBool(j['is_auto_fault']),
        assignedEngineerName: _asNullableString(j['assigned_engineer_name']),
        assignedEngineerPhone: _asNullableString(j['assigned_engineer_phone']),
        createdHuman: _asNullableString(j['created_human']),
      );
}

class DashboardPayload {
  final CustomerProfile customer;
  final bool isOnline;
  final ConnectionStateInfo? connectionState;
  final AcsDeviceSummary? router;
  final AssignedOntInfo? assignedOnt;
  final WirelessApInfo? wirelessAp;
  final CustomerSpeedData speed;
  final UsageMonth usageMonth;
  final List<SparklinePoint> sparkline7d;
  final BillingSummary billingSummary;
  final int openTicketsCount;
  final List<CustomerActiveComplaint> activeComplaints;
  final List<PromoAd> advertisements;

  const DashboardPayload({
    required this.customer,
    required this.isOnline,
    this.connectionState,
    this.router,
    this.assignedOnt,
    this.wirelessAp,
    required this.speed,
    required this.usageMonth,
    required this.sparkline7d,
    required this.billingSummary,
    required this.openTicketsCount,
    this.activeComplaints = const [],
    required this.advertisements,
  });

  factory DashboardPayload.fromJson(Map<String, dynamic> j) => DashboardPayload(
        customer: CustomerProfile.fromJson((j['customer'] as Map<String, dynamic>?) ?? const {}),
        isOnline: _asBool(j['is_online']),
        connectionState: j['connection_state'] is Map<String, dynamic>
            ? ConnectionStateInfo.fromJson(j['connection_state'] as Map<String, dynamic>)
            : null,
        router: j['router'] is Map<String, dynamic>
            ? AcsDeviceSummary.fromJson(j['router'] as Map<String, dynamic>)
            : null,
        assignedOnt: j['assigned_ont'] is Map<String, dynamic>
            ? AssignedOntInfo.fromJson(j['assigned_ont'] as Map<String, dynamic>)
            : null,
        wirelessAp: j['wireless_ap'] is Map<String, dynamic>
            ? WirelessApInfo.fromJson(j['wireless_ap'] as Map<String, dynamic>)
            : null,
        speed: CustomerSpeedData.fromJson((j['speed'] as Map<String, dynamic>?) ?? const {}),
        usageMonth: UsageMonth.fromJson((j['usage_month'] as Map<String, dynamic>?) ?? const {}),
        sparkline7d: ((j['sparkline_7d'] as List?) ?? const [])
            .whereType<Map<String, dynamic>>()
            .map(SparklinePoint.fromJson)
            .toList(),
        billingSummary: BillingSummary.fromJson((j['billing_summary'] as Map<String, dynamic>?) ?? const {}),
        openTicketsCount: _asInt(j['open_tickets_count']),
        activeComplaints: ((j['active_complaints'] as List?) ?? const [])
            .whereType<Map<String, dynamic>>()
            .map(CustomerActiveComplaint.fromJson)
            .toList(),
        advertisements: ((j['advertisements'] as List?) ?? const [])
            .whereType<Map<String, dynamic>>()
            .map(PromoAd.fromJson)
            .toList(),
      );
}
