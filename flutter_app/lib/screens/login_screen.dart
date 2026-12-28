import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../core/validators.dart';
import '../state/app_state.dart';

class LoginScreen extends StatefulWidget {
  final AppState appState;

  const LoginScreen({super.key, required this.appState});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _userCtrl = TextEditingController();
  final _passCtrl = TextEditingController();
  bool _obscure = true;
  bool _submitting = false;
  String? _error;

  @override
  void dispose() {
    _userCtrl.dispose();
    _passCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() {
      _submitting = true;
      _error = null;
    });
    try {
      await widget.appState.login(
        _userCtrl.text.trim(),
        _passCtrl.text,
      );
    } catch (e) {
      if (mounted) {
        setState(() => _error = e.toString());
      }
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  Future<void> _openForgotSheet({int initialTab = 0}) async {
    final recoveredUsername = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppTheme.cardOf(context),
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (_) => _ForgotCredentialsSheet(
        appState: widget.appState,
        initialTab: initialTab,
        initialIdentifier: _userCtrl.text.trim(),
      ),
    );
    if (recoveredUsername != null &&
        recoveredUsername.isNotEmpty &&
        mounted) {
      setState(() {
        _userCtrl.text = recoveredUsername;
        _error = null;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = AppTheme.isDark(context);
    return Scaffold(
      body: Container(
        decoration: BoxDecoration(
          gradient: isDark
              ? const LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [Color(0xFF09090B), Color(0xFF111827), Color(0xFF09090B)],
                )
              : const LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [Color(0xFFEEF2FF), Color(0xFFF6F8FB)],
                ),
        ),
        child: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(24),
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 420),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Center(
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(22),
                          border: Border.all(color: AppTheme.lightBorder),
                          boxShadow: [
                            BoxShadow(
                              color: AppTheme.indigo.withValues(alpha: 0.14),
                              blurRadius: 24,
                              offset: const Offset(0, 8),
                            ),
                          ],
                        ),
                        child: Image.asset(
                          'assets/branding/absnet_logo.gif',
                          height: 68,
                          fit: BoxFit.contain,
                          errorBuilder: (_, _, _) => Image.asset(
                            'assets/branding/absnet_icon.png',
                            height: 62,
                            fit: BoxFit.contain,
                            errorBuilder: (_, _, _) => const Icon(
                              Icons.cell_tower_rounded,
                              color: AppTheme.indigo,
                              size: 40,
                            ),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(height: 18),
                    Text(
                      'ABSNET Field Work',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 27,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.textOf(context),
                        letterSpacing: -0.4,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      'FTTH & Wireless Provisioning • Live OLT • Online Pay',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 13,
                        color: AppTheme.mutedOf(context),
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                    const SizedBox(height: 26),
                    Container(
                      padding: const EdgeInsets.all(22),
                      decoration: BoxDecoration(
                        color: AppTheme.surfaceOf(context),
                        borderRadius: BorderRadius.circular(24),
                        border: Border.all(color: AppTheme.borderOf(context)),
                        boxShadow: AppTheme.cardShadow(context),
                      ),
                      child: Form(
                        key: _formKey,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            Text(
                              'ENGINEER PORTAL SIGN IN',
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w700,
                                letterSpacing: 1.0,
                                color: AppTheme.mutedOf(context),
                              ),
                            ),
                            const SizedBox(height: 14),
                            TextFormField(
                              controller: _userCtrl,
                              style: const TextStyle(color: Colors.white),
                              textInputAction: TextInputAction.next,
                              autocorrect: false,
                              enableSuggestions: false,
                              textCapitalization: TextCapitalization.none,
                              autofillHints: const [AutofillHints.username],
                              decoration: const InputDecoration(
                                labelText: 'Username / Phone / Emp Code',
                                prefixIcon: Icon(Icons.person_outline_rounded),
                              ),
                              validator: (v) => (v == null || v.trim().isEmpty) ? 'Enter username or phone' : null,
                            ),
                            const SizedBox(height: 14),
                            TextFormField(
                              controller: _passCtrl,
                              style: const TextStyle(color: Colors.white),
                              obscureText: _obscure,
                              onFieldSubmitted: (_) => _submit(),
                              decoration: InputDecoration(
                                labelText: 'Password',
                                prefixIcon: const Icon(Icons.lock_outline_rounded),
                                suffixIcon: IconButton(
                                  onPressed: () => setState(() => _obscure = !_obscure),
                                  icon: Icon(_obscure ? Icons.visibility_off : Icons.visibility),
                                ),
                              ),
                              validator: (v) => (v == null || v.isEmpty) ? 'Enter password' : null,
                            ),
                            const SizedBox(height: 12),
                            if (_error != null) ...[
                              const SizedBox(height: 12),
                              Container(
                                padding: const EdgeInsets.all(10),
                                decoration: BoxDecoration(
                                  color: AppTheme.crimson.withValues(alpha: 0.14),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(color: AppTheme.crimson.withValues(alpha: 0.4)),
                                ),
                                child: Text(
                                  _error!,
                                  style: const TextStyle(color: AppTheme.crimson, fontSize: 12.5, fontWeight: FontWeight.w600),
                                ),
                              ),
                            ],
                            const SizedBox(height: 18),
                            Container(
                              decoration: BoxDecoration(
                                gradient: AppTheme.accentGradient,
                                borderRadius: BorderRadius.circular(14),
                                boxShadow: [
                                  BoxShadow(
                                    color: AppTheme.cyan.withValues(alpha: 0.28),
                                    blurRadius: 16,
                                    offset: const Offset(0, 6),
                                  ),
                                ],
                              ),
                              child: ElevatedButton.icon(
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: Colors.transparent,
                                  shadowColor: Colors.transparent,
                                ),
                                onPressed: _submitting ? null : _submit,
                                icon: _submitting
                                    ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                                    : const Icon(Icons.login_rounded),
                                label: Text(_submitting ? 'Signing In...' : 'Sign In to Field App'),
                              ),
                            ),
                            const SizedBox(height: 10),
                            Wrap(
                              alignment: WrapAlignment.spaceBetween,
                              spacing: 8,
                              runSpacing: 4,
                              children: [
                                TextButton.icon(
                                  onPressed: _submitting ? null : () => _openForgotSheet(initialTab: 0),
                                  icon: const Icon(Icons.person_search_rounded, size: 17, color: AppTheme.cyan),
                                  label: const Text(
                                    'Forgot Username?',
                                    style: TextStyle(color: AppTheme.cyan, fontWeight: FontWeight.w600, fontSize: 12.5),
                                  ),
                                ),
                                TextButton.icon(
                                  onPressed: _submitting ? null : () => _openForgotSheet(initialTab: 1),
                                  icon: const Icon(Icons.lock_reset_rounded, size: 17, color: AppTheme.amber),
                                  label: const Text(
                                    'Forgot Password?',
                                    style: TextStyle(color: AppTheme.amber, fontWeight: FontWeight.w600, fontSize: 12.5),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _ForgotCredentialsSheet extends StatefulWidget {
  final AppState appState;
  final int initialTab;
  final String initialIdentifier;

  const _ForgotCredentialsSheet({
    required this.appState,
    required this.initialTab,
    required this.initialIdentifier,
  });

  @override
  State<_ForgotCredentialsSheet> createState() =>
      _ForgotCredentialsSheetState();
}

class _ForgotCredentialsSheetState extends State<_ForgotCredentialsSheet> {
  late int _tab = widget.initialTab;
  final _userLookupCtrl = TextEditingController();
  late final TextEditingController _resetIdCtrl =
      TextEditingController(text: widget.initialIdentifier);
  final _empPhoneCtrl = TextEditingController();
  final _empCodeCtrl = TextEditingController();
  final _otpCtrl = TextEditingController();
  final _newPassCtrl = TextEditingController();
  final _confPassCtrl = TextEditingController();

  String _channel = 'sms';
  bool _busy = false;
  String? _err;
  String? _info;
  String? _foundUsername;
  String? _challengeToken;
  String? _resetToken;
  bool _obscureNew = true;

  @override
  void dispose() {
    _userLookupCtrl.dispose();
    _resetIdCtrl.dispose();
    _empPhoneCtrl.dispose();
    _empCodeCtrl.dispose();
    _otpCtrl.dispose();
    _newPassCtrl.dispose();
    _confPassCtrl.dispose();
    super.dispose();
  }

  Future<void> _lookupUsername() async {
    final id = _userLookupCtrl.text.trim();
    if (id.isEmpty) {
      setState(() => _err = 'Enter registered Mobile Number, Email, or Employee Code.');
      return;
    }
    setState(() {
      _busy = true;
      _err = null;
      _info = null;
      _foundUsername = null;
    });
    try {
      final res = await widget.appState.api.forgotUsername(id);
      if (!mounted) return;
      setState(() {
        _foundUsername = res['username']?.toString();
        _info = res['message']?.toString() ?? 'Username recovered successfully.';
      });
    } catch (e) {
      if (mounted) setState(() => _err = e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _sendVerification() async {
    final id = _resetIdCtrl.text.trim();
    if (id.isEmpty) {
      setState(() => _err = 'Enter your Username, Mobile Number, Email, or Employee Code.');
      return;
    }
    if (_channel == 'employee_verify') {
      final phoneErr = FormValidators.phone(_empPhoneCtrl.text, label: 'Registered mobile');
      if (phoneErr != null) {
        setState(() => _err = phoneErr);
        return;
      }
      if (_empCodeCtrl.text.trim().isEmpty) {
        setState(() => _err = 'Enter your Employee Code (e.g. EMP-001).');
        return;
      }
    }
    setState(() {
      _busy = true;
      _err = null;
      _info = null;
    });
    try {
      final res = await widget.appState.api.forgotSendOtp(
        identifier: id,
        channel: _channel,
        phone: _channel == 'employee_verify'
            ? FormValidators.normalizePhone(_empPhoneCtrl.text)
            : null,
        employeeCode:
            _channel == 'employee_verify' ? _empCodeCtrl.text.trim() : null,
      );
      if (!mounted) return;
      setState(() {
        _challengeToken = res['challenge_token']?.toString();
        _resetToken = res['reset_token']?.toString();
        _foundUsername = res['username']?.toString() ?? _foundUsername;
        _info = res['message']?.toString() ?? 'Verification initiated.';
      });
    } catch (e) {
      if (mounted) setState(() => _err = e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _submitReset() async {
    if (_challengeToken != null && !RegExp(r'^\d{6}$').hasMatch(_otpCtrl.text.trim())) {
      setState(() => _err = 'Enter valid 6-digit OTP.');
      return;
    }
    final passErr = FormValidators.password(_newPassCtrl.text);
    if (passErr != null) {
      setState(() => _err = passErr);
      return;
    }
    if (_newPassCtrl.text != _confPassCtrl.text) {
      setState(() => _err = 'Passwords do not match.');
      return;
    }
    setState(() {
      _busy = true;
      _err = null;
    });
    try {
      final res = await widget.appState.api.forgotResetPassword(
        challengeToken: _challengeToken,
        otp: _otpCtrl.text.trim(),
        resetToken: _resetToken,
        newPassword: _newPassCtrl.text,
        confirmPassword: _confPassCtrl.text,
      );
      if (!mounted) return;
      final uname = res['username']?.toString() ?? _foundUsername ?? '';
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['message']?.toString() ?? 'Password updated successfully!'),
          backgroundColor: AppTheme.emerald,
        ),
      );
      Navigator.of(context).pop(uname);
    } catch (e) {
      if (mounted) setState(() => _err = e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final awaitingReset = _challengeToken != null || _resetToken != null;
    return Padding(
      padding: EdgeInsets.only(
        left: 18,
        right: 18,
        top: 16,
        bottom: MediaQuery.of(context).viewInsets.bottom + 24,
      ),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                const Icon(Icons.security_rounded, color: AppTheme.cyan),
                const SizedBox(width: 8),
                const Expanded(
                  child: Text(
                    'Recover Staff Account',
                    style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                  ),
                ),
                IconButton(
                  onPressed: () => Navigator.pop(context),
                  icon: const Icon(Icons.close),
                ),
              ],
            ),
            const SizedBox(height: 10),
            SegmentedButton<int>(
              segments: const [
                ButtonSegment(value: 0, label: Text('Forgot Username'), icon: Icon(Icons.person_search_rounded, size: 17)),
                ButtonSegment(value: 1, label: Text('Forgot Password'), icon: Icon(Icons.lock_reset_rounded, size: 17)),
              ],
              selected: {_tab},
              onSelectionChanged: (s) => setState(() {
                _tab = s.first;
                _err = null;
                _info = null;
              }),
            ),
            const SizedBox(height: 14),
            if (_err != null) ...[
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: AppTheme.crimson.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: AppTheme.crimson.withValues(alpha: 0.4)),
                ),
                child: Text(_err!, style: const TextStyle(color: AppTheme.crimson, fontSize: 12.5)),
              ),
              const SizedBox(height: 10),
            ],
            if (_info != null) ...[
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: AppTheme.emerald.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: AppTheme.emerald.withValues(alpha: 0.4)),
                ),
                child: Text(_info!, style: const TextStyle(color: AppTheme.emerald, fontSize: 12.5, fontWeight: FontWeight.w600)),
              ),
              const SizedBox(height: 10),
            ],
            if (_tab == 0) ...[
              TextField(
                controller: _userLookupCtrl,
                decoration: const InputDecoration(
                  labelText: 'Registered Mobile, Email or Emp Code',
                  hintText: 'e.g. 9906112233 or EMP-001',
                  prefixIcon: Icon(Icons.badge_outlined),
                ),
              ),
              const SizedBox(height: 14),
              ElevatedButton.icon(
                onPressed: _busy ? null : _lookupUsername,
                icon: const Icon(Icons.search_rounded),
                label: Text(_busy ? 'Searching...' : 'Find My Username'),
              ),
              if (_foundUsername != null) ...[
                const SizedBox(height: 10),
                OutlinedButton.icon(
                  onPressed: () => Navigator.of(context).pop(_foundUsername),
                  icon: const Icon(Icons.check_circle_outline_rounded),
                  label: Text('Use "$_foundUsername" on Sign In'),
                ),
              ],
            ] else ...[
              TextField(
                controller: _resetIdCtrl,
                enabled: !awaitingReset,
                decoration: const InputDecoration(
                  labelText: 'Username / Registered Mobile / Email / Emp Code',
                  prefixIcon: Icon(Icons.person_outline_rounded),
                ),
              ),
              const SizedBox(height: 10),
              DropdownButtonFormField<String>(
                initialValue: _channel,
                decoration: const InputDecoration(
                  labelText: 'Verification Method',
                  prefixIcon: Icon(Icons.verified_user_outlined),
                ),
                items: const [
                  DropdownMenuItem(value: 'sms', child: Text('SMS OTP (Registered Mobile)')),
                  DropdownMenuItem(value: 'whatsapp', child: Text('WhatsApp OTP')),
                  DropdownMenuItem(value: 'email', child: Text('Email OTP')),
                  DropdownMenuItem(value: 'employee_verify', child: Text('Mobile + Employee Code')),
                ],
                onChanged: awaitingReset
                    ? null
                    : (v) => setState(() => _channel = v ?? 'sms'),
              ),
              if (!awaitingReset && _channel == 'employee_verify') ...[
                const SizedBox(height: 10),
                TextField(
                  controller: _empPhoneCtrl,
                  keyboardType: TextInputType.phone,
                  decoration: const InputDecoration(
                    labelText: 'Registered 10-digit Mobile *',
                    prefixIcon: Icon(Icons.phone_android_rounded),
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _empCodeCtrl,
                  textCapitalization: TextCapitalization.characters,
                  decoration: const InputDecoration(
                    labelText: 'Employee Code * (e.g. EMP-001)',
                    prefixIcon: Icon(Icons.badge_outlined),
                  ),
                ),
              ],
              if (!awaitingReset) ...[
                const SizedBox(height: 14),
                ElevatedButton.icon(
                  onPressed: _busy ? null : _sendVerification,
                  icon: const Icon(Icons.send_rounded),
                  label: Text(
                    _busy
                        ? 'Verifying...'
                        : (_channel == 'employee_verify'
                            ? 'Verify Staff Identity'
                            : 'Send 6-Digit OTP'),
                  ),
                ),
              ] else ...[
                if (_challengeToken != null) ...[
                  const SizedBox(height: 10),
                  TextField(
                    controller: _otpCtrl,
                    keyboardType: TextInputType.number,
                    maxLength: 6,
                    decoration: const InputDecoration(
                      labelText: '6-Digit OTP Code *',
                      prefixIcon: Icon(Icons.pin_rounded),
                    ),
                  ),
                ],
                const SizedBox(height: 10),
                TextField(
                  controller: _newPassCtrl,
                  obscureText: _obscureNew,
                  decoration: InputDecoration(
                    labelText: 'New Password (min 6 chars) *',
                    prefixIcon: const Icon(Icons.lock_outline_rounded),
                    suffixIcon: IconButton(
                      onPressed: () => setState(() => _obscureNew = !_obscureNew),
                      icon: Icon(_obscureNew ? Icons.visibility_off : Icons.visibility),
                    ),
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _confPassCtrl,
                  obscureText: _obscureNew,
                  decoration: const InputDecoration(
                    labelText: 'Confirm New Password *',
                    prefixIcon: Icon(Icons.lock_clock_outlined),
                  ),
                ),
                const SizedBox(height: 14),
                ElevatedButton.icon(
                  onPressed: _busy ? null : _submitReset,
                  icon: const Icon(Icons.check_circle_rounded),
                  label: Text(_busy ? 'Resetting...' : 'Reset Password'),
                ),
                TextButton(
                  onPressed: _busy
                      ? null
                      : () => setState(() {
                            _challengeToken = null;
                            _resetToken = null;
                            _err = null;
                            _info = null;
                          }),
                  child: const Text('Change method / resend'),
                ),
              ],
            ],
          ],
        ),
      ),
    );
  }
}
