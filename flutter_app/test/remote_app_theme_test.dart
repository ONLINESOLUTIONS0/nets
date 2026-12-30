import 'dart:convert';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:absnet_engineer/core/app_theme.dart';
import 'package:absnet_engineer/services/api_client.dart';
import 'package:absnet_engineer/state/app_state.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  tearDown(() {
    AppTheme.resetToDefaults();
  });

  test('Engineer app applies portal remote theme colors and updates revision', () async {
    SharedPreferences.setMockInitialValues({});

    final saffronTheme = {
      'app': 'engineer',
      'preset': 'sunset_saffron',
      'primary_color': '#EA580C',
      'secondary_color': '#F59E0B',
      'accent_deep_color': '#C2410C',
      'teal_color': '#D97706',
      'hero_start': '#230F05',
      'hero_mid': '#5A230B',
      'hero_end': '#9A3412',
      'light_bg': '#FFFBF5',
      'dark_bg': '#170C05',
      'default_mode': 'dark',
      'version': 7,
    };

    final client = MockClient((http.Request req) async {
      if (req.url.path == '/api/engineer/app-theme') {
        return http.Response.bytes(
          utf8.encode(jsonEncode({'status': 'ok', 'app': 'engineer', 'app_theme': saffronTheme})),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final api = EngineerApiClient(baseUrl: 'https://user.absnet.in', client: client);
    final state = AppState(apiClient: api);
    expect(AppTheme.indigo.toARGB32(), 0xFF4F46E5);

    api.onAppThemeReceived = state.applyRemoteTheme;
    final map = await api.fetchAppTheme();
    expect(map, isNotNull);

    expect(AppTheme.indigo.toARGB32(), 0xFFEA580C);
    expect(AppTheme.cyan.toARGB32(), 0xFFF59E0B);
    expect(AppTheme.skyDeep.toARGB32(), 0xFFC2410C);
    expect(AppTheme.darkBg.toARGB32(), 0xFF170C05);
    expect(state.resolvedThemeMode, ThemeMode.dark);
    expect(state.remoteThemeRevision, 1);
  });
}
