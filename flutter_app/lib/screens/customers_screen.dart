import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../services/precision_location_service.dart';
import '../state/app_state.dart';
import '../widgets/native_ui.dart';
import '../widgets/precision_gps_sheet.dart';
import '../widgets/zone_selector_bar.dart';
import 'kyc_form_screen.dart';
import 'online_payment_screen.dart';

class CustomersScreen extends StatefulWidget {
  final AppState appState;
  final VoidCallback? onBackToHome;
  final PrecisionLocationService? locationService;

  const CustomersScreen({
    super.key,
    required this.appState,
    this.onBackToHome,
    this.locationService,
  });

  @override
  State<CustomersScreen> createState() => _CustomersScreenState();
}

class _CustomersScreenState extends State<CustomersScreen> {
  bool _loading = true;
  String _search = '';
  String? _statusFilter;
  List<CustomerSummary> _customers = [];
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final list = await widget.appState.api.customers(
        zoneId: widget.appState.selectedZoneId,
        q: _search,
        status: _statusFilter,
      );
      if (mounted) setState(() => _customers = list);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        leading: widget.onBackToHome != null
            ? IconButton(
                tooltip: 'Back to Home',
                icon: const Icon(Icons.arrow_back_rounded),
                onPressed: widget.onBackToHome,
              )
            : null,
        title: const Text('Area Customers'),
        actions: [
          IconButton(
            tooltip: 'New Customer KYC',
            onPressed: () async {
              final created = await Navigator.push<InstallJob>(
                context,
                MaterialPageRoute(builder: (_) => KycFormScreen(appState: widget.appState)),
              );
              if (created != null) _load();
            },
            icon: const Icon(Icons.person_add_alt_1_outlined),
          ),
          IconButton(onPressed: _load, icon: const Icon(Icons.refresh_rounded)),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
            child: ZoneSelectorBar(
              zones: widget.appState.availableZones,
              selectedZoneId: widget.appState.selectedZoneId,
              onChanged: (zid) async {
                await widget.appState.selectZone(zid);
                await _load();
              },
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    decoration: const InputDecoration(
                      hintText: 'Search name, mobile, PPPoE ID...',
                      prefixIcon: Icon(Icons.search_rounded),
                    ),
                    onChanged: (v) {
                      _search = v;
                      _load();
                    },
                  ),
                ),
                const SizedBox(width: 8),
                DropdownButton<String?>(
                  value: _statusFilter,
                  hint: const Text('All'),
                  items: const [
                    DropdownMenuItem(value: null, child: Text('All')),
                    DropdownMenuItem(value: 'Active', child: Text('Active')),
                    DropdownMenuItem(value: 'Not Activated', child: Text('Pending KYC')),
                    DropdownMenuItem(value: 'Expired', child: Text('Expired')),
                  ],
                  onChanged: (v) {
                    setState(() => _statusFilter = v);
                    _load();
                  },
                ),
              ],
            ),
          ),
          const SizedBox(height: 8),
          Expanded(
            child: RefreshIndicator(
              onRefresh: _load,
              child: _loading
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                      ? Center(child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)))
                      : _customers.isEmpty
                          ? Center(child: Text('No subscribers in this area.', style: TextStyle(color: AppTheme.mutedOf(context))))
                          : ListView.builder(
                              padding: const EdgeInsets.fromLTRB(16, 4, 16, 94),
                              itemCount: _customers.length,
                              itemBuilder: (context, idx) {
                                final c = _customers[idx];
                                final stColor = AppTheme.statusColor(c.status);
                                return TactileCard(
                                  margin: const EdgeInsets.only(bottom: 10),
                                  onTap: () => _openCustomerSheet(c),
                                  child: Row(
                                    children: [
                                      Container(
                                        width: 44,
                                        height: 44,
                                        decoration: BoxDecoration(
                                          color: stColor.withValues(alpha: 0.14),
                                          borderRadius: BorderRadius.circular(13),
                                        ),
                                        child: Icon(
                                          c.connectionType == 'Wireless' ? Icons.cell_tower_rounded : Icons.settings_input_component_rounded,
                                          color: stColor,
                                        ),
                                      ),
                                      const SizedBox(width: 12),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(c.fullName, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14.5)),
                                            const SizedBox(height: 2),
                                            Text(
                                              '${c.phone} • ${c.planName ?? 'No Plan'} • ${c.zoneName ?? ''}',
                                              style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                                            ),
                                            if (c.cafNumber != null || c.identityProofNumber != null)
                                              Padding(
                                                padding: const EdgeInsets.only(top: 2),
                                                child: Text(
                                                  '${c.cafNumber ?? 'KYC'} • ${c.identityProofType ?? 'ID'}: ${c.identityProofNumber ?? '-'}',
                                                  style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context)),
                                                ),
                                              ),
                                            if (c.ontSerial != null || c.wirelessApName != null) ...[
                                              const SizedBox(height: 4),
                                              Text(
                                                c.ontSerial != null
                                                    ? 'ONT: ${c.ontSerial} (${c.odbCode ?? ''}:${c.odbPort ?? ''}) • Rx ${c.ontRxPower ?? '-'}'
                                                    : 'AP: ${c.wirelessApName} • ${c.wirelessSignal ?? ''}',
                                                style: TextStyle(
                                                  fontSize: 11.5,
                                                  color: AppTheme.opticalColor(c.ontRxPower),
                                                  fontWeight: FontWeight.w700,
                                                ),
                                              ),
                                            ],
                                            if (c.hasCoordinates)
                                              Padding(
                                                padding: const EdgeInsets.only(top: 3),
                                                child: Row(
                                                  children: [
                                                    const Icon(Icons.gps_fixed_rounded, size: 13, color: AppTheme.emerald),
                                                    const SizedBox(width: 4),
                                                    Flexible(
                                                      child: Text(
                                                        '${c.coordinatesText}${c.gpsAccuracyM != null ? ' (±${c.gpsAccuracyM!.toStringAsFixed(1)}m)' : ''}',
                                                        maxLines: 1,
                                                        overflow: TextOverflow.ellipsis,
                                                        style: const TextStyle(
                                                          fontSize: 11,
                                                          fontFamily: 'monospace',
                                                          fontWeight: FontWeight.w700,
                                                          color: AppTheme.emerald,
                                                        ),
                                                      ),
                                                    ),
                                                  ],
                                                ),
                                              ),
                                          ],
                                        ),
                                      ),
                                      const SizedBox(width: 8),
                                      StatusPill(label: c.status, color: stColor),
                                    ],
                                  ),
                                );
                              },
                            ),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _openCustomerSheet(CustomerSummary c) async {
    await CustomerDetailSheet.open(
      context,
      appState: widget.appState,
      customer: c,
      locationService: widget.locationService,
    );
    _load();
  }
}

class CustomerDetailSheet extends StatefulWidget {
  final AppState appState;
  final CustomerSummary customer;
  final PrecisionLocationService? locationService;

  const CustomerDetailSheet({
    super.key,
    required this.appState,
    required this.customer,
    this.locationService,
  });

  static Future<void> open(
    BuildContext context, {
    required AppState appState,
    CustomerSummary? customer,
    int? subscriberId,
    String? initialName,
    String? initialPhone,
    PrecisionLocationService? locationService,
  }) {
    final target = customer ??
        CustomerSummary(
          id: subscriberId ?? 0,
          fullName: initialName ?? 'Customer #$subscriberId',
          phone: initialPhone ?? '',
          status: 'Active',
          monthlyPrice: 0,
          balance: 0,
        );
    return showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => CustomerDetailSheet(
        appState: appState,
        customer: target,
        locationService: locationService,
      ),
    );
  }

  @override
  State<CustomerDetailSheet> createState() => _CustomerDetailSheetState();
}

class _CustomerDetailSheetState extends State<CustomerDetailSheet> {
  late CustomerSummary _c;
  Map<String, dynamic>? _diag;
  bool _loadingDetails = false;
  bool _loadingDiag = false;
  bool _paying = false;

  @override
  void initState() {
    super.initState();
    _c = widget.customer;
    _fetchFullDetails();
  }

  Future<void> _fetchFullDetails() async {
    setState(() => _loadingDetails = true);
    try {
      final res = await widget.appState.api.customerDetail(_c.id);
      if (mounted && res['customer'] is Map) {
        setState(() {
          _c = CustomerSummary.fromJson(Map<String, dynamic>.from(res['customer'] as Map));
        });
      }
    } catch (_) {} finally {
      if (mounted) setState(() => _loadingDetails = false);
    }
  }

  Future<void> _runDiagnostics() async {
    setState(() => _loadingDiag = true);
    try {
      final d = await widget.appState.api.subscriberDiagnostics(_c.id);
      if (mounted) setState(() => _diag = d);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson));
      }
    } finally {
      if (mounted) setState(() => _loadingDiag = false);
    }
  }

  Future<void> _collectPayment() async {
    setState(() => _paying = true);
    try {
      final order = await widget.appState.api.createPaymentOrder(
        subscriberId: _c.id,
        includeInstallation: false,
        purpose: 'renewal',
      );
      if (!mounted) return;
      final ok = await Navigator.push<bool>(
        context,
        MaterialPageRoute(builder: (_) => OnlinePaymentScreen(appState: widget.appState, order: order)),
      );
      if (ok == true && mounted) Navigator.pop(context);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson));
      }
    } finally {
      if (mounted) setState(() => _paying = false);
    }
  }

  Future<void> _openCustomerGpsCapture() async {
    final updated = await PrecisionGpsSheet.open<CustomerSummary>(
      context,
      title: _c.hasCoordinates ? 'Update Customer Location' : 'Add Customer Location',
      subtitle: '${_c.fullName} • Target ≤ 4.0m Google GPS accuracy',
      landmarkLabel: 'House / Pole Landmark (Optional)',
      landmarkHint: 'e.g. Near Main Chowk, Blue Gate',
      initialLandmark: _c.landmark,
      locationService: widget.locationService,
      onComplete: (res) => widget.appState.api.updateCustomerLocation(
        subscriberId: _c.id,
        latitude: res.latitude,
        longitude: res.longitude,
        accuracyM: res.accuracyMeters,
        landmark: res.landmark,
      ),
    );
    if (updated != null && mounted) {
      setState(() => _c = updated);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Locked ${_c.fullName}: ${_c.coordinatesText}'
            '${_c.gpsAccuracyM != null ? ' (±${_c.gpsAccuracyM!.toStringAsFixed(2)}m)' : ''}',
          ),
          backgroundColor: AppTheme.emerald,
        ),
      );
    }
  }

  Future<void> _openCustomerMaps() async {
    final url = _c.resolvedMapsUrl;
    if (url == null) return;
    final uri = Uri.parse(url);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  Widget _kv(String label, String? val, {bool mono = false}) {
    if (val == null || val.trim().isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.only(bottom: 5),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 122,
            child: Text(label, style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context), fontWeight: FontWeight.w600)),
          ),
          Expanded(
            child: Text(
              val,
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.w700,
                fontFamily: mono ? 'monospace' : null,
              ),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final c = _c;
    final fullAddressParts = [c.building, c.address, c.landmark, c.zoneName ?? c.area, c.district, c.state, c.pinCode]
        .where((e) => e != null && e.trim().isNotEmpty)
        .join(', ');

    return DraggableScrollableSheet(
      expand: false,
      initialChildSize: 0.78,
      minChildSize: 0.5,
      maxChildSize: 0.94,
      builder: (context, scrollController) => SingleChildScrollView(
        controller: scrollController,
        padding: EdgeInsets.fromLTRB(20, 4, 20, MediaQuery.of(context).viewInsets.bottom + 24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Expanded(child: Text(c.fullName, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800))),
                StatusPill(label: c.status, color: AppTheme.statusColor(c.status)),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              '${c.connectionType ?? 'Optical Fiber'} • ${c.phone}${c.cafNumber != null ? ' • ${c.cafNumber}' : ''}',
              style: const TextStyle(fontSize: 12.5, color: AppTheme.cyan, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 14),

            // 0. Live Speed, Consuming Rate, Data Usage & Data Limit
            TactileCard(
              padding: const EdgeInsets.all(13),
              borderColor: AppTheme.cyan.withValues(alpha: 0.35),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  SectionEyebrow(
                    title: 'Data Usage, Limit & Live Speed',
                    badge: (c.liveLineStatus ?? c.ontOperStatus ?? c.status).toUpperCase(),
                    badgeColor: (c.liveLineStatus == 'online' || c.ontOperStatus == 'online') ? AppTheme.emerald : AppTheme.amber,
                    trailing: _loadingDetails
                        ? const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2))
                        : IconButton(
                            visualDensity: VisualDensity.compact,
                            tooltip: 'Refresh Live Speed & Usage',
                            onPressed: _fetchFullDetails,
                            icon: const Icon(Icons.refresh_rounded, size: 18),
                          ),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: AppTheme.surfaceOf(context),
                            borderRadius: BorderRadius.circular(11),
                            border: Border.all(color: AppTheme.borderOf(context)),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('Data Consumed', style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context))),
                              const SizedBox(height: 2),
                              Text(
                                '${c.dataUsedGb.toStringAsFixed(2)} GB',
                                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w900, color: AppTheme.cyan),
                              ),
                              Text(
                                c.dataCapGb != null
                                    ? 'Limit ${c.dataCapGb!.toStringAsFixed(0)} GB (${(c.remainingGb ?? 0).toStringAsFixed(1)} GB left)'
                                    : 'Unlimited Limit • Today ${c.todayUsedGb.toStringAsFixed(2)} GB',
                                style: TextStyle(fontSize: 10.5, color: AppTheme.mutedOf(context)),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: AppTheme.surfaceOf(context),
                            borderRadius: BorderRadius.circular(11),
                            border: Border.all(color: AppTheme.borderOf(context)),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('Live Speed & Traffic', style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context))),
                              const SizedBox(height: 2),
                              Text(
                                '↓${c.currentDownloadMbps.toStringAsFixed(1)} ↑${c.currentUploadMbps.toStringAsFixed(1)} Mbps',
                                style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w900, color: AppTheme.emerald),
                              ),
                              Text(
                                c.planDownloadMbps > 0
                                    ? 'Plan ${c.planDownloadMbps.toStringAsFixed(0)}/${c.planUploadMbps.toStringAsFixed(0)} Mbps'
                                    : (c.planName ?? 'Provisioned line speed'),
                                style: TextStyle(fontSize: 10.5, color: AppTheme.mutedOf(context)),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                  if (c.usagePercent != null) ...[
                    const SizedBox(height: 8),
                    ClipRRect(
                      borderRadius: BorderRadius.circular(99),
                      child: LinearProgressIndicator(
                        value: (c.usagePercent! / 100).clamp(0.0, 1.0),
                        minHeight: 6,
                        backgroundColor: AppTheme.surfaceOf(context),
                        color: c.usagePercent! > 85 ? AppTheme.crimson : AppTheme.cyan,
                      ),
                    ),
                  ],
                  const SizedBox(height: 6),
                  Text(
                    'This Month: ↓ ${c.downloadGb.toStringAsFixed(2)} GB • ↑ ${c.uploadGb.toStringAsFixed(2)} GB • Today: ${c.todayUsedGb.toStringAsFixed(2)} GB',
                    style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context)),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 10),

            // 1. Personal & KYC ID Proofs (full parity with Web KYC Form)
            TactileCard(
              padding: const EdgeInsets.all(13),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const SectionEyebrow(title: 'Personal & KYC ID Details'),
                  const SizedBox(height: 10),
                  _kv('CAF Number', c.cafNumber, mono: true),
                  _kv("Father's/Husband's", c.fathersName),
                  _kv('Date of Birth', c.dob),
                  _kv('Gender', c.gender),
                  _kv('Mobile', c.phone),
                  _kv('Alternate Mobile', c.alternateMobile),
                  _kv('Email', c.email),
                  _kv('Occupation', c.occupation),
                  _kv('Company', c.companyName),
                  _kv('Nationality', c.nationality),
                  _kv('ID Proof (POI)', c.identityProofType ?? (c.identityProofNumber != null ? 'Aadhaar / ID' : null)),
                  _kv('ID Number', c.identityProofNumber ?? c.nationalId, mono: true),
                  _kv('Address Proof (POA)', c.addressProofType),
                  _kv('POA Number', c.addressProofNumber, mono: true),
                  _kv('Happy Code', c.happyCode, mono: true),
                ],
              ),
            ),
            const SizedBox(height: 10),

            // 2. Installation & Permanent Address
            TactileCard(
              padding: const EdgeInsets.all(13),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const SectionEyebrow(title: 'Address & Location'),
                  const SizedBox(height: 10),
                  _kv('Install Address', fullAddressParts.isNotEmpty ? fullAddressParts : c.zoneName),
                  _kv('Building / House', c.building),
                  _kv('Landmark', c.landmark),
                  _kv('District / State', [c.district, c.state].where((e) => e != null && e.isNotEmpty).join(', ')),
                  _kv('PIN Code', c.pinCode),
                  _kv('GPS Coordinates', c.hasCoordinates ? '${c.coordinatesText}${c.gpsAccuracyM != null ? ' (±${c.gpsAccuracyM!.toStringAsFixed(1)}m)' : ''}' : null, mono: true),
                  const SizedBox(height: 6),
                  Row(
                    children: [
                      if (c.resolvedMapsUrl != null) ...[
                        OutlinedButton.icon(
                          style: OutlinedButton.styleFrom(
                            minimumSize: const Size(0, 36),
                            padding: const EdgeInsets.symmetric(horizontal: 10),
                          ),
                          onPressed: _openCustomerMaps,
                          icon: const Icon(Icons.map_rounded, size: 15),
                          label: const Text('Maps', style: TextStyle(fontSize: 11.5)),
                        ),
                        const SizedBox(width: 8),
                      ],
                      ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          minimumSize: const Size(0, 36),
                          padding: const EdgeInsets.symmetric(horizontal: 12),
                        ),
                        onPressed: _openCustomerGpsCapture,
                        icon: Icon(
                          c.hasCoordinates ? Icons.edit_location_alt_outlined : Icons.add_location_alt_rounded,
                          size: 16,
                        ),
                        label: Text(
                          c.hasCoordinates ? 'Update Location' : 'Add Location',
                          style: const TextStyle(fontSize: 12),
                        ),
                      ),
                    ],
                  ),
                  if (!c.permanentAddressSame)
                    _kv(
                      'Permanent Address',
                      [c.permHouseNo, c.permStreet, c.permCity, c.permDistrict, c.permState, c.permPinCode]
                          .where((e) => e != null && e.isNotEmpty)
                          .join(', '),
                    ),
                ],
              ),
            ),
            const SizedBox(height: 10),

            // 3. Plan, Hardware & Billing
            TactileCard(
              padding: const EdgeInsets.all(13),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const SectionEyebrow(title: 'Plan, Billing & Hardware'),
                  const SizedBox(height: 10),
                  _kv('Plan', c.planName != null ? '${c.planName} (₹${c.monthlyPrice.toStringAsFixed(0)}/mo)' : null),
                  _kv('Expiry / Balance', '${c.expiryDate ?? 'Not Activated'} • Bal ₹${c.balance.toStringAsFixed(2)}'),
                  _kv('Billing Name', c.billingName),
                  _kv('GST Number', c.gstNumber, mono: true),
                  if (c.installationCharges > 0 || c.securityDeposit > 0)
                    _kv('OTC / Deposit', 'Install ₹${c.installationCharges.toStringAsFixed(0)} • Deposit ₹${c.securityDeposit.toStringAsFixed(0)}'),
                  _kv('PPPoE Username', c.pppoeUsername, mono: true),
                  _kv('Static IP', c.staticIp, mono: true),
                  _kv('ONT Serial', c.ontSerial, mono: true),
                  if (c.odbCode != null) _kv('FAT / Port', '${c.odbCode} Port #${c.odbPort ?? '-'}'),
                  _kv('ONT Optical Rx', c.ontRxPower),
                  _kv('Wireless AP', c.wirelessApName),
                  _kv('Wireless Signal', c.wirelessSignal),
                ],
              ),
            ),

            if (_diag != null) ...[
              const SizedBox(height: 10),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppTheme.cyan.withValues(alpha: 0.10),
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: AppTheme.cyan.withValues(alpha: 0.3)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Live Line & Wi-Fi Diagnostics', style: TextStyle(fontWeight: FontWeight.w800, color: AppTheme.cyan)),
                    const SizedBox(height: 4),
                    if (_diag!['onu'] is Map) ...[
                      Text('ONT Rx Power: ${(_diag!['onu'] as Map)['rx_power'] ?? 'N/A'} • Tx: ${(_diag!['onu'] as Map)['tx_power'] ?? 'N/A'}'),
                      Text('FAT: ${(_diag!['onu'] as Map)['odb_code'] ?? ''} Port ${(_diag!['onu'] as Map)['odb_port'] ?? ''} • Status: ${(_diag!['onu'] as Map)['oper_status'] ?? ''}'),
                    ],
                    if (_diag!['acs'] is Map)
                      Text('TR-069 Wi-Fi 2.4G SSID: ${(_diag!['acs'] as Map)['ssid_2g'] ?? 'N/A'}'),
                  ],
                ),
              ),
            ],
            const SizedBox(height: 18),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: _loadingDiag ? null : _runDiagnostics,
                    icon: _loadingDiag
                        ? const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2))
                        : const Icon(Icons.network_check_rounded),
                    label: const Text('Live Signal'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: ElevatedButton.icon(
                    style: ElevatedButton.styleFrom(backgroundColor: AppTheme.emerald),
                    onPressed: _paying ? null : _collectPayment,
                    icon: const Icon(Icons.payment_rounded),
                    label: Text(_paying ? 'Creating...' : 'Pay / Renew Online'),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
