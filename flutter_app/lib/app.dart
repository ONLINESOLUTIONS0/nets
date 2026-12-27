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

  @override
  void initState() {
    super.initState();
    _appState = widget.appStateOverride ?? AppState();
    if (!_appState.initialized) {
      _appState.init();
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
          home: !_appState.initialized
              ? const Scaffold(
                  body: Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        CircularProgressIndicator(),
                        SizedBox(height: 14),
                        Text('Initializing ABSNET Field Work...'),
                      ],
                    ),
                  ),
                )
              : (_appState.isAuthenticated
                  ? EngineerShellScreen(appState: _appState)
                  : LoginScreen(appState: _appState)),
        );
      },
    );
  }
}
