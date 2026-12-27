import 'package:material_ui/material_ui.dart';
import '../core/app_config.dart';
import '../core/app_theme.dart';
import '../state/app_state.dart';
import '../widgets/app_update_sheet.dart';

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
  final _urlCtrl = TextEditingController();
  bool _obscure = true;
  bool _showServer = false;
  bool _submitting = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _urlCtrl.text = widget.appState.api.baseUrl;
  }

  @override
  void dispose() {
    _userCtrl.dispose();
    _passCtrl.dispose();
    _urlCtrl.dispose();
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
        serverUrl: _urlCtrl.text.trim(),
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Container(
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [Color(0xFF09090B), Color(0xFF111827), Color(0xFF09090B)],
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
                          boxShadow: [
                            BoxShadow(
                              color: AppTheme.cyan.withValues(alpha: 0.34),
                              blurRadius: 28,
                              offset: const Offset(0, 10),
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
                              color: Color(0xFF0A2463),
                              size: 40,
                            ),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(height: 18),
                    const Text(
                      'ABSNET Field Work',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 27, fontWeight: FontWeight.w900, color: Colors.white, letterSpacing: -0.4),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      'FTTH & Wireless Provisioning • Live OLT • Online Pay',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 13, color: Colors.blueGrey.shade300, fontWeight: FontWeight.w500),
                    ),
                    const SizedBox(height: 26),
                    Container(
                      padding: const EdgeInsets.all(22),
                      decoration: BoxDecoration(
                        color: AppTheme.darkSurface.withValues(alpha: 0.96),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(color: AppTheme.darkBorder),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.4),
                            blurRadius: 24,
                            offset: const Offset(0, 12),
                          ),
                        ],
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
                                fontWeight: FontWeight.w800,
                                letterSpacing: 1.1,
                                color: Colors.blueGrey.shade300,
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
                            InkWell(
                              borderRadius: BorderRadius.circular(10),
                              onTap: () => setState(() => _showServer = !_showServer),
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                                decoration: BoxDecoration(
                                  color: AppTheme.cyan.withValues(alpha: 0.08),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Row(
                                  children: [
                                    const Icon(Icons.dns_outlined, size: 15, color: AppTheme.cyan),
                                    const SizedBox(width: 6),
                                    Expanded(
                                      child: Text(
                                        'Server: ${_urlCtrl.text}',
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(fontSize: 12, color: AppTheme.cyan, fontWeight: FontWeight.w700),
                                      ),
                                    ),
                                    Icon(_showServer ? Icons.expand_less : Icons.expand_more, size: 18, color: AppTheme.cyan),
                                  ],
                                ),
                              ),
                            ),
                            if (_showServer) ...[
                              const SizedBox(height: 10),
                              TextFormField(
                                controller: _urlCtrl,
                                style: const TextStyle(color: Colors.white),
                                keyboardType: TextInputType.url,
                                decoration: const InputDecoration(
                                  labelText: 'ISP Server Base URL',
                                  hintText: 'https://user.absnet.in',
                                  prefixIcon: Icon(Icons.link_rounded),
                                ),
                              ),
                            ],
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
                                  '$_error\nServer: ${_urlCtrl.text.trim()}',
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
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Center(
                      child: TextButton.icon(
                        style: TextButton.styleFrom(foregroundColor: AppTheme.cyan),
                        onPressed: () => AppUpdateSheet.open(context, widget.appState),
                        icon: const Icon(Icons.system_update_rounded, size: 17),
                        label: Text(
                          'Check for App Update (v${AppConfig.appVersion})',
                          style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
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
