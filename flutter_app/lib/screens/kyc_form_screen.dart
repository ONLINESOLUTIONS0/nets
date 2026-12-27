import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../state/app_state.dart';
import '../widgets/native_ui.dart';

class KycFormScreen extends StatefulWidget {
  final AppState appState;

  const KycFormScreen({super.key, required this.appState});

  @override
  State<KycFormScreen> createState() => _KycFormScreenState();
}

class _KycFormScreenState extends State<KycFormScreen> {
  final _formKey = GlobalKey<FormState>();
  final _nameCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _aadhaarCtrl = TextEditingController();
  final _addressCtrl = TextEditingController();
  final _otcCtrl = TextEditingController(text: '0');

  int? _zoneId;
  String _connectionType = 'Optical Fiber';
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    _zoneId = widget.appState.selectedZoneId ??
        (widget.appState.availableZones.isNotEmpty ? widget.appState.availableZones.first.id : null);
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _phoneCtrl.dispose();
    _aadhaarCtrl.dispose();
    _addressCtrl.dispose();
    _otcCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate() || _zoneId == null) return;
    setState(() => _submitting = true);
    try {
      final job = await widget.appState.api.submitKyc({
        'full_name': _nameCtrl.text.trim(),
        'phone': _phoneCtrl.text.trim(),
        'national_id': _aadhaarCtrl.text.trim(),
        'zone_id': _zoneId,
        'connection_type': _connectionType,
        'address': _addressCtrl.text.trim(),
        'installation_charges': double.tryParse(_otcCtrl.text.trim()) ?? 0,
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
      appBar: AppBar(title: const Text('Mobile Customer KYC')),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
          children: [
            TactileCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SectionEyebrow(title: 'Area & Technology'),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<int>(
                    initialValue: _zoneId,
                    decoration: const InputDecoration(
                      labelText: 'Service Area / Zone *',
                      prefixIcon: Icon(Icons.location_on_outlined),
                    ),
                    items: zones.map((z) => DropdownMenuItem(value: z.id, child: Text('${z.name} (${z.code})'))).toList(),
                    onChanged: (v) => setState(() => _zoneId = v),
                    validator: (v) => v == null ? 'Select zone' : null,
                  ),
                  const SizedBox(height: 14),
                  const SectionEyebrow(title: 'Connection Technology'),
                  const SizedBox(height: 8),
                  ConnectionTechToggle(
                    selected: _connectionType,
                    compact: true,
                    onChanged: (ct) => setState(() => _connectionType = ct),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            TactileCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SectionEyebrow(title: 'Subscriber KYC Information'),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _nameCtrl,
                    decoration: const InputDecoration(
                      labelText: 'Customer Full Name *',
                      prefixIcon: Icon(Icons.person_outline_rounded),
                    ),
                    validator: (v) => (v == null || v.trim().isEmpty) ? 'Required' : null,
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _phoneCtrl,
                    keyboardType: TextInputType.phone,
                    decoration: const InputDecoration(
                      labelText: 'Mobile Number *',
                      prefixIcon: Icon(Icons.phone_outlined),
                    ),
                    validator: (v) => (v == null || v.trim().length < 8) ? 'Enter valid mobile' : null,
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _aadhaarCtrl,
                    decoration: const InputDecoration(
                      labelText: 'Aadhaar / ID Number *',
                      prefixIcon: Icon(Icons.badge_outlined),
                    ),
                    validator: (v) => (v == null || v.trim().isEmpty) ? 'Required' : null,
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _addressCtrl,
                    maxLines: 2,
                    decoration: const InputDecoration(
                      labelText: 'Installation Address',
                      prefixIcon: Icon(Icons.home_outlined),
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _otcCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(
                      labelText: 'Installation Charges (₹)',
                      prefixIcon: Icon(Icons.currency_rupee_rounded),
                    ),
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
