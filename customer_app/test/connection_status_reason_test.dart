import 'dart:convert';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:absnet_customer/screens/dashboard_screen.dart';
import 'package:absnet_customer/screens/wifi_screen.dart';
import 'package:absnet_customer/services/customer_api_client.dart';
import 'package:absnet_customer/state/customer_app_state.dart';

http.Response _utf8Json(Object data) => http.Response.bytes(
      utf8.encode(jsonEncode(data)),
      200,
      headers: {'content-type': 'application/json; charset=utf-8'},
    );

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('2-poll hysteresis prevents online/offline ping-pong flapping on silent polls', () async {
    SharedPreferences.setMockInitialValues({'absnet_customer_api_token': 'tok_1'});

    var speedSequence = [
      {'is_online': false, 'status_key': 'offline', 'reason_label': 'Router Offline', 'badge_label': 'OFFLINE', 'reason_detail': 'Router offline'},
      {'is_online': true, 'status_key': 'online', 'reason_label': 'Online', 'badge_label': 'ONLINE', 'reason_detail': 'Online'},
      {'is_online': false, 'status_key': 'offline', 'reason_label': 'Router Offline', 'badge_label': 'OFFLINE', 'reason_detail': 'Router offline'},
      {'is_online': true, 'status_key': 'online', 'reason_label': 'Online', 'badge_label': 'ONLINE', 'reason_detail': 'Online'},
      {'is_online': true, 'status_key': 'online', 'reason_label': 'Online', 'badge_label': 'ONLINE', 'reason_detail': 'Online'},
      {'is_online': false, 'status_key': 'fiber_los', 'reason_label': 'Fiber LOS', 'badge_label': 'FIBER LOS', 'reason_detail': 'Fiber LOS detected'},
    ];
    var speedIdx = 0;

    final client = MockClient((http.Request req) async {
      if (req.url.path == '/api/customer/me') {
        return _utf8Json({
          'status': 'ok',
          'customer': {
            'id': 627,
            'username': 'shopwifi',
            'full_name': 'Shop WiFi',
            'phone': '9906000627',
            'status': 'Active',
            'connection_type': 'Optical Fiber',
          },
        });
      }
      if (req.url.path == '/api/customer/dashboard') {
        return _utf8Json({
          'status': 'ok',
          'is_online': false,
          'connection_state': speedSequence[0],
          'customer': {
            'id': 627,
            'username': 'shopwifi',
            'full_name': 'Shop WiFi',
            'phone': '9906000627',
            'status': 'Active',
            'connection_type': 'Optical Fiber',
            'plan_name': '100 Mbps Plan',
            'download_mbps': 100,
            'upload_mbps': 100,
          },
          'router': {
            'id': 1,
            'serial_number': 'HWTC93220D2E',
            'model': 'HG8145V5',
            'status': 'offline',
            'is_online': false,
          },
          'speed': {
            'status': 'offline',
            'download_mbps': 100,
            'upload_mbps': 100,
            'current_download': 0,
            'current_upload': 0,
            'ping_ms': 0,
            'utilization_percent': 0,
          },
          'usage_month': {'month': '2026-12', 'total_gb': 12.0, 'download_gb': 10.0, 'upload_gb': 2.0},
          'sparkline_7d': const [],
          'billing_summary': {'unpaid_count': 0, 'unpaid_total': 0, 'renewal_total_with_gst': 825, 'gst_percent': 18, 'active_gateways': const <String, dynamic>{}},
          'open_tickets_count': 0,
          'active_complaints': const [],
          'advertisements': const [],
        });
      }

      if (req.url.path == '/api/customer/speed/live') {
        final cur = speedSequence[speedIdx < speedSequence.length ? speedIdx : speedSequence.length - 1];
        speedIdx++;
        return _utf8Json({
          'status': 'ok',
          'is_online': cur['is_online'],
          'connection_state': cur,
          'speed': {
            'status': (cur['is_online'] == true) ? 'online' : 'offline',
            'download_mbps': 100,
            'upload_mbps': 100,
            'current_download': 0,
            'current_upload': 0,
            'ping_ms': (cur['is_online'] == true) ? 2 : 0,
            'utilization_percent': 0,
          },
        });
      }

      return _utf8Json({'status': 'ok', 'plans': const [], 'invoices': const [], 'payments': const [], 'tickets': const []});
    });

    final api = CustomerApiClient(baseUrl: 'https://user.absnet.in', token: 'tok_1', httpClient: client);
    final state = CustomerAppState(apiClient: api);
    await state.refreshDashboard();
    expect(state.dashboard!.isOnline, isFalse);

    // Alternating online -> offline -> online single polls MUST NOT flap UI state
    await state.refreshLiveSpeedSilently(); // 0: offline
    expect(state.dashboard!.isOnline, isFalse);
    await state.refreshLiveSpeedSilently(); // 1: single online blip
    expect(state.dashboard!.isOnline, isFalse);
    await state.refreshLiveSpeedSilently(); // 2: offline resets streak
    expect(state.dashboard!.isOnline, isFalse);

    // Two consecutive online polls confirm real reconnect
    await state.refreshLiveSpeedSilently(); // 3: online #1
    expect(state.dashboard!.isOnline, isFalse);
    await state.refreshLiveSpeedSilently(); // 4: online #2 -> commits!
    expect(state.dashboard!.isOnline, isTrue);

    // Explicit hardware fault (fiber_los) flips offline immediately without waiting 2 polls
    await state.refreshLiveSpeedSilently(); // 5: fiber_los
    expect(state.dashboard!.isOnline, isFalse);
    expect(state.dashboard!.connectionState?.statusKey, 'fiber_los');
    api.dispose();
  });

  for (final scenario in [
    {
      'status_key': 'fiber_los',
      'is_online': false,
      'reason_label': 'Fiber LOS',
      'badge_label': 'FIBER LOS',
      'reason_detail': 'Fiber LOS detected — check fiber patch cord.',
      'expected_hero_badge': 'ROUTER: FIBER LOS',
      'expected_wifi_badge': 'FIBER LOS',
    },
    {
      'status_key': 'power_issue',
      'is_online': false,
      'reason_label': 'Power Issue',
      'badge_label': 'POWER ISSUE',
      'reason_detail': 'Power Issue detected — check router adapter.',
      'expected_hero_badge': 'ROUTER: POWER ISSUE',
      'expected_wifi_badge': 'POWER ISSUE',
    },
    {
      'status_key': 'power_high',
      'is_online': true,
      'reason_label': 'Power High',
      'badge_label': 'POWER HIGH',
      'reason_detail': 'Power High (weak optical signal).',
      'expected_hero_badge': 'ROUTER: POWER HIGH',
      'expected_wifi_badge': 'POWER HIGH',
    },
  ]) {
    testWidgets('Home and WifiScreen render consumer reason badge ${scenario['badge_label']}', (tester) async {
      SharedPreferences.setMockInitialValues({'absnet_customer_api_token': 'tok_1'});
      final cs = {
        'is_online': scenario['is_online'],
        'status_key': scenario['status_key'],
        'reason_code': scenario['status_key'],
        'reason_label': scenario['reason_label'],
        'badge_label': scenario['badge_label'],
        'reason_detail': scenario['reason_detail'],
        'severity': (scenario['is_online'] == true) ? 'warning' : 'danger',
      };

      final client = MockClient((http.Request req) async {
        if (req.url.path == '/api/customer/me') {
          return _utf8Json({
            'status': 'ok',
            'customer': {
              'id': 640,
              'username': 'nokia640',
              'full_name': 'Aarif Fiber',
              'phone': '9906112233',
              'status': 'Active',
              'connection_type': 'Optical Fiber',
            },
          });
        }
        if (req.url.path == '/api/customer/dashboard') {
          return _utf8Json({
            'status': 'ok',
            'is_online': scenario['is_online'],
            'connection_state': cs,
            'customer': {
              'id': 640,
              'username': 'nokia640',
              'full_name': 'Aarif Fiber',
              'phone': '9906112233',
              'status': 'Active',
              'connection_type': 'Optical Fiber',
              'plan_name': '100 Mbps Plan',
              'download_mbps': 100,
              'upload_mbps': 100,
            },
            'router': {
              'id': 3,
              'serial_number': 'ALCLB40CE781',
              'model': 'G-2425G-A',
              'status': scenario['status_key'],
              'is_online': scenario['is_online'],
            },
            'speed': {
              'status': (scenario['is_online'] == true) ? 'online' : 'offline',
              'download_mbps': 100,
              'upload_mbps': 100,
              'current_download': 1.2,
              'current_upload': 0.4,
              'ping_ms': 4,
              'utilization_percent': 1.2,
            },
            'usage_month': {'month': '2026-12', 'total_gb': 12.0, 'download_gb': 10.0, 'upload_gb': 2.0},
            'sparkline_7d': const [],
            'billing_summary': {'unpaid_count': 0, 'unpaid_total': 0, 'renewal_total_with_gst': 825, 'gst_percent': 18, 'active_gateways': const <String, dynamic>{}},
            'open_tickets_count': 0,
            'active_complaints': const [],
            'advertisements': const [],
          });
        }
        if (req.url.path == '/api/customer/wifi') {
          return _utf8Json({
            'status': 'ok',
            'is_online': scenario['is_online'],
            'connection_state': cs,
            'has_router': true,
            'has_ont': true,
            'device': {
              'id': 3,
              'serial_number': 'ALCLB40CE781',
              'model': 'G-2425G-A',
              'status': scenario['status_key'],
              'is_online': scenario['is_online'],
            },
            'hosts': const [],
          });
        }
        return _utf8Json({'status': 'ok', 'plans': const [], 'invoices': const [], 'payments': const [], 'tickets': const []});
      });

      final api = CustomerApiClient(baseUrl: 'https://user.absnet.in', token: 'tok_1', httpClient: client);
      final state = CustomerAppState(apiClient: api);
      await state.refreshDashboard();
      await state.refreshWifi();

      await tester.pumpWidget(
        MaterialApp(
          home: CustomerShellScreen(state: state),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text(scenario['expected_hero_badge'] as String), findsOneWidget);
      expect(find.text(scenario['reason_label'] as String), findsWidgets);
      expect(find.byKey(const ValueKey('home_router_reason_banner')), findsOneWidget);

      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: WifiScreen(state: state),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text(scenario['expected_wifi_badge'] as String), findsOneWidget);
      await tester.pumpWidget(const SizedBox.shrink());
      api.dispose();
    });
  }
}
