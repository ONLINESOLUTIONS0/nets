import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';
import '../widgets/fat_port_grid.dart';
import '../widgets/ont_probe_card.dart';
import '../widgets/qr_scanner_sheet.dart';
import 'online_payment_screen.dart';

class ActivationWizardScreen extends StatefulWidget {
  final AppState appState;
  final InstallJob? job;
  final String? initialConnectionType;

  const ActivationWizardScreen({
    super.key,
    required this.appState,
    this.job,
    this.initialConnectionType,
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

  // Step 1: Area & Connection Type + Walk-in Info
  int? _zoneId;
  late String _connectionType;
  final _nameCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _addressCtrl = TextEditingController();
  final _nationalIdCtrl = TextEditingController();
  final _installChargeCtrl = TextEditingController(text: '0');

  // Step 2A: FTTH / OLT / Primary / FAT / ONT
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

  // Step 3: Plan, Router & Credentials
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
  List<String> _warnings = [];

  @override
  void initState() {
    super.initState();
    final j = widget.job;
    _connectionType = widget.initialConnectionType ?? j?.connectionType ?? 'Optical Fiber';
    if (!['Optical Fiber', 'Wireless', 'PPPoE', 'Static'].contains(_connectionType)) {
      _connectionType = 'Optical Fiber';
    }
    _authMode = _connectionType == 'Static' ? 'static' : 'pppoe';
    _zoneId = j?.zoneId ?? widget.appState.selectedZoneId;
    if (j != null) {
      _nameCtrl.text = j.fullName;
      _phoneCtrl.text = j.phone;
      _addressCtrl.text = j.address ?? '';
      _pppoeUserCtrl.text = j.phone.replaceAll(RegExp(r'[^0-9+]'), '');
      _installChargeCtrl.text = j.installationCharges.toStringAsFixed(0);
      if (j.ontSerial != null) _serialCtrl.text = j.ontSerial!;
      if (j.installedAt != null) {
        _activatedJob = j;
      }
    }
    _loadContext(_zoneId);
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _phoneCtrl.dispose();
    _addressCtrl.dispose();
    _nationalIdCtrl.dispose();
    _installChargeCtrl.dispose();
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

  Future<void> _loadContext(int? zoneId) async {
    setState(() {
      _loadingCtx = true;
      _ctxError = null;
    });
    try {
      final ctx = await widget.appState.loadInstallContext(zoneId: zoneId, forceRefresh: true);
      if (!mounted) return;
      _ctx = ctx;
      _zoneId = zoneId ?? ctx.selectedZoneId ?? (ctx.zones.isNotEmpty ? ctx.zones.first.id : null);

      final zone = ctx.zones.where((z) => z.id == _zoneId).isNotEmpty
          ? ctx.zones.firstWhere((z) => z.id == _zoneId)
          : null;
      if (zone?.defaultVlan != null) {
        _vlanCtrl.text = zone!.defaultVlan.toString();
      }

      // Reset OLT / Primary / FAT scoped strictly to area
      _selectedOlt = ctx.olts.isNotEmpty ? ctx.olts.first : null;
      _selectedPrimary = _selectedOlt != null && _selectedOlt!.primaries.isNotEmpty
          ? _selectedOlt!.primaries.first
          : null;
      _selectedFat = null;
      _slots = [];
      _selectedPort = null;
      _probeResult = null;
      if (_selectedPrimary != null && _selectedPrimary!.fats.isNotEmpty) {
        _selectedFat = _selectedPrimary!.fats.first;
      } else if (_selectedOlt != null && _selectedOlt!.orphanFats.isNotEmpty) {
        _selectedFat = _selectedOlt!.orphanFats.first;
      }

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

  Future<void> _probeOntOnOlt() async {
    if (_selectedOlt == null) {
      _showSnack('Select an OLT first.', isError: true);
      return;
    }
    setState(() => _probingOnt = true);
    try {
      final res = await widget.appState.api.checkUnprovisionedOnt(
        oltId: _selectedOlt!.id,
        serialNumber: _serialCtrl.text.trim(),
        odbId: _selectedFat?.id,
      );
      if (mounted) {
        setState(() => _probeResult = res);
      }
    } catch (e) {
      if (mounted) _showSnack(e.toString(), isError: true);
    } finally {
      if (mounted) setState(() => _probingOnt = false);
    }
  }

  Future<void> _submitActivation() async {
    if (_zoneId == null || _selectedPlan == null) {
      _showSnack('Please select Service Area and Plan.', isError: true);
      return;
    }
    if (_connectionType == 'Optical Fiber' &&
        (_selectedOlt == null || _selectedFat == null || _selectedPort == null || _serialCtrl.text.trim().isEmpty)) {
      _showSnack('Optical Fiber needs OLT, FAT box, free Drop Port, and ONT Serial.', isError: true);
      return;
    }
    if (_connectionType == 'Wireless' && _selectedAp == null) {
      _showSnack('Wireless activation needs a Base Station / AP.', isError: true);
      return;
    }

    setState(() => _activating = true);
    try {
      final payload = <String, dynamic>{
        if (widget.job != null) 'subscriber_id': widget.job!.subscriberId,
        if (widget.job == null) ...{
          'full_name': _nameCtrl.text.trim(),
          'phone': _phoneCtrl.text.trim(),
          'address': _addressCtrl.text.trim(),
          'national_id': _nationalIdCtrl.text.trim(),
          'installation_charges': double.tryParse(_installChargeCtrl.text.trim()) ?? 0,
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
        if (_connectionType == 'Optical Fiber' || (_connectionType == 'PPPoE' && _selectedFat != null)) ...{
          'olt_id': _selectedOlt?.id,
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
      };

      final res = await widget.appState.api.activateInstall(payload);
      if (!mounted) return;
      setState(() {
        _activatedJob = InstallJob.fromJson(Map<String, dynamic>.from(res['subscriber'] as Map));
        _credentials = res['credentials'] is Map ? Map<String, dynamic>.from(res['credentials'] as Map) : null;
        _warnings = (res['warnings'] as List? ?? []).map((e) => e.toString()).toList();
        _step = 3;
      });
      _showSnack('Installation configured & activated!');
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

  bool get _needsFiberHardware => _connectionType == 'Optical Fiber' || _connectionType == 'PPPoE';

  @override
  Widget build(BuildContext context) {
    final job = _activatedJob ?? widget.job;

    return Scaffold(
      appBar: AppBar(
        title: Text(
          job != null ? 'Install: ${job.fullName}' : 'New Field Activation',
          style: const TextStyle(fontWeight: FontWeight.w800),
        ),
      ),
      body: _loadingCtx && _ctx == null
          ? const Center(child: CircularProgressIndicator())
          : _ctxError != null
              ? Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(_ctxError!, style: const TextStyle(color: AppTheme.crimson)),
                      const SizedBox(height: 10),
                      ElevatedButton(onPressed: () => _loadContext(_zoneId), child: const Text('Retry')),
                    ],
                  ),
                )
              : Column(
                  children: [
                    // Step indicator bar
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 10, 16, 8),
                      child: Row(
                        children: ['Area & Type', 'Hardware/OLT', 'Plan & Auth', 'Finish & Pay']
                            .asMap()
                            .entries
                            .map((entry) {
                          final active = _step == entry.key;
                          final done = _step > entry.key;
                          return Expanded(
                            child: GestureDetector(
                              onTap: entry.key < 3 || _activatedJob != null
                                  ? () => setState(() => _step = entry.key)
                                  : null,
                              child: Container(
                                margin: const EdgeInsets.symmetric(horizontal: 3),
                                padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 4),
                                decoration: BoxDecoration(
                                  color: active
                                      ? AppTheme.cyan
                                      : done
                                          ? AppTheme.emerald.withValues(alpha: 0.16)
                                          : Theme.of(context).cardColor,
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Text(
                                  '${entry.key + 1}. ${entry.value}',
                                  textAlign: TextAlign.center,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(
                                    fontSize: 11,
                                    fontWeight: FontWeight.w700,
                                    color: active ? Colors.white : (done ? AppTheme.emerald : null),
                                  ),
                                ),
                              ),
                            ),
                          );
                        }).toList(),
                      ),
                    ),
                    Expanded(
                      child: SingleChildScrollView(
                        padding: const EdgeInsets.fromLTRB(16, 8, 16, 30),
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
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.assignment_ind, color: AppTheme.cyan),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'KYC Job • ${widget.job!.cafNumber ?? 'New Customer'}',
                          style: const TextStyle(fontWeight: FontWeight.w800),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text('${widget.job!.fullName} (${widget.job!.phone})', style: const TextStyle(fontWeight: FontWeight.w700)),
                  Text(widget.job!.address ?? 'No address', style: const TextStyle(fontSize: 13)),
                ],
              ),
            ),
          )
        else
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Walk-in Customer Details', style: TextStyle(fontWeight: FontWeight.w800)),
                  const SizedBox(height: 10),
                  TextField(controller: _nameCtrl, decoration: const InputDecoration(labelText: 'Customer Full Name *')),
                  const SizedBox(height: 10),
                  TextField(controller: _phoneCtrl, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'Mobile Number *')),
                  const SizedBox(height: 10),
                  TextField(controller: _addressCtrl, decoration: const InputDecoration(labelText: 'Installation Address')),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: _nationalIdCtrl, decoration: const InputDecoration(labelText: 'Aadhaar / ID No'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: _installChargeCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'OTC / Install ₹'))),
                    ],
                  ),
                ],
              ),
            ),
          ),
        const SizedBox(height: 14),
        const Text('Service Area / Zone (Auto-filters OLTs & APs)', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
        const SizedBox(height: 8),
        DropdownButtonFormField<int>(
          initialValue: zones.any((z) => z.id == _zoneId) ? _zoneId : null,
          decoration: const InputDecoration(prefixIcon: Icon(Icons.location_on_outlined), labelText: 'Select Area / Zone'),
          items: zones
              .map((z) => DropdownMenuItem(value: z.id, child: Text('${z.name} (${z.code})')))
              .toList(),
          onChanged: (val) {
            if (val != null) {
              setState(() => _zoneId = val);
              _loadContext(val);
            }
          },
        ),
        const SizedBox(height: 16),
        const Text('Connection Technology', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
        const SizedBox(height: 8),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: ['Optical Fiber', 'Wireless', 'PPPoE', 'Static'].map((ct) {
            final selected = _connectionType == ct;
            return ChoiceChip(
              avatar: Icon(
                ct == 'Wireless' ? Icons.wifi_tethering : Icons.settings_input_component,
                size: 16,
                color: selected ? Colors.white : AppTheme.cyan,
              ),
              label: Text(ct),
              selected: selected,
              onSelected: (_) {
                setState(() {
                  _connectionType = ct;
                  if (ct == 'Static') _authMode = 'static';
                });
              },
            );
          }).toList(),
        ),
        const SizedBox(height: 22),
        ElevatedButton.icon(
          onPressed: () => setState(() => _step = 1),
          icon: const Icon(Icons.arrow_forward),
          label: Text(_connectionType == 'Wireless' ? 'Next: Select Tower / AP' : 'Next: Select OLT, FAT & Check ONT'),
        ),
      ],
    );
  }

  Widget _buildStep2Hardware() {
    if (_connectionType == 'Wireless') {
      final aps = _ctx?.wirelessAps ?? [];
      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          DropdownButtonFormField<WirelessAp>(
            initialValue: _selectedAp,
            decoration: const InputDecoration(
              labelText: 'Area Base Station / Wireless AP *',
              prefixIcon: Icon(Icons.cell_tower),
            ),
            items: aps
                .map((ap) => DropdownMenuItem(
                      value: ap,
                      child: Text('${ap.name} (${ap.ssid ?? ap.ipAddress})'),
                    ))
                .toList(),
            onChanged: (v) => setState(() => _selectedAp = v),
          ),
          if (aps.isEmpty)
            const Padding(
              padding: EdgeInsets.only(top: 8),
              child: Text('No Wireless AP devices registered for this area yet under Network Devices.', style: TextStyle(color: AppTheme.amber)),
            ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: TextField(
                  controller: _cpeMacCtrl,
                  textCapitalization: TextCapitalization.characters,
                  decoration: const InputDecoration(labelText: 'CPE Radio MAC Address', hintText: 'AA:BB:CC:DD:EE:FF'),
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
              Expanded(child: TextField(controller: _cpeIpCtrl, decoration: const InputDecoration(labelText: 'CPE Management IP'))),
              const SizedBox(width: 10),
              Expanded(child: TextField(controller: _wirelessSignalCtrl, decoration: const InputDecoration(labelText: 'Link Signal (dBm)'))),
            ],
          ),
          const SizedBox(height: 22),
          Row(
            children: [
              OutlinedButton(onPressed: () => setState(() => _step = 0), child: const Text('Back')),
              const SizedBox(width: 12),
              Expanded(
                child: ElevatedButton.icon(
                  onPressed: () => setState(() => _step = 2),
                  icon: const Icon(Icons.arrow_forward),
                  label: const Text('Next: Plan & Credentials'),
                ),
              ),
            ],
          ),
        ],
      );
    }

    final olts = _ctx?.olts ?? [];
    final primaries = _selectedOlt?.primaries ?? [];
    final fats = _selectedPrimary != null ? _selectedPrimary!.fats : (_selectedOlt?.orphanFats ?? []);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        DropdownButtonFormField<OltNode>(
          initialValue: _selectedOlt,
          decoration: const InputDecoration(
            labelText: 'OLT in Selected Area *',
            prefixIcon: Icon(Icons.router_outlined),
          ),
          items: olts
              .map((o) => DropdownMenuItem(value: o, child: Text('${o.name} (${o.vendor} • ${o.ipAddress})')))
              .toList(),
          onChanged: (olt) {
            setState(() {
              _selectedOlt = olt;
              _selectedPrimary = olt != null && olt.primaries.isNotEmpty ? olt.primaries.first : null;
              _selectedFat = _selectedPrimary != null && _selectedPrimary!.fats.isNotEmpty
                  ? _selectedPrimary!.fats.first
                  : (olt != null && olt.orphanFats.isNotEmpty ? olt.orphanFats.first : null);
              _slots = [];
              _selectedPort = null;
              _probeResult = null;
            });
            if (_selectedFat != null) _loadFatPorts(_selectedFat!);
          },
        ),
        if (olts.isEmpty)
          const Padding(
            padding: EdgeInsets.only(top: 8),
            child: Text('No OLTs mapped to this Area/Zone yet. Map an OLT to this zone in Admin -> OLTs.', style: TextStyle(color: AppTheme.crimson)),
          ),
        const SizedBox(height: 12),
        if (primaries.isNotEmpty)
          DropdownButtonFormField<PrimarySplitter>(
            initialValue: _selectedPrimary,
            decoration: const InputDecoration(
              labelText: 'Primary Splitter (1:N)',
              prefixIcon: Icon(Icons.account_tree_outlined),
            ),
            items: primaries
                .map((p) => DropdownMenuItem(value: p, child: Text('${p.code} (${p.ponPort ?? 'PON'}) • ${p.fats.length} FATs')))
                .toList(),
            onChanged: (prim) {
              setState(() {
                _selectedPrimary = prim;
                _selectedFat = prim != null && prim.fats.isNotEmpty ? prim.fats.first : null;
                _slots = [];
                _selectedPort = null;
              });
              if (_selectedFat != null) _loadFatPorts(_selectedFat!);
            },
          ),
        const SizedBox(height: 12),
        DropdownButtonFormField<FatBox>(
          initialValue: fats.any((f) => f.id == _selectedFat?.id) ? _selectedFat : null,
          decoration: const InputDecoration(
            labelText: 'FAT / Secondary Splitter Box *',
            prefixIcon: Icon(Icons.hub_outlined),
          ),
          items: fats
              .map((f) => DropdownMenuItem(value: f, child: Text('${f.code} (${f.freePorts}/${f.totalPorts} free) • ${f.ponPort ?? ''}')))
              .toList(),
          onChanged: (fat) {
            setState(() => _selectedFat = fat);
            if (fat != null) _loadFatPorts(fat);
          },
        ),
        if (_selectedFat != null) ...[
          const SizedBox(height: 12),
          FatPortGrid(
            fat: _selectedFat!,
            slots: _slots,
            selectedPort: _selectedPort,
            loading: _loadingSlots,
            onSelectPort: (p) => setState(() => _selectedPort = p),
          ),
        ],
        const SizedBox(height: 16),

        // ONT Serial Entry + QR Scanner + Live OLT Verification Button
        Row(
          children: [
            Expanded(
              child: TextField(
                controller: _serialCtrl,
                textCapitalization: TextCapitalization.characters,
                decoration: InputDecoration(
                  labelText: _needsFiberHardware ? 'ONT Serial Number *' : 'ONT Serial (Optional)',
                  hintText: 'ALCLF1A2B3C4',
                  prefixIcon: const Icon(Icons.memory),
                ),
              ),
            ),
            const SizedBox(width: 6),
            IconButton.filledTonal(
              tooltip: 'Scan ONT Barcode',
              onPressed: () async {
                final scanned = await QrScannerSheet.open(context, title: 'Scan ONT Serial Number');
                if (scanned != null) {
                  setState(() => _serialCtrl.text = scanned);
                  _probeOntOnOlt();
                }
              },
              icon: const Icon(Icons.qr_code_scanner),
            ),
            const SizedBox(width: 6),
            ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: AppTheme.emerald, minimumSize: const Size(86, 52)),
              onPressed: _probingOnt ? null : _probeOntOnOlt,
              child: const Text('Check OLT'),
            ),
          ],
        ),
        const SizedBox(height: 10),
        if (_selectedOlt != null)
          OntProbeCard(
            olt: _selectedOlt!,
            result: _probeResult,
            loading: _probingOnt,
            onRefreshProbe: _probeOntOnOlt,
            onPickUnprovisioned: (u) {
              setState(() => _serialCtrl.text = u.serialNumber);
              _probeOntOnOlt();
            },
          ),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(child: TextField(controller: _vlanCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Service VLAN'))),
            const SizedBox(width: 10),
            Expanded(
              child: DropdownButtonFormField<String>(
                initialValue: _wanMode,
                decoration: const InputDecoration(labelText: 'ONT WAN Mode'),
                items: ['PPPoE', 'DHCP', 'Static'].map((m) => DropdownMenuItem(value: m, child: Text(m))).toList(),
                onChanged: (v) {
                  if (v != null) setState(() => _wanMode = v);
                },
              ),
            ),
          ],
        ),
        const SizedBox(height: 22),
        Row(
          children: [
            OutlinedButton(onPressed: () => setState(() => _step = 0), child: const Text('Back')),
            const SizedBox(width: 12),
            Expanded(
              child: ElevatedButton.icon(
                onPressed: () => setState(() => _step = 2),
                icon: const Icon(Icons.arrow_forward),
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

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        DropdownButtonFormField<PlanOption>(
          initialValue: _selectedPlan,
          decoration: const InputDecoration(labelText: 'Internet Plan *', prefixIcon: Icon(Icons.speed)),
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
          decoration: const InputDecoration(labelText: 'MikroTik / NAS Router', prefixIcon: Icon(Icons.dns)),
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
                    : const Icon(Icons.check_circle_outline),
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
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Row(
                  children: [
                    Icon(Icons.check_circle, color: AppTheme.emerald, size: 26),
                    SizedBox(width: 10),
                    Expanded(
                      child: Text('Installation Provisioned', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                if (j != null) Text('Customer: ${j.fullName} (${j.phone})'),
                if (_credentials?['pppoe_username'] != null)
                  Text('PPPoE: ${_credentials!['pppoe_username']} / ${_credentials!['pppoe_password'] ?? ''}',
                      style: const TextStyle(fontFamily: 'monospace', color: AppTheme.cyan, fontWeight: FontWeight.w700)),
                if (j?.odbCode != null) Text('FAT Port: ${j!.odbCode} Port #${j.odbPort} (${j.ontSerial ?? ''})'),
                for (final w in _warnings)
                  Padding(
                    padding: const EdgeInsets.only(top: 6),
                    child: Text('• $w', style: const TextStyle(color: AppTheme.amber, fontSize: 12)),
                  ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 14),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  isPaid ? 'Payment Status: PAID' : 'Online Payment Collection',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: isPaid ? AppTheme.emerald : AppTheme.cyan,
                  ),
                ),
                const SizedBox(height: 8),
                Text('Plan: ${j?.planName ?? _selectedPlan?.planName ?? 'Selected Plan'}'),
                Text('Payable Total: ₹${total.toStringAsFixed(2)}', style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
                const SizedBox(height: 14),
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
                    icon: const Icon(Icons.done_all),
                    label: const Text('Done — Return to Dashboard'),
                  ),
              ],
            ),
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
