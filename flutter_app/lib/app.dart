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

class _AbsnetEngineerAppState extends State<AbsnetEngineerApp> {
  late final AppState _appState;
  late bool _showBrandSplash;

  @override
  void initState() {
    super.initState();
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
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: _appState,
      builder: (context, _) {
        return MaterialApp(
          title: 'ABSNET Field Work',
          debugShowCheckedModeBanner: false,
          theme: AppTheme.light(),
          darkTheme: AppTheme.dark(),
          themeMode: _appState.isDark ? ThemeMode.dark : ThemeMode.light,
          home: (_showBrandSplash || !_appState.initialized)
              ? const _BrandedSplashScreen()
              : (_appState.isAuthenticated
                  ? EngineerShellScreen(appState: _appState)
                  : LoginScreen(appState: _appState)),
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
            const SizedBox(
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
