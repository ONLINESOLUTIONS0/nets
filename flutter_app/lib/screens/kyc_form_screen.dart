import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../core/validators.dart';
import '../models/engineer_models.dart';
import '../services/precision_location_service.dart';
import '../state/app_state.dart';
import '../widgets/native_ui.dart';
import '../widgets/precision_gps_sheet.dart';

class KycFormScreen extends StatefulWidget {
  final AppState appState;
  final LeadItem? initialLead;
  final PrecisionLocationService? locationService;

  const KycFormScreen({
    super.key,
    required this.appState,
    this.initialLead,
    this.locationService,
  });

  @override
  State<KycFormScreen> createState() => _KycFormScreenState();
}

class _KycFormScreenState extends State<KycFormScreen> {
  final _formKey = GlobalKey<FormState>();

  // Personal Information (mirrors web kyc/create)
  final _nameCtrl = TextEditingController();
  final _fatherCtrl = TextEditingController();
  final _dobCtrl = TextEditingController();
  String? _gender;
  final _nationalityCtrl = TextEditingController(text: 'Indian');
  final _occupationCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _altPhoneCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();
  final _companyCtrl = TextEditingController();

  // Installation Address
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

  // Permanent Address
  bool _permSame = true;
  final _permHouseCtrl = TextEditingController();
  final _permStreetCtrl = TextEditingController();
  final _permCityCtrl = TextEditingController();
  final _permDistrictCtrl = TextEditingController();
  final _permStateCtrl = TextEditingController();
  final _permPinCtrl = TextEditingController();

  // Document Proofs (POI / POA)
  String _idProofType = 'Aadhaar';
  final _idNumberCtrl = TextEditingController();
  String _poaType = '';
  final _poaNumberCtrl = TextEditingController();

  // Service, Plan & Billing
  int? _zoneId;
  String _connectionType = 'Optical Fiber';
  PlanOption? _selectedPlan;
  List<PlanOption> _plans = [];
  final _billingNameCtrl = TextEditingController();
  final _gstCtrl = TextEditingController();
  final _otcCtrl = TextEditingController(text: '0');
  final _depositCtrl = TextEditingController(text: '0');
  final _notesCtrl = TextEditingController();

  // Declarations
  bool _agreedTerms = true;
  bool _consentVerification = true;
  bool _consentNotifications = true;

  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    final l = widget.initialLead;
    _zoneId = l?.zoneId ??
        widget.appState.selectedZoneId ??
        (widget.appState.availableZones.isNotEmpty ? widget.appState.availableZones.first.id : null);
    if (l != null) {
      _nameCtrl.text = l.fullName;
      _phoneCtrl.text = l.phone;
      _emailCtrl.text = l.email ?? '';
      _addressCtrl.text = l.address;
      _pinCtrl.text = l.pinCode ?? '';
      _notesCtrl.text = l.notes ?? '';
      _connectionType = l.connectionType == 'Wireless' ? 'Wireless' : 'Optical Fiber';
    }
    _loadPlans();
  }

  Future<void> _loadPlans() async {
    try {
      final ctx = await widget.appState.loadInstallContext(zoneId: _zoneId);
      if (mounted) {
        setState(() {
          _plans = ctx.plans;
          if (_selectedPlan == null && _plans.isNotEmpty) {
            _selectedPlan = _plans.first;
          }
        });
      }
    } catch (_) {}
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _fatherCtrl.dispose();
    _dobCtrl.dispose();
    _nationalityCtrl.dispose();
    _occupationCtrl.dispose();
    _phoneCtrl.dispose();
    _altPhoneCtrl.dispose();
    _emailCtrl.dispose();
    _companyCtrl.dispose();
    _buildingCtrl.dispose();
    _addressCtrl.dispose();
    _landmarkCtrl.dispose();
    _districtCtrl.dispose();
    _stateCtrl.dispose();
    _pinCtrl.dispose();
    _gpsCtrl.dispose();
    _permHouseCtrl.dispose();
    _permStreetCtrl.dispose();
    _permCityCtrl.dispose();
    _permDistrictCtrl.dispose();
    _permStateCtrl.dispose();
    _permPinCtrl.dispose();
    _idNumberCtrl.dispose();
    _poaNumberCtrl.dispose();
    _billingNameCtrl.dispose();
    _gstCtrl.dispose();
    _otcCtrl.dispose();
    _depositCtrl.dispose();
    _notesCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate() || _zoneId == null) return;
    if (!_agreedTerms || !_consentVerification) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Please accept Terms & Identity Verification consent.'),
          backgroundColor: AppTheme.crimson,
        ),
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      final job = await widget.appState.api.submitKyc({
        if (widget.initialLead != null) 'lead_id': widget.initialLead!.id,
        'zone_id': _zoneId,
        'connection_type': _connectionType,
        if (_selectedPlan != null) 'plan_id': _selectedPlan!.id,
        'full_name': _nameCtrl.text.trim(),
        if (_fatherCtrl.text.trim().isNotEmpty) 'fathers_name': _fatherCtrl.text.trim(),
        if (_dobCtrl.text.trim().isNotEmpty) 'dob': _dobCtrl.text.trim(),
        if (_gender != null && _gender!.isNotEmpty) 'gender': _gender,
        if (_nationalityCtrl.text.trim().isNotEmpty) 'nationality': _nationalityCtrl.text.trim(),
        if (_occupationCtrl.text.trim().isNotEmpty) 'occupation': _occupationCtrl.text.trim(),
        'phone': _phoneCtrl.text.trim(),
        if (_altPhoneCtrl.text.trim().isNotEmpty) 'alternate_mobile': _altPhoneCtrl.text.trim(),
        if (_emailCtrl.text.trim().isNotEmpty) 'email': _emailCtrl.text.trim(),
        if (_companyCtrl.text.trim().isNotEmpty) 'company_name': _companyCtrl.text.trim(),
        if (_buildingCtrl.text.trim().isNotEmpty) 'building': _buildingCtrl.text.trim(),
        if (_addressCtrl.text.trim().isNotEmpty) 'address': _addressCtrl.text.trim(),
        if (_landmarkCtrl.text.trim().isNotEmpty) 'landmark': _landmarkCtrl.text.trim(),
        if (_districtCtrl.text.trim().isNotEmpty) 'district': _districtCtrl.text.trim(),
        if (_stateCtrl.text.trim().isNotEmpty) 'state': _stateCtrl.text.trim(),
        if (_pinCtrl.text.trim().isNotEmpty) 'pin_code': _pinCtrl.text.trim(),
        if (_gpsCtrl.text.trim().isNotEmpty) 'gps_coordinates': _gpsCtrl.text.trim(),
        if (_lockedLat != null) 'latitude': _lockedLat,
        if (_lockedLng != null) 'longitude': _lockedLng,
        if (_lockedAccuracyM != null) 'gps_accuracy_m': _lockedAccuracyM,
        'permanent_address_same': _permSame,
        if (!_permSame) ...{
          if (_permHouseCtrl.text.trim().isNotEmpty) 'perm_house_no': _permHouseCtrl.text.trim(),
          if (_permStreetCtrl.text.trim().isNotEmpty) 'perm_street': _permStreetCtrl.text.trim(),
          if (_permCityCtrl.text.trim().isNotEmpty) 'perm_city': _permCityCtrl.text.trim(),
          if (_permDistrictCtrl.text.trim().isNotEmpty) 'perm_district': _permDistrictCtrl.text.trim(),
          if (_permStateCtrl.text.trim().isNotEmpty) 'perm_state': _permStateCtrl.text.trim(),
          if (_permPinCtrl.text.trim().isNotEmpty) 'perm_pin_code': _permPinCtrl.text.trim(),
        },
        'identity_proof_type': _idProofType,
        'national_id': _idNumberCtrl.text.trim(),
        if (_poaType.isNotEmpty) 'address_proof_type': _poaType,
        if (_poaNumberCtrl.text.trim().isNotEmpty) 'address_proof_number': _poaNumberCtrl.text.trim(),
        if (_billingNameCtrl.text.trim().isNotEmpty) 'billing_name': _billingNameCtrl.text.trim(),
        if (_gstCtrl.text.trim().isNotEmpty) 'gst_number': _gstCtrl.text.trim(),
        'installation_charges': double.tryParse(_otcCtrl.text.trim()) ?? 0,
        'security_deposit': double.tryParse(_depositCtrl.text.trim()) ?? 0,
        if (_notesCtrl.text.trim().isNotEmpty) 'notes': _notesCtrl.text.trim(),
        'agreed_terms': _agreedTerms,
        'consent_verification': _consentVerification,
        'consent_notifications': _consentNotifications,
      });
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('KYC registered & queued!'), backgroundColor: AppTheme.emerald),
        );
        Navigator.pop(context, job);
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
        );
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final zones = widget.appState.availableZones;

    return Scaffold(
      appBar: AppBar(title: const Text('Customer KYC Registration')),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
          children: [
            // 1. Area & Service Type
            TactileCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SectionEyebrow(title: '1. Area, Technology & Plan'),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<int>(
                    initialValue: _zoneId,
                    decoration: const InputDecoration(
                      labelText: 'Service Area / Zone *',
                      prefixIcon: Icon(Icons.location_on_outlined),
                    ),
                    items: zones.map((z) => DropdownMenuItem(value: z.id, child: Text('${z.name} (${z.code})'))).toList(),
                    onChanged: (v) {
                      setState(() => _zoneId = v);
                      _loadPlans();
                    },
                    validator: (v) => v == null ? 'Select zone' : null,
                  ),
                  const SizedBox(height: 14),
                  ConnectionTechToggle(
                    selected: _connectionType,
                    compact: true,
                    onChanged: (ct) => setState(() => _connectionType = ct),
                  ),
                  if (_plans.isNotEmpty) ...[
                    const SizedBox(height: 12),
                    DropdownButtonFormField<PlanOption>(
                      initialValue: _selectedPlan,
                      decoration: const InputDecoration(
                        labelText: 'Requested Plan',
                        prefixIcon: Icon(Icons.speed_rounded),
                      ),
                      items: _plans
                          .map((p) => DropdownMenuItem(
                                value: p,
                                child: Text('${p.planName} (₹${p.monthlyPrice.toStringAsFixed(0)}/mo)'),
                              ))
                          .toList(),
                      onChanged: (p) => setState(() => _selectedPlan = p),
                    ),
                  ],
                ],
              ),
            ),
            const SizedBox(height: 14),

            // 2. Personal Information
            TactileCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SectionEyebrow(title: '2. Personal Information'),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _nameCtrl,
                    decoration: const InputDecoration(labelText: 'Customer Full Name *', prefixIcon: Icon(Icons.person_outline_rounded)),
                    validator: (v) => (v == null || v.trim().isEmpty) ? 'Required' : null,
                  ),
                  const SizedBox(height: 10),
                  TextFormField(
                    controller: _fatherCtrl,
                    decoration: const InputDecoration(labelText: "Father's / Husband's Name", prefixIcon: Icon(Icons.family_restroom_outlined)),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: TextFormField(
                          controller: _dobCtrl,
                          decoration: const InputDecoration(labelText: 'Date of Birth', hintText: 'YYYY-MM-DD'),
                        ),
                      ),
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
                      Expanded(
                        child: TextFormField(
                          controller: _phoneCtrl,
                          keyboardType: TextInputType.phone,
                          decoration: const InputDecoration(labelText: 'Mobile Number *'),
                          validator: (v) => FormValidators.phone(v, label: 'Mobile number'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: TextFormField(
                          controller: _altPhoneCtrl,
                          keyboardType: TextInputType.phone,
                          decoration: const InputDecoration(labelText: 'Alternate Mobile'),
                          validator: (v) => FormValidators.phone(v, required: false, label: 'Alternate mobile'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextFormField(
                    controller: _emailCtrl,
                    keyboardType: TextInputType.emailAddress,
                    decoration: const InputDecoration(labelText: 'Email Address', prefixIcon: Icon(Icons.email_outlined)),
                    validator: (v) => FormValidators.email(v, required: false),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextFormField(controller: _nationalityCtrl, decoration: const InputDecoration(labelText: 'Nationality'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextFormField(controller: _occupationCtrl, decoration: const InputDecoration(labelText: 'Occupation'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextFormField(
                    controller: _companyCtrl,
                    decoration: const InputDecoration(labelText: 'Company Name (If Business)'),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),

            // 3. Installation Address & Permanent Address
            TactileCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SectionEyebrow(title: '3. Installation & Permanent Address'),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(child: TextFormField(controller: _buildingCtrl, decoration: const InputDecoration(labelText: 'Building / House No.'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextFormField(controller: _landmarkCtrl, decoration: const InputDecoration(labelText: 'Landmark'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextFormField(
                    controller: _addressCtrl,
                    maxLines: 2,
                    decoration: const InputDecoration(labelText: 'Street / Road / Mohalla Address'),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextFormField(controller: _districtCtrl, decoration: const InputDecoration(labelText: 'District'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextFormField(controller: _stateCtrl, decoration: const InputDecoration(labelText: 'State'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        flex: 3,
                        child: TextFormField(
                          controller: _pinCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(labelText: 'PIN Code'),
                          validator: (v) => FormValidators.pinCode(v, required: false),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        flex: 5,
                        child: TextFormField(
                          controller: _gpsCtrl,
                          decoration: InputDecoration(
                            labelText: 'Google GPS Coordinates',
                            hintText: 'Auto lock (≤ 4m)',
                            suffixIcon: IconButton(
                              tooltip: 'Auto Lock Google GPS (≤ 4.0m)',
                              icon: Icon(
                                _lockedAccuracyM != null ? Icons.gps_fixed_rounded : Icons.my_location_rounded,
                                color: _lockedAccuracyM != null ? AppTheme.emerald : AppTheme.cyan,
                              ),
                              onPressed: () async {
                                final res = await PrecisionGpsSheet.open<PrecisionGpsLockResult>(
                                  context,
                                  title: 'Lock Customer Google Coordinates',
                                  subtitle: 'Customer premises GPS • Accuracy ≤ 4.0m required',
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
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  SwitchListTile(
                    contentPadding: EdgeInsets.zero,
                    title: const Text('Permanent Address Same as Installation', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                    value: _permSame,
                    onChanged: (v) => setState(() => _permSame = v),
                  ),
                  if (!_permSame) ...[
                    const Divider(),
                    Row(
                      children: [
                        Expanded(child: TextFormField(controller: _permHouseCtrl, decoration: const InputDecoration(labelText: 'Perm House No.'))),
                        const SizedBox(width: 10),
                        Expanded(child: TextFormField(controller: _permStreetCtrl, decoration: const InputDecoration(labelText: 'Perm Street'))),
                      ],
                    ),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(child: TextFormField(controller: _permCityCtrl, decoration: const InputDecoration(labelText: 'Perm City'))),
                        const SizedBox(width: 10),
                        Expanded(child: TextFormField(controller: _permDistrictCtrl, decoration: const InputDecoration(labelText: 'Perm District'))),
                      ],
                    ),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(child: TextFormField(controller: _permStateCtrl, decoration: const InputDecoration(labelText: 'Perm State'))),
                        const SizedBox(width: 10),
                        Expanded(
                          child: TextFormField(
                            controller: _permPinCtrl,
                            keyboardType: TextInputType.number,
                            decoration: const InputDecoration(labelText: 'Perm PIN'),
                            validator: (v) => FormValidators.pinCode(v, required: false, label: 'Permanent PIN'),
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
            const SizedBox(height: 14),

            // 4. Document Proofs (POI & POA)
            TactileCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SectionEyebrow(title: '4. Document Proofs (POI & POA)'),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<String>(
                    initialValue: _idProofType,
                    decoration: const InputDecoration(labelText: 'Identity Proof Type (POI) *', prefixIcon: Icon(Icons.badge_outlined)),
                    items: const [
                      DropdownMenuItem(value: 'Aadhaar', child: Text('Aadhaar Card')),
                      DropdownMenuItem(value: 'PAN', child: Text('PAN Card')),
                      DropdownMenuItem(value: 'Passport', child: Text('Passport')),
                      DropdownMenuItem(value: 'Voter ID', child: Text('Voter ID')),
                      DropdownMenuItem(value: 'Driving Licence', child: Text('Driving Licence')),
                    ],
                    onChanged: (v) => setState(() => _idProofType = v ?? 'Aadhaar'),
                  ),
                  const SizedBox(height: 10),
                  TextFormField(
                    controller: _idNumberCtrl,
                    textCapitalization: TextCapitalization.characters,
                    decoration: InputDecoration(
                      labelText: 'ID Document Number ($_idProofType) *',
                    ),
                    validator: (v) => FormValidators.identityNumber(
                      v,
                      _idProofType,
                      label: '$_idProofType number',
                    ),
                  ),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<String>(
                    initialValue: _poaType,
                    decoration: const InputDecoration(labelText: 'Address Proof Type (POA)', prefixIcon: Icon(Icons.description_outlined)),
                    items: const [
                      DropdownMenuItem(value: '', child: Text('Same as ID Proof')),
                      DropdownMenuItem(value: 'Aadhaar', child: Text('Aadhaar')),
                      DropdownMenuItem(value: 'Electricity Bill', child: Text('Electricity Bill')),
                      DropdownMenuItem(value: 'Water Bill', child: Text('Water Bill')),
                      DropdownMenuItem(value: 'Rent Agreement', child: Text('Rent Agreement')),
                    ],
                    onChanged: (v) => setState(() => _poaType = v ?? ''),
                  ),
                  if (_poaType.isNotEmpty) ...[
                    const SizedBox(height: 10),
                    TextFormField(
                      controller: _poaNumberCtrl,
                      decoration: const InputDecoration(labelText: 'Address Proof Document Number'),
                      validator: (v) => FormValidators.identityNumber(
                        v,
                        _poaType,
                        required: false,
                        label: '$_poaType number',
                      ),
                    ),
                  ],
                ],
              ),
            ),
            const SizedBox(height: 14),

            // 5. Billing, Charges & Consents
            TactileCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SectionEyebrow(title: '5. Billing, Charges & Consent'),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(child: TextFormField(controller: _billingNameCtrl, decoration: const InputDecoration(labelText: 'Billing Name'))),
                      const SizedBox(width: 10),
                      Expanded(
                        child: TextFormField(
                          controller: _gstCtrl,
                          textCapitalization: TextCapitalization.characters,
                          decoration: const InputDecoration(labelText: 'GST Number'),
                          validator: FormValidators.gst,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: TextFormField(
                          controller: _otcCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(labelText: 'Installation Charges (₹)'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: TextFormField(
                          controller: _depositCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(labelText: 'Security Deposit (₹)'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextFormField(
                    controller: _notesCtrl,
                    maxLines: 2,
                    decoration: const InputDecoration(labelText: 'KYC Notes'),
                  ),
                  const SizedBox(height: 8),
                  CheckboxListTile(
                    contentPadding: EdgeInsets.zero,
                    title: const Text('Customer agrees to ISP Terms & Conditions', style: TextStyle(fontSize: 12.5)),
                    value: _agreedTerms,
                    onChanged: (v) => setState(() => _agreedTerms = v ?? false),
                  ),
                  CheckboxListTile(
                    contentPadding: EdgeInsets.zero,
                    title: const Text('Consent to Identity / Aadhaar verification', style: TextStyle(fontSize: 12.5)),
                    value: _consentVerification,
                    onChanged: (v) => setState(() => _consentVerification = v ?? false),
                  ),
                  CheckboxListTile(
                    contentPadding: EdgeInsets.zero,
                    title: const Text('Consent to SMS/Email account alerts', style: TextStyle(fontSize: 12.5)),
                    value: _consentNotifications,
                    onChanged: (v) => setState(() => _consentNotifications = v ?? true),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),
            ElevatedButton.icon(
              onPressed: _submitting ? null : _submit,
              icon: const Icon(Icons.save_alt_rounded),
              label: Text(_submitting ? 'Submitting KYC...' : 'Submit KYC & Proceed to Install'),
            ),
          ],
        ),
      ),
    );
  }
}
