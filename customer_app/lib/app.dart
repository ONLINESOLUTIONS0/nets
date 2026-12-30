import 'package:material_ui/material_ui.dart';
import 'core/app_theme.dart';
import 'screens/dashboard_screen.dart';
import 'screens/login_screen.dart';
import 'state/customer_app_state.dart';

class AbsnetCustomerApp extends StatefulWidget {
  final CustomerAppState state;

  const AbsnetCustomerApp({super.key, required this.state});

  @override
  State<AbsnetCustomerApp> createState() => _AbsnetCustomerAppState();
}

class _AbsnetCustomerAppState extends State<AbsnetCustomerApp> with WidgetsBindingObserver {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      widget.state.refreshRemoteThemeSilently();
    }
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: widget.state,
      builder: (context, _) {
        return MaterialApp(
          title: 'ABSNET Customer',
          debugShowCheckedModeBanner: false,
          themeMode: widget.state.resolvedThemeMode,
          darkTheme: AppTheme.dark(),
          theme: AppTheme.light(),
          builder: (context, child) {
            if (widget.state.initialized && widget.state.isLoggedIn && widget.state.biometricLocked) {
              return _BiometricLockScreen(state: widget.state);
            }
            return child ?? const SizedBox.shrink();
          },
          home: _buildHome(),
        );
      },
    );
  }

  Widget _buildHome() {
    if (!widget.state.initialized) {
      return const _BrandedSplashScreen();
    }
    if (!widget.state.isLoggedIn) {
      return LoginScreen(state: widget.state);
    }
    return CustomerShellScreen(state: widget.state);
  }
}

class _BrandedSplashScreen extends StatelessWidget {
  const _BrandedSplashScreen();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Container(
        decoration: BoxDecoration(gradient: AppTheme.heroGradient),
        child: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 86,
                height: 86,
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(24),
                ),
                child: Image.asset(
                  'assets/branding/absnet_icon.png',
                  fit: BoxFit.contain,
                  errorBuilder: (_, _, _) => Icon(
                    Icons.wifi_tethering_rounded,
                    size: 42,
                    color: AppTheme.skyDeep,
                  ),
                ),
              ),
              const SizedBox(height: 18),
              const Text(
                'ABSNET Customer',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 22,
                  fontWeight: FontWeight.w900,
                ),
              ),
              const SizedBox(height: 14),
              SizedBox(
                width: 24,
                height: 24,
                child: CircularProgressIndicator(strokeWidth: 2.4, color: AppTheme.cyan),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _BiometricLockScreen extends StatefulWidget {
  final CustomerAppState state;

  const _BiometricLockScreen({required this.state});

  @override
  State<_BiometricLockScreen> createState() => _BiometricLockScreenState();
}

class _BiometricLockScreenState extends State<_BiometricLockScreen> {
  bool _prompting = false;

  @override
  void initState() {
    super.initState();
    Future.microtask(_unlock);
  }

  Future<void> _unlock() async {
    if (_prompting) return;
    setState(() => _prompting = true);
    await widget.state.unlockWithBiometrics();
    if (mounted) setState(() => _prompting = false);
  }

  @override
  Widget build(BuildContext context) {
    final name = widget.state.customer?.fullName ?? 'Subscriber';
    return Scaffold(
      body: Container(
        decoration: BoxDecoration(gradient: AppTheme.heroGradient),
        child: SafeArea(
          child: Center(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 380),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(22),
                      decoration: BoxDecoration(
                        color: AppTheme.cyan.withValues(alpha: 0.16),
                        shape: BoxShape.circle,
                        border: Border.all(color: AppTheme.cyan.withValues(alpha: 0.45)),
                      ),
                      child: Icon(
                        Icons.fingerprint_rounded,
                        color: AppTheme.cyan,
                        size: 56,
                      ),
                    ),
                    const SizedBox(height: 20),
                    Text(
                      'Welcome back, $name',
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 20,
                        fontWeight: FontWeight.w900,
                      ),
                    ),
                    const SizedBox(height: 8),
                    const Text(
                      'Verify fingerprint or device lock to access your ABSNET account & billing.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: Colors.white70, fontSize: 13),
                    ),
                    const SizedBox(height: 24),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        key: const ValueKey('biometric_unlock_btn'),
                        onPressed: _prompting ? null : _unlock,
                        icon: const Icon(Icons.lock_open_rounded),
                        label: Text(_prompting ? 'Verifying...' : 'Unlock with Fingerprint'),
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextButton(
                      onPressed: widget.state.logout,
                      child: const Text(
                        'Sign out & switch account',
                        style: TextStyle(color: Colors.white70),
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
