import 'package:material_ui/material_ui.dart';
import 'core/app_theme.dart';
import 'screens/dashboard_screen.dart';
import 'screens/login_screen.dart';
import 'state/app_state.dart';

class AbsnetEngineerApp extends StatefulWidget {
  final AppState? appStateOverride;

  const AbsnetEngineerApp({super.key, this.appStateOverride});

  @override
  State<AbsnetEngineerApp> createState() => _AbsnetEngineerAppState();
}

class _AbsnetEngineerAppState extends State<AbsnetEngineerApp> with WidgetsBindingObserver {
  late final AppState _appState;
  late bool _showBrandSplash;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _appState = widget.appStateOverride ?? AppState(enableAutoDutySync: true);
    _showBrandSplash = widget.appStateOverride == null;
    if (!_appState.initialized) {
      _appState.init();
    }
    if (_showBrandSplash) {
      Future.delayed(const Duration(milliseconds: 1450), () {
        if (mounted) {
          setState(() => _showBrandSplash = false);
        }
      });
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _appState.refreshRemoteThemeSilently();
    }
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: _appState,
      builder: (context, _) {
        return MaterialApp(
          title: 'ABSNET Field Work',
          debugShowCheckedModeBanner: false,
          theme: AppTheme.light(),
          darkTheme: AppTheme.dark(),
          themeMode: _appState.resolvedThemeMode,
          home: (_showBrandSplash || !_appState.initialized)
              ? const _BrandedSplashScreen()
              : (!_appState.isAuthenticated
                  ? LoginScreen(appState: _appState)
                  : (_appState.biometricLocked
                      ? _BiometricLockScreen(appState: _appState)
                      : EngineerShellScreen(appState: _appState))),
        );
      },
    );
  }
}

class _BrandedSplashScreen extends StatelessWidget {
  const _BrandedSplashScreen();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFF0A0E1A),
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(24),
                boxShadow: [
                  BoxShadow(
                    color: AppTheme.cyan.withValues(alpha: 0.28),
                    blurRadius: 34,
                    offset: const Offset(0, 12),
                  ),
                ],
              ),
              child: Image.asset(
                'assets/branding/absnet_logo.gif',
                width: 220,
                height: 84,
                fit: BoxFit.contain,
                errorBuilder: (_, _, _) => Image.asset(
                  'assets/branding/absnet_icon.png',
                  width: 72,
                  height: 72,
                ),
              ),
            ),
            const SizedBox(height: 22),
            SizedBox(
              width: 26,
              height: 26,
              child: CircularProgressIndicator(
                strokeWidth: 2.5,
                valueColor: AlwaysStoppedAnimation<Color>(AppTheme.cyan),
              ),
            ),
            const SizedBox(height: 12),
            const Text(
              'ABSNET Field Work',
              style: TextStyle(
                color: Colors.white,
                fontSize: 16,
                fontWeight: FontWeight.w800,
                letterSpacing: 0.3,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _BiometricLockScreen extends StatefulWidget {
  final AppState appState;

  const _BiometricLockScreen({required this.appState});

  @override
  State<_BiometricLockScreen> createState() => _BiometricLockScreenState();
}

class _BiometricLockScreenState extends State<_BiometricLockScreen> {
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted && widget.appState.biometricLocked) {
        _unlock();
      }
    });
  }

  Future<void> _unlock() async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    final ok = await widget.appState.unlockWithBiometric();
    if (!mounted) return;
    setState(() {
      _busy = false;
      if (!ok) {
        _error = 'Fingerprint / screen lock not verified. Try again or use Password.';
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final user = widget.appState.user;
    return Scaffold(
      backgroundColor: AppTheme.bgOf(context),
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 380),
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Container(
                padding: const EdgeInsets.all(24),
                decoration: BoxDecoration(
                  color: AppTheme.cardOf(context),
                  borderRadius: BorderRadius.circular(24),
                  border: Border.all(
                    color: AppTheme.cyan.withValues(alpha: 0.35),
                  ),
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: AppTheme.cyan.withValues(alpha: 0.14),
                        shape: BoxShape.circle,
                      ),
                      child: Icon(
                        Icons.fingerprint_rounded,
                        size: 46,
                        color: AppTheme.cyan,
                      ),
                    ),
                    const SizedBox(height: 16),
                    const Text(
                      'App Locked with Fingerprint',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      user != null
                          ? 'Verify biometric or device PIN for ${user.fullName} (${user.username})'
                          : 'Verify fingerprint or device lock to continue',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 12.5,
                        color: AppTheme.mutedOf(context),
                      ),
                    ),
                    if (_error != null) ...[
                      const SizedBox(height: 12),
                      Text(
                        _error!,
                        textAlign: TextAlign.center,
                        style: const TextStyle(
                          color: AppTheme.crimson,
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                    const SizedBox(height: 20),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed: _busy ? null : _unlock,
                        icon: _busy
                            ? const SizedBox(
                                width: 16,
                                height: 16,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: Colors.white,
                                ),
                              )
                            : const Icon(Icons.fingerprint_rounded),
                        label: const Text('Unlock with Fingerprint'),
                      ),
                    ),
                    const SizedBox(height: 8),
                    TextButton.icon(
                      onPressed: _busy ? null : widget.appState.signOutForPasswordLogin,
                      icon: const Icon(Icons.password_rounded, size: 17),
                      label: const Text('Use Username & Password Instead'),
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
