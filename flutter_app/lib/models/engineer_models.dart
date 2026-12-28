double _asDouble(dynamic v, [double fallback = 0.0]) {
  if (v == null) return fallback;
  if (v is num) return v.toDouble();
  return double.tryParse(v.toString()) ?? fallback;
}

double? _asDoubleOrNull(dynamic v) {
  if (v == null) return null;
  if (v is num) return v.toDouble();
  return double.tryParse(v.toString());
}

int _asInt(dynamic v, [int fallback = 0]) {
  if (v == null) return fallback;
  if (v is int) return v;
  if (v is num) return v.toInt();
  return int.tryParse(v.toString()) ?? fallback;
}

int? _asIntOrNull(dynamic v) {
  if (v == null) return null;
  if (v is int) return v;
  if (v is num) return v.toInt();
  return int.tryParse(v.toString());
}

class ZoneModel {
  final int id;
  final String name;
  final String code;
  final String? city;
  final String? district;
  final int? defaultVlan;
  final bool isPrimary;

  ZoneModel({
    required this.id,
    required this.name,
    required this.code,
    this.city,
    this.district,
    this.defaultVlan,
    this.isPrimary = false,
  });

  factory ZoneModel.fromJson(Map<String, dynamic> j) => ZoneModel(
        id: _asInt(j['id']),
        name: (j['name'] ?? '').toString(),
        code: (j['code'] ?? '').toString(),
        city: j['city']?.toString(),
        district: (j['district'] ?? j['city'])?.toString(),
        defaultVlan: _asIntOrNull(j['default_vlan']),
        isPrimary: j['is_primary'] == true,
      );
}

class EngineerUser {
  final int id;
  final String username;
  final String fullName;
  final String? phone;
  final String? profilePhotoUrl;
  final String? employeeCode;
  final String role;
  final String? designation;
  final String? department;
  final String? shiftStart;
  final String? shiftEnd;
  final int casualLeaveQuota;
  final int sickLeaveQuota;
  final String dutyStatus;
  final double? lastLatitude;
  final double? lastLongitude;
  final double? lastGpsAccuracyM;
  final String? lastLocationAt;
  final bool isAdmin;
  final bool isActive;
  final double walletBalance;
  final List<ZoneModel> zones;
  final List<int> assignedOltIds;

  EngineerUser({
    required this.id,
    required this.username,
    required this.fullName,
    this.phone,
    this.profilePhotoUrl,
    this.employeeCode,
    required this.role,
    this.designation,
    this.department,
    this.shiftStart,
    this.shiftEnd,
    this.casualLeaveQuota = 12,
    this.sickLeaveQuota = 8,
    this.dutyStatus = 'off_duty',
    this.lastLatitude,
    this.lastLongitude,
    this.lastGpsAccuracyM,
    this.lastLocationAt,
    required this.isAdmin,
    required this.isActive,
    required this.walletBalance,
    required this.zones,
    this.assignedOltIds = const [],
  });

  bool get isOnDuty => dutyStatus == 'on_duty';

  String? resolvedPhotoUrl(String baseUrl) {
    final raw = (profilePhotoUrl ?? '').trim();
    if (raw.isEmpty) return null;
    if (raw.startsWith('http://') || raw.startsWith('https://') || raw.startsWith('data:')) {
      return raw;
    }
    final cleanBase = baseUrl.trim().replaceAll(RegExp(r'/+$'), '');
    final rel = raw.replaceAll(RegExp(r'^/+'), '');
    return cleanBase.isEmpty ? '/$rel' : '$cleanBase/$rel';
  }

  factory EngineerUser.fromJson(Map<String, dynamic> j) => EngineerUser(
        id: _asInt(j['id']),
        username: (j['username'] ?? '').toString(),
        fullName: (j['full_name'] ?? j['username'] ?? '').toString(),
        phone: j['phone']?.toString(),
        profilePhotoUrl: (j['profile_photo_url'] ?? j['profile_photo'])?.toString(),
        employeeCode: j['employee_code']?.toString(),
        role: (j['role'] ?? 'Field Engineer').toString(),
        designation: j['designation']?.toString(),
        department: j['department']?.toString(),
        shiftStart: j['shift_start']?.toString(),
        shiftEnd: j['shift_end']?.toString(),
        casualLeaveQuota: _asInt(j['casual_leave_quota'], 12),
        sickLeaveQuota: _asInt(j['sick_leave_quota'], 8),
        dutyStatus: (j['duty_status'] ?? 'off_duty').toString(),
        lastLatitude: _asDoubleOrNull(j['last_latitude']),
        lastLongitude: _asDoubleOrNull(j['last_longitude']),
        lastGpsAccuracyM: _asDoubleOrNull(j['last_gps_accuracy_m']),
        lastLocationAt: j['last_location_at']?.toString(),
        isAdmin: j['is_admin'] == true,
        isActive: j['is_active'] != false,
        walletBalance: _asDouble(j['wallet_balance']),
        zones: (j['zones'] as List? ?? [])
            .map((e) => ZoneModel.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
        assignedOltIds: (j['assigned_olt_ids'] as List? ?? [])
            .map((e) => _asInt(e))
            .where((e) => e > 0)
            .toList(),
      );
}

class InstallJob {
  final int subscriberId;
  final int? ticketId;
  final String? ticketStatus;
  final String? cafNumber;
  final String fullName;
  final String? fathersName;
  final String? dob;
  final String? gender;
  final String? nationality;
  final String? occupation;
  final String? companyName;
  final String phone;
  final String? alternateMobile;
  final String? email;
  final String? nationalId;
  final String? identityProofType;
  final String? identityProofNumber;
  final String? addressProofType;
  final String? addressProofNumber;
  final String? address;
  final String? building;
  final String? landmark;
  final String? area;
  final String? district;
  final String? state;
  final String? pinCode;
  final bool permanentAddressSame;
  final String? permHouseNo;
  final String? permStreet;
  final String? permCity;
  final String? permDistrict;
  final String? permState;
  final String? permPinCode;
  final String? billingName;
  final String? gstNumber;
  final int? zoneId;
  final String? zoneName;
  final String? gpsCoordinates;
  final double? latitude;
  final double? longitude;
  final double? gpsAccuracyM;
  final String? gpsLockedAt;
  final String? googleMapsUrl;
  final String connectionType;
  final String status;
  final int? planId;
  final String? planName;
  final double planPrice;
  final double gstPercentage;
  final double gstAmount;
  final double installationCharges;
  final double securityDeposit;
  final double totalPayable;
  final double paidAmount;
  final String paymentStatus;
  final String? assignedEngineerName;
  final String? happyCode;
  final String? notes;
  final String? kycSubmittedAt;
  final String? installedAt;
  final String? ontSerial;
  final int? odbId;
  final String? odbCode;
  final int? odbPort;
  final String? customerPhotoUrl;
  final String? identityProofFrontUrl;
  final String? identityProofBackUrl;
  final String? addressProofDocumentUrl;

  InstallJob({
    required this.subscriberId,
    this.ticketId,
    this.ticketStatus,
    this.cafNumber,
    required this.fullName,
    this.fathersName,
    this.dob,
    this.gender,
    this.nationality,
    this.occupation,
    this.companyName,
    required this.phone,
    this.alternateMobile,
    this.email,
    this.nationalId,
    this.identityProofType,
    this.identityProofNumber,
    this.addressProofType,
    this.addressProofNumber,
    this.address,
    this.building,
    this.landmark,
    this.area,
    this.district,
    this.state,
    this.pinCode,
    this.permanentAddressSame = true,
    this.permHouseNo,
    this.permStreet,
    this.permCity,
    this.permDistrict,
    this.permState,
    this.permPinCode,
    this.billingName,
    this.gstNumber,
    this.zoneId,
    this.zoneName,
    this.gpsCoordinates,
    this.latitude,
    this.longitude,
    this.gpsAccuracyM,
    this.gpsLockedAt,
    this.googleMapsUrl,
    required this.connectionType,
    required this.status,
    this.planId,
    this.planName,
    required this.planPrice,
    required this.gstPercentage,
    required this.gstAmount,
    required this.installationCharges,
    required this.securityDeposit,
    required this.totalPayable,
    required this.paidAmount,
    required this.paymentStatus,
    this.assignedEngineerName,
    this.happyCode,
    this.notes,
    this.kycSubmittedAt,
    this.installedAt,
    this.ontSerial,
    this.odbId,
    this.odbCode,
    this.odbPort,
    this.customerPhotoUrl,
    this.identityProofFrontUrl,
    this.identityProofBackUrl,
    this.addressProofDocumentUrl,
  });

  factory InstallJob.fromJson(Map<String, dynamic> j) => InstallJob(
        subscriberId: _asInt(j['subscriber_id']),
        ticketId: _asIntOrNull(j['ticket_id']),
        ticketStatus: j['ticket_status']?.toString(),
        cafNumber: j['caf_number']?.toString(),
        fullName: (j['full_name'] ?? '').toString(),
        fathersName: j['fathers_name']?.toString(),
        dob: j['dob']?.toString(),
        gender: j['gender']?.toString(),
        nationality: j['nationality']?.toString(),
        occupation: j['occupation']?.toString(),
        companyName: j['company_name']?.toString(),
        phone: (j['phone'] ?? '').toString(),
        alternateMobile: j['alternate_mobile']?.toString(),
        email: j['email']?.toString(),
        nationalId: j['national_id']?.toString(),
        identityProofType: j['identity_proof_type']?.toString(),
        identityProofNumber: j['identity_proof_number']?.toString(),
        addressProofType: j['address_proof_type']?.toString(),
        addressProofNumber: j['address_proof_number']?.toString(),
        address: j['address']?.toString(),
        building: j['building']?.toString(),
        landmark: j['landmark']?.toString(),
        area: j['area']?.toString(),
        district: j['district']?.toString(),
        state: j['state']?.toString(),
        pinCode: j['pin_code']?.toString(),
        permanentAddressSame: j['permanent_address_same'] != false,
        permHouseNo: j['perm_house_no']?.toString(),
        permStreet: j['perm_street']?.toString(),
        permCity: j['perm_city']?.toString(),
        permDistrict: j['perm_district']?.toString(),
        permState: j['perm_state']?.toString(),
        permPinCode: j['perm_pin_code']?.toString(),
        billingName: j['billing_name']?.toString(),
        gstNumber: j['gst_number']?.toString(),
        zoneId: _asIntOrNull(j['zone_id']),
        zoneName: j['zone_name']?.toString(),
        gpsCoordinates: j['gps_coordinates']?.toString(),
        latitude: _asDoubleOrNull(j['latitude']),
        longitude: _asDoubleOrNull(j['longitude']),
        gpsAccuracyM: _asDoubleOrNull(j['gps_accuracy_m']),
        gpsLockedAt: j['gps_locked_at']?.toString(),
        googleMapsUrl: j['google_maps_url']?.toString(),
        connectionType: (j['connection_type'] ?? 'Optical Fiber').toString(),
        status: (j['status'] ?? 'Not Activated').toString(),
        planId: _asIntOrNull(j['plan_id']),
        planName: j['plan_name']?.toString(),
        planPrice: _asDouble(j['plan_price']),
        gstPercentage: _asDouble(j['gst_percentage'], 18),
        gstAmount: _asDouble(j['gst_amount']),
        installationCharges: _asDouble(j['installation_charges']),
        securityDeposit: _asDouble(j['security_deposit']),
        totalPayable: _asDouble(j['total_payable']),
        paidAmount: _asDouble(j['paid_amount']),
        paymentStatus: (j['payment_status'] ?? 'unpaid').toString(),
        assignedEngineerName: j['assigned_engineer_name']?.toString(),
        happyCode: j['happy_code']?.toString(),
        notes: j['notes']?.toString(),
        kycSubmittedAt: j['kyc_submitted_at']?.toString(),
        installedAt: j['installed_at']?.toString(),
        ontSerial: j['ont_serial']?.toString(),
        odbId: _asIntOrNull(j['odb_id']),
        odbCode: j['odb_code']?.toString(),
        odbPort: _asIntOrNull(j['odb_port']),
        customerPhotoUrl: j['customer_photo_url']?.toString(),
        identityProofFrontUrl: j['identity_proof_front_url']?.toString(),
        identityProofBackUrl: j['identity_proof_back_url']?.toString(),
        addressProofDocumentUrl: j['address_proof_document_url']?.toString(),
      );
}

class PonPortNode {
  final int id;
  final String portNumber;
  final String name;
  final String displayName;
  final int onuCount;
  final int activeCount;
  final String? txPower;
  final int? primaryId;
  final String? primaryCode;
  final int fatsCount;
  final int connectedCustomersCount;
  final int totalDropPorts;

  PonPortNode({
    required this.id,
    this.portNumber = '',
    required this.name,
    required this.displayName,
    required this.onuCount,
    required this.activeCount,
    this.txPower,
    this.primaryId,
    this.primaryCode,
    this.fatsCount = 0,
    this.connectedCustomersCount = 0,
    this.totalDropPorts = 0,
  });

  factory PonPortNode.fromJson(Map<String, dynamic> j) => PonPortNode(
        id: _asInt(j['id']),
        portNumber: (j['port_number'] ?? '').toString(),
        name: (j['name'] ?? '').toString(),
        displayName: (j['display_name'] ?? j['name'] ?? '').toString(),
        onuCount: _asInt(j['onu_count']),
        activeCount: _asInt(j['active_count']),
        txPower: j['tx_power']?.toString(),
        primaryId: _asIntOrNull(j['primary_id']),
        primaryCode: j['primary_code']?.toString(),
        fatsCount: _asInt(j['fats_count']),
        connectedCustomersCount: _asInt(j['connected_customers_count']),
        totalDropPorts: _asInt(j['total_drop_ports']),
      );
}

class FatBox {
  final int id;
  final int oltId;
  final int? parentOdbId;
  final int? parentPort;
  final int? oltPortId;
  final String? ponPort;
  final int? zoneId;
  final String code;
  final String name;
  final String splitRatio;
  final int totalPorts;
  final int usedPorts;
  final int connectedCustomersCount;
  final int freePorts;
  final double? inputPowerDbm;
  final String? location;
  final double? latitude;
  final double? longitude;
  final double? gpsAccuracyM;
  final String? gpsLockedAt;
  final String? googleMapsUrl;

  FatBox({
    required this.id,
    required this.oltId,
    this.parentOdbId,
    this.parentPort,
    this.oltPortId,
    this.ponPort,
    this.zoneId,
    required this.code,
    required this.name,
    required this.splitRatio,
    required this.totalPorts,
    required this.usedPorts,
    int? connectedCustomersCount,
    required this.freePorts,
    this.inputPowerDbm,
    this.location,
    this.latitude,
    this.longitude,
    this.gpsAccuracyM,
    this.gpsLockedAt,
    this.googleMapsUrl,
  }) : connectedCustomersCount = connectedCustomersCount ?? usedPorts;

  bool get hasCoordinates => latitude != null && longitude != null;
  String get coordinatesText =>
      hasCoordinates ? '${latitude!.toStringAsFixed(6)}, ${longitude!.toStringAsFixed(6)}' : '';

  factory FatBox.fromJson(Map<String, dynamic> j) {
    final used = _asInt(j['used_ports']);
    return FatBox(
      id: _asInt(j['id']),
      oltId: _asInt(j['olt_id']),
      parentOdbId: _asIntOrNull(j['parent_odb_id']),
      parentPort: _asIntOrNull(j['parent_port']),
      oltPortId: _asIntOrNull(j['olt_port_id']),
      ponPort: j['pon_port']?.toString(),
      zoneId: _asIntOrNull(j['zone_id']),
      code: (j['code'] ?? '').toString(),
      name: (j['name'] ?? j['code'] ?? '').toString(),
      splitRatio: (j['split_ratio'] ?? '1:8').toString(),
      totalPorts: _asInt(j['total_ports'], 8),
      usedPorts: used,
      connectedCustomersCount: _asIntOrNull(j['connected_customers_count']) ?? used,
      freePorts: _asInt(j['free_ports']),
      inputPowerDbm: j['input_power_dbm'] != null ? _asDouble(j['input_power_dbm']) : null,
      location: j['location']?.toString(),
      latitude: _asDoubleOrNull(j['latitude']),
      longitude: _asDoubleOrNull(j['longitude']),
      gpsAccuracyM: _asDoubleOrNull(j['gps_accuracy_m']),
      gpsLockedAt: j['gps_locked_at']?.toString(),
      googleMapsUrl: j['google_maps_url']?.toString(),
    );
  }
}

class PrimarySplitter {
  final int id;
  final String code;
  final String name;
  final String? ponPort;
  final int? ponPortNumber;
  final int? oltPortId;
  final String splitRatio;
  final int totalPorts;
  final int fatsCount;
  final int connectedCustomersCount;
  final int totalDropPorts;
  final int freeDropPorts;
  final String? location;
  final List<FatBox> fats;

  PrimarySplitter({
    required this.id,
    required this.code,
    required this.name,
    this.ponPort,
    this.ponPortNumber,
    this.oltPortId,
    required this.splitRatio,
    required this.totalPorts,
    int? fatsCount,
    int? connectedCustomersCount,
    int? totalDropPorts,
    int? freeDropPorts,
    this.location,
    required this.fats,
  })  : fatsCount = fatsCount ?? fats.length,
        connectedCustomersCount = connectedCustomersCount ?? fats.fold<int>(0, (s, f) => s + f.connectedCustomersCount),
        totalDropPorts = totalDropPorts ?? fats.fold<int>(0, (s, f) => s + f.totalPorts),
        freeDropPorts = freeDropPorts ?? fats.fold<int>(0, (s, f) => s + f.freePorts);

  factory PrimarySplitter.fromJson(Map<String, dynamic> j) {
    final parsedFats = (j['fats'] as List? ?? [])
        .map((e) => FatBox.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
    return PrimarySplitter(
      id: _asInt(j['id']),
      code: (j['code'] ?? '').toString(),
      name: (j['name'] ?? j['code'] ?? '').toString(),
      ponPort: j['pon_port']?.toString(),
      ponPortNumber: _asIntOrNull(j['pon_port_number']),
      oltPortId: _asIntOrNull(j['olt_port_id']),
      splitRatio: (j['split_ratio'] ?? '1:16').toString(),
      totalPorts: _asInt(j['total_ports'], 16),
      fatsCount: _asIntOrNull(j['fats_count']),
      connectedCustomersCount: _asIntOrNull(j['connected_customers_count']),
      totalDropPorts: _asIntOrNull(j['total_drop_ports']),
      freeDropPorts: _asIntOrNull(j['free_drop_ports']),
      location: j['location']?.toString(),
      fats: parsedFats,
    );
  }
}

class OltNode {
  final int id;
  final String name;
  final String ipAddress;
  final String vendor;
  final String? hardwareModel;
  final String? status;
  final int? zoneId;
  final String? zoneName;
  final String? district;
  final int ponPortCapacity;
  final List<PonPortNode> ports;
  final List<PrimarySplitter> primaries;
  final List<FatBox> orphanFats;

  OltNode({
    required this.id,
    required this.name,
    required this.ipAddress,
    required this.vendor,
    this.hardwareModel,
    this.status,
    this.zoneId,
    this.zoneName,
    this.district,
    required this.ponPortCapacity,
    required this.ports,
    required this.primaries,
    required this.orphanFats,
  });

  factory OltNode.fromJson(Map<String, dynamic> j) => OltNode(
        id: _asInt(j['id']),
        name: (j['name'] ?? '').toString(),
        ipAddress: (j['ip_address'] ?? '').toString(),
        vendor: (j['vendor'] ?? 'Nokia').toString(),
        hardwareModel: j['hardware_model']?.toString(),
        status: j['status']?.toString(),
        zoneId: _asIntOrNull(j['zone_id']),
        zoneName: j['zone_name']?.toString(),
        district: j['district']?.toString(),
        ponPortCapacity: _asInt(j['pon_port_capacity'], 16),
        ports: (j['ports'] as List? ?? [])
            .map((e) => PonPortNode.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
        primaries: (j['primaries'] as List? ?? [])
            .map((e) => PrimarySplitter.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
        orphanFats: (j['orphan_fats'] as List? ?? [])
            .map((e) => FatBox.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
      );
}

class FatSlot {
  final int port;
  final String? portCode;
  final String? label;
  final String state;
  final int? onuId;
  final int? ontId;
  final String? ponPort;
  final String? onuModel;
  final int? subscriberId;
  final String? subscriberName;
  final String? subscriberPhone;
  final String? serialNumber;
  final String? rxPower;
  final String? txPower;
  final String? operStatus;
  final String? linkStatus;
  final String? statusCode;
  final String? statusLabel;
  final String? offlineReason;
  final String? lastOfflineAt;
  final String? lastOnlineAt;
  final String? statusDuration;

  FatSlot({
    required this.port,
    this.portCode,
    this.label,
    required this.state,
    this.onuId,
    this.ontId,
    this.ponPort,
    this.onuModel,
    this.subscriberId,
    this.subscriberName,
    this.subscriberPhone,
    this.serialNumber,
    this.rxPower,
    this.txPower,
    this.operStatus,
    this.linkStatus,
    this.statusCode,
    this.statusLabel,
    this.offlineReason,
    this.lastOfflineAt,
    this.lastOnlineAt,
    this.statusDuration,
  });

  String codeForFat(String fatCode) {
    final pc = (portCode ?? '').trim();
    if (pc.isNotEmpty) return pc;
    final lbl = (label ?? '').trim();
    if (lbl.isNotEmpty) return lbl;
    final cleanFat = fatCode.trim();
    return '$cleanFat${port.toString().padLeft(2, '0')}';
  }

  bool get isUp {
    final ls = (linkStatus ?? '').trim().toUpperCase();
    if (ls == 'UP') return true;
    if (ls == 'DOWN') return false;
    final os = (operStatus ?? '').trim().toLowerCase();
    return os == 'online' || os == 'up' || os == 'active' || os == 'working';
  }

  String get resolvedStatusCode {
    final sc = (statusCode ?? '').trim().toUpperCase();
    if (sc.isNotEmpty) return sc;
    if (isUp) return 'UP';
    final op = (operStatus ?? '').trim().toLowerCase();
    final reason = (offlineReason ?? '').trim().toLowerCase();
    if (op == 'disabled') return 'DOWN_DISABLED';
    if (op == 'power_fail' || reason.contains('gasp')) return 'DOWN_GASP';
    if (op == 'inactive' || reason.contains('inactive')) return 'DOWN_INACT';
    if (op == 'los' || reason.contains('los')) return 'DOWN_LOS';
    return 'DOWN';
  }

  String get resolvedStatusLabel {
    final sl = (statusLabel ?? '').trim();
    if (sl.isNotEmpty) return sl;
    switch (resolvedStatusCode) {
      case 'UP':
        return 'UP';
      case 'DOWN_GASP':
        return 'Down (Dying Gasp)';
      case 'DOWN_INACT':
        return 'Down Inactive';
      case 'DOWN_LOS':
        return 'Down (LOS)';
      case 'DOWN_DISABLED':
        return 'Down (Disabled)';
      default:
        final op = (operStatus ?? '').trim();
        return op.isNotEmpty ? 'Down (${op.toUpperCase()})' : 'Down';
    }
  }

  String get shortBadge {
    switch (resolvedStatusCode) {
      case 'UP':
        return 'UP';
      case 'DOWN_GASP':
        return 'DOWN • GASP';
      case 'DOWN_INACT':
        return 'DOWN • INACT';
      case 'DOWN_LOS':
        return 'DOWN • LOS';
      case 'DOWN_DISABLED':
        return 'DISABLED';
      default:
        return 'DOWN';
    }
  }

  factory FatSlot.fromJson(Map<String, dynamic> j) => FatSlot(
        port: _asInt(j['port']),
        portCode: j['port_code']?.toString(),
        label: j['label']?.toString(),
        state: (j['state'] ?? 'free').toString(),
        onuId: _asIntOrNull(j['onu_id']),
        ontId: _asIntOrNull(j['ont_id']),
        ponPort: j['pon_port']?.toString(),
        onuModel: j['onu_model']?.toString(),
        subscriberId: _asIntOrNull(j['subscriber_id']),
        subscriberName: j['subscriber_name']?.toString(),
        subscriberPhone: j['subscriber_phone']?.toString(),
        serialNumber: j['serial_number']?.toString(),
        rxPower: j['rx_power']?.toString(),
        txPower: j['tx_power']?.toString(),
        operStatus: j['oper_status']?.toString(),
        linkStatus: j['link_status']?.toString(),
        statusCode: j['status_code']?.toString(),
        statusLabel: j['status_label']?.toString(),
        offlineReason: j['offline_reason']?.toString(),
        lastOfflineAt: j['last_offline_at']?.toString(),
        lastOnlineAt: j['last_online_at']?.toString(),
        statusDuration: j['status_duration']?.toString(),
      );
}

class WirelessAp {
  final int id;
  final String name;
  final String ipAddress;
  final String? macAddress;
  final String? vendor;
  final String? location;
  final String? ssid;
  final String? frequency;
  final int? zoneId;
  final String status;

  WirelessAp({
    required this.id,
    required this.name,
    required this.ipAddress,
    this.macAddress,
    this.vendor,
    this.location,
    this.ssid,
    this.frequency,
    this.zoneId,
    required this.status,
  });

  factory WirelessAp.fromJson(Map<String, dynamic> j) => WirelessAp(
        id: _asInt(j['id']),
        name: (j['name'] ?? '').toString(),
        ipAddress: (j['ip_address'] ?? '').toString(),
        macAddress: j['mac_address']?.toString(),
        vendor: j['vendor']?.toString(),
        location: j['location']?.toString(),
        ssid: j['ssid']?.toString(),
        frequency: j['frequency']?.toString(),
        zoneId: _asIntOrNull(j['zone_id']),
        status: (j['status'] ?? 'unknown').toString(),
      );
}

class UnprovisionedOnt {
  final int id;
  final int oltId;
  final String ponPort;
  final String serialNumber;
  final String? vendor;
  final String? signalStrength;
  final String? rxPower;
  final String status;
  final String? operStatus;
  final bool liveVerified;

  UnprovisionedOnt({
    required this.id,
    required this.oltId,
    required this.ponPort,
    required this.serialNumber,
    this.vendor,
    this.signalStrength,
    this.rxPower,
    required this.status,
    this.operStatus,
    this.liveVerified = false,
  });

  factory UnprovisionedOnt.fromJson(Map<String, dynamic> j) => UnprovisionedOnt(
        id: _asInt(j['id']),
        oltId: _asInt(j['olt_id']),
        ponPort: (j['pon_port'] ?? '').toString(),
        serialNumber: (j['serial_number'] ?? '').toString(),
        vendor: j['vendor']?.toString(),
        signalStrength: j['signal_strength']?.toString(),
        rxPower: j['rx_power']?.toString(),
        status: (j['status'] ?? 'unauthorized').toString(),
        operStatus: j['oper_status']?.toString(),
        liveVerified: j['live_verified'] == true,
      );
}

class OntProbeResult {
  final String matchState;
  final String headline;
  final bool liveReachable;
  final String source;
  final String? probeError;
  final String? primaryPonPort;
  final Map<String, dynamic>? detectedOnt;
  final bool? ponMatchesFat;
  final String? warning;
  final List<UnprovisionedOnt> unprovisionedOnOlt;

  OntProbeResult({
    required this.matchState,
    required this.headline,
    required this.liveReachable,
    required this.source,
    this.probeError,
    this.primaryPonPort,
    this.detectedOnt,
    this.ponMatchesFat,
    this.warning,
    required this.unprovisionedOnOlt,
  });

  factory OntProbeResult.fromJson(Map<String, dynamic> j) {
    final oltMap = Map<String, dynamic>.from(j['olt'] as Map? ?? {});
    return OntProbeResult(
      matchState: (j['match_state'] ?? 'not_found').toString(),
      headline: (j['headline'] ?? '').toString(),
      liveReachable: oltMap['live_reachable'] == true,
      source: (oltMap['source'] ?? 'cached_olt_db').toString(),
      probeError: oltMap['probe_error']?.toString(),
      primaryPonPort: j['primary_pon_port']?.toString(),
      detectedOnt: j['detected_ont'] is Map ? Map<String, dynamic>.from(j['detected_ont'] as Map) : null,
      ponMatchesFat: j['pon_matches_fat'] is bool ? j['pon_matches_fat'] as bool : null,
      warning: j['warning']?.toString(),
      unprovisionedOnOlt: (j['unprovisioned_on_olt'] as List? ?? [])
          .map((e) => UnprovisionedOnt.fromJson(Map<String, dynamic>.from(e as Map)))
          .toList(),
    );
  }
}

class PlanOption {
  final int id;
  final String planName;
  final String? category;
  final double downloadMbps;
  final double uploadMbps;
  final double monthlyPrice;
  final double gstPercentage;
  final double totalPrice;
  final int durationMonths;

  PlanOption({
    required this.id,
    required this.planName,
    this.category,
    required this.downloadMbps,
    required this.uploadMbps,
    required this.monthlyPrice,
    required this.gstPercentage,
    required this.totalPrice,
    required this.durationMonths,
  });

  factory PlanOption.fromJson(Map<String, dynamic> j) => PlanOption(
        id: _asInt(j['id']),
        planName: (j['plan_name'] ?? '').toString(),
        category: j['category']?.toString(),
        downloadMbps: _asDouble(j['download_mbps']),
        uploadMbps: _asDouble(j['upload_mbps']),
        monthlyPrice: _asDouble(j['monthly_price']),
        gstPercentage: _asDouble(j['gst_percentage'], 18),
        totalPrice: _asDouble(j['total_price']),
        durationMonths: _asInt(j['duration_months'], 1),
      );
}

class RouterOption {
  final int id;
  final String name;
  final String ipAddress;

  RouterOption({required this.id, required this.name, required this.ipAddress});

  factory RouterOption.fromJson(Map<String, dynamic> j) => RouterOption(
        id: _asInt(j['id']),
        name: (j['name'] ?? '').toString(),
        ipAddress: (j['ip_address'] ?? '').toString(),
      );
}

class InstallContext {
  final int? selectedZoneId;
  final List<ZoneModel> zones;
  final List<OltNode> olts;
  final List<WirelessAp> wirelessAps;
  final List<UnprovisionedOnt> unprovisionedOnus;
  final List<PlanOption> plans;
  final List<RouterOption> routers;
  final Map<String, dynamic> gateways;
  final String oltWriteMode;

  InstallContext({
    this.selectedZoneId,
    required this.zones,
    required this.olts,
    required this.wirelessAps,
    required this.unprovisionedOnus,
    required this.plans,
    required this.routers,
    required this.gateways,
    required this.oltWriteMode,
  });

  factory InstallContext.fromJson(Map<String, dynamic> j) => InstallContext(
        selectedZoneId: _asIntOrNull(j['selected_zone_id']),
        zones: (j['zones'] as List? ?? [])
            .map((e) => ZoneModel.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
        olts: (j['olts'] as List? ?? [])
            .map((e) => OltNode.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
        wirelessAps: (j['wireless_aps'] as List? ?? [])
            .map((e) => WirelessAp.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
        unprovisionedOnus: (j['unprovisioned_onus'] as List? ?? [])
            .map((e) => UnprovisionedOnt.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
        plans: (j['plans'] as List? ?? [])
            .map((e) => PlanOption.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
        routers: (j['routers'] as List? ?? [])
            .map((e) => RouterOption.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
        gateways: j['gateways'] is Map ? Map<String, dynamic>.from(j['gateways'] as Map) : {},
        oltWriteMode: (j['olt_write_mode'] ?? 'dry_run').toString(),
      );
}

class CustomerSummary {
  final int id;
  final String? cafNumber;
  final String fullName;
  final String? fathersName;
  final String? dob;
  final String? gender;
  final String? nationality;
  final String? occupation;
  final String? companyName;
  final String phone;
  final String? alternateMobile;
  final String? email;
  final String? nationalId;
  final String? identityProofType;
  final String? identityProofNumber;
  final String? addressProofType;
  final String? addressProofNumber;
  final String? building;
  final String? address;
  final String? landmark;
  final String? area;
  final String? district;
  final String? state;
  final String? pinCode;
  final bool permanentAddressSame;
  final String? permHouseNo;
  final String? permStreet;
  final String? permCity;
  final String? permDistrict;
  final String? permState;
  final String? permPinCode;
  final String? gpsCoordinates;
  final double? latitude;
  final double? longitude;
  final double? gpsAccuracyM;
  final String? gpsLockedAt;
  final String? googleMapsUrl;
  final String? billingName;
  final String? gstNumber;
  final double installationCharges;
  final double securityDeposit;
  final String? happyCode;
  final String? kycSubmittedAt;
  final int? zoneId;
  final String? zoneName;
  final String status;
  final String? connectionType;
  final String? planName;
  final double monthlyPrice;
  final String? expiryDate;
  final String? pppoeUsername;
  final String? staticIp;
  final double balance;
  final String? ontSerial;
  final String? ontRxPower;
  final String? ontOperStatus;
  final String? odbCode;
  final int? odbPort;
  final String? wirelessApName;
  final String? wirelessSignal;
  final double dataUsedGb;
  final double downloadGb;
  final double uploadGb;
  final double todayUsedGb;
  final double? dataCapGb;
  final double? remainingGb;
  final double? usagePercent;
  final String? liveLineStatus;
  final double planDownloadMbps;
  final double planUploadMbps;
  final double currentDownloadMbps;
  final double currentUploadMbps;
  final double utilizationPercent;

  CustomerSummary({
    required this.id,
    this.cafNumber,
    required this.fullName,
    this.fathersName,
    this.dob,
    this.gender,
    this.nationality,
    this.occupation,
    this.companyName,
    required this.phone,
    this.alternateMobile,
    this.email,
    this.nationalId,
    this.identityProofType,
    this.identityProofNumber,
    this.addressProofType,
    this.addressProofNumber,
    this.building,
    this.address,
    this.landmark,
    this.area,
    this.district,
    this.state,
    this.pinCode,
    this.permanentAddressSame = true,
    this.permHouseNo,
    this.permStreet,
    this.permCity,
    this.permDistrict,
    this.permState,
    this.permPinCode,
    this.gpsCoordinates,
    this.latitude,
    this.longitude,
    this.gpsAccuracyM,
    this.gpsLockedAt,
    this.googleMapsUrl,
    this.billingName,
    this.gstNumber,
    this.installationCharges = 0,
    this.securityDeposit = 0,
    this.happyCode,
    this.kycSubmittedAt,
    this.zoneId,
    this.zoneName,
    required this.status,
    this.connectionType,
    this.planName,
    required this.monthlyPrice,
    this.expiryDate,
    this.pppoeUsername,
    this.staticIp,
    required this.balance,
    this.ontSerial,
    this.ontRxPower,
    this.ontOperStatus,
    this.odbCode,
    this.odbPort,
    this.wirelessApName,
    this.wirelessSignal,
    this.dataUsedGb = 0,
    this.downloadGb = 0,
    this.uploadGb = 0,
    this.todayUsedGb = 0,
    this.dataCapGb,
    this.remainingGb,
    this.usagePercent,
    this.liveLineStatus,
    this.planDownloadMbps = 0,
    this.planUploadMbps = 0,
    this.currentDownloadMbps = 0,
    this.currentUploadMbps = 0,
    this.utilizationPercent = 0,
  });

  bool get hasCoordinates =>
      (latitude != null && longitude != null) ||
      ((gpsCoordinates ?? '').trim().isNotEmpty &&
          RegExp(r'-?\d{1,2}\.\d+\s*,\s*-?\d{1,3}\.\d+').hasMatch(gpsCoordinates!));

  String get coordinatesText {
    if (latitude != null && longitude != null) {
      return '${latitude!.toStringAsFixed(6)}, ${longitude!.toStringAsFixed(6)}';
    }
    return (gpsCoordinates ?? '').trim();
  }

  String? get resolvedMapsUrl {
    if (googleMapsUrl != null && googleMapsUrl!.trim().isNotEmpty) return googleMapsUrl;
    if (latitude != null && longitude != null) {
      return 'https://maps.google.com/?q=$latitude,$longitude';
    }
    final clean = (gpsCoordinates ?? '').replaceAll(' ', '');
    if (clean.isNotEmpty && RegExp(r'^-?\d+\.\d+,-?\d+\.\d+$').hasMatch(clean)) {
      return 'https://maps.google.com/?q=$clean';
    }
    return null;
  }

  factory CustomerSummary.fromJson(Map<String, dynamic> j) {
    final onuMap = j['onu'] is Map ? Map<String, dynamic>.from(j['onu'] as Map) : null;
    final apMap = j['wireless_ap'] is Map ? Map<String, dynamic>.from(j['wireless_ap'] as Map) : null;
    final uMap = j['usage'] is Map ? Map<String, dynamic>.from(j['usage'] as Map) : null;
    final spMap = j['live_speed'] is Map ? Map<String, dynamic>.from(j['live_speed'] as Map) : null;
    return CustomerSummary(
      id: _asInt(j['id'] ?? j['subscriber_id']),
      cafNumber: j['caf_number']?.toString(),
      fullName: (j['full_name'] ?? '').toString(),
      fathersName: j['fathers_name']?.toString(),
      dob: j['dob']?.toString(),
      gender: j['gender']?.toString(),
      nationality: j['nationality']?.toString(),
      occupation: j['occupation']?.toString(),
      companyName: j['company_name']?.toString(),
      phone: (j['phone'] ?? '').toString(),
      alternateMobile: j['alternate_mobile']?.toString(),
      email: j['email']?.toString(),
      nationalId: j['national_id']?.toString(),
      identityProofType: j['identity_proof_type']?.toString(),
      identityProofNumber: j['identity_proof_number']?.toString(),
      addressProofType: j['address_proof_type']?.toString(),
      addressProofNumber: j['address_proof_number']?.toString(),
      building: j['building']?.toString(),
      address: j['address']?.toString(),
      landmark: j['landmark']?.toString(),
      area: j['area']?.toString(),
      district: j['district']?.toString(),
      state: j['state']?.toString(),
      pinCode: j['pin_code']?.toString(),
      permanentAddressSame: j['permanent_address_same'] != false,
      permHouseNo: j['perm_house_no']?.toString(),
      permStreet: j['perm_street']?.toString(),
      permCity: j['perm_city']?.toString(),
      permDistrict: j['perm_district']?.toString(),
      permState: j['perm_state']?.toString(),
      permPinCode: j['perm_pin_code']?.toString(),
      gpsCoordinates: j['gps_coordinates']?.toString(),
      latitude: _asDoubleOrNull(j['latitude']),
      longitude: _asDoubleOrNull(j['longitude']),
      gpsAccuracyM: _asDoubleOrNull(j['gps_accuracy_m']),
      gpsLockedAt: j['gps_locked_at']?.toString(),
      googleMapsUrl: j['google_maps_url']?.toString(),
      billingName: j['billing_name']?.toString(),
      gstNumber: j['gst_number']?.toString(),
      installationCharges: _asDouble(j['installation_charges']),
      securityDeposit: _asDouble(j['security_deposit']),
      happyCode: j['happy_code']?.toString(),
      kycSubmittedAt: j['kyc_submitted_at']?.toString(),
      zoneId: _asIntOrNull(j['zone_id']),
      zoneName: j['zone_name']?.toString(),
      status: (j['status'] ?? 'Unknown').toString(),
      connectionType: j['connection_type']?.toString(),
      planName: j['plan_name']?.toString(),
      monthlyPrice: _asDouble(j['monthly_price'] ?? j['plan_price']),
      expiryDate: j['expiry_date']?.toString(),
      pppoeUsername: j['pppoe_username']?.toString(),
      staticIp: j['static_ip']?.toString(),
      balance: _asDouble(j['balance']),
      ontSerial: (j['ont_serial'] ?? onuMap?['serial_number'])?.toString(),
      ontRxPower: (j['ont_rx_power'] ?? onuMap?['rx_power'])?.toString(),
      ontOperStatus: (j['ont_oper_status'] ?? onuMap?['oper_status'])?.toString(),
      odbCode: (j['odb_code'] ?? onuMap?['odb_code'])?.toString(),
      odbPort: _asIntOrNull(j['odb_port'] ?? onuMap?['odb_port']),
      wirelessApName: (j['wireless_ap_name'] ?? apMap?['name'])?.toString(),
      wirelessSignal: j['wireless_signal']?.toString(),
      dataUsedGb: _asDouble(uMap?['data_used_gb']),
      downloadGb: _asDouble(uMap?['download_gb']),
      uploadGb: _asDouble(uMap?['upload_gb']),
      todayUsedGb: _asDouble(uMap?['today_used_gb']),
      dataCapGb: uMap?['data_cap_gb'] != null ? _asDouble(uMap!['data_cap_gb']) : null,
      remainingGb: uMap?['remaining_gb'] != null ? _asDouble(uMap!['remaining_gb']) : null,
      usagePercent: uMap?['usage_percent'] != null ? _asDouble(uMap!['usage_percent']) : null,
      liveLineStatus: spMap?['status']?.toString(),
      planDownloadMbps: _asDouble(spMap?['plan_download_mbps']),
      planUploadMbps: _asDouble(spMap?['plan_upload_mbps']),
      currentDownloadMbps: _asDouble(spMap?['current_download_mbps']),
      currentUploadMbps: _asDouble(spMap?['current_upload_mbps']),
      utilizationPercent: _asDouble(spMap?['utilization_percent']),
    );
  }
}

class TicketCommentItem {
  final int id;
  final String user;
  final String comment;
  final String? createdAt;

  TicketCommentItem({required this.id, required this.user, required this.comment, this.createdAt});

  factory TicketCommentItem.fromJson(Map<String, dynamic> j) => TicketCommentItem(
        id: _asInt(j['id']),
        user: (j['user'] ?? 'Staff').toString(),
        comment: (j['comment'] ?? '').toString(),
        createdAt: j['created_at']?.toString(),
      );
}

class TicketItem {
  final int id;
  final int subscriberId;
  final String? subscriberName;
  final String? subscriberPhone;
  final String? subscriberAddress;
  final String? connectionType;
  final String? pppoeUsername;
  final int? zoneId;
  final String? zoneName;
  final String? assignedName;
  final String category;
  final String subject;
  final String description;
  final String status;
  final String priority;
  final String? happyCode;
  final double? opmDbm;
  final String? closureNotes;
  final String? ontSerial;
  final String? ontRxPower;
  final String? ontOperStatus;
  final bool? ontIsUp;
  final String? ontStatusLabel;
  final String? odbCode;
  final int? odbPort;
  final String? createdAt;
  final List<TicketCommentItem> comments;

  TicketItem({
    required this.id,
    required this.subscriberId,
    this.subscriberName,
    this.subscriberPhone,
    this.subscriberAddress,
    this.connectionType,
    this.pppoeUsername,
    this.zoneId,
    this.zoneName,
    this.assignedName,
    required this.category,
    required this.subject,
    required this.description,
    required this.status,
    required this.priority,
    this.happyCode,
    this.opmDbm,
    this.closureNotes,
    this.ontSerial,
    this.ontRxPower,
    this.ontOperStatus,
    this.ontIsUp,
    this.ontStatusLabel,
    this.odbCode,
    this.odbPort,
    this.createdAt,
    required this.comments,
  });

  bool get isAutoFault =>
      category.toLowerCase() == 'los' ||
      subject.startsWith('[AUTO-LOS]') ||
      subject.startsWith('[AUTO-RX]');

  factory TicketItem.fromJson(Map<String, dynamic> j) => TicketItem(
        id: _asInt(j['id']),
        subscriberId: _asInt(j['subscriber_id']),
        subscriberName: j['subscriber_name']?.toString(),
        subscriberPhone: j['subscriber_phone']?.toString(),
        subscriberAddress: j['subscriber_address']?.toString(),
        connectionType: j['connection_type']?.toString(),
        pppoeUsername: j['pppoe_username']?.toString(),
        zoneId: _asIntOrNull(j['zone_id']),
        zoneName: j['zone_name']?.toString(),
        assignedName: j['assigned_name']?.toString(),
        category: (j['category'] ?? 'complaint').toString(),
        subject: (j['subject'] ?? '').toString(),
        description: (j['description'] ?? '').toString(),
        status: (j['status'] ?? 'Open').toString(),
        priority: (j['priority'] ?? 'Medium').toString(),
        happyCode: j['happy_code']?.toString(),
        opmDbm: j['opm_dbm'] != null ? _asDouble(j['opm_dbm']) : null,
        closureNotes: j['closure_notes']?.toString(),
        ontSerial: j['ont_serial']?.toString(),
        ontRxPower: j['ont_rx_power']?.toString(),
        ontOperStatus: j['ont_oper_status']?.toString(),
        ontIsUp: j['ont_is_up'] == null ? null : (j['ont_is_up'] == true || j['ont_is_up'] == 1),
        ontStatusLabel: j['ont_status_label']?.toString(),
        odbCode: j['odb_code']?.toString(),
        odbPort: _asIntOrNull(j['odb_port']),
        createdAt: j['created_at']?.toString(),
        comments: (j['comments'] as List? ?? [])
            .map((e) => TicketCommentItem.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList(),
      );
}

class LeadItem {
  final int id;
  final String bookingCode;
  final String fullName;
  final String phone;
  final String? email;
  final int? zoneId;
  final String? zoneName;
  final String? areaText;
  final String address;
  final String? pinCode;
  final String connectionType;
  final int? planId;
  final String? planName;
  final String source;
  final String status;
  final String? assignedEngineerName;
  final String? notes;
  final String? createdAt;
  final int? subscriberId;

  LeadItem({
    required this.id,
    required this.bookingCode,
    required this.fullName,
    required this.phone,
    this.email,
    this.zoneId,
    this.zoneName,
    this.areaText,
    required this.address,
    this.pinCode,
    required this.connectionType,
    this.planId,
    this.planName,
    required this.source,
    required this.status,
    this.assignedEngineerName,
    this.notes,
    this.createdAt,
    this.subscriberId,
  });

  factory LeadItem.fromJson(Map<String, dynamic> j) => LeadItem(
        id: _asInt(j['id']),
        bookingCode: (j['booking_code'] ?? '').toString(),
        fullName: (j['full_name'] ?? '').toString(),
        phone: (j['phone'] ?? '').toString(),
        email: j['email']?.toString(),
        zoneId: _asIntOrNull(j['zone_id']),
        zoneName: j['zone_name']?.toString(),
        areaText: j['area_text']?.toString(),
        address: (j['address'] ?? '').toString(),
        pinCode: j['pin_code']?.toString(),
        connectionType: (j['connection_type'] ?? 'Optical Fiber').toString(),
        planId: _asIntOrNull(j['plan_id']),
        planName: j['plan_name']?.toString(),
        source: (j['source'] ?? 'web_booking').toString(),
        status: (j['status'] ?? 'new').toString(),
        assignedEngineerName: j['assigned_engineer_name']?.toString(),
        notes: j['notes']?.toString(),
        createdAt: j['created_at']?.toString(),
        subscriberId: _asIntOrNull(j['subscriber_id']),
      );
}

class OntAlertItem {
  final int id;
  final int oltId;
  final String oltName;
  final int? zoneId;
  final String? zoneName;
  final String? district;
  final String? ponPort;
  final int? ontId;
  final String ponLabel;
  final int? odbId;
  final String? odbCode;
  final int? odbPort;
  final String? fatPortCode;
  final String? serialNumber;
  final int? subscriberId;
  final String customerName;
  final String? customerPhone;
  final String? rxPower;
  final double? rxDbm;
  final String? txPower;
  final String alertType;
  final bool isDown;
  final bool isHighPower;
  final String severity;
  final String statusCode;
  final String statusLabel;
  final String? offlineReason;
  final String? statusDuration;
  final int? ticketId;
  final String title;
  final String message;

  OntAlertItem({
    required this.id,
    required this.oltId,
    required this.oltName,
    this.zoneId,
    this.zoneName,
    this.district,
    this.ponPort,
    this.ontId,
    required this.ponLabel,
    this.odbId,
    this.odbCode,
    this.odbPort,
    this.fatPortCode,
    this.serialNumber,
    this.subscriberId,
    required this.customerName,
    this.customerPhone,
    this.rxPower,
    this.rxDbm,
    this.txPower,
    required this.alertType,
    required this.isDown,
    required this.isHighPower,
    required this.severity,
    required this.statusCode,
    required this.statusLabel,
    this.offlineReason,
    this.statusDuration,
    this.ticketId,
    required this.title,
    required this.message,
  });

  bool get isCritical => severity.toLowerCase() == 'critical';
  bool get isLos => alertType == 'los' || statusCode == 'DOWN_LOS';
  bool get isFatDown => alertType == 'fat_down' || statusCode == 'FAT_DOWN';
  bool get isPonOutage => alertType == 'pon_outage' || statusCode == 'PON_LOS';
  bool get isCriticalPower => rxDbm != null && rxDbm! <= -27.0;

  factory OntAlertItem.fromJson(Map<String, dynamic> j) => OntAlertItem(
        id: _asInt(j['id']),
        oltId: _asInt(j['olt_id']),
        oltName: (j['olt_name'] ?? 'OLT').toString(),
        zoneId: _asIntOrNull(j['zone_id']),
        zoneName: j['zone_name']?.toString(),
        district: j['district']?.toString(),
        ponPort: j['pon_port']?.toString(),
        ontId: _asIntOrNull(j['ont_id']),
        ponLabel: (j['pon_label'] ?? j['pon_port'] ?? 'PON').toString(),
        odbId: _asIntOrNull(j['odb_id']),
        odbCode: j['odb_code']?.toString(),
        odbPort: _asIntOrNull(j['odb_port']),
        fatPortCode: j['fat_port_code']?.toString(),
        serialNumber: j['serial_number']?.toString(),
        subscriberId: _asIntOrNull(j['subscriber_id']),
        customerName: (j['customer_name'] ?? 'Customer').toString(),
        customerPhone: j['customer_phone']?.toString(),
        rxPower: j['rx_power']?.toString(),
        rxDbm: _asDoubleOrNull(j['rx_dbm']),
        txPower: j['tx_power']?.toString(),
        alertType: (j['alert_type'] ?? 'high_power').toString(),
        isDown: j['is_down'] == true,
        isHighPower: j['is_high_power'] == true,
        severity: (j['severity'] ?? 'warning').toString(),
        statusCode: (j['status_code'] ?? '').toString(),
        statusLabel: (j['status_label'] ?? '').toString(),
        offlineReason: j['offline_reason']?.toString(),
        statusDuration: j['status_duration']?.toString(),
        ticketId: _asIntOrNull(j['ticket_id']),
        title: (j['title'] ?? '').toString(),
        message: (j['message'] ?? '').toString(),
      );
}

class OntRecoveryItem {
  final int id;
  final int? subscriberId;
  final int? onuId;
  final int? oltId;
  final String? oltName;
  final int? odbId;
  final int? zoneId;
  final String? zoneName;
  final int? assignedTo;
  final String? assignedName;
  final String requestedByName;
  final String customerName;
  final String? customerPhone;
  final String? customerAddress;
  final String? ontSerial;
  final String? ontModel;
  final String? ponPort;
  final String? fatCode;
  final int? fatPort;
  final bool recoverOnt;
  final bool recoverAdapter;
  final bool recoverPatchCord;
  final bool recoverRouter;
  final String? otherAccessories;
  final List<String> requestedItems;
  final String? reason;
  final String? notes;
  final String status;
  final Map<String, dynamic>? recoveredItems;
  final String? completionNotes;
  final String? requestedAt;
  final String? recoveredAt;

  OntRecoveryItem({
    required this.id,
    this.subscriberId,
    this.onuId,
    this.oltId,
    this.oltName,
    this.odbId,
    this.zoneId,
    this.zoneName,
    this.assignedTo,
    this.assignedName,
    required this.requestedByName,
    required this.customerName,
    this.customerPhone,
    this.customerAddress,
    this.ontSerial,
    this.ontModel,
    this.ponPort,
    this.fatCode,
    this.fatPort,
    this.recoverOnt = true,
    this.recoverAdapter = true,
    this.recoverPatchCord = true,
    this.recoverRouter = false,
    this.otherAccessories,
    this.requestedItems = const [],
    this.reason,
    this.notes,
    required this.status,
    this.recoveredItems,
    this.completionNotes,
    this.requestedAt,
    this.recoveredAt,
  });

  bool get isPending => status == 'Pending';
  bool get isInProgress => status == 'In Progress';
  bool get isRecovered => status == 'Recovered';

  String get fatDisplay {
    if (fatCode == null || fatCode!.isEmpty) return '-';
    if (fatPort != null) return '$fatCode-P$fatPort';
    return fatCode!;
  }

  factory OntRecoveryItem.fromJson(Map<String, dynamic> j) => OntRecoveryItem(
        id: _asInt(j['id']),
        subscriberId: _asIntOrNull(j['subscriber_id']),
        onuId: _asIntOrNull(j['onu_id']),
        oltId: _asIntOrNull(j['olt_id']),
        oltName: j['olt_name']?.toString(),
        odbId: _asIntOrNull(j['odb_id']),
        zoneId: _asIntOrNull(j['zone_id']),
        zoneName: j['zone_name']?.toString(),
        assignedTo: _asIntOrNull(j['assigned_to']),
        assignedName: j['assigned_name']?.toString(),
        requestedByName: (j['requested_by_name'] ?? 'Admin').toString(),
        customerName: (j['customer_name'] ?? 'Customer').toString(),
        customerPhone: j['customer_phone']?.toString(),
        customerAddress: j['customer_address']?.toString(),
        ontSerial: j['ont_serial']?.toString(),
        ontModel: j['ont_model']?.toString(),
        ponPort: j['pon_port']?.toString(),
        fatCode: j['fat_code']?.toString(),
        fatPort: _asIntOrNull(j['fat_port']),
        recoverOnt: j['recover_ont'] == true || j['recover_ont'] == 1,
        recoverAdapter: j['recover_adapter'] == true || j['recover_adapter'] == 1,
        recoverPatchCord: j['recover_patch_cord'] == true || j['recover_patch_cord'] == 1,
        recoverRouter: j['recover_router'] == true || j['recover_router'] == 1,
        otherAccessories: j['other_accessories']?.toString(),
        requestedItems: (j['requested_items'] as List? ?? []).map((e) => e.toString()).toList(),
        reason: j['reason']?.toString(),
        notes: j['notes']?.toString(),
        status: (j['status'] ?? 'Pending').toString(),
        recoveredItems: j['recovered_items'] is Map
            ? Map<String, dynamic>.from(j['recovered_items'] as Map)
            : null,
        completionNotes: j['completion_notes']?.toString(),
        requestedAt: j['requested_at']?.toString(),
        recoveredAt: j['recovered_at']?.toString(),
      );
}

class DashboardData {
  final List<ZoneModel> zones;
  final int pendingKycInstalls;
  final int openTickets;
  final int openLeads;
  final int activeCustomers;
  final int expiringSoon;
  final double todayOnlineCollected;
  final double todayTotalCollected;
  final int oltsOnline;
  final int oltsTotal;
  final int unprovisionedOnus;
  final int ontAlertsCount;
  final int highPowerAlertsCount;
  final int losDownAlertsCount;
  final int fatDownAlertsCount;
  final int ponLosAlertsCount;
  final int pendingOntRecoveries;
  final List<LeadItem> urgentLeads;
  final List<InstallJob> urgentInstalls;
  final List<TicketItem> urgentTickets;
  final List<OntAlertItem> urgentAlerts;
  final List<OntRecoveryItem> urgentRecoveries;

  DashboardData({
    required this.zones,
    required this.pendingKycInstalls,
    required this.openTickets,
    required this.openLeads,
    required this.activeCustomers,
    required this.expiringSoon,
    required this.todayOnlineCollected,
    required this.todayTotalCollected,
    required this.oltsOnline,
    required this.oltsTotal,
    required this.unprovisionedOnus,
    this.ontAlertsCount = 0,
    this.highPowerAlertsCount = 0,
    this.losDownAlertsCount = 0,
    this.fatDownAlertsCount = 0,
    this.ponLosAlertsCount = 0,
    this.pendingOntRecoveries = 0,
    required this.urgentLeads,
    required this.urgentInstalls,
    required this.urgentTickets,
    this.urgentAlerts = const [],
    this.urgentRecoveries = const [],
  });

  factory DashboardData.fromJson(Map<String, dynamic> j) {
    final k = Map<String, dynamic>.from(j['kpis'] as Map? ?? {});
    return DashboardData(
      zones: (j['zones'] as List? ?? [])
          .map((e) => ZoneModel.fromJson(Map<String, dynamic>.from(e as Map)))
          .toList(),
      pendingKycInstalls: _asInt(k['pending_kyc_installs']),
      openTickets: _asInt(k['open_tickets']),
      openLeads: _asInt(k['open_leads']),
      activeCustomers: _asInt(k['active_customers']),
      expiringSoon: _asInt(k['expiring_soon']),
      todayOnlineCollected: _asDouble(k['today_online_collected']),
      todayTotalCollected: _asDouble(k['today_total_collected']),
      oltsOnline: _asInt(k['olts_online']),
      oltsTotal: _asInt(k['olts_total']),
      unprovisionedOnus: _asInt(k['unprovisioned_onus']),
      ontAlertsCount: _asInt(k['ont_alerts_count']),
      highPowerAlertsCount: _asInt(k['high_power_alerts_count']),
      losDownAlertsCount: _asInt(k['los_down_alerts_count']),
      fatDownAlertsCount: _asInt(k['fat_down_alerts_count']),
      ponLosAlertsCount: _asInt(k['pon_los_alerts_count']),
      pendingOntRecoveries: _asInt(k['pending_ont_recoveries']),
      urgentLeads: (j['urgent_leads'] as List? ?? [])
          .map((e) => LeadItem.fromJson(Map<String, dynamic>.from(e as Map)))
          .toList(),
      urgentInstalls: (j['urgent_installs'] as List? ?? [])
          .map((e) => InstallJob.fromJson(Map<String, dynamic>.from(e as Map)))
          .toList(),
      urgentTickets: (j['urgent_tickets'] as List? ?? [])
          .map((e) => TicketItem.fromJson(Map<String, dynamic>.from(e as Map)))
          .toList(),
      urgentAlerts: (j['urgent_alerts'] as List? ?? [])
          .map((e) => OntAlertItem.fromJson(Map<String, dynamic>.from(e as Map)))
          .toList(),
      urgentRecoveries: (j['urgent_recoveries'] as List? ?? [])
          .map((e) => OntRecoveryItem.fromJson(Map<String, dynamic>.from(e as Map)))
          .toList(),
    );
  }
}

class PaymentOrder {
  final String orderToken;
  final int subscriberId;
  final String gateway;
  final String gatewayOrderId;
  final String receipt;
  final double amount;
  final String? planName;
  final String checkoutUrl;
  final String customerName;
  final String status;

  PaymentOrder({
    required this.orderToken,
    required this.subscriberId,
    required this.gateway,
    required this.gatewayOrderId,
    required this.receipt,
    required this.amount,
    this.planName,
    required this.checkoutUrl,
    required this.customerName,
    required this.status,
  });

  factory PaymentOrder.fromJson(Map<String, dynamic> j) {
    final o = Map<String, dynamic>.from(j['order'] as Map? ?? j);
    return PaymentOrder(
      orderToken: (o['order_token'] ?? '').toString(),
      subscriberId: _asInt(o['subscriber_id']),
      gateway: (o['gateway'] ?? 'razorpay').toString(),
      gatewayOrderId: (o['gateway_order_id'] ?? '').toString(),
      receipt: (o['receipt'] ?? '').toString(),
      amount: _asDouble(o['amount']),
      planName: o['plan_name']?.toString(),
      checkoutUrl: (j['checkout_url'] ?? '').toString(),
      customerName: (o['customer_name'] ?? '').toString(),
      status: (o['status'] ?? 'created').toString(),
    );
  }
}

class PaymentRecord {
  final int id;
  final int subscriberId;
  final String subscriberName;
  final String? subscriberPhone;
  final String receiptNumber;
  final double amount;
  final String paymentMethod;
  final String? gateway;
  final String? gatewayPaymentId;
  final String date;

  PaymentRecord({
    required this.id,
    required this.subscriberId,
    required this.subscriberName,
    this.subscriberPhone,
    required this.receiptNumber,
    required this.amount,
    required this.paymentMethod,
    this.gateway,
    this.gatewayPaymentId,
    required this.date,
  });

  factory PaymentRecord.fromJson(Map<String, dynamic> j) => PaymentRecord(
        id: _asInt(j['id']),
        subscriberId: _asInt(j['subscriber_id']),
        subscriberName: (j['subscriber_name'] ?? '').toString(),
        subscriberPhone: j['subscriber_phone']?.toString(),
        receiptNumber: (j['receipt_number'] ?? '').toString(),
        amount: _asDouble(j['amount']),
        paymentMethod: (j['payment_method'] ?? '').toString(),
        gateway: j['gateway']?.toString(),
        gatewayPaymentId: j['gateway_payment_id']?.toString(),
        date: (j['date'] ?? '').toString(),
      );
}
