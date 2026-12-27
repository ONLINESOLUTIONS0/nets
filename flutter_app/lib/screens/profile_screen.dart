import 'dart:convert';
import 'dart:typed_data';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../core/validators.dart';
import '../state/app_state.dart';
import '../widgets/native_ui.dart';

class ProfileScreen extends StatefulWidget {
  final AppState appState;
  final Future<Uint8List?> Function(ImageSource source)? pickPhotoOverride;

  const ProfileScreen({
    super.key,
    required this.appState,
    this.pickPhotoOverride,
  });

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  final _formKey = GlobalKey<FormState>();
  final _nameCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _currPassCtrl = TextEditingController();
  final _newPassCtrl = TextEditingController();
  final _confPassCtrl = TextEditingController();

  Uint8List? _pickedBytes;
  bool _removePhoto = false;
  bool _saving = false;
  bool _showCurr = false;
  bool _showNew = false;

  @override
  void initState() {
    super.initState();
    final u = widget.appState.user;
    if (u != null) {
      _nameCtrl.text = u.fullName;
      _phoneCtrl.text = u.phone ?? '';
    }
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _phoneCtrl.dispose();
    _currPassCtrl.dispose();
    _newPassCtrl.dispose();
    _confPassCtrl.dispose();
    super.dispose();
  }

  String _initials(String name) {
    final parts = name.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.isEmpty) return 'FE';
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return (parts.first.substring(0, 1) + parts.last.substring(0, 1)).toUpperCase();
  }

  Future<void> _pickPhoto(ImageSource source) async {
    try {
      Uint8List? bytes;
      if (widget.pickPhotoOverride != null) {
        bytes = await widget.pickPhotoOverride!(source);
      } else {
        final file = await ImagePicker().pickImage(
          source: source,
          maxWidth: 720,
          maxHeight: 720,
          imageQuality: 85,
        );
        if (file != null) {
          bytes = await file.readAsBytes();
        }
      }
      if (bytes != null && bytes.isNotEmpty && mounted) {
        setState(() {
          _pickedBytes = bytes;
          _removePhoto = false;
        });
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Could not pick photo: $e'), backgroundColor: AppTheme.crimson),
        );
      }
    }
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;
    final newPass = _newPassCtrl.text;
    final currPass = _currPassCtrl.text;
    final confPass = _confPassCtrl.text;

    if (newPass.isNotEmpty) {
      if (currPass.isEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Enter current password to set a new password.'), backgroundColor: AppTheme.crimson),
        );
        return;
      }
      if (newPass != confPass) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('New password and confirmation do not match.'), backgroundColor: AppTheme.crimson),
        );
        return;
      }
    }

    setState(() => _saving = true);
    try {
      final photoB64 = _pickedBytes != null ? base64Encode(_pickedBytes!) : null;
      await widget.appState.updateProfile(
        fullName: _nameCtrl.text.trim(),
        phone: FormValidators.normalizePhone(_phoneCtrl.text.trim()),
        currentPassword: newPass.isNotEmpty ? currPass : null,
        newPassword: newPass.isNotEmpty ? newPass : null,
        confirmPassword: newPass.isNotEmpty ? confPass : null,
        photoBase64: photoB64,
        removePhoto: _removePhoto,
      );
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Profile updated successfully.'),
            backgroundColor: AppTheme.emerald,
          ),
        );
        Navigator.pop(context, true);
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
        );
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = widget.appState.user;
    final existingUrl = _removePhoto ? null : user?.resolvedPhotoUrl(widget.appState.api.baseUrl);
    final initials = _initials(_nameCtrl.text.isNotEmpty ? _nameCtrl.text : (user?.fullName ?? 'FE'));

    return Scaffold(
      appBar: AppBar(title: const Text('My Profile')),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 30),
          children: [
            TactileCard(
              child: Column(
                children: [
                  Container(
                    width: 92,
                    height: 92,
                    decoration: BoxDecoration(
                      gradient: AppTheme.accentGradient,
                      borderRadius: BorderRadius.circular(26),
                      border: Border.all(color: AppTheme.cyan.withValues(alpha: 0.45), width: 2),
                    ),
                    clipBehavior: Clip.antiAlias,
                    child: _pickedBytes != null
                        ? Image.memory(_pickedBytes!, fit: BoxFit.cover)
                        : (existingUrl != null
                            ? Image.network(
                                existingUrl,
                                fit: BoxFit.cover,
                                errorBuilder: (_, _, _) => Center(
                                  child: Text(
                                    initials,
                                    style: const TextStyle(color: Colors.white, fontSize: 28, fontWeight: FontWeight.w900),
                                  ),
                                ),
                              )
                            : Center(
                                child: Text(
                                  initials,
                                  style: const TextStyle(color: Colors.white, fontSize: 28, fontWeight: FontWeight.w900),
                                ),
                              )),
                  ),
                  const SizedBox(height: 12),
                  Text(
                    user?.username ?? 'Engineer',
                    style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                  ),
                  if (user != null)
                    Text(
                      '${user.role}${user.employeeCode != null ? ' • ${user.employeeCode}' : ''}',
                      style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                    ),
                  const SizedBox(height: 14),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    alignment: WrapAlignment.center,
                    children: [
                      OutlinedButton.icon(
                        onPressed: _saving ? null : () => _pickPhoto(ImageSource.camera),
                        icon: const Icon(Icons.photo_camera_rounded, size: 17),
                        label: const Text('Camera'),
                      ),
                      OutlinedButton.icon(
                        onPressed: _saving ? null : () => _pickPhoto(ImageSource.gallery),
                        icon: const Icon(Icons.photo_library_rounded, size: 17),
                        label: const Text('Gallery'),
                      ),
                      if (_pickedBytes != null || existingUrl != null)
                        TextButton.icon(
                          style: TextButton.styleFrom(foregroundColor: AppTheme.crimson),
                          onPressed: _saving
                              ? null
                              : () => setState(() {
                                    _pickedBytes = null;
                                    _removePhoto = true;
                                  }),
                          icon: const Icon(Icons.delete_outline_rounded, size: 17),
                          label: const Text('Remove'),
                        ),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(height: 18),
            const SectionEyebrow(title: 'Personal & Contact Details'),
            const SizedBox(height: 8),
            TactileCard(
              child: Column(
                children: [
                  TextFormField(
                    controller: _nameCtrl,
                    decoration: const InputDecoration(
                      labelText: 'Full Name *',
                      prefixIcon: Icon(Icons.person_outline_rounded),
                    ),
                    validator: (v) => FormValidators.fullName(v),
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _phoneCtrl,
                    keyboardType: TextInputType.phone,
                    decoration: const InputDecoration(
                      labelText: 'Mobile Number *',
                      prefixIcon: Icon(Icons.phone_android_rounded),
                    ),
                    validator: (v) => FormValidators.phone(v, label: 'Mobile number'),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 18),
            const SectionEyebrow(title: 'Change Password (Optional)'),
            const SizedBox(height: 8),
            TactileCard(
              child: Column(
                children: [
                  TextFormField(
                    controller: _currPassCtrl,
                    obscureText: !_showCurr,
                    decoration: InputDecoration(
                      labelText: 'Current Password',
                      prefixIcon: const Icon(Icons.lock_outline_rounded),
                      suffixIcon: IconButton(
                        onPressed: () => setState(() => _showCurr = !_showCurr),
                        icon: Icon(_showCurr ? Icons.visibility_off : Icons.visibility),
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _newPassCtrl,
                    obscureText: !_showNew,
                    decoration: InputDecoration(
                      labelText: 'New Password (min 6 chars)',
                      prefixIcon: const Icon(Icons.password_rounded),
                      suffixIcon: IconButton(
                        onPressed: () => setState(() => _showNew = !_showNew),
                        icon: Icon(_showNew ? Icons.visibility_off : Icons.visibility),
                      ),
                    ),
                    validator: (v) {
                      if (v != null && v.isNotEmpty && v.length < 6) {
                        return 'Password must be at least 6 characters';
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _confPassCtrl,
                    obscureText: !_showNew,
                    decoration: const InputDecoration(
                      labelText: 'Confirm New Password',
                      prefixIcon: Icon(Icons.verified_user_outlined),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 22),
            ElevatedButton.icon(
              onPressed: _saving ? null : _save,
              icon: _saving
                  ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                  : const Icon(Icons.save_rounded),
              label: Text(_saving ? 'Saving Profile...' : 'Save Profile Changes'),
            ),
          ],
        ),
      ),
    );
  }
}
