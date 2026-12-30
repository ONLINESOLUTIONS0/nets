import 'dart:convert';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:absnet_customer/app.dart';
import 'package:absnet_customer/core/app_theme.dart';
import 'package:absnet_customer/services/abs_tune_service.dart';
import 'package:absnet_customer/services/biometric_service.dart';
import 'package:absnet_customer/services/customer_api_client.dart';
import 'package:absnet_customer/state/customer_app_state.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() {
    BiometricService.availableOverride = () async => false;
    BiometricService.authOverride = (_, _) async => true;
    AbsTuneService.playTuneOverride = () async => true;
    AbsTuneService.alertOverride = (_, _, _) async => true;
    AbsTuneService.scheduleOverride = (_, _, _, _, _) async => 4;
    AbsTuneService.cancelOverride = () async {};
  });

  tearDown(() {
    AppTheme.resetToDefaults();
    BiometricService.availableOverride = null;
    BiometricService.authOverride = null;
    AbsTuneService.playTuneOverride = null;
    AbsTuneService.alertOverride = null;
    AbsTuneService.scheduleOverride = null;
    AbsTuneService.cancelOverride = null;
  });

  test('Remote theme colors persist, update dynamic AppTheme tokens, and switch ThemeMode', () async {
    SharedPreferences.setMockInitialValues({});

    final crimsonTheme = {
      'app': 'customer',
      'preset': 'airtel_crimson',
      'primary_color': '#DC2626',
      'secondary_color': '#E11D48',
      'accent_deep_color': '#B91C1C',
      'teal_color': '#F97316',
      'hero_start': '#1F070B',
      'hero_mid': '#5C0F1C',
      'hero_end': '#991B1B',
      'light_bg': '#FFF7F7',
      'dark_bg': '#140709',
      'default_mode': 'dark',
      'version': 4,
    };

    final client = MockClient((http.Request req) async {
      if (req.url.path == '/api/customer/app-theme') {
        return http.Response.bytes(
          utf8.encode(jsonEncode({'status': 'ok', 'app': 'customer', 'app_theme': crimsonTheme})),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final api = CustomerApiClient(baseUrl: 'https://user.absnet.in', httpClient: client);
    final state = CustomerAppState(apiClient: api);

    await state.boot(checkUpdates: false);

    expect(AppTheme.indigo.toARGB32(), 0xFFDC2626);
    expect(AppTheme.cyan.toARGB32(), 0xFFE11D48);
    expect(AppTheme.lightBg.toARGB32(), 0xFFFFF7F7);
    expect(AppTheme.darkBg.toARGB32(), 0xFF140709);
    expect(AppTheme.heroGradient.colors.first.toARGB32(), 0xFF1F070B);
    expect(state.resolvedThemeMode, ThemeMode.dark);
    expect(state.remoteThemeRevision, greaterThanOrEqualTo(1));

    // Re-booting with network offline still loads persisted Admin theme from SharedPreferences
    AppTheme.resetToDefaults();
    final offlineClient = MockClient((_) async => http.Response('error', 500));
    final offlineState = CustomerAppState(
      apiClient: CustomerApiClient(baseUrl: 'https://user.absnet.in', httpClient: offlineClient),
    );
    await offlineState.boot(checkUpdates: false);
    expect(AppTheme.indigo.toARGB32(), 0xFFDC2626);
    expect(AppTheme.darkBg.toARGB32(), 0xFF140709);
    api.dispose();
  });

  testWidgets('AbsnetCustomerApp re-themes live when Admin saves new colors in Portal', (tester) async {
    SharedPreferences.setMockInitialValues({'absnet_customer_api_token': 'tok_theme'});
    var serveEmerald = false;

    final cobaltTheme = {
      'primary_color': '#2563EB',
      'secondary_color': '#0EA5E9',
      'accent_deep_color': '#1D4ED8',
      'teal_color': '#0D9488',
      'hero_start': '#0F172A',
      'hero_mid': '#162C51',
      'hero_end': '#0D4F6B',
      'light_bg': '#F5F7FA',
      'dark_bg': '#0A0F1A',
      'default_mode': 'light',
      'version': 1,
    };

    final emeraldTheme = {
      'primary_color': '#059669',
      'secondary_color': '#10B981',
      'accent_deep_color': '#047857',
      'teal_color': '#0D9488',
      'hero_start': '#041D15',
      'hero_mid': '#064E3B',
      'hero_end': '#0F766E',
      'light_bg': '#F3FAF7',
      'dark_bg': '#06130F',
      'default_mode': 'light',
      'version': 2,
    };

    final client = MockClient((http.Request req) async {
      final activeTheme = serveEmerald ? emeraldTheme : cobaltTheme;
      if (req.url.path == '/api/customer/app-theme') {
        return http.Response.bytes(
          utf8.encode(jsonEncode({'status': 'ok', 'app': 'customer', 'app_theme': activeTheme})),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (req.url.path == '/api/customer/dashboard') {
        return http.Response.bytes(
          utf8.encode(jsonEncode({
            'status': 'ok',
            'is_online': true,
            'app_theme': activeTheme,
            'customer': {
              'id': 640,
              'username': 'theme_user',
              'full_name': 'Theme Test User',
              'phone': '9906112233',
              'status': 'Active',
              'connection_type': 'Optical Fiber',
            },
            'speed': {'status': 'online', 'download_mbps': 100, 'upload_mbps': 100, 'current_download': 10, 'current_upload': 4, 'ping_ms': 4, 'utilization_percent': 10},
            'usage_month': {'month': '2026-12', 'total_gb': 12.0, 'download_gb': 10.0, 'upload_gb': 2.0},
            'sparkline_7d': const [],
            'billing_summary': {'unpaid_count': 0, 'unpaid_total': 0, 'renewal_total_with_gst': 825, 'gst_percent': 18, 'active_gateways': const <String, dynamic>{}},
            'open_tickets_count': 0,
            'active_complaints': const [],
            'advertisements': const [],
          })),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      return http.Response(jsonEncode({'status': 'ok', 'plans': const [], 'invoices': const [], 'payments': const [], 'tickets': const [], 'hosts': const []}), 200);
    });

    final api = CustomerApiClient(baseUrl: 'https://user.absnet.in', token: 'tok_theme', httpClient: client);
    final state = CustomerAppState(apiClient: api);
    await state.boot(checkUpdates: false);
    expect(state.initialized, isTrue);
    expect(state.isLoggedIn, isTrue);

    await tester.pumpWidget(AbsnetCustomerApp(state: state));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 400));

    expect(find.text('Connection Online'), findsOneWidget);
    expect(Theme.of(tester.element(find.text('Connection Online'))).colorScheme.primary.toARGB32(), 0xFF2563EB);

    // Admin updates Customer App theme to Emerald Fiber in Portal -> pull/resume syncs live
    serveEmerald = true;
    await state.refreshDashboard();
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 400));

    expect(Theme.of(tester.element(find.text('Connection Online'))).colorScheme.primary.toARGB32(), 0xFF059669);
    await tester.pumpWidget(const SizedBox.shrink());
    await tester.pump(const Duration(milliseconds: 100));
    api.dispose();
  });
}
