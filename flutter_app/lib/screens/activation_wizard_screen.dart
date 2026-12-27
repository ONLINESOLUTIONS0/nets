import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../core/validators.dart';
import '../models/engineer_models.dart';
import '../services/precision_location_service.dart';
import '../state/app_state.dart';
import '../widgets/fat_port_grid.dart';
import '../widgets/native_ui.dart';
import '../widgets/ont_probe_card.dart';
import '../widgets/precision_gps_sheet.dart';
import '../widgets/qr_scanner_sheet.dart';
import 'customers_screen.dart';
import 'online_payment_screen.dart';

class ActivationWizardScreen extends StatefulWidget {
  final AppState appState;
  final InstallJob? job;
  final LeadItem? initialLead;
  final String? initialConnectionType;
  final PrecisionLocationService? locationService;

  const ActivationWizardScreen({
    super.key,
    required this.appState,
    this.job,
    this.initialLead,
    this.initialConnectionType,
    this.locationService,
  });

  @override
  State<ActivationWizardScreen> createState() => _ActivationWizardScreenState();
}

class _ActivationWizardScreenState extends State<ActivationWizardScreen> {
  int _step = 0;
  bool _loadingCtx = true;
  bool _loadingSlots = false;
  bool _probingOnt = false;
  bool _activating = false;
  bool _creatingOrder = false;

  InstallContext? _ctx;
  String? _ctxError;

  // Step 1: Customer Details, Area & Connection Technology (Strictly Optical Fiber or Wireless)
  int? _zoneId;
  late String _connectionType;
  bool _showExtraKyc = false;
  final _nameCtrl = TextEditingController();
  final _fatherCtrl = TextEditingController();
  final _dobCtrl = TextEditingController();
  String? _gender;
  final _phoneCtrl = TextEditingController();
  final _altPhoneCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();
  final _buildingCtrl = TextEditingController();
  final _addressCtrl = TextEditingController();
  final _landmarkCtrl = TextEditingController();
  final _districtCtrl = TextEditingController();
  final _stateCtrl = TextEditingController();
  final _pinCtrl = TextEditingController();
  final _gpsCtrl = TextEditingController();
  double? _lockedLat;
  double? _lockedLng;
  double? _lockedAccuracyM;
  String _idProofType = 'Aadhaar';
  final _nationalIdCtrl = TextEditingController();
  String _poaType = '';
  final _poaNumberCtrl = TextEditingController();
  final _billingNameCtrl = TextEditingController();
  final _gstCtrl = TextEditingController();
  final _installChargeCtrl = TextEditingController(text: '0');
  final _depositCtrl = TextEditingController(text: '0');

  // Step 2A: FTTH / OLT -> Primary -> Empty FAT -> Free Port -> ONT Probe
  bool _includeAllOlts = true;
  OltNode? _selectedOlt;
  PrimarySplitter? _selectedPrimary;
  FatBox? _selectedFat;
  List<FatSlot> _slots = [];
  int? _selectedPort;
  final _serialCtrl = TextEditingController();
  OntProbeResult? _probeResult;
  final _vlanCtrl = TextEditingController(text: '100');
  String _wanMode = 'PPPoE';

  // Step 2B: Wireless
  WirelessAp? _selectedAp;
  final _cpeMacCtrl = TextEditingController();
  final _cpeIpCtrl = TextEditingController();
  final _wirelessSignalCtrl = TextEditingController(text: '-55 dBm');

  // Step 3: Plan, Router & Auth Mode (PPPoE / Static IP)
  PlanOption? _selectedPlan;
  RouterOption? _selectedRouter;
  String _authMode = 'pppoe';
  final _pppoeUserCtrl = TextEditingController();
  final _pppoePassCtrl = TextEditingController();
  final _staticIpCtrl = TextEditingController();
  final _happyCodeCtrl = TextEditingController();
  final _notesCtrl = TextEditingController();

  // Step 4: Activation Output
  InstallJob? _activatedJob;
  Map<String, dynamic>? _credentials;
  Map<String, dynamic>? _oltResult;
  List<String> _warnings = [];

  @override
  void initState() {
    super.initState();
    final j = widget.job;
    final l = widget.initialLead;
    final rawType = widget.initialConnectionType ?? l?.connectionType ?? j?.connectionType ?? 'Optical Fiber';
    _connectionType = rawType == 'Wireless' ? 'Wireless' : 'Optical Fiber';
    _authMode = rawType == 'Static' ? 'static' : 'pppoe';
    _wanMode = _authMode == 'static' ? 'Static' : 'PPPoE';
    _zoneId = l?.zoneId ?? j?.zoneId ?? widget.appState.selectedZoneId;
    if (j != null) {
      _nameCtrl.text = j.fullName;
      _phoneCtrl.text = j.phone;
      _addressCtrl.text = j.address ?? '';
      _pppoeUserCtrl.text = j.phone.replaceAll(RegExp(r'[^0-9+]'), '');
      _installChargeCtrl.text = j.installationCharges.toStringAsFixed(0);
      if ((j.gpsCoordinates ?? '').trim().isNotEmpty) _gpsCtrl.text = j.gpsCoordinates!.trim();
      _lockedLat = j.latitude;
      _lockedLng = j.longitude;
      _lockedAccuracyM = j.gpsAccuracyM;
      if (j.ontSerial != null) _serialCtrl.text = j.ontSerial!;
      if (j.installedAt != null) {
        _activatedJob = j;
      }
    } else if (l != null) {
      _nameCtrl.text = l.fullName;
      _phoneCtrl.text = l.phone;
      _emailCtrl.text = l.email ?? '';
      _addressCtrl.text = l.address;
      _pinCtrl.text = l.pinCode ?? '';
      _notesCtrl.text = l.notes ?? '';
      _pppoeUserCtrl.text = l.phone.replaceAll(RegExp(r'[^0-9+]'), '');
    }
    _loadContext(_zoneId);
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _fatherCtrl.dispose();
    _dobCtrl.dispose();
    _phoneCtrl.dispose();
    _altPhoneCtrl.dispose();
    _emailCtrl.dispose();
    _buildingCtrl.dispose();
    _addressCtrl.dispose();
    _landmarkCtrl.dispose();
    _districtCtrl.dispose();
    _stateCtrl.dispose();
    _pinCtrl.dispose();
    _gpsCtrl.dispose();
    _nationalIdCtrl.dispose();
    _poaNumberCtrl.dispose();
    _billingNameCtrl.dispose();
    _gstCtrl.dispose();
    _installChargeCtrl.dispose();
    _depositCtrl.dispose();
    _serialCtrl.dispose();
    _vlanCtrl.dispose();
    _cpeMacCtrl.dispose();
    _cpeIpCtrl.dispose();
    _wirelessSignalCtrl.dispose();
    _pppoeUserCtrl.dispose();
    _pppoePassCtrl.dispose();
    _staticIpCtrl.dispose();
    _happyCodeCtrl.dispose();
    _notesCtrl.dispose();
    super.dispose();
  }

  List<FatBox> _allFatsForSelection(OltNode? olt, PrimarySplitter? prim) {
    if (prim != null) return prim.fats;
    return olt?.orphanFats ?? const [];
  }

  List<FatBox> _emptyFatsForSelection(OltNode? olt, PrimarySplitter? prim) {
    return _allFatsForSelection(olt, prim).where((f) => f.freePorts > 0).toList();
  }

  Future<void> _loadContext(int? zoneId) async {
    setState(() {
      _loadingCtx = true;
      _ctxError = null;
    });
    try {
      final ctx = await widget.appState.loadInstallContext(
        zoneId: zoneId,
        includeAllOlts: _includeAllOlts,
        forceRefresh: true,
      );
      if (!mounted) return;
      _ctx = ctx;
      _zoneId = zoneId ?? ctx.selectedZoneId ?? (ctx.zones.isNotEmpty ? ctx.zones.first.id : null);

      final zone = ctx.zones.where((z) => z.id == _zoneId).isNotEmpty
          ? ctx.zones.firstWhere((z) => z.id == _zoneId)
          : null;
      if (zone?.defaultVlan != null) {
        _vlanCtrl.text = zone!.defaultVlan.toString();
      }

      if (ctx.olts.isEmpty) {
        _selectedOlt = null;
      } else if (_zoneId != null && ctx.olts.any((o) => o.zoneId == _zoneId)) {
        _selectedOlt = ctx.olts.firstWhere((o) => o.zoneId == _zoneId);
      } else {
        _selectedOlt = ctx.olts.first;
      }
      _selectedPrimary = _selectedOlt != null && _selectedOlt!.primaries.isNotEmpty
          ? _selectedOlt!.primaries.first
          : null;

      final emptyFats = _emptyFatsForSelection(_selectedOlt, _selectedPrimary);
      _selectedFat = emptyFats.isNotEmpty ? emptyFats.first : null;
      _slots = [];
      _selectedPort = null;
      _probeResult = null;

      _selectedAp = ctx.wirelessAps.isNotEmpty ? ctx.wirelessAps.first : null;
      _selectedPlan = widget.job?.planId != null && ctx.plans.any((p) => p.id == widget.job!.planId)
          ? ctx.plans.firstWhere((p) => p.id == widget.job!.planId)
          : (ctx.plans.isNotEmpty ? ctx.plans.first : null);
      _selectedRouter = ctx.routers.isNotEmpty ? ctx.routers.first : null;

      setState(() {});
      if (_selectedFat != null) {
        await _loadFatPorts(_selectedFat!);
      }
    } catch (e) {
      if (mounted) setState(() => _ctxError = e.toString());
    } finally {
      if (mounted) setState(() => _loadingCtx = false);
    }
  }

  Future<void> _selectOlt(OltNode? olt) async {
    final prim = olt != null && olt.primaries.isNotEmpty ? olt.primaries.first : null;
    final emptyFats = _emptyFatsForSelection(olt, prim);
    setState(() {
      _selectedOlt = olt;
      _selectedPrimary = prim;
      _selectedFat = emptyFats.isNotEmpty ? emptyFats.first : null;
      _slots = [];
      _selectedPort = null;
      _probeResult = null;
    });
    if (_selectedFat != null) {
      await _loadFatPorts(_selectedFat!);
    }
    if (_selectedOlt != null && _step == 1 && _connectionType == 'Optical Fiber') {
      await _probeOntOnOlt(silent: true);
    }
  }

  Future<void> _selectPrimary(PrimarySplitter? prim) async {
    final emptyFats = _emptyFatsForSelection(_selectedOlt, prim);
    setState(() {
      _selectedPrimary = prim;
      _selectedFat = emptyFats.isNotEmpty ? emptyFats.first : null;
      _slots = [];
      _selectedPort = null;
      _probeResult = null;
    });
    if (_selectedFat != null) {
      await _loadFatPorts(_selectedFat!);
    }
    if (_selectedOlt != null && _connectionType == 'Optical Fiber') {
      await _probeOntOnOlt(silent: true);
    }
  }

  Future<void> _loadFatPorts(FatBox fat) async {
    setState(() {
      _loadingSlots = true;
      _selectedPort = null;
    });
    try {
      final list = await widget.appState.api.fatPorts(fat.id);
      if (!mounted) return;
      setState(() {
        _slots = list;
        final freeSlot = list.where((s) => s.state == 'free');
        if (freeSlot.isNotEmpty) _selectedPort = freeSlot.first.port;
      });
    } catch (e) {
      if (mounted) _showSnack(e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _loadingSlots = false);
    }
  }

  Future<void> _probeOntOnOlt({bool silent = false}) async {
    if (_selectedOlt == null) {
      if (!silent) _showSnack('Select an OLT first.', isError: true);
      return;
    }
    setState(() => _probingOnt = true);
    try {
      final res = await widget.appState.api.checkUnprovisionedOnt(
        oltId: _selectedOlt!.id,
        serialNumber: _serialCtrl.text.trim(),
        primaryId: _selectedPrimary?.id,
        odbId: _selectedFat?.id,
        ponPort: _selectedPrimary?.ponPort ?? _selectedFat?.ponPort,
      );
      if (mounted) {
        setState(() => _probeResult = res);
      }
    } catch (e) {
      if (mounted && !silent) _showSnack(e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _probingOnt = false);
    }
  }

  void _advanceFromStep1() {
    if (widget.job == null) {
      final nameErr = FormValidators.fullName(_nameCtrl.text);
      if (nameErr != null) {
        _showSnack(nameErr, isError: true);
        return;
      }
      final phoneErr = FormValidators.phone(_phoneCtrl.text, label: 'Mobile number');
      if (phoneErr != null) {
        _showSnack(phoneErr, isError: true);
        return;
      }
      if (_showExtraKyc) {
        final checks = <String?>[
          FormValidators.phone(_altPhoneCtrl.text, required: false, label: 'Alternate mobile'),
          FormValidators.email(_emailCtrl.text, required: false, label: 'Email address'),
          FormValidators.pinCode(_pinCtrl.text, required: false, label: 'PIN code'),
          if (_nationalIdCtrl.text.trim().isNotEmpty)
            FormValidators.identityNumber(
              _nationalIdCtrl.text,
              _idProofType,
              required: false,
              label: 'Identity number',
            ),
          if (_poaNumberCtrl.text.trim().isNotEmpty)
            FormValidators.identityNumber(
              _poaNumberCtrl.text,
              _poaType.isNotEmpty ? _poaType : _idProofType,
              required: false,
              label: 'Address proof number',
            ),
          FormValidators.gst(_gstCtrl.text),
        ];
        for (final err in checks) {
          if (err != null) {
            _showSnack(err, isError: true);
            return;
          }
        }
      }
      if (_pppoeUserCtrl.text.trim().isEmpty) {
        _pppoeUserCtrl.text = FormValidators.normalizePhone(_phoneCtrl.text);
      }
    }
    setState(() => _step = 1);
    if (_connectionType == 'Optical Fiber' && _selectedOlt != null && _probeResult == null) {
      _probeOntOnOlt(silent: true);
    }
  }

  void _advanceFromStep2() {
    if (_connectionType == 'Optical Fiber') {
      if (_selectedOlt == null || _selectedFat == null || _selectedPort == null || _serialCtrl.text.trim().isEmpty) {
        _showSnack('Select OLT, Primary, empty FAT, free Port, and ONT Serial to provision.', isError: true);
        return;
      }
      if (_probeResult?.matchState == 'wrong_pon_port') {
        _showSnack('ONT is on a different PON port than the selected Primary! Match Primary & ONT first.', isError: true);
        return;
      }
    } else if (_selectedAp == null) {
      _showSnack('Select a Wireless Base Station / AP first.', isError: true);
      return;
    }
    setState(() => _step = 2);
  }

  Future<void> _submitActivation() async {
    if (_zoneId == null || _selectedPlan == null) {
      _showSnack('Please select Service Area and Plan.', isError: true);
      return;
    }
    if (_connectionType == 'Optical Fiber' &&
        (_selectedOlt == null || _selectedFat == null || _selectedPort == null || _serialCtrl.text.trim().isEmpty)) {
      _showSnack('Optical Fiber needs OLT, Primary, Empty FAT box, free Drop Port, and ONT Serial.', isError: true);
      return;
    }
    if (_connectionType == 'Wireless' && _selectedAp == null) {
      _showSnack('Wireless activation needs a Base Station / AP.', isError: true);
      return;
    }

    if (widget.job == null) {
      final checks = <String?>[
        FormValidators.fullName(_nameCtrl.text),
        FormValidators.phone(_phoneCtrl.text, label: 'Mobile number'),
        FormValidators.phone(_altPhoneCtrl.text, required: false, label: 'Alternate mobile'),
        FormValidators.email(_emailCtrl.text, required: false, label: 'Email address'),
        FormValidators.pinCode(_pinCtrl.text, required: false, label: 'PIN code'),
        if (_nationalIdCtrl.text.trim().isNotEmpty)
          FormValidators.identityNumber(_nationalIdCtrl.text, _idProofType, required: false),
        if (_poaNumberCtrl.text.trim().isNotEmpty)
          FormValidators.identityNumber(
            _poaNumberCtrl.text,
            _poaType.isNotEmpty ? _poaType : _idProofType,
            required: false,
          ),
        FormValidators.gst(_gstCtrl.text),
      ];
      for (final err in checks) {
        if (err != null) {
          _showSnack(err, isError: true);
          return;
        }
      }
    }
    if (_connectionType == 'Optical Fiber') {
      final serialErr = FormValidators.ontSerial(_serialCtrl.text);
      if (serialErr != null) {
        _showSnack(serialErr, isError: true);
        return;
      }
    }

    setState(() => _activating = true);
    try {
      final payload = <String, dynamic>{
        if (widget.job != null) 'subscriber_id': widget.job!.subscriberId,
        if (widget.initialLead != null) 'lead_id': widget.initialLead!.id,
        if (widget.job == null) ...{
          'full_name': _nameCtrl.text.trim(),
          if (_fatherCtrl.text.trim().isNotEmpty) 'fathers_name': _fatherCtrl.text.trim(),
          if (_dobCtrl.text.trim().isNotEmpty) 'dob': _dobCtrl.text.trim(),
          if (_gender != null && _gender!.isNotEmpty) 'gender': _gender,
          'phone': FormValidators.normalizePhone(_phoneCtrl.text),
          if (_altPhoneCtrl.text.trim().isNotEmpty) 'alternate_mobile': FormValidators.normalizePhone(_altPhoneCtrl.text),
          if (_emailCtrl.text.trim().isNotEmpty) 'email': _emailCtrl.text.trim(),
          if (_buildingCtrl.text.trim().isNotEmpty) 'building': _buildingCtrl.text.trim(),
          'address': _addressCtrl.text.trim(),
          if (_landmarkCtrl.text.trim().isNotEmpty) 'landmark': _landmarkCtrl.text.trim(),
          if (_districtCtrl.text.trim().isNotEmpty) 'district': _districtCtrl.text.trim(),
          if (_stateCtrl.text.trim().isNotEmpty) 'state': _stateCtrl.text.trim(),
          if (_pinCtrl.text.trim().isNotEmpty) 'pin_code': _pinCtrl.text.trim(),
          'identity_proof_type': _idProofType,
          'national_id': _nationalIdCtrl.text.trim(),
          if (_poaType.isNotEmpty) 'address_proof_type': _poaType,
          if (_poaNumberCtrl.text.trim().isNotEmpty) 'address_proof_number': _poaNumberCtrl.text.trim(),
          if (_billingNameCtrl.text.trim().isNotEmpty) 'billing_name': _billingNameCtrl.text.trim(),
          if (_gstCtrl.text.trim().isNotEmpty) 'gst_number': _gstCtrl.text.trim(),
          'installation_charges': double.tryParse(_installChargeCtrl.text.trim()) ?? 0,
          'security_deposit': double.tryParse(_depositCtrl.text.trim()) ?? 0,
        },
        'zone_id': _zoneId,
        'connection_type': _connectionType,
        'plan_id': _selectedPlan!.id,
        if (_selectedRouter != null) 'mikrotik_id': _selectedRouter!.id,
        'auth_mode': _authMode,
        if (_authMode == 'pppoe') ...{
          'pppoe_username': _pppoeUserCtrl.text.trim(),
          if (_pppoePassCtrl.text.trim().isNotEmpty) 'pppoe_password': _pppoePassCtrl.text.trim(),
        } else ...{
          if (_staticIpCtrl.text.trim().isNotEmpty) 'static_ip': _staticIpCtrl.text.trim(),
        },
        if (_connectionType == 'Optical Fiber') ...{
          'olt_id': _selectedOlt?.id,
          if (_selectedPrimary != null) 'primary_id': _selectedPrimary!.id,
          'odb_id': _selectedFat?.id,
          'odb_port': _selectedPort,
          'serial_number': _serialCtrl.text.trim(),
          'vlan': int.tryParse(_vlanCtrl.text.trim()) ?? 100,
          'wan_mode': _wanMode,
        },
        if (_connectionType == 'Wireless') ...{
          'wireless_ap_id': _selectedAp?.id,
          if (_cpeMacCtrl.text.trim().isNotEmpty) 'wireless_cpe_mac': _cpeMacCtrl.text.trim(),
          if (_cpeIpCtrl.text.trim().isNotEmpty) 'wireless_cpe_ip': _cpeIpCtrl.text.trim(),
          if (_wirelessSignalCtrl.text.trim().isNotEmpty) 'wireless_signal': _wirelessSignalCtrl.text.trim(),
        },
        if (_happyCodeCtrl.text.trim().isNotEmpty) 'happy_code': _happyCodeCtrl.text.trim(),
        if (_notesCtrl.text.trim().isNotEmpty) 'installation_notes': _notesCtrl.text.trim(),
        if (_gpsCtrl.text.trim().isNotEmpty) 'gps_coordinates': _gpsCtrl.text.trim(),
        if (_lockedLat != null) 'latitude': _lockedLat,
        if (_lockedLng != null) 'longitude': _lockedLng,
        if (_lockedAccuracyM != null) 'gps_accuracy_m': _lockedAccuracyM,
      };

      final res = await widget.appState.api.activateInstall(payload);
      if (!mounted) return;
      setState(() {
        _activatedJob = InstallJob.fromJson(Map<String, dynamic>.from(res['subscriber'] as Map));
        _credentials = res['credentials'] is Map ? Map<String, dynamic>.from(res['credentials'] as Map) : null;
        _oltResult = res['olt_result'] is Map ? Map<String, dynamic>.from(res['olt_result'] as Map) : null;
        _warnings = (res['warnings'] as List? ?? []).map((e) => e.toString()).toList();
        _step = 3;
      });
      _showSnack('Installation configured & provisioned!');
    } catch (e) {
      if (mounted) _showSnack(e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _activating = false);
    }
  }

  Future<void> _collectOnlinePayment() async {
    final targetJob = _activatedJob ?? widget.job;
    if (targetJob == null) return;
    setState(() => _creatingOrder = true);
    try {
      final order = await widget.appState.api.createPaymentOrder(
        subscriberId: targetJob.subscriberId,
        planId: _selectedPlan?.id ?? targetJob.planId,
        includeInstallation: true,
        purpose: 'installation',
      );
      if (!mounted) return;
      final paid = await Navigator.push<bool>(
        context,
        MaterialPageRoute(
          builder: (_) => OnlinePaymentScreen(appState: widget.appState, order: order),
        ),
      );
      if (paid == true && mounted) {
        final detail = await widget.appState.api.customerDetail(targetJob.subscriberId);
        setState(() {
          _activatedJob = InstallJob.fromJson(Map<String, dynamic>.from(detail['customer'] as Map));
        });
        _showSnack('Online Payment verified! Customer active.');
      }
    } catch (e) {
      if (mounted) _showSnack(e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _creatingOrder = false);
    }
  }

  void _showSnack(String msg, {bool isError = false}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: isError ? AppTheme.crimson : AppTheme.emerald,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final job = _activatedJob ?? widget.job;

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              job != null ? 'Install: ${job.fullName}' : 'New Field Activation',
              style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 17),
            ),
            Text(
              'Step ${_step + 1} of 4 • ${_connectionType == 'Wireless' ? 'Wireless' : 'Optical Fiber'}',
              style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
            ),
          ],
        ),
        actions: [
          if (_ctx != null)
            Padding(
              padding: const EdgeInsets.only(right: 12),
              child: StatusPill(
                label: _ctx!.oltWriteMode == 'live' ? 'LIVE OLT' : 'DRY RUN',
                color: _ctx!.oltWriteMode == 'live' ? AppTheme.emerald : AppTheme.amber,
              ),
            ),
        ],
      ),
      body: _loadingCtx && _ctx == null
          ? const Center(child: CircularProgressIndicator())
          : _ctxError != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_ctxError!, textAlign: TextAlign.center, style: const TextStyle(color: AppTheme.crimson)),
                        const SizedBox(height: 12),
                        ElevatedButton(onPressed: () => _loadContext(_zoneId), child: const Text('Retry')),
                      ],
                    ),
                  ),
                )
              : Column(
                  children: [
                    // Native pill step progress bar
                    Container(
                      padding: const EdgeInsets.fromLTRB(16, 6, 16, 10),
                      decoration: BoxDecoration(
                        color: AppTheme.surfaceOf(context),
                        border: Border(bottom: BorderSide(color: AppTheme.borderOf(context))),
                      ),
                      child: Row(
                        children: ['Customer', 'Hardware', 'Plan & Auth', 'Activate']
                            .asMap()
                            .entries
                            .map((entry) {
                          final active = _step == entry.key;
                          final done = _step > entry.key;
                          return Expanded(
                            child: GestureDetector(
                              onTap: (entry.key < _step) || (entry.key == 3 && _activatedJob != null)
                                  ? () => setState(() => _step = entry.key)
                                  : null,
                              child: AnimatedContainer(
                                duration: const Duration(milliseconds: 180),
                                margin: const EdgeInsets.symmetric(horizontal: 3),
                                padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 4),
                                decoration: BoxDecoration(
                                  gradient: active ? AppTheme.accentGradient : null,
                                  color: active
                                      ? null
                                      : done
                                          ? AppTheme.emerald.withValues(alpha: 0.14)
                                          : AppTheme.cardOf(context),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: active
                                        ? AppTheme.cyan
                                        : done
                                            ? AppTheme.emerald.withValues(alpha: 0.45)
                                            : AppTheme.borderOf(context),
                                  ),
                                ),
                                child: Row(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    if (done) ...[
                                      const Icon(Icons.check_circle_rounded, size: 13, color: AppTheme.emerald),
                                      const SizedBox(width: 3),
                                    ],
                                    Flexible(
                                      child: Text(
                                        '${entry.key + 1}. ${entry.value}',
                                        textAlign: TextAlign.center,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w800,
                                          color: active ? Colors.white : (done ? AppTheme.emerald : AppTheme.mutedOf(context)),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          );
                        }).toList(),
                      ),
                    ),
                    Expanded(
                      child: SingleChildScrollView(
                        padding: const EdgeInsets.fromLTRB(16, 14, 16, 32),
                        child: _buildCurrentStep(),
                      ),
                    ),
                  ],
                ),
    );
  }

  Widget _buildCurrentStep() {
    switch (_step) {
      case 0:
        return _buildStep1AreaAndType();
      case 1:
        return _buildStep2Hardware();
      case 2:
        return _buildStep3PlanAndAuth();
      default:
        return _buildStep4FinishAndPay();
    }
  }

  Widget _buildStep1AreaAndType() {
    final zones = _ctx?.zones ?? [];
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (widget.job != null)
          TactileCard(
            borderColor: AppTheme.cyan.withValues(alpha: 0.45),
            gradient: AppTheme.heroGradient,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(8),
                      decoration: BoxDecoration(
                        color: AppTheme.cyan.withValues(alpha: 0.2),
                        borderRadius: BorderRadius.circular(11),
                      ),
                      child: const Icon(Icons.assignment_ind_rounded, color: Colors.white, size: 20),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        'KYC Job • ${widget.job!.cafNumber ?? 'New Customer'}',
                        style: const TextStyle(fontWeight: FontWeight.w800, color: Colors.white, fontSize: 13.5),
                      ),
                    ),
                    StatusPill(label: widget.job!.status, color: AppTheme.amber),
                  ],
                ),
                const SizedBox(height: 10),
                Text(
                  '${widget.job!.fullName} • ${widget.job!.phone}',
                  style: const TextStyle(fontWeight: FontWeight.w800, color: Colors.white, fontSize: 15.5),
                ),
                const SizedBox(height: 4),
                Text(
                  widget.job!.address ?? 'No address provided',
                  style: TextStyle(fontSize: 12.5, color: Colors.blueGrey.shade100),
                ),
              ],
            ),
          )
        else
          TactileCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SectionEyebrow(
                  title: 'Customer & KYC Details',
                  trailing: TextButton.icon(
                    style: TextButton.styleFrom(visualDensity: VisualDensity.compact),
                    onPressed: () => setState(() => _showExtraKyc = !_showExtraKyc),
                    icon: Icon(_showExtraKyc ? Icons.expand_less : Icons.expand_more, size: 17),
                    label: Text(_showExtraKyc ? 'Basic Fields' : 'All KYC Fields', style: const TextStyle(fontSize: 11.5)),
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _nameCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Customer Full Name *',
                    prefixIcon: Icon(Icons.person_outline_rounded),
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _phoneCtrl,
                  keyboardType: TextInputType.phone,
                  decoration: const InputDecoration(
                    labelText: 'Mobile Number *',
                    prefixIcon: Icon(Icons.phone_outlined),
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _addressCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Installation Address',
                    prefixIcon: Icon(Icons.home_outlined),
                  ),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      flex: 2,
                      child: DropdownButtonFormField<String>(
                        initialValue: _idProofType,
                        decoration: const InputDecoration(labelText: 'ID Proof Type'),
                        items: const [
                          DropdownMenuItem(value: 'Aadhaar', child: Text('Aadhaar')),
                          DropdownMenuItem(value: 'PAN', child: Text('PAN')),
                          DropdownMenuItem(value: 'Passport', child: Text('Passport')),
                          DropdownMenuItem(value: 'Voter ID', child: Text('Voter ID')),
                          DropdownMenuItem(value: 'Driving Licence', child: Text('Driving Licence')),
                        ],
                        onChanged: (v) => setState(() => _idProofType = v ?? 'Aadhaar'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      flex: 3,
                      child: TextField(
                        controller: _nationalIdCtrl,
                        decoration: const InputDecoration(labelText: 'Aadhaar / ID No'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _installChargeCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'OTC / Install ₹'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _depositCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Security Deposit ₹'),
                      ),
                    ),
                  ],
                ),
                if (_showExtraKyc) ...[
                  const Divider(height: 22),
                  TextField(
                    controller: _fatherCtrl,
                    decoration: const InputDecoration(labelText: "Father's / Husband's Name"),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: _dobCtrl, decoration: const InputDecoration(labelText: 'Date of Birth (YYYY-MM-DD)'))),
                      const SizedBox(width: 10),
                      Expanded(
                        child: DropdownButtonFormField<String?>(
                          initialValue: _gender,
                          decoration: const InputDecoration(labelText: 'Gender'),
                          items: const [
                            DropdownMenuItem(value: null, child: Text('Select')),
                            DropdownMenuItem(value: 'Male', child: Text('Male')),
                            DropdownMenuItem(value: 'Female', child: Text('Female')),
                            DropdownMenuItem(value: 'Other', child: Text('Other')),
                          ],
                          onChanged: (v) => setState(() => _gender = v),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: _altPhoneCtrl, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'Alternate Mobile'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: _emailCtrl, keyboardType: TextInputType.emailAddress, decoration: const InputDecoration(labelText: 'Email Address'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: _buildingCtrl, decoration: const InputDecoration(labelText: 'Building / House No.'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: _landmarkCtrl, decoration: const InputDecoration(labelText: 'Landmark'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: _districtCtrl, decoration: const InputDecoration(labelText: 'District'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: _stateCtrl, decoration: const InputDecoration(labelText: 'State'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: _pinCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'PIN Code'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: _poaType,
                          decoration: const InputDecoration(labelText: 'Address Proof (POA)'),
                          items: const [
                            DropdownMenuItem(value: '', child: Text('Same as POI')),
                            DropdownMenuItem(value: 'Aadhaar', child: Text('Aadhaar')),
                            DropdownMenuItem(value: 'Electricity Bill', child: Text('Electricity Bill')),
                            DropdownMenuItem(value: 'Rent Agreement', child: Text('Rent Agreement')),
                          ],
                          onChanged: (v) => setState(() => _poaType = v ?? ''),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: _poaNumberCtrl, decoration: const InputDecoration(labelText: 'POA Document No'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: _billingNameCtrl, decoration: const InputDecoration(labelText: 'Billing Name'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: _gstCtrl, decoration: const InputDecoration(labelText: 'GST Number'))),
                    ],
                  ),
                ],
              ],
            ),
          ),
        const SizedBox(height: 16),
        const SectionEyebrow(title: 'Service Area / Zone'),
        const SizedBox(height: 8),
        DropdownButtonFormField<int>(
          initialValue: zones.any((z) => z.id == _zoneId) ? _zoneId : null,
          decoration: const InputDecoration(
            prefixIcon: Icon(Icons.location_on_outlined),
            labelText: 'Select Area / Zone *',
          ),
          items: zones.map((z) => DropdownMenuItem(value: z.id, child: Text('${z.name} (${z.code})'))).toList(),
          onChanged: (val) {
            if (val != null) {
              setState(() => _zoneId = val);
              _loadContext(val);
            }
          },
        ),
        const SizedBox(height: 14),
        const SectionEyebrow(title: 'Customer Google Coordinates (≤ 4m Target)'),
        const SizedBox(height: 8),
        TextField(
          controller: _gpsCtrl,
          decoration: InputDecoration(
            prefixIcon: Icon(
              _lockedAccuracyM != null ? Icons.gps_fixed_rounded : Icons.place_outlined,
              color: _lockedAccuracyM != null ? AppTheme.emerald : AppTheme.cyan,
            ),
            labelText: 'Customer GPS Coordinates (Google Maps)',
            hintText: 'Tap target icon to auto-lock (≤ 4.0m)',
            suffixIcon: IconButton(
              tooltip: 'Auto Lock Customer GPS (≤ 4.0m)',
              icon: Icon(
                Icons.my_location_rounded,
                color: _lockedAccuracyM != null ? AppTheme.emerald : AppTheme.cyan,
              ),
              onPressed: () async {
                final res = await PrecisionGpsSheet.open<PrecisionGpsLockResult>(
                  context,
                  title: 'Lock Customer Google Coordinates',
                  subtitle: 'Automatic Google GPS • Target ≤ 4.0m accuracy',
                  showLandmarkField: false,
                  locationService: widget.locationService,
                  onComplete: (r) async => r,
                );
                if (res != null && mounted) {
                  setState(() {
                    _gpsCtrl.text = res.coordinatesText;
                    _lockedLat = res.latitude;
                    _lockedLng = res.longitude;
                    _lockedAccuracyM = res.accuracyMeters;
                  });
                }
              },
            ),
          ),
        ),
        const SizedBox(height: 18),
        const SectionEyebrow(title: 'Connection Technology'),
        const SizedBox(height: 8),
        ConnectionTechToggle(
          selected: _connectionType,
          onChanged: (ct) => setState(() => _connectionType = ct),
        ),
        const SizedBox(height: 24),
        ElevatedButton.icon(
          onPressed: _advanceFromStep1,
          icon: const Icon(Icons.arrow_forward_rounded),
          label: Text(_connectionType == 'Wireless' ? 'Next: Select Tower / AP' : 'Next: Select OLT, FAT & Check ONT'),
        ),
      ],
    );
  }

  Widget _buildStep2Hardware() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Always show Fiber vs Wireless switch FIRST at the top of Hardware configuration
        TactileCard(
          padding: const EdgeInsets.all(12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const SectionEyebrow(title: 'Select Network Technology'),
              const SizedBox(height: 8),
              ConnectionTechToggle(
                selected: _connectionType,
                compact: true,
                onChanged: (ct) {
                  setState(() => _connectionType = ct);
                  if (ct == 'Optical Fiber' && _selectedOlt != null && _probeResult == null) {
                    _probeOntOnOlt(silent: true);
                  }
                },
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        if (_connectionType == 'Wireless') _buildWirelessHardwareSection() else _buildFiberHardwareSection(),
      ],
    );
  }

  Widget _buildWirelessHardwareSection() {
    final aps = _ctx?.wirelessAps ?? [];
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        TactileCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SectionEyebrow(
                title: 'Area Base Station / Wireless AP',
                badge: '${aps.length} APs Listed',
                badgeColor: AppTheme.indigo,
              ),
              const SizedBox(height: 10),
              if (aps.isEmpty)
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: AppTheme.amber.withValues(alpha: 0.10),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: AppTheme.amber.withValues(alpha: 0.4)),
                  ),
                  child: const Row(
                    children: [
                      Icon(Icons.warning_amber_rounded, color: AppTheme.amber, size: 18),
                      SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'No Wireless AP devices registered for this area yet under Web Device List.',
                          style: TextStyle(color: AppTheme.amber, fontSize: 12.5, fontWeight: FontWeight.w600),
                        ),
                      ),
                    ],
                  ),
                )
              else
                ...aps.map((ap) {
                  final selected = _selectedAp?.id == ap.id;
                  final online = ap.status.toLowerCase() == 'online';
                  return Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: InkWell(
                      borderRadius: BorderRadius.circular(14),
                      onTap: () => setState(() => _selectedAp = ap),
                      child: AnimatedContainer(
                        duration: const Duration(milliseconds: 160),
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
                        decoration: BoxDecoration(
                          color: selected
                              ? AppTheme.indigo.withValues(alpha: 0.16)
                              : AppTheme.surfaceOf(context),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: selected ? AppTheme.indigo : AppTheme.borderOf(context),
                            width: selected ? 1.8 : 1,
                          ),
                        ),
                        child: Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.all(9),
                              decoration: BoxDecoration(
                                color: (selected ? AppTheme.indigo : AppTheme.cyan).withValues(alpha: 0.16),
                                borderRadius: BorderRadius.circular(11),
                              ),
                              child: Icon(
                                Icons.cell_tower_rounded,
                                color: selected ? AppTheme.indigo : AppTheme.cyan,
                                size: 20,
                              ),
                            ),
                            const SizedBox(width: 11),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      Expanded(
                                        child: Text(
                                          ap.name,
                                          style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5),
                                        ),
                                      ),
                                      Container(
                                        width: 8,
                                        height: 8,
                                        decoration: BoxDecoration(
                                          color: online ? AppTheme.emerald : AppTheme.amber,
                                          shape: BoxShape.circle,
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 3),
                                  Text(
                                    '${ap.ssid != null && ap.ssid!.isNotEmpty ? 'SSID: ${ap.ssid} • ' : ''}'
                                    '${ap.frequency != null && ap.frequency!.isNotEmpty ? '${ap.frequency} • ' : ''}'
                                    '${ap.ipAddress}'
                                    '${ap.location != null && ap.location!.isNotEmpty ? ' • ${ap.location}' : ''}',
                                    style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: 8),
                            Icon(
                              selected ? Icons.check_circle_rounded : Icons.radio_button_unchecked_rounded,
                              color: selected ? AppTheme.indigo : AppTheme.mutedOf(context),
                              size: 20,
                            ),
                          ],
                        ),
                      ),
                    ),
                  );
                }),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _cpeMacCtrl,
                      textCapitalization: TextCapitalization.characters,
                      decoration: const InputDecoration(
                        labelText: 'CPE Radio MAC Address',
                        hintText: 'AA:BB:CC:DD:EE:FF',
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  IconButton.filledTonal(
                    onPressed: () async {
                      final scanned = await QrScannerSheet.open(context, title: 'Scan Wireless CPE MAC');
                      if (scanned != null) setState(() => _cpeMacCtrl.text = scanned);
                    },
                    icon: const Icon(Icons.qr_code_scanner),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _cpeIpCtrl,
                      decoration: const InputDecoration(labelText: 'CPE Management IP'),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: TextField(
                      controller: _wirelessSignalCtrl,
                      decoration: const InputDecoration(labelText: 'Link Signal (dBm)'),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 22),
        Row(
          children: [
            OutlinedButton(onPressed: () => setState(() => _step = 0), child: const Text('Back')),
            const SizedBox(width: 12),
            Expanded(
              child: ElevatedButton.icon(
                onPressed: _advanceFromStep2,
                icon: const Icon(Icons.arrow_forward_rounded),
                label: const Text('Next: Plan & Credentials'),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildFiberHardwareSection() {
    final olts = _ctx?.olts ?? [];
    final primaries = _selectedOlt?.primaries ?? [];
    final allFatsForPrim = _allFatsForSelection(_selectedOlt, _selectedPrimary);
    final emptyFats = _emptyFatsForSelection(_selectedOlt, _selectedPrimary);
    final hiddenFullCount = allFatsForPrim.length - emptyFats.length;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // 1. OLT & Primary Number Card
        TactileCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SectionEyebrow(
                title: '1. OLT (${olts.length}) & Primary Splitter',
                badge: (_selectedOlt?.status ?? 'NO OLT').toUpperCase(),
                badgeColor: _selectedOlt?.status == 'online' ? AppTheme.emerald : AppTheme.cyan,
                trailing: (_ctx?.zones.length ?? 0) > 1 || olts.length > 1
                    ? InkWell(
                        onTap: () {
                          setState(() => _includeAllOlts = !_includeAllOlts);
                          _loadContext(_zoneId);
                        },
                        child: Text(
                          _includeAllOlts ? 'Showing All OLTs' : 'Show All OLTs',
                          style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: AppTheme.cyan),
                        ),
                      )
                    : null,
              ),
              const SizedBox(height: 12),
              DropdownButtonFormField<OltNode>(
                initialValue: olts.any((o) => o.id == _selectedOlt?.id) ? _selectedOlt : null,
                isExpanded: true,
                decoration: const InputDecoration(
                  labelText: 'Select OLT (Multiple Supported) *',
                  prefixIcon: Icon(Icons.router_outlined),
                ),
                items: olts.map((o) {
                  final areaTag = (o.district != null && o.district!.isNotEmpty)
                      ? o.district!
                      : (o.zoneName ?? '');
                  return DropdownMenuItem(
                    value: o,
                    child: Row(
                      children: [
                        Expanded(
                          child: Text(
                            o.name,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        if (areaTag.isNotEmpty) ...[
                          const SizedBox(width: 6),
                          Text(
                            areaTag,
                            style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context)),
                          ),
                        ],
                      ],
                    ),
                  );
                }).toList(),
                onChanged: _selectOlt,
              ),
              if (olts.isEmpty)
                const Padding(
                  padding: EdgeInsets.only(top: 10),
                  child: Text(
                    'No OLT is mapped to this Zone yet. Ask NOC admin to assign this Zone to an OLT.',
                    style: TextStyle(color: AppTheme.amber, fontSize: 12.5, fontWeight: FontWeight.w600),
                  ),
                ),
              if (primaries.isNotEmpty) ...[
                const SizedBox(height: 12),
                DropdownButtonFormField<PrimarySplitter>(
                  initialValue: primaries.any((p) => p.id == _selectedPrimary?.id) ? _selectedPrimary : null,
                  isExpanded: true,
                  decoration: const InputDecoration(
                    labelText: 'Primary Number (1:N) *',
                    prefixIcon: Icon(Icons.account_tree_outlined),
                  ),
                  items: primaries.map((p) {
                    final freeFatCnt = p.fats.where((f) => f.freePorts > 0).length;
                    final ponTag = p.ponPortNumber != null ? 'PON #${p.ponPortNumber} • ' : '';
                    return DropdownMenuItem(
                      value: p,
                      child: Text(
                        '$ponTag${p.code} (${p.ponPort ?? 'PON'}) • $freeFatCnt/${p.fatsCount} FATs • ${p.connectedCustomersCount} Cust',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    );
                  }).toList(),
                  onChanged: _selectPrimary,
                ),
              ],
            ],
          ),
        ),
        const SizedBox(height: 14),

        // 2. Empty FAT Boxes directly under chosen Primary + Drop Ports
        TactileCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SectionEyebrow(
                title: _selectedPrimary != null
                    ? '2. Empty FATs on ${_selectedPrimary!.code}'
                    : '2. Empty FAT Boxes',
                badge: '${emptyFats.length} Available',
                badgeColor: emptyFats.isNotEmpty ? AppTheme.emerald : AppTheme.amber,
                trailing: hiddenFullCount > 0
                    ? Text(
                        '$hiddenFullCount full hidden',
                        style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context)),
                      )
                    : null,
              ),
              const SizedBox(height: 12),
              if (emptyFats.isEmpty)
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: AppTheme.amber.withValues(alpha: 0.10),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: AppTheme.amber.withValues(alpha: 0.4)),
                  ),
                  child: const Row(
                    children: [
                      Icon(Icons.warning_amber_rounded, color: AppTheme.amber, size: 18),
                      SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'No empty FAT boxes available under this Primary splitter. Choose another Primary with free ports.',
                          style: TextStyle(color: AppTheme.amber, fontSize: 12.5, fontWeight: FontWeight.w600),
                        ),
                      ),
                    ],
                  ),
                )
              else ...[
                if (emptyFats.isNotEmpty) ...[
                  SizedBox(
                    height: 62,
                    child: ListView.separated(
                      scrollDirection: Axis.horizontal,
                      itemCount: emptyFats.length,
                      separatorBuilder: (_, _) => const SizedBox(width: 8),
                      itemBuilder: (context, idx) {
                        final fat = emptyFats[idx];
                        final selected = _selectedFat?.id == fat.id;
                        return InkWell(
                          borderRadius: BorderRadius.circular(14),
                          onTap: () {
                            setState(() => _selectedFat = fat);
                            _loadFatPorts(fat);
                          },
                          child: AnimatedContainer(
                            duration: const Duration(milliseconds: 160),
                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                            decoration: BoxDecoration(
                              color: selected ? AppTheme.cyan.withValues(alpha: 0.16) : AppTheme.surfaceOf(context),
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(
                                color: selected ? AppTheme.cyan : AppTheme.borderOf(context),
                                width: selected ? 1.7 : 1,
                              ),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Text(
                                  fat.code,
                                  style: TextStyle(
                                    fontWeight: FontWeight.w800,
                                    fontSize: 13,
                                    color: selected ? AppTheme.cyan : AppTheme.textOf(context),
                                  ),
                                ),
                                Text(
                                  '${fat.freePorts}/${fat.totalPorts} free • ${fat.ponPort ?? ''}',
                                  style: TextStyle(fontSize: 10.5, color: AppTheme.mutedOf(context)),
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
                  ),
                  const SizedBox(height: 12),
                ],
                DropdownButtonFormField<FatBox>(
                  initialValue: emptyFats.any((f) => f.id == _selectedFat?.id) ? _selectedFat : null,
                  decoration: const InputDecoration(
                    labelText: 'Empty FAT / Secondary Splitter *',
                    prefixIcon: Icon(Icons.hub_outlined),
                  ),
                  items: emptyFats
                      .map((f) => DropdownMenuItem(
                            value: f,
                            child: Text('${f.code} (${f.freePorts}/${f.totalPorts} free) • ${f.ponPort ?? ''}'),
                          ))
                      .toList(),
                  onChanged: (fat) {
                    setState(() => _selectedFat = fat);
                    if (fat != null) _loadFatPorts(fat);
                  },
                ),
              ],
            ],
          ),
        ),

        if (_selectedFat != null) ...[
          const SizedBox(height: 14),
          FatPortGrid(
            fat: _selectedFat!,
            slots: _slots,
            selectedPort: _selectedPort,
            loading: _loadingSlots,
            onSelectPort: (p) => setState(() => _selectedPort = p),
            onOpenCustomer: (slot) => CustomerDetailSheet.open(
              context,
              appState: widget.appState,
              subscriberId: slot.subscriberId,
              initialName: slot.subscriberName,
              initialPhone: slot.subscriberPhone,
            ),
          ),
        ],
        const SizedBox(height: 14),

        // 3. Unprovisioned ONTs on Selected Primary + Provisioning Parameters
        TactileCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SectionEyebrow(
                title: _selectedPrimary != null
                    ? '3. Unprovisioned ONT on ${_selectedPrimary!.code}'
                    : '3. Customer ONT Verification',
                badge: _selectedPrimary?.ponPort,
                badgeColor: AppTheme.emerald,
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _serialCtrl,
                      textCapitalization: TextCapitalization.characters,
                      decoration: const InputDecoration(
                        labelText: 'ONT Serial Number *',
                        hintText: 'ALCLxxxx or 414C434Cxxxx',
                        prefixIcon: Icon(Icons.qr_code_2_outlined),
                      ),
                    ),
                  ),
                  const SizedBox(width: 6),
                  IconButton.filledTonal(
                    tooltip: 'Scan ONT Barcode',
                    onPressed: () async {
                      final code = await QrScannerSheet.open(context, title: 'Scan ONT Serial / Barcode');
                      if (code != null) {
                        setState(() => _serialCtrl.text = code);
                        _probeOntOnOlt();
                      }
                    },
                    icon: const Icon(Icons.qr_code_scanner),
                  ),
                  const SizedBox(width: 6),
                  ElevatedButton(
                    style: ElevatedButton.styleFrom(backgroundColor: AppTheme.emerald, minimumSize: const Size(90, 50)),
                    onPressed: _probingOnt ? null : () => _probeOntOnOlt(),
                    child: const Text('Check OLT'),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              if (_selectedOlt != null)
                OntProbeCard(
                  olt: _selectedOlt!,
                  primary: _selectedPrimary,
                  selectedSerial: _serialCtrl.text,
                  result: _probeResult,
                  loading: _probingOnt,
                  onRefreshProbe: () => _probeOntOnOlt(),
                  onPickUnprovisioned: (u) {
                    setState(() => _serialCtrl.text = u.serialNumber);
                    _probeOntOnOlt();
                  },
                ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _vlanCtrl,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(labelText: 'VLAN ID'),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: DropdownButtonFormField<String>(
                      initialValue: _wanMode,
                      decoration: const InputDecoration(labelText: 'WAN Mode'),
                      items: ['PPPoE', 'Bridge', 'Static']
                          .map((m) => DropdownMenuItem(value: m, child: Text(m)))
                          .toList(),
                      onChanged: (v) => setState(() => _wanMode = v ?? 'PPPoE'),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 22),
        Row(
          children: [
            OutlinedButton(onPressed: () => setState(() => _step = 0), child: const Text('Back')),
            const SizedBox(width: 12),
            Expanded(
              child: ElevatedButton.icon(
                onPressed: _advanceFromStep2,
                icon: const Icon(Icons.arrow_forward_rounded),
                label: const Text('Next: Plan & Credentials'),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildStep3PlanAndAuth() {
    final plans = _ctx?.plans ?? [];
    final routers = _ctx?.routers ?? [];
    final customerName = widget.job?.fullName ?? (_nameCtrl.text.trim().isEmpty ? 'Walk-in Customer' : _nameCtrl.text.trim());

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        TactileCard(
          borderColor: AppTheme.cyan.withValues(alpha: 0.4),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SectionEyebrow(
                title: 'Provisioning Summary',
                badge: _connectionType,
                badgeColor: _connectionType == 'Wireless' ? AppTheme.indigo : AppTheme.cyan,
              ),
              const SizedBox(height: 8),
              Text(customerName, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
              const SizedBox(height: 4),
              if (_connectionType == 'Optical Fiber')
                Text(
                  '${_selectedOlt?.name ?? 'OLT'} • ${_selectedPrimary?.code ?? 'Primary'} (${_selectedPrimary?.ponPort ?? ''}) • '
                  'FAT ${_selectedFat?.code ?? '-'} P${_selectedPort ?? '-'} • ONT ${_serialCtrl.text.trim()} • VLAN ${_vlanCtrl.text.trim()}',
                  style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                )
              else
                Text(
                  'AP ${_selectedAp?.name ?? '-'} • MAC ${_cpeMacCtrl.text.trim().isEmpty ? 'Auto' : _cpeMacCtrl.text.trim()}',
                  style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        TactileCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const SectionEyebrow(title: 'Plan & Router Authentication'),
              const SizedBox(height: 12),
              DropdownButtonFormField<PlanOption>(
                initialValue: _selectedPlan,
                decoration: const InputDecoration(labelText: 'Internet Plan *', prefixIcon: Icon(Icons.speed_rounded)),
                items: plans
                    .map((p) => DropdownMenuItem(
                          value: p,
                          child: Text('${p.planName} (${p.downloadMbps.toInt()}M • ₹${p.totalPrice.toStringAsFixed(0)} incl GST)'),
                        ))
                    .toList(),
                onChanged: (p) => setState(() => _selectedPlan = p),
              ),
              const SizedBox(height: 12),
              DropdownButtonFormField<RouterOption>(
                initialValue: _selectedRouter,
                decoration: const InputDecoration(labelText: 'MikroTik / NAS Router', prefixIcon: Icon(Icons.dns_outlined)),
                items: routers.map((r) => DropdownMenuItem(value: r, child: Text('${r.name} (${r.ipAddress})'))).toList(),
                onChanged: (r) => setState(() => _selectedRouter = r),
              ),
              const SizedBox(height: 14),
              SegmentedButton<String>(
                segments: const [
                  ButtonSegment(value: 'pppoe', label: Text('PPPoE Credentials')),
                  ButtonSegment(value: 'static', label: Text('Static IP')),
                ],
                selected: {_authMode},
                onSelectionChanged: (v) => setState(() => _authMode = v.first),
              ),
              const SizedBox(height: 12),
              if (_authMode == 'pppoe') ...[
                TextField(
                  controller: _pppoeUserCtrl,
                  decoration: const InputDecoration(labelText: 'PPPoE Username (blank = auto from phone)'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _pppoePassCtrl,
                  decoration: const InputDecoration(labelText: 'PPPoE Password (blank = auto generate)'),
                ),
              ] else
                TextField(
                  controller: _staticIpCtrl,
                  decoration: const InputDecoration(labelText: 'Static IP Address'),
                ),
              const SizedBox(height: 12),
              TextField(
                controller: _happyCodeCtrl,
                keyboardType: TextInputType.number,
                decoration: const InputDecoration(
                  labelText: 'Customer Happy Code OTP (Optional)',
                  prefixIcon: Icon(Icons.verified_user_outlined),
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: _notesCtrl,
                maxLines: 2,
                decoration: const InputDecoration(labelText: 'Installer Notes / Fiber Drop Distance'),
              ),
            ],
          ),
        ),
        const SizedBox(height: 22),
        Row(
          children: [
            OutlinedButton(onPressed: () => setState(() => _step = 1), child: const Text('Back')),
            const SizedBox(width: 12),
            Expanded(
              child: ElevatedButton.icon(
                style: ElevatedButton.styleFrom(backgroundColor: AppTheme.emerald),
                onPressed: _activating ? null : _submitActivation,
                icon: _activating
                    ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                    : const Icon(Icons.check_circle_outline_rounded),
                label: Text(_activating ? 'Provisioning...' : 'Activate Customer Now'),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildStep4FinishAndPay() {
    final j = _activatedJob ?? widget.job;
    final total = j?.totalPayable ?? (_selectedPlan?.totalPrice ?? 0);
    final isPaid = j?.paymentStatus == 'paid';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        TactileCard(
          borderColor: AppTheme.emerald.withValues(alpha: 0.5),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: AppTheme.emerald.withValues(alpha: 0.16),
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: const Icon(Icons.check_circle_rounded, color: AppTheme.emerald, size: 26),
                  ),
                  const SizedBox(width: 12),
                  const Expanded(
                    child: Text('Installation Provisioned', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              if (j != null)
                Text('Customer: ${j.fullName} (${j.phone})', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
              if (j?.odbCode != null) ...[
                const SizedBox(height: 6),
                Text('FAT Port: ${j!.odbCode} Port #${j.odbPort} • ONT ${j.ontSerial ?? ''}'),
              ],
              if (_oltResult != null) ...[
                const SizedBox(height: 6),
                Text(
                  'OLT Provisioned: ${_oltResult!['olt_name'] ?? _selectedOlt?.name ?? 'OLT'} • '
                  '${_oltResult!['pon_port'] ?? ''} • ONT #${_oltResult!['ont_id'] ?? '?'} • '
                  'VLAN ${_oltResult!['vlan'] ?? ''}'
                  '${_oltResult!['dry_run'] == true ? ' (Dry-Run)' : ''}',
                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: AppTheme.cyan),
                ),
              ],
              if (_credentials?['pppoe_username'] != null) ...[
                const SizedBox(height: 10),
                InkWell(
                  borderRadius: BorderRadius.circular(12),
                  onTap: () {
                    Clipboard.setData(
                      ClipboardData(text: '${_credentials!['pppoe_username']} / ${_credentials!['pppoe_password'] ?? ''}'),
                    );
                    _showSnack('PPPoE credentials copied.');
                  },
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    decoration: BoxDecoration(
                      color: AppTheme.cyan.withValues(alpha: 0.10),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: AppTheme.cyan.withValues(alpha: 0.3)),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: Text(
                            'PPPoE: ${_credentials!['pppoe_username']} / ${_credentials!['pppoe_password'] ?? ''}',
                            style: const TextStyle(fontFamily: 'monospace', color: AppTheme.cyan, fontWeight: FontWeight.w800),
                          ),
                        ),
                        const Icon(Icons.copy_rounded, size: 16, color: AppTheme.cyan),
                      ],
                    ),
                  ),
                ),
              ],
              for (final w in _warnings)
                Padding(
                  padding: const EdgeInsets.only(top: 8),
                  child: Text('• $w', style: const TextStyle(color: AppTheme.amber, fontSize: 12, fontWeight: FontWeight.w600)),
                ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        TactileCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    isPaid ? 'Payment Status: PAID' : 'Online Payment Collection',
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                      color: isPaid ? AppTheme.emerald : AppTheme.cyan,
                    ),
                  ),
                  StatusPill(
                    label: isPaid ? 'PAID' : 'DUE',
                    color: isPaid ? AppTheme.emerald : AppTheme.amber,
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text('Plan: ${j?.planName ?? _selectedPlan?.planName ?? 'Selected Plan'}'),
              const SizedBox(height: 4),
              Text('Payable Total: ₹${total.toStringAsFixed(2)}', style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
              const SizedBox(height: 16),
              if (!isPaid)
                ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF2563EB)),
                  onPressed: _creatingOrder ? null : _collectOnlinePayment,
                  icon: _creatingOrder
                      ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : const Icon(Icons.payment_rounded),
                  label: Text(_creatingOrder ? 'Opening Checkout...' : 'Collect Online Payment (Razorpay / UPI)'),
                )
              else
                ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(backgroundColor: AppTheme.emerald),
                  onPressed: () => Navigator.pop(context, true),
                  icon: const Icon(Icons.done_all_rounded),
                  label: const Text('Done — Return to Dashboard'),
                ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        OutlinedButton(
          onPressed: () => Navigator.pop(context, true),
          child: const Text('Close & Finish'),
        ),
      ],
    );
  }
}
