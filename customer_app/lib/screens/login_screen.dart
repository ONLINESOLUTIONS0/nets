import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../core/validators.dart';
import '../state/customer_app_state.dart';
import '../widgets/native_ui.dart';

class LoginScreen extends StatefulWidget {
  final CustomerAppState state;

  const LoginScreen({super.key, required this.state});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _usernameCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();
  bool _obscurePassword = true;

  @override
  void dispose() {
    _usernameCtrl.dispose();
    _passwordCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    widget.state.clearError();
    if (!(_formKey.currentState?.validate() ?? false)) return;
    await widget.state.login(_usernameCtrl.text.trim(), _passwordCtrl.text);
  }

  Future<void> _openForgotSheet() async {
    final recoveredUsername = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _ForgotPasswordSheet(state: widget.state),
    );
    if (!mounted || recoveredUsername == null || recoveredUsername.isEmpty) return;
    _usernameCtrl.text = recoveredUsername;
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Password reset complete! Sign in with your new password.'),
        backgroundColor: AppTheme.emerald,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final busy = widget.state.isBusy;
    final err = widget.state.errorMessage;
    return Scaffold(
      body: Container(
        decoration: BoxDecoration(
          gradient: AppTheme.isDark(context)
              ? const LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [Color(0xFF070B14), Color(0xFF0B1120), Color(0xFF09090B)],
                )
              : const LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [Color(0xFFE0F2FE), Color(0xFFF8FAFC)],
                ),
        ),
        child: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 20),
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 420),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Center(
                      child: Container(
                        width: 78,
                        height: 78,
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(22),
                          boxShadow: [
                            BoxShadow(
                              color: AppTheme.cyan.withValues(alpha: 0.24),
                              blurRadius: 24,
                              offset: const Offset(0, 8),
                            ),
                          ],
                        ),
                        child: Image.asset(
                          'assets/branding/absnet_icon.png',
                          fit: BoxFit.contain,
                          errorBuilder: (_, _, _) => const Icon(
                            Icons.wifi_tethering_rounded,
                            size: 40,
                            color: AppTheme.skyDeep,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(height: 18),
                    Text(
                      'ABSNET Customer',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 26,
                        fontWeight: FontWeight.w900,
                        letterSpacing: -0.5,
                        color: AppTheme.textOf(context),
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      'Manage your fiber & wireless plan, data usage, bills & Wi-Fi',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 13.5,
                        height: 1.4,
                        color: AppTheme.mutedOf(context),
                      ),
                    ),
                    const SizedBox(height: 24),
                    TactileCard(
                      padding: const EdgeInsets.all(20),
                      child: Form(
                        key: _formKey,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            const SectionEyebrow(
                              title: 'Subscriber Sign In',
                              badge: 'Self Care',
                            ),
                            const SizedBox(height: 16),
                            if (err != null && err.isNotEmpty) ...[
                              Container(
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: AppTheme.crimson.withValues(alpha: 0.12),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: AppTheme.crimson.withValues(alpha: 0.35),
                                  ),
                                ),
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const Icon(
                                      Icons.error_outline_rounded,
                                      size: 18,
                                      color: AppTheme.crimson,
                                    ),
                                    const SizedBox(width: 8),
                                    Expanded(
                                      child: Text(
                                        err,
                                        style: const TextStyle(
                                          color: AppTheme.crimson,
                                          fontSize: 12.5,
                                          fontWeight: FontWeight.w600,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 14),
                            ],
                            TextFormField(
                              key: const ValueKey('login_username'),
                              controller: _usernameCtrl,
                              textInputAction: TextInputAction.next,
                              autocorrect: false,
                              decoration: const InputDecoration(
                                labelText: 'Username, Mobile, Email or PPPoE ID',
                                prefixIcon: Icon(Icons.person_outline_rounded),
                              ),
                              validator: (v) => (v == null || v.trim().isEmpty)
                                  ? 'Enter username, registered mobile, email, or PPPoE ID'
                                  : null,
                            ),
                            const SizedBox(height: 14),
                            TextFormField(
                              key: const ValueKey('login_password'),
                              controller: _passwordCtrl,
                              obscureText: _obscurePassword,
                              textInputAction: TextInputAction.done,
                              onFieldSubmitted: (_) => _submit(),
                              decoration: InputDecoration(
                                labelText: 'Password',
                                prefixIcon: const Icon(Icons.lock_outline_rounded),
                                suffixIcon: IconButton(
                                  onPressed: () =>
                                      setState(() => _obscurePassword = !_obscurePassword),
                                  icon: Icon(
                                    _obscurePassword
                                        ? Icons.visibility_off_outlined
                                        : Icons.visibility_outlined,
                                  ),
                                ),
                              ),
                              validator: (v) =>
                                  (v == null || v.isEmpty) ? 'Password is required' : null,
                            ),
                            const SizedBox(height: 10),
                            Align(
                              alignment: Alignment.centerRight,
                              child: TextButton(
                                key: const ValueKey('forgot_password_btn'),
                                onPressed: busy ? null : _openForgotSheet,
                                child: const Text(
                                  'Forgot Password?',
                                  style: TextStyle(fontWeight: FontWeight.w700),
                                ),
                              ),
                            ),
                            const SizedBox(height: 6),
                            ElevatedButton.icon(
                              key: const ValueKey('login_submit_btn'),
                              onPressed: busy ? null : _submit,
                              icon: busy
                                  ? const SizedBox(
                                      width: 18,
                                      height: 18,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2.2,
                                        color: Colors.white,
                                      ),
                                    )
                                  : const Icon(Icons.login_rounded),
                              label: Text(busy ? 'Signing in...' : 'Sign In'),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Text(
                      'Tip: First-time customers can also sign in using their registered mobile number as initial password.',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 11.5,
                        color: AppTheme.mutedOf(context),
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

class _ForgotPasswordSheet extends StatefulWidget {
  final CustomerAppState state;

  const _ForgotPasswordSheet({required this.state});

  @override
  State<_ForgotPasswordSheet> createState() => _ForgotPasswordSheetState();
}

class _ForgotPasswordSheetState extends State<_ForgotPasswordSheet> {
  final _identifierCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _otpCtrl = TextEditingController();
  final _newPassCtrl = TextEditingController();
  final _confirmPassCtrl = TextEditingController();

  String _channel = 'sms';
  bool _loading = false;
  bool _stepReset = false;
  String? _challengeToken;
  String? _resetToken;
  String? _feedback;
  bool _isError = false;

  @override
  void dispose() {
    _identifierCtrl.dispose();
    _phoneCtrl.dispose();
    _otpCtrl.dispose();
    _newPassCtrl.dispose();
    _confirmPassCtrl.dispose();
    super.dispose();
  }

  Future<void> _sendVerification() async {
    final id = _identifierCtrl.text.trim();
    if (id.isEmpty) {
      setState(() {
        _feedback = 'Enter your Username, Mobile, or Email first.';
        _isError = true;
      });
      return;
    }
    if (_channel == 'account_id') {
      final phoneErr = FormValidators.phone(_phoneCtrl.text, required: true);
      if (phoneErr != null) {
        setState(() {
          _feedback = phoneErr;
          _isError = true;
        });
        return;
      }
    }
    setState(() {
      _loading = true;
      _feedback = null;
    });
    try {
      final res = await widget.state.api.forgotSendOtp(
        identifier: id,
        channel: _channel,
        phone: _channel == 'account_id' ? _phoneCtrl.text.trim() : null,
      );
      if (!mounted) return;
      setState(() {
        _loading = false;
        _stepReset = true;
        _challengeToken = res['challenge_token']?.toString();
        _resetToken = res['reset_token']?.toString();
        _feedback = (res['message'] ?? 'Verification sent.').toString();
        _isError = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _feedback = e.toString();
        _isError = true;
      });
    }
  }

  Future<void> _completeReset() async {
    if (_resetToken == null && !RegExp(r'^\d{6}$').hasMatch(_otpCtrl.text.trim())) {
      setState(() {
        _feedback = 'Enter the 6-digit OTP code sent to you.';
        _isError = true;
      });
      return;
    }
    final pwdErr = FormValidators.password(_newPassCtrl.text, required: true);
    if (pwdErr != null) {
      setState(() {
        _feedback = pwdErr;
        _isError = true;
      });
      return;
    }
    if (_newPassCtrl.text != _confirmPassCtrl.text) {
      setState(() {
        _feedback = 'Passwords do not match.';
        _isError = true;
      });
      return;
    }

    setState(() {
      _loading = true;
      _feedback = null;
    });
    try {
      final res = await widget.state.api.forgotResetPassword(
        challengeToken: _challengeToken,
        otp: _resetToken == null ? _otpCtrl.text.trim() : null,
        resetToken: _resetToken,
        newPassword: _newPassCtrl.text,
        confirmation: _confirmPassCtrl.text,
      );
      if (!mounted) return;
      Navigator.of(context).pop((res['username'] ?? _identifierCtrl.text.trim()).toString());
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _feedback = e.toString();
        _isError = true;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.viewInsetsOf(context).bottom;
    return SafeArea(
      child: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(20, 8, 20, bottomInset + 22),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              'Reset Customer Password',
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w800,
                color: AppTheme.textOf(context),
              ),
            ),
            const SizedBox(height: 4),
            Text(
              'Verify via OTP or match your Account ID + Registered Mobile',
              style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
            ),
            const SizedBox(height: 14),
            if (_feedback != null) ...[
              Container(
                padding: const EdgeInsets.all(11),
                decoration: BoxDecoration(
                  color: (_isError ? AppTheme.crimson : AppTheme.emerald).withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: (_isError ? AppTheme.crimson : AppTheme.emerald).withValues(alpha: 0.35),
                  ),
                ),
                child: Text(
                  _feedback!,
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w600,
                    color: _isError ? AppTheme.crimson : AppTheme.emerald,
                  ),
                ),
              ),
              const SizedBox(height: 12),
            ],
            if (!_stepReset) ...[
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  for (final opt in const [
                    ('sms', 'SMS OTP'),
                    ('whatsapp', 'WhatsApp'),
                    ('email', 'Email OTP'),
                    ('account_id', 'Mobile Match'),
                  ])
                    ChoiceChip(
                      label: Text(opt.$2),
                      selected: _channel == opt.$1,
                      onSelected: (_) => setState(() => _channel = opt.$1),
                    ),
                ],
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _identifierCtrl,
                decoration: const InputDecoration(
                  labelText: 'Username / Email / Mobile',
                  prefixIcon: Icon(Icons.account_circle_outlined),
                ),
              ),
              if (_channel == 'account_id') ...[
                const SizedBox(height: 12),
                TextField(
                  controller: _phoneCtrl,
                  keyboardType: TextInputType.phone,
                  decoration: const InputDecoration(
                    labelText: 'Registered 10-digit Mobile Number',
                    prefixIcon: Icon(Icons.phone_android_rounded),
                  ),
                ),
              ],
              const SizedBox(height: 16),
              ElevatedButton(
                onPressed: _loading ? null : _sendVerification,
                child: Text(_loading ? 'Verifying...' : 'Continue'),
              ),
            ] else ...[
              if (_resetToken == null) ...[
                TextField(
                  controller: _otpCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(
                    labelText: '6-digit OTP Code',
                    prefixIcon: Icon(Icons.pin_outlined),
                  ),
                ),
                const SizedBox(height: 12),
              ],
              TextField(
                controller: _newPassCtrl,
                obscureText: true,
                decoration: const InputDecoration(
                  labelText: 'New Password (min 6 chars)',
                  prefixIcon: Icon(Icons.lock_reset_rounded),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _confirmPassCtrl,
                obscureText: true,
                decoration: const InputDecoration(
                  labelText: 'Confirm New Password',
                  prefixIcon: Icon(Icons.lock_outline_rounded),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: _loading ? null : () => setState(() => _stepReset = false),
                      child: const Text('Back'),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    flex: 2,
                    child: ElevatedButton(
                      onPressed: _loading ? null : _completeReset,
                      child: Text(_loading ? 'Saving...' : 'Reset Password'),
                    ),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}
