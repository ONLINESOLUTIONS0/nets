import 'dart:convert';
import 'dart:io';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:absnet_customer/app.dart';
import 'package:absnet_customer/core/validators.dart';
import 'package:absnet_customer/models/customer_models.dart';
import 'package:absnet_customer/screens/billing_screen.dart';
import 'package:absnet_customer/screens/dashboard_screen.dart';
import 'package:absnet_customer/screens/login_screen.dart';
import 'package:absnet_customer/screens/plans_screen.dart';
import 'package:absnet_customer/screens/settings_screen.dart';
import 'package:absnet_customer/screens/support_screen.dart';
import 'package:absnet_customer/screens/usage_screen.dart';
import 'package:absnet_customer/screens/wifi_screen.dart';
import 'package:absnet_customer/services/abs_tune_service.dart';
import 'package:absnet_customer/services/apk_file_writer.dart';
import 'package:absnet_customer/services/app_update_service.dart';
import 'package:absnet_customer/services/biometric_service.dart';
import 'package:absnet_customer/services/customer_api_client.dart';
import 'package:absnet_customer/state/customer_app_state.dart';
import 'package:absnet_customer/widgets/promo_ad_popup.dart';
import 'package:absnet_customer/widgets/speedometer_gauge.dart';
import 'package:qr_flutter/qr_flutter.dart';

class _CapturedApiCalls {
  String? lastLoginUser;
  String? lastWifiCommand;
  Map<String, dynamic>? lastWifiPayload;
  String? lastTicketReply;
  String? lastReopenedReason;
  int rebootCalls = 0;
}

MockClient _buildMockHttp([_CapturedApiCalls? captured]) {
  var ticket402Reopened = false;
  return MockClient((http.Request req) async {
    final path = req.url.path;

    if (path == '/api/customer/login') {
      final body = jsonDecode(req.body) as Map<String, dynamic>;
      captured?.lastLoginUser = body['username']?.toString();
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'token': 'cust_token_abc123',
          'customer': {
            'id': 11,
            'username': 'aarif_home',
            'full_name': 'Aarif Ahmad',
            'phone': '9906112233',
            'email': 'aarif@absnet.in',
            'status': 'Active',
            'connection_type': 'Optical Fiber',
            'plan_id': 1,
            'plan_name': 'Fiber Super 100M',
            'download_mbps': 100,
            'upload_mbps': 100,
            'monthly_price': 699,
            'expiry_date': '2026-12-30',
            'days_remaining': 2,
            'area': 'Pulwama Town',
            'pppoe_username': 'aarif_pppoe',
            'static_ip': '100.64.2.10',
            'router_name': 'Pulwama-CCR-01',
            'whatsapp_phone': '7006706169',
            'support_phone': '7006706169',
            'ont_serial': 'ALCLF1234567',
            'ont_rx_power': '-19.2 dBm',
            'fat_code': 'ABS010101',
            'company_name': 'ABSNET Broadband',
          },
        }),
        200,
      );
    }

    if (path == '/api/customer/dashboard') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'customer': {
            'id': 11,
            'username': 'aarif_home',
            'full_name': 'Aarif Ahmad',
            'phone': '9906112233',
            'email': 'aarif@absnet.in',
            'status': 'Active',
            'connection_type': 'Optical Fiber',
            'plan_id': 1,
            'plan_name': 'Fiber Super 100M',
            'download_mbps': 100,
            'upload_mbps': 100,
            'monthly_price': 699,
            'expiry_date': '2026-12-30',
            'days_remaining': 2,
            'area': 'Pulwama Town',
            'pppoe_username': 'aarif_pppoe',
            'static_ip': '100.64.2.10',
            'router_name': 'Pulwama-CCR-01',
            'whatsapp_phone': '7006706169',
            'support_phone': '7006706169',
            'ont_serial': 'ALCLF1234567',
            'ont_rx_power': '-19.2 dBm',
            'fat_code': 'ABS010101',
            'company_name': 'ABSNET Broadband',
          },
          'is_online': true,
          'speed': {
            'status': 'online',
            'download_mbps': 100,
            'upload_mbps': 100,
            'current_download': 42.6,
            'current_upload': 11.4,
            'ping_ms': 7,
            'utilization_percent': 42.6,
          },
          'usage_month': {
            'month': '2026-12',
            'download_gb': 142.5,
            'upload_gb': 28.4,
            'total_gb': 170.9,
            'data_limit_gb': 1000.0,
          },
          'sparkline_7d': [
            {'date': '2026-12-26', 'label': 'Sat', 'download_gb': 12.1, 'upload_gb': 2.0},
            {'date': '2026-12-27', 'label': 'Sun', 'download_gb': 18.4, 'upload_gb': 3.2},
          ],
          'billing_summary': {
            'unpaid_count': 1,
            'unpaid_total': 825.0,
            'renewal_total_with_gst': 824.82,
            'gst_percent': 18,
            'active_gateways': {'razorpay': true, 'cashfree': false, 'payu': true},
          },
          'open_tickets_count': 1,
          'advertisements': [
            {'id': 1, 'title': 'Upgrade to 300 Mbps', 'description': 'Zero installation charges this month'},
          ],
        }),
        200,
      );
    }

    if (path == '/api/customer/usage') {
      final period = req.url.queryParameters['period'] ?? 'daily';
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'period': period,
          'month': '2026-12',
          'chart': {
            'labels': ['Mon', 'Tue', 'Wed'],
            'download': [15.2, 22.8, 19.4],
            'upload': [2.4, 4.1, 3.0],
          },
          'month_totals': {'download_gb': 57.4, 'upload_gb': 9.5, 'total_gb': 66.9},
          'daily_records': [
            {'date': '2026-12-27', 'download_gb': 19.4, 'upload_gb': 3.0, 'total_gb': 22.4},
          ],
        }),
        200,
      );
    }

    if (path == '/api/customer/speed/live') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'speed': {
            'status': 'online',
            'download_mbps': 100,
            'upload_mbps': 100,
            'current_download': 48.2,
            'current_upload': 14.0,
            'ping_ms': 6,
            'utilization_percent': 48.2,
          },
        }),
        200,
      );
    }

    if (path == '/api/customer/speed/download') {
      return http.Response.bytes(List<int>.filled(64 * 1024, 65), 200);
    }

    if (path == '/api/customer/speed/upload') {
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    }

    if (path == '/api/customer/plans') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'current_plan_id': 1,
          'plans': [
            {
              'id': 1,
              'plan_name': 'Fiber Super 100M',
              'category': 'Broadband',
              'download_mbps': 100,
              'upload_mbps': 100,
              'data_limit': 1000,
              'duration_months': 1,
              'monthly_price': 699,
              'gst_percent': 18,
              'total_with_gst': 824.82,
              'is_current': true,
            },
            {
              'id': 2,
              'plan_name': 'Fiber Ultra 300M',
              'category': 'Commercial',
              'download_mbps': 300,
              'upload_mbps': 300,
              'data_limit': null,
              'duration_months': 1,
              'monthly_price': 1199,
              'gst_percent': 18,
              'total_with_gst': 1414.82,
              'burst_download': 450,
              'address_pool': 'pool_ultra',
              'is_current': false,
            },
          ],
        }),
        200,
      );
    }

    if (path == '/api/customer/billing') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'summary': {
            'unpaid_total': 825.0,
            'monthly_base': 699.0,
            'gst_percent': 18.0,
            'tax_amount': 125.82,
            'renewal_total': 824.82,
            'active_gateways': {'razorpay': true, 'cashfree': false, 'payu': true},
          },
          'invoices': [
            {
              'id': 501,
              'invoice_number': 'ABS/26-27/0501',
              'issue_date': '2026-12-01',
              'due_date': '2026-12-08',
              'subtotal': 699.0,
              'tax_amount': 126.0,
              'total_amount': 825.0,
              'status': 'Unpaid',
            },
          ],
          'payments': [
            {
              'id': 901,
              'receipt_number': 'RCPT-20261101-A1',
              'amount': 825.0,
              'payment_method': 'RAZORPAY',
              'reference_number': 'pay_Nov001',
              'date': '2026-11-01',
            },
          ],
        }),
        200,
      );
    }

    if (path == '/api/customer/wifi') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'has_router': true,
          'device': {
            'id': 77,
            'serial_number': 'ALCLF1234567',
            'model': 'G-2425G-A',
            'manufacturer': 'Nokia',
            'status': 'online',
            'ip_address': '100.64.2.15',
          },
          'wifi_2g': {
            'idx': 1,
            'enable': '1',
            'ssid': 'ABSNET_Home_2G',
            'password': 'password123',
            'standard': 'b,g,n',
            'hidden': '0',
            'channel': '6',
            'power': '100',
            'beacon_type': '11i',
            'wpa_cipher': 'AESEncryption',
          },
          'wifi_5g': {
            'idx': 5,
            'enable': '1',
            'ssid': 'ABSNET_Home_5G',
            'password': 'password555',
            'standard': 'a,n,ac',
            'hidden': '0',
            'channel': '149',
            'power': '100',
            'beacon_type': '11i',
            'wpa_cipher': 'AESEncryption',
          },
          'hosts': [
            {'name': 'Pixel-Phone', 'ip': '192.168.1.24', 'mac': 'AA:BB:CC:DD:EE:01', 'active': true},
          ],
        }),
        200,
      );
    }

    if (path == '/api/customer/wifi/update') {
      final body = jsonDecode(req.body) as Map<String, dynamic>;
      captured?.lastWifiCommand = body['command']?.toString();
      captured?.lastWifiPayload = body['payload'] as Map<String, dynamic>?;
      return http.Response(jsonEncode({'status': 'ok', 'message': 'Wi-Fi command queued.'}), 200);
    }

    if (path == '/api/customer/wifi/reboot') {
      if (captured != null) captured.rebootCalls++;
      return http.Response(
        jsonEncode({'status': 'ok', 'message': 'Router reboot command sent successfully.'}),
        200,
      );
    }

    if (path == '/api/customer/wifi/test') {
      return http.Response(
        jsonEncode({'status': 'ok', 'is_online': true, 'message': 'Router diagnostic executed. Status: Connected & Online'}),
        200,
      );
    }

    if (path == '/api/customer/tickets') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'tickets': [
            {
              'id': 401,
              'subject': 'ONT Optical Check',
              'description': 'Checking fiber signal',
              'status': 'Open',
              'priority': 'Medium',
              'happy_code': '654321',
              'comments_count': 1,
              'updated_human': '5m ago',
            },
            {
              'id': 402,
              'subject': 'Line Disconnect at Drop Box',
              'description': 'Optical signal drop',
              'status': ticket402Reopened ? 'Open' : 'Closed',
              'priority': 'High',
              'happy_code': '998877',
              'opm_dbm': -18.42,
              'closure_notes': 'Replaced patch cord and verified signal.',
              'comments_count': ticket402Reopened ? 2 : 1,
              'updated_human': '1h ago',
            },
          ],
        }),
        200,
      );
    }

    if (path == '/api/customer/tickets/401/messages') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'ticket': {
            'id': 401,
            'subject': 'ONT Optical Check',
            'status': 'Open',
            'priority': 'Medium',
            'happy_code': '654321',
          },
          'messages': [
            {
              'id': 'orig_401',
              'is_staff': false,
              'sender_name': 'You',
              'comment': 'Checking fiber signal\n\n[attachment:https://user.absnet.in/uploads/tickets/test.jpg]',
              'time': '10:00 AM',
            },
            {'id': '1', 'is_staff': true, 'sender_name': 'NOC Support', 'comment': 'Signal looks healthy at -19 dBm.', 'time': '10:05 AM'},
          ],
        }),
        200,
      );
    }

    if (path == '/api/customer/tickets/402/messages') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'ticket': {
            'id': 402,
            'subject': 'Line Disconnect at Drop Box',
            'description': 'Optical signal drop',
            'status': ticket402Reopened ? 'Open' : 'Closed',
            'priority': 'High',
            'happy_code': '998877',
            'opm_dbm': -18.42,
            'closure_notes': 'Replaced patch cord and verified signal.',
          },
          'messages': [
            {'id': '10', 'is_staff': true, 'sender_name': 'Field Engineer', 'comment': 'Resolved after splicing drop cable.', 'time': '09:30 AM'},
          ],
        }),
        200,
      );
    }

    if (path == '/api/customer/tickets/402/reopen') {
      final body = jsonDecode(req.body) as Map<String, dynamic>;
      ticket402Reopened = true;
      captured?.lastReopenedReason = body['reason']?.toString();
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'message': 'Ticket reopened.',
          'ticket': {
            'id': 402,
            'subject': 'Line Disconnect at Drop Box',
            'description': 'Optical signal drop',
            'status': 'Open',
            'priority': 'High',
            'happy_code': '998877',
            'opm_dbm': -18.42,
            'closure_notes': 'Replaced patch cord and verified signal.',
            'comments_count': 2,
            'updated_human': 'Just now',
          },
        }),
        200,
      );
    }

    if (path == '/api/customer/tickets/401/reply') {
      final body = jsonDecode(req.body) as Map<String, dynamic>;
      captured?.lastTicketReply = body['comment']?.toString();
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'message': {
            'id': '2',
            'is_staff': false,
            'sender_name': 'You',
            'comment': body['comment'],
            'time': '10:06 AM',
          },
        }),
        200,
      );
    }

    return http.Response(jsonEncode({'status': 'ok'}), 200);
  });
}

Future<CustomerAppState> _loggedInState([_CapturedApiCalls? captured]) async {
  SharedPreferences.setMockInitialValues({
    'absnet_customer_api_token': 'cust_token_abc123',
    'absnet_customer_dark_theme': true,
    'absnet_customer_abs_tune_enabled': true,
  });
  BiometricService.availableOverride = () async => true;
  BiometricService.authOverride = (_, _) async => true;
  AbsTuneService.playTuneOverride = () async => true;
  AbsTuneService.alertOverride = (_, _, _) async => true;
  AbsTuneService.scheduleOverride = (_, _, _, _, _) async => 4;
  AbsTuneService.cancelOverride = () async {};
  AppUpdateService.checkOverride = () async => const AppUpdateRelease(
        version: '9.9.0',
        buildNumber: 99,
        tag: 'customer-app-latest',
        downloadUrl: 'https://example.com/absnet-customer-app.apk',
        apkSizeBytes: 24 * 1024 * 1024,
      );

  final state = CustomerAppState(
    apiClient: CustomerApiClient(
      baseUrl: 'https://user.absnet.in',
      httpClient: _buildMockHttp(captured),
    ),
  );
  await state.boot(checkUpdates: false);
  return state;
}

void main() {
  tearDown(() {
    BiometricService.availableOverride = null;
    BiometricService.authOverride = null;
    AbsTuneService.playTuneOverride = null;
    AbsTuneService.alertOverride = null;
    AbsTuneService.scheduleOverride = null;
    AbsTuneService.cancelOverride = null;
    AppUpdateService.checkOverride = null;
  });

  test('FormValidators & Customer models validate & parse accurately', () {
    expect(FormValidators.email('bad-email'), isNotNull);
    expect(FormValidators.email('customer@absnet.in'), isNull);
    expect(FormValidators.phone('9906112233'), isNull);
    expect(FormValidators.phone('12345'), isNotNull);
    expect(FormValidators.password('123'), isNotNull);
    expect(FormValidators.password('secret99'), isNull);

    final p = CustomerProfile.fromJson({
      'id': 1,
      'username': 'u1',
      'full_name': 'Zoya Tariq',
      'phone': '9906112233',
      'download_mbps': 150,
      'days_remaining': 2,
    });
    expect(p.displayInitials, 'ZT');
    expect(p.isExpiringSoon, isTrue);
  });

  testWidgets('Clean LoginScreen hides server bar & signs customer in', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final captured = _CapturedApiCalls();
    final state = CustomerAppState(
      apiClient: CustomerApiClient(
        baseUrl: 'https://user.absnet.in',
        httpClient: _buildMockHttp(captured),
      ),
    );
    state.initialized = true;

    await tester.pumpWidget(AbsnetCustomerApp(state: state));
    await tester.pumpAndSettle();

    expect(find.text('ABSNET Customer'), findsOneWidget);
    expect(find.textContaining('Connected ISP Server'), findsNothing);
    expect(find.textContaining('Check Update'), findsNothing);

    await tester.enterText(find.byKey(const ValueKey('login_username')), 'aarif_home');
    await tester.enterText(find.byKey(const ValueKey('login_password')), 'secret123');
    await tester.tap(find.byKey(const ValueKey('login_submit_btn')));
    await tester.pumpAndSettle();

    expect(captured.lastLoginUser, 'aarif_home');
    expect(state.isLoggedIn, isTrue);
    expect(find.text('Connection Online'), findsOneWidget);
    expect(find.text('OPTICAL POWER'), findsOneWidget);
    expect(find.text('FIBER HEALTH'), findsOneWidget);
    await tester.scrollUntilVisible(
      find.text('MY WI-FI & DEVICE HEALTH'),
      250,
      scrollable: find.byType(Scrollable).first,
    );
    expect(find.text('MY WI-FI & DEVICE HEALTH'), findsOneWidget);
    expect(find.textContaining('Pulwama-CCR-01'), findsNothing);
    expect(find.textContaining('ABS010101'), findsNothing);
  });

  testWidgets('Dashboard, Speed Test, Plans tab, Billing, Wi-Fi & Support Ticket flows work cleanly', (tester) async {
    final captured = _CapturedApiCalls();
    final state = await _loggedInState(captured);

    await tester.pumpWidget(MaterialApp(home: CustomerShellScreen(state: state)));
    await tester.pumpAndSettle();

    expect(find.text('Connection Online'), findsOneWidget);
    expect(find.text('OPTICAL POWER'), findsOneWidget);
    expect(find.text('FIBER HEALTH'), findsOneWidget);
    expect(find.text('Pending Bill: ₹825'), findsOneWidget);
    expect(find.text('ACCOUNT'), findsOneWidget);
    expect(find.text('MONTH USAGE'), findsOneWidget);
    expect(find.text('RENEWAL'), findsOneWidget);

    // Tap dedicated Plan bottom tab to view current plan & upgrades
    await tester.tap(find.text('Plan').last);
    await tester.pumpAndSettle();
    expect(find.text('CURRENT ACTIVE PLAN'), findsOneWidget);
    expect(find.text('Fiber Super 100M'), findsWidgets);
    expect(find.text('Fiber Ultra 300M'), findsOneWidget);

    await tester.tap(find.text('Home').last);
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(
      find.text('Live Speedometer'),
      200,
      scrollable: find.byType(Scrollable).first,
    );
    expect(find.text('Live Speedometer'), findsOneWidget);
    await tester.drag(find.byType(Scrollable).first, const Offset(0, 400));
    await tester.pumpAndSettle();

    // Navigate to Usage & Speed Test tab
    await tester.tap(find.text('Usage').last);
    await tester.pumpAndSettle();
    expect(find.text('Real-Time Speed Diagnostic'), findsOneWidget);
    final speedBtn = find.byKey(const ValueKey('run_speed_test_btn'));
    await tester.ensureVisible(speedBtn);
    await tester.pumpAndSettle();
    await tester.tap(speedBtn);
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(
      find.text('Monthly'),
      200,
      scrollable: find.byWidgetPredicate((w) => w is Scrollable && w.axisDirection == AxisDirection.down).last,
    );
    expect(find.text('Monthly'), findsOneWidget);

    // Navigate to Billing tab
    await tester.tap(find.text('Billing').last);
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(
      find.text('ABS/26-27/0501'),
      150,
      scrollable: find.byWidgetPredicate((w) => w is Scrollable && w.axisDirection == AxisDirection.down).last,
    );
    expect(find.text('ABS/26-27/0501'), findsOneWidget);

    // Open Plans from Billing ("Change Plan") switches directly to Plan tab
    await tester.ensureVisible(find.text('Change Plan'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Change Plan'));
    await tester.pumpAndSettle();
    expect(find.text('Fiber Ultra 300M'), findsOneWidget);

    // Navigate to Wi-Fi tab and execute Ping Diagnostic
    await tester.tap(find.text('Wi-Fi').last);
    await tester.pumpAndSettle();
    expect(find.text('ABSNET_Home_2G'), findsOneWidget);
    await tester.tap(find.text('Ping Diagnostic'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Connected & Online'), findsOneWidget);
    await tester.scrollUntilVisible(
      find.text('Pixel-Phone'),
      250,
      scrollable: find.byWidgetPredicate((w) => w is Scrollable && w.axisDirection == AxisDirection.down).last,
    );
    expect(find.text('Pixel-Phone'), findsOneWidget);

    // Navigate to Support tab & send a reply
    await tester.tap(find.text('Support').last);
    await tester.pumpAndSettle();
    await tester.ensureVisible(find.text('#401 • ONT Optical Check'));
    await tester.pumpAndSettle();
    expect(find.text('#401 • ONT Optical Check'), findsOneWidget);
    expect(find.text('Code 654321'), findsOneWidget);
    await tester.tap(find.text('#401 • ONT Optical Check'));
    await tester.pumpAndSettle();
    expect(find.byKey(const ValueKey('ticket_happy_code_banner')), findsOneWidget);
    expect(find.textContaining('654321'), findsOneWidget);
    expect(find.textContaining('-19 dBm'), findsOneWidget);
    await tester.enterText(find.byType(TextField).last, 'Thank you NOC');
    await tester.tap(find.byIcon(Icons.send_rounded));
    await tester.pumpAndSettle();
    expect(captured.lastTicketReply, 'Thank you NOC');
  });

  testWidgets('SupportScreen renders OPM telemetry and allows reopening closed tickets', (tester) async {
    final captured = _CapturedApiCalls();
    final state = await _loggedInState(captured);

    await tester.pumpWidget(MaterialApp(home: Scaffold(body: SupportScreen(state: state))));
    await tester.pumpAndSettle();

    await tester.tap(find.widgetWithText(ChoiceChip, 'Closed'));
    await tester.pumpAndSettle();
    expect(find.text('#402 • Line Disconnect at Drop Box'), findsOneWidget);

    await tester.tap(find.text('#402 • Line Disconnect at Drop Box'));
    await tester.pumpAndSettle();

    expect(find.byKey(const ValueKey('ticket_closure_summary_banner')), findsOneWidget);
    expect(find.textContaining('-18.42 dBm'), findsOneWidget);
    expect(find.textContaining('Replaced patch cord and verified signal.'), findsOneWidget);
    expect(find.byKey(const ValueKey('reopen_ticket_btn')), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey('reopen_ticket_btn')));
    await tester.pumpAndSettle();
    await tester.enterText(find.byKey(const ValueKey('reopen_reason_input')), 'LOS came back');
    await tester.tap(find.byKey(const ValueKey('confirm_reopen_ticket_btn')));
    await tester.pumpAndSettle();

    expect(captured.lastReopenedReason, 'LOS came back');
    expect(find.byKey(const ValueKey('reopen_ticket_btn')), findsNothing);
    expect(find.text('Write a reply to support...'), findsOneWidget);
  });

  testWidgets('Settings toggles Biometric Lock Screen, ABS Tune & OTA Update sheet', (tester) async {
    final state = await _loggedInState();

    await tester.pumpWidget(AbsnetCustomerApp(state: state));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const ValueKey('open_settings_btn')));
    await tester.pumpAndSettle();
    expect(find.text('Account & Security Settings'), findsOneWidget);

    // Test ABS Tune preview & OTA Check on SettingsScreen vertical ListView
    final settingsScroll = find
        .descendant(
          of: find.byType(ListView).last,
          matching: find.byType(Scrollable),
        )
        .first;
    final tuneBtn = find.byKey(const ValueKey('test_abs_tune_btn'));
    await tester.scrollUntilVisible(tuneBtn, 200, scrollable: settingsScroll);
    await tester.ensureVisible(tuneBtn);
    await tester.pumpAndSettle();
    await tester.tap(tuneBtn);
    await tester.pumpAndSettle();
    expect(find.textContaining('ABS Alert Notification Tune'), findsWidgets);

    // Open OTA Update bottom sheet and verify Check Again button renders
    final updateTile = find.byKey(const ValueKey('check_customer_update_tile'));
    await tester.scrollUntilVisible(updateTile, 180, scrollable: settingsScroll);
    await tester.ensureVisible(updateTile);
    await tester.pumpAndSettle();
    expect(find.byKey(const ValueKey('expiry_alert_schedule_tile')), findsOneWidget);
    await tester.tap(updateTile);
    await tester.pumpAndSettle();
    expect(find.text('ABSNET Customer App Update'), findsOneWidget);
    Navigator.of(tester.element(find.text('ABSNET Customer App Update'))).pop();
    await tester.pumpAndSettle();

    // Enable Fingerprint unlock then lock app
    final bioSwitch = find.text('Fingerprint / Screen Unlock');
    await tester.scrollUntilVisible(bioSwitch, -200, scrollable: settingsScroll);
    await tester.ensureVisible(bioSwitch);
    await tester.pumpAndSettle();
    await tester.tap(bioSwitch);
    await tester.pumpAndSettle();
    expect(state.biometricEnabled, isTrue);

    final lockBtn = find.text('Lock App Now');
    await tester.scrollUntilVisible(lockBtn, 200, scrollable: settingsScroll);
    await tester.ensureVisible(lockBtn);
    await tester.pumpAndSettle();
    BiometricService.authOverride = (_, _) async => false;
    await tester.tap(lockBtn);
    await tester.pumpAndSettle();
    expect(find.byKey(const ValueKey('biometric_unlock_btn')), findsOneWidget);
    expect(find.text('Unlock with Fingerprint'), findsOneWidget);
  });

  testWidgets('Standalone screen renders PlansScreen with burst & pool details', (tester) async {
    final state = await _loggedInState();
    await tester.pumpWidget(MaterialApp(home: PlansScreen(state: state)));
    await tester.pumpAndSettle();
    expect(find.text('Broadband Plans & Upgrades'), findsOneWidget);
    expect(find.text('CURRENT ACTIVE PLAN'), findsOneWidget);
    expect(find.text('Fiber Super 100M'), findsWidgets);
    expect(find.text('Burst 450M'), findsOneWidget);
    expect(find.text('True Unlimited Data'), findsWidgets);
    expect(find.textContaining('IP Pool:'), findsNothing);
  });

  testWidgets('HTTP 401 from protected endpoint clears session cleanly', (tester) async {
    SharedPreferences.setMockInitialValues({'absnet_customer_api_token': 'stale_tok'});
    final state = CustomerAppState(
      apiClient: CustomerApiClient(
        baseUrl: 'https://user.absnet.in',
        httpClient: MockClient((_) async => http.Response(jsonEncode({'status': 'error'}), 401)),
      ),
    );
    state.initialized = true;
    state.api.token = 'stale_tok';
    state.customer = CustomerProfile.fromJson({'id': 1, 'username': 'u1', 'full_name': 'U1', 'phone': '9906000000'});

    try {
      await state.refreshBilling();
    } catch (_) {}

    expect(state.isLoggedIn, isFalse);
    expect(state.errorMessage, contains('Session expired'));
  });

  testWidgets('Standalone Billing, Wifi, Support, Usage, Settings render safely', (tester) async {
    final state = await _loggedInState();
    for (final widget in [
      Scaffold(body: UsageScreen(state: state)),
      Scaffold(body: BillingScreen(state: state)),
      Scaffold(body: WifiScreen(state: state)),
      Scaffold(body: SupportScreen(state: state)),
      SettingsScreen(state: state),
      LoginScreen(state: state),
    ]) {
      await tester.pumpWidget(MaterialApp(home: widget));
      await tester.pumpAndSettle();
    }
  });

  testWidgets('Background 7/3/2/1-day expiry alerts sync on boot, show 7-day notice & cancel on logout', (tester) async {
    SharedPreferences.setMockInitialValues({
      'absnet_customer_api_token': 'cust_token_7d',
      'absnet_customer_dark_theme': true,
      'absnet_customer_abs_tune_enabled': true,
    });
    BiometricService.availableOverride = () async => false;
    AbsTuneService.playTuneOverride = () async => true;

    String? scheduledExpiry;
    String? alertedTitle;
    String? alertedBody;
    var cancelledCount = 0;

    AbsTuneService.scheduleOverride = (expiry, plan, name, due, playTune) async {
      scheduledExpiry = expiry;
      return 5;
    };
    AbsTuneService.alertOverride = (title, body, playTune) async {
      alertedTitle = title;
      alertedBody = body;
      return true;
    };
    AbsTuneService.cancelOverride = () async {
      cancelledCount++;
    };

    final state = CustomerAppState(
      apiClient: CustomerApiClient(
        baseUrl: 'https://user.absnet.in',
        httpClient: MockClient((http.Request req) async {
          if (req.url.path == '/api/customer/dashboard') {
            return http.Response(
              jsonEncode({
                'status': 'ok',
                'customer': {
                  'id': 21,
                  'username': 'seven_day_user',
                  'full_name': 'Tariq Lone',
                  'phone': '9906554433',
                  'status': 'Active',
                  'plan_id': 1,
                  'plan_name': 'Fiber Super 100M',
                  'download_mbps': 100,
                  'upload_mbps': 100,
                  'monthly_price': 699,
                  'expiry_date': '2027-01-04',
                  'days_remaining': 7,
                  'company_name': 'ABSNET Broadband',
                },
                'is_online': true,
                'speed': {'status': 'online', 'download_mbps': 100, 'upload_mbps': 100, 'current_download': 20, 'current_upload': 5, 'ping_ms': 8, 'utilization_percent': 20},
                'usage_month': {'month': '2026-12', 'download_gb': 10, 'upload_gb': 2, 'total_gb': 12},
                'sparkline_7d': const [],
                'billing_summary': {'unpaid_count': 0, 'unpaid_total': 0, 'renewal_total_with_gst': 824.82, 'gst_percent': 18, 'active_gateways': {'razorpay': true}},
                'open_tickets_count': 0,
                'advertisements': const [],
              }),
              200,
            );
          }
          return http.Response(jsonEncode({'status': 'ok'}), 200);
        }),
      ),
    );

    await state.boot(checkUpdates: false);
    expect(scheduledExpiry, '2027-01-04');
    expect(alertedTitle, 'ABSNET Plan Renewal Alert');
    expect(alertedBody, contains('1 week (7 days)'));

    await tester.pumpWidget(MaterialApp(home: CustomerShellScreen(state: state, enableLivePolling: false)));
    await tester.pumpAndSettle();

    await tester.tap(find.byTooltip('Alerts'));
    await tester.pumpAndSettle();
    expect(find.text('Plan expiring in 1 week (7 days)'), findsOneWidget);
    expect(find.textContaining('7, 3, 2 & 1 day'), findsOneWidget);

    await state.logout();
    expect(cancelledCount, 1);
  });

  testWidgets('Live speed formatter, Share Wi-Fi QR Code, and masked password guard render properly', (tester) async {
    expect(CustomerSpeedData.formatRate(0.45, 450000), '450 Kbps');
    expect(CustomerSpeedData.formatRate(42.6, 42600000), '42.6 Mbps');
    expect(CustomerSpeedData.formatRate(0, 0), '0 Kbps');

    SharedPreferences.setMockInitialValues({
      'absnet_customer_api_token': 'cust_token_wifi',
      'absnet_customer_dark_theme': true,
    });
    BiometricService.availableOverride = () async => false;

    final state = CustomerAppState(
      apiClient: CustomerApiClient(
        baseUrl: 'https://user.absnet.in',
        httpClient: MockClient((http.Request req) async {
          if (req.url.path == '/api/customer/wifi') {
            return http.Response(
              jsonEncode({
                'status': 'ok',
                'has_router': true,
                'device': {
                  'id': 77,
                  'serial_number': 'HWTC93220D2E',
                  'model': 'FS-HGR2001VW-D',
                  'manufacturer': 'HWTC',
                  'status': 'online',
                  'ip_address': '192.168.66.5',
                },
                'wifi_2g': {
                  'idx': 6,
                  'enable': '1',
                  'ssid': 'ABSNET 6',
                  'password': '',
                  'is_open': false,
                  'password_hidden_by_router': true,
                  'standard': 'b,g,n',
                  'hidden': '0',
                  'channel': '11',
                  'power': '100',
                  'beacon_type': 'WPAand11i',
                  'wpa_cipher': 'AESEncryption',
                },
                'wifi_5g': {
                  'idx': 1,
                  'enable': '1',
                  'ssid': 'ABSNET 5G',
                  'password': 'SuperSecret5G',
                  'is_open': false,
                  'password_hidden_by_router': false,
                  'standard': 'ac',
                  'hidden': '0',
                  'channel': '0',
                  'power': '100',
                  'beacon_type': 'WPAand11i',
                  'wpa_cipher': 'AESEncryption',
                },
                'hosts': const [],
              }),
              200,
            );
          }
          return http.Response(jsonEncode({'status': 'ok'}), 200);
        }),
      ),
    );
    state.initialized = true;
    state.api.token = 'cust_token_wifi';
    state.customer = CustomerProfile.fromJson({
      'id': 650,
      'username': '8803433877',
      'full_name': 'FIRDOUS',
      'phone': '8803433877',
    });

    await tester.pumpWidget(MaterialApp(home: Scaffold(body: WifiScreen(state: state))));
    await tester.pumpAndSettle();

    // 2.4G band with router-masked empty password must NEVER show 'Open'
    expect(find.byKey(const ValueKey('band_pass_text_6')), findsOneWidget);
    expect(find.text('Protected (Hidden)'), findsOneWidget);
    expect(find.text('Open'), findsNothing);

    // 5G band with known password defaults masked ('••••••••')
    expect(find.text('SuperSecret5G'), findsNothing);
    expect(find.text('••••••••'), findsOneWidget);

    // Share 5G band renders real QrImageView AND keeps password masked until eye toggle clicked
    await tester.ensureVisible(find.text('Share').last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Share').last);
    await tester.pumpAndSettle();
    expect(find.byKey(const ValueKey('wifi_qr_image_1')), findsOneWidget);
    expect(find.byType(QrImageView), findsOneWidget);
    expect(find.text('••••••••••••'), findsOneWidget);
    expect(find.text('SuperSecret5G'), findsNothing);

    await tester.tap(find.byKey(const ValueKey('share_pass_toggle_1')));
    await tester.pumpAndSettle();
    expect(find.text('SuperSecret5G'), findsOneWidget);

    Navigator.of(tester.element(find.text('Share 5 GHz Wi-Fi'))).pop();
    await tester.pumpAndSettle();

    // Share 2.4G band (router-masked) prompts for password instead of showing '(Open Network)',
    // and generates QrImageView live once password is entered
    await tester.ensureVisible(find.text('Share').first);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Share').first);
    await tester.pumpAndSettle();
    expect(find.textContaining('Open Network'), findsNothing);
    expect(find.byKey(const ValueKey('share_qr_pass_input_6')), findsOneWidget);
    await tester.enterText(find.byKey(const ValueKey('share_qr_pass_input_6')), 'MyRouterPass99');
    await tester.pumpAndSettle();
    expect(find.byKey(const ValueKey('wifi_qr_image_6')), findsOneWidget);
  });

  test('OTA APK writer downloads atomically into updates/ cacheDir and skips re-download on verified match', () async {
    final tmp = await Directory.systemTemp.createTemp('absnet_cust_ota_test_');
    try {
      final apkBytes = List<int>.filled(1200 * 1024, 0x5A);
      var httpCalls = 0;
      final client = MockClient((req) async {
        httpCalls++;
        return http.Response.bytes(apkBytes, 200);
      });

      final firstPath = await streamUrlToFile(
        client: client,
        url: Uri.parse('https://example.invalid/absnet-customer-app.apk'),
        directoryPath: tmp.path,
        fileName: 'absnet-customer-update.apk',
        releaseKey: '1.0.8+8',
        expectedBytes: apkBytes.length,
        onProgress: (_, _) {},
      );
      expect(httpCalls, 1);
      expect(firstPath.contains('${Platform.pathSeparator}updates${Platform.pathSeparator}') || firstPath.contains('/updates/'), isTrue);
      expect(await File(firstPath).length(), apkBytes.length);

      // Calling again with same releaseKey must reuse verified cached file without re-downloading
      final secondPath = await streamUrlToFile(
        client: client,
        url: Uri.parse('https://example.invalid/absnet-customer-app.apk'),
        directoryPath: tmp.path,
        fileName: 'absnet-customer-update.apk',
        releaseKey: '1.0.8+8',
        expectedBytes: apkBytes.length,
        onProgress: (_, _) {},
      );
      expect(secondPath, firstPath);
      expect(httpCalls, 1);

      // Newer releaseKey must fetch new APK
      final thirdPath = await streamUrlToFile(
        client: client,
        url: Uri.parse('https://example.invalid/absnet-customer-app.apk'),
        directoryPath: tmp.path,
        fileName: 'absnet-customer-update.apk',
        releaseKey: '1.0.9+9',
        expectedBytes: apkBytes.length,
        onProgress: (_, _) {},
      );
      expect(thirdPath, firstPath);
      expect(httpCalls, 2);
    } finally {
      await tmp.delete(recursive: true);
    }
  });

  testWidgets('UsageScreen displays twin car speedometers for Download and Upload', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final client = _buildMockHttp();
    final state = CustomerAppState(
      apiClient: CustomerApiClient(baseUrl: 'https://example.invalid', httpClient: client),
    );
    state.initialized = true;
    state.api.token = 'cust_token_usage';
    await state.login('aarif_home', 'pass123');

    await tester.pumpWidget(MaterialApp(home: Scaffold(body: UsageScreen(state: state))));
    await tester.pumpAndSettle();

    expect(find.byType(CarSpeedometerGauge), findsNWidgets(2));
    expect(find.byKey(const ValueKey('download_speedometer_gauge')), findsOneWidget);
    expect(find.byKey(const ValueKey('upload_speedometer_gauge')), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey('run_speed_test_btn')));
    await tester.pumpAndSettle();
    expect(find.byType(CarSpeedometerGauge), findsNWidgets(2));
  });

  testWidgets('WifiScreen shows instant OFFLINE badge near model and executes router Reboot flow', (tester) async {
    SharedPreferences.setMockInitialValues({});
    var isRebooted = false;
    var rebootRequests = 0;

    final client = MockClient((req) async {
      final path = req.url.path;
      if (path == '/api/customer/wifi') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'has_router': true,
            'device': {
              'id': 88,
              'serial_number': 'HWTC93220D2E',
              'model': 'FS-HGR2001VW-D',
              'manufacturer': 'Huawei',
              'status': isRebooted ? 'rebooting' : 'offline',
              'is_online': false,
              'last_inform_human': isRebooted ? 'just now' : '18 minutes ago',
              'ip_address': '192.168.66.5',
            },
            'wifi_2g': {'idx': 1, 'enable': '1', 'ssid': 'ABSNET_2G', 'password': 'pass2g123'},
            'hosts': [],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (path == '/api/customer/wifi/reboot') {
        rebootRequests++;
        isRebooted = true;
        return http.Response(
          jsonEncode({'status': 'ok', 'message': 'Reboot command sent to router.'}),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final state = CustomerAppState(
      apiClient: CustomerApiClient(baseUrl: 'https://example.invalid', httpClient: client),
    );
    state.initialized = true;
    state.api.token = 'cust_token_reboot';
    state.customer = CustomerProfile.fromJson({
      'id': 11,
      'username': 'aarif_home',
      'full_name': 'Aarif Ahmad',
      'phone': '9906112233',
    });

    await tester.pumpWidget(MaterialApp(home: Scaffold(body: WifiScreen(state: state))));
    await tester.pumpAndSettle();

    expect(find.byKey(const ValueKey('router_live_status_badge')), findsOneWidget);
    expect(find.text('OFFLINE'), findsOneWidget);
    expect(find.byKey(const ValueKey('router_offline_alert')), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey('reboot_router_btn')));
    await tester.pumpAndSettle();
    expect(find.text('Reboot Wi-Fi Router?'), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey('confirm_reboot_router_btn')));
    await tester.pumpAndSettle();

    expect(rebootRequests, 1);
    expect(find.text('REBOOTING'), findsOneWidget);
    expect(find.byKey(const ValueKey('router_rebooting_alert')), findsOneWidget);
  });

  testWidgets('PromoAdPopupOverlay displays network ad artwork and closes when swiped horizontally', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final client = MockClient((req) async {
      if (req.url.path == '/api/customer/dashboard') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'is_online': true,
            'customer': {
              'id': 11,
              'username': 'aarif_home',
              'full_name': 'Aarif Ahmad',
              'phone': '9906112233',
              'status': 'Active',
              'plan_name': 'Fiber Super 100M',
              'download_mbps': 100,
              'upload_mbps': 100,
              'monthly_price': 699,
            },
            'speed': {
              'status': 'online',
              'download_mbps': 100,
              'upload_mbps': 100,
              'current_download': 25.0,
              'current_upload': 8.0,
              'ping_ms': 6,
            },
            'usage_month': {
              'month': '2026-12',
              'download_gb': 10,
              'upload_gb': 2,
              'total_gb': 12,
            },
            'sparkline_7d': [],
            'billing_summary': {
              'unpaid_count': 0,
              'unpaid_total': 0,
              'renewal_total_with_gst': 824.82,
              'gst_percent': 18,
              'active_gateways': {},
            },
            'open_tickets_count': 0,
            'advertisements': [
              {
                'id': 91,
                'title': 'Mega Speed Festive Deal',
                'description': 'Zero installation charges this week!',
                'image_url': 'https://user.absnet.in/uploads/ads/test_popup.png',
                'position': 'popup',
              },
            ],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final state = CustomerAppState(
      apiClient: CustomerApiClient(baseUrl: 'https://example.invalid', httpClient: client),
    );
    state.initialized = true;
    state.api.token = 'cust_token_popup';
    state.customer = CustomerProfile.fromJson({
      'id': 11,
      'username': 'aarif_home',
      'full_name': 'Aarif Ahmad',
      'phone': '9906112233',
    });
    await state.refreshDashboard();

    await tester.pumpWidget(
      MaterialApp(home: CustomerShellScreen(state: state, enableLivePolling: false)),
    );
    await tester.pumpAndSettle();

    expect(find.byKey(const ValueKey('promo_popup_overlay')), findsOneWidget);
    expect(find.byType(PromoAdPopupOverlay), findsOneWidget);
    expect(find.byType(Image), findsWidgets);

    await tester.fling(find.byType(Dismissible).first, const Offset(500, 0), 1500);
    await tester.pumpAndSettle();

    expect(state.promoPopupDismissed, isTrue);
    expect(find.byKey(const ValueKey('promo_popup_overlay')), findsNothing);
  });

  testWidgets('WifiScreen allows blocking and unblocking connected devices via /api/customer/wifi/block-host', (tester) async {
    SharedPreferences.setMockInitialValues({});
    var blockedGuest = false;
    final recordedActions = <String>[];

    final client = MockClient((req) async {
      final path = req.url.path;
      if (path == '/api/customer/wifi') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'has_router': true,
            'device': {
              'id': 90,
              'serial_number': 'HWTC93220D2E',
              'model': 'FS-HGR2001VW-D',
              'status': 'online',
              'is_online': true,
              'ip_address': '192.168.66.5',
            },
            'wifi_2g': {'idx': 6, 'enable': '1', 'ssid': 'ABSNET_2G', 'password': 'pass2g123'},
            'hosts': [
              {
                'name': 'Guest-iPhone',
                'ip': '192.168.120.7',
                'mac': '62:D6:3A:19:7A:7D',
                'active': !blockedGuest,
                'blocked': blockedGuest,
              },
            ],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (req.url.path == '/api/customer/wifi/block-host') {
        final body = jsonDecode(req.body) as Map<String, dynamic>;
        final act = body['action'].toString();
        recordedActions.add('$act:${body['mac']}');
        blockedGuest = act == 'block';
        return http.Response(
          jsonEncode({'status': 'ok', 'message': 'Host updated'}),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final state = CustomerAppState(
      apiClient: CustomerApiClient(baseUrl: 'https://example.invalid', httpClient: client),
    );
    state.initialized = true;
    state.api.token = 'cust_token_block';
    state.customer = CustomerProfile.fromJson({
      'id': 11,
      'username': 'aarif_home',
      'full_name': 'Aarif Ahmad',
      'phone': '9906112233',
    });

    await tester.pumpWidget(MaterialApp(home: Scaffold(body: WifiScreen(state: state))));
    await tester.pumpAndSettle();

    final blockBtn = find.byKey(const ValueKey('block_host_btn_62:D6:3A:19:7A:7D'));
    await tester.scrollUntilVisible(
      blockBtn,
      200,
      scrollable: find.byWidgetPredicate((w) => w is Scrollable && w.axisDirection == AxisDirection.down).last,
    );
    await tester.pumpAndSettle();
    expect(blockBtn, findsOneWidget);

    await tester.tap(blockBtn);
    await tester.pumpAndSettle();
    expect(find.text('Block Wi-Fi Device?'), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey('confirm_host_block_btn')));
    await tester.pumpAndSettle();

    expect(recordedActions, ['block:62:D6:3A:19:7A:7D']);
    expect(find.text('Blocked'), findsOneWidget);
    final unblockBtn = find.byKey(const ValueKey('unblock_host_btn_62:D6:3A:19:7A:7D'));
    await tester.ensureVisible(unblockBtn);
    await tester.pumpAndSettle();
    expect(unblockBtn, findsOneWidget);

    await tester.tap(unblockBtn);
    await tester.pumpAndSettle();
    expect(find.text('Unblock Wi-Fi Device?'), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey('confirm_host_block_btn')));
    await tester.pumpAndSettle();
    expect(recordedActions, ['block:62:D6:3A:19:7A:7D', 'unblock:62:D6:3A:19:7A:7D']);
  });

  testWidgets('Customer dashboard displays active auto-complaint number and auto-hides when cleared', (tester) async {
    SharedPreferences.setMockInitialValues({});
    var faultActive = true;

    final client = MockClient((http.Request req) async {
      if (req.url.path == '/api/customer/dashboard') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'customer': {
              'id': 11,
              'username': 'aarif_home',
              'full_name': 'Aarif Ahmad',
              'phone': '9906112233',
              'status': 'Active',
              'connection_type': 'Optical Fiber',
              'plan_name': 'Fiber Super 100M',
            },
            'is_online': !faultActive,
            'speed': {'status': faultActive ? 'offline' : 'online', 'download_mbps': 100, 'upload_mbps': 100},
            'usage_month': {'month': '2026-12', 'download_gb': 10, 'upload_gb': 2, 'total_gb': 12},
            'sparkline_7d': const [],
            'billing_summary': {'unpaid_count': 0, 'unpaid_total': 0, 'renewal_total_with_gst': 699, 'gst_percent': 18},
            'open_tickets_count': faultActive ? 1 : 0,
            'active_complaints': faultActive
                ? [
                    {
                      'id': 45,
                      'complaint_number': '#45',
                      'subject': '[AUTO-LOS] Red LOS Light • Pulwama-OLT',
                      'status': 'Open',
                      'priority': 'High',
                      'category': 'los',
                      'is_auto_fault': true,
                      'assigned_engineer_name': 'Firdous Engineer',
                      'created_human': 'Just now',
                    }
                  ]
                : const [],
            'advertisements': const [],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final state = CustomerAppState(
      apiClient: CustomerApiClient(baseUrl: 'https://example.invalid', httpClient: client),
    );
    state.initialized = true;
    state.api.token = 'cust_tok_cmp';
    await state.refreshDashboard();

    await tester.pumpWidget(
      MaterialApp(
        home: CustomerShellScreen(state: state, enableLivePolling: false),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Complaint #45 • Open'), findsOneWidget);
    expect(find.text('[AUTO-LOS] Red LOS Light • Pulwama-OLT'), findsOneWidget);

    faultActive = false;
    await state.refreshDashboard();
    await tester.pumpAndSettle();

    expect(find.text('Complaint #45 • Open'), findsNothing);
  });

  test('CustomerApiClient uses Fast.com OCA v2 servers and reports live progress', () async {
    var ocaPingHits = 0;
    var ocaDownloadHits = 0;
    var ocaUploadHits = 0;

    final client = MockClient((http.Request req) async {
      final host = req.url.host;
      final path = req.url.path;

      if (host == 'example.invalid' && path == '/api/customer/speed/fast-config') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'provider': 'fast.com',
            'token': 'FASTTOK123',
            'api_url': 'https://api.fast.com/netflix/speedtest/v2',
            'url_count': 5,
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (host == 'api.fast.com' && path == '/netflix/speedtest/v2') {
        expect(req.url.queryParameters['token'], 'FASTTOK123');
        return http.Response(
          jsonEncode({
            'client': {
              'ip': '43.251.214.206',
              'asn': '18002',
              'location': {'city': 'New Delhi', 'country': 'IN'},
            },
            'targets': [
              {
                'name': 'del001',
                'url': 'https://ipv4-c001-del001-ix.1.oca.nflxvideo.net/speedtest?c=in&t=abc1',
                'location': {'city': 'New Delhi', 'country': 'IN'},
              },
              {
                'name': 'del002',
                'url': 'https://ipv4-c002-del002-ix.1.oca.nflxvideo.net/speedtest?c=in&t=abc2',
                'location': {'city': 'New Delhi', 'country': 'IN'},
              },
            ],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (host.endsWith('.oca.nflxvideo.net')) {
        if (req.method == 'GET' && path.endsWith('/speedtest/range/0-0')) {
          ocaPingHits++;
          return http.Response.bytes([65], 200);
        }
        if (req.method == 'GET' && path.contains('/speedtest/range/')) {
          ocaDownloadHits++;
          return http.Response.bytes(List<int>.filled(128 * 1024, 65), 200);
        }
        if (req.method == 'POST' && path == '/speedtest') {
          ocaUploadHits++;
          return http.Response('', 200);
        }
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final api = CustomerApiClient(
      baseUrl: 'https://example.invalid',
      token: 'tok_fast',
      httpClient: client,
    );
    final progressEvents = <SpeedTestProgress>[];
    final res = await api.runSpeedTest(onProgress: progressEvents.add);

    expect(res.usedFastCom, isTrue);
    expect(res.serverLabel, 'Fast.com • New Delhi, IN');
    expect(res.clientIp, '43.251.214.206');
    expect(res.downloadMbps, greaterThan(0));
    expect(res.uploadMbps, greaterThan(0));
    expect(res.downloadSamples, isNotEmpty);
    expect(ocaPingHits, greaterThanOrEqualTo(5));
    expect(ocaDownloadHits, greaterThanOrEqualTo(3));
    expect(ocaUploadHits, greaterThanOrEqualTo(3));
    expect(progressEvents.any((p) => p.phaseKey == 'connecting'), isTrue);
    expect(progressEvents.any((p) => p.phaseKey == 'download'), isTrue);
  });

  testWidgets('UsageScreen renders redesigned Fast.com cockpit, waveform, and compact precision gauges without overflow', (tester) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    SharedPreferences.setMockInitialValues({});
    final client = MockClient((http.Request req) async {
      final host = req.url.host;
      final path = req.url.path;
      if (host == 'example.invalid' && path == '/api/customer/usage') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'period': 'daily',
            'month': '2026-12',
            'chart': {'labels': ['Mon'], 'download': [10.0], 'upload': [2.0]},
            'month_totals': {'download_gb': 10, 'upload_gb': 2, 'total_gb': 12},
            'daily_records': [],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (host == 'example.invalid' && path == '/api/customer/speed/live') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'speed': {'status': 'online', 'download_mbps': 100, 'upload_mbps': 100, 'current_download': 24.5, 'current_upload': 8.2, 'ping_ms': 9, 'utilization_percent': 25},
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (host == 'example.invalid' && path == '/api/customer/speed/fast-config') {
        return http.Response(jsonEncode({'status': 'ok', 'token': 'FASTLIVE'}), 200);
      }
      if (host == 'api.fast.com' && path == '/netflix/speedtest/v2') {
        return http.Response(
          jsonEncode({
            'client': {'ip': '103.55.1.10', 'asn': '18002'},
            'targets': [
              {
                'url': 'https://ipv4-c010-bom001-ix.1.oca.nflxvideo.net/speedtest?c=in&t=x1',
                'location': {'city': 'Mumbai', 'country': 'IN'},
              },
            ],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (host.endsWith('.oca.nflxvideo.net')) {
        if (req.method == 'GET' && path.endsWith('/range/0-0')) {
          return http.Response.bytes([1], 200);
        }
        if (req.method == 'GET') {
          return http.Response.bytes(List<int>.filled(64 * 1024, 65), 200);
        }
        if (req.method == 'POST') {
          return http.Response('', 200);
        }
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final state = CustomerAppState(
      apiClient: CustomerApiClient(baseUrl: 'https://example.invalid', httpClient: client),
    );
    state.initialized = true;
    state.api.token = 'cust_fast_ui';

    await tester.pumpWidget(MaterialApp(home: Scaffold(body: UsageScreen(state: state))));
    await tester.pumpAndSettle();

    expect(find.byKey(const ValueKey('fastcom_server_badge')), findsOneWidget);
    expect(find.text('FAST.COM'), findsOneWidget);
    expect(find.text('Run Fast.com Speed Test'), findsOneWidget);
    expect(find.byType(CarSpeedometerGauge), findsNWidgets(2));

    await tester.tap(find.byKey(const ValueKey('run_speed_test_btn')));
    await tester.pumpAndSettle();

    expect(find.byType(SpeedWaveformChart), findsOneWidget);
    expect(find.textContaining('Fast.com • Mumbai, IN'), findsWidgets);
  });

  testWidgets('SupportScreen Live Care Desk listens first and conducts human multi-turn troubleshooting', (tester) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    SharedPreferences.setMockInitialValues({});
    var lastMessage = '';
    List<dynamic> lastHistory = const [];
    final client = MockClient((http.Request req) async {
      if (req.url.path == '/api/customer/tickets') {
        return http.Response(jsonEncode({'status': 'ok', 'tickets': []}), 200);
      }
      if (req.url.path == '/api/customer/support/assistant') {
        final body = jsonDecode(req.body) as Map<String, dynamic>;
        lastMessage = (body['message'] ?? '').toString();
        lastHistory = (body['history'] as List?) ?? const [];
        final isInitialGreet = lastMessage.isEmpty;
        final isSlowQuery = lastMessage.toLowerCase().contains('slow');
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'bot_name': 'ABSNET Live Care Desk',
            'agent_name': 'Aarav • ABSNET Care Desk',
            'agent_status': 'Online • Listening live',
            'overall_health': isSlowQuery ? 'warning' : 'healthy',
            'root_cause': isInitialGreet
                ? 'Listening to Customer'
                : (isSlowQuery ? 'Weak Fiber Signal (-28.1 dBm)' : 'Line & Gateway Healthy'),
            'reply': isInitialGreet
                ? 'Hi Test, welcome to ABSNET Care Desk! Tell me what you need help with today.'
                : (isSlowQuery
                    ? 'Hi Test, your optical power is currently -28.1 dBm. Please check your fiber patch cord bend.'
                    : 'Hi Test, welcome to ABSNET Care Desk! Your fiber & router look healthy right now.'),
            'checks': isInitialGreet
                ? []
                : [
                    {'layer': 'Plan & Account', 'status': 'ok', 'detail': 'Fiber Super 100M Active'},
                    {'layer': 'Fiber & Optical', 'status': isSlowQuery ? 'warning' : 'ok', 'detail': isSlowQuery ? '-28.1 dBm' : '-19.2 dBm'},
                  ],
            'suggested_actions': isInitialGreet
                ? []
                : [
                    {'action': 'speed_test', 'label': 'Run Fast.com Speed Test'},
                  ],
            'follow_up_prompts': isSlowQuery
                ? ['Straightened cord, recheck']
                : ['Why is speed slow?'],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final state = CustomerAppState(
      apiClient: CustomerApiClient(baseUrl: 'https://example.invalid', httpClient: client),
    );
    state.initialized = true;
    state.api.token = 'cust_bot_ui';

    await tester.pumpWidget(MaterialApp(home: SupportScreen(state: state)));
    await tester.pumpAndSettle();

    expect(find.byKey(const ValueKey('support_section_strip')), findsOneWidget);
    await tester.tap(find.byKey(const ValueKey('open_support_bot_btn')));
    await tester.pumpAndSettle();

    expect(find.text('Aarav • ABSNET Care Desk'), findsOneWidget);
    expect(find.text('Listening to Customer'), findsOneWidget);

    await tester.enterText(find.byKey(const ValueKey('support_bot_input')), 'Why is speed slow?');
    await tester.tap(find.byKey(const ValueKey('support_bot_send_btn')));
    await tester.pumpAndSettle();

    expect(lastMessage, 'Why is speed slow?');
    expect(lastHistory, isNotEmpty);
    expect(find.text('Weak Fiber Signal (-28.1 dBm)'), findsOneWidget);
    expect(find.textContaining('-28.1 dBm'), findsWidgets);
    expect(find.text('Straightened cord, recheck'), findsOneWidget);
  });

  testWidgets('WifiScreen displays OLT-assigned ONT even when TR-069 cloud control is not active', (tester) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    SharedPreferences.setMockInitialValues({});
    final client = MockClient((http.Request req) async {
      if (req.url.path == '/api/customer/wifi') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'has_router': false,
            'has_ont': true,
            'assigned_ont': {
              'serial_number': 'ALCLFBC5FA76',
              'vendor': 'Nokia',
              'model': 'Nokia Optical ONT',
              'status': 'online',
              'is_online': true,
              'rx_power': '-17.67 dBm',
              'olt_name': 'ABSNET PULWAMA OLT',
              'pon_port': '1/1/1/2/4',
              'ip_address': '192.168.66.44',
              'tr069_linked': false,
            },
            'device': null,
            'wifi_2g': null,
            'wifi_5g': null,
            'hosts': [],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final state = CustomerAppState(
      apiClient: CustomerApiClient(baseUrl: 'https://example.invalid', httpClient: client),
    );
    state.initialized = true;
    state.api.token = 'cust_ont_ui';

    await tester.pumpWidget(MaterialApp(home: WifiScreen(state: state)));
    await tester.pumpAndSettle();

    expect(find.text('ONT / Router Not Linked for Cloud Control'), findsNothing);
    expect(find.text('HOME FIBER GATEWAY'), findsOneWidget);
    expect(find.text('FIBER ACTIVE'), findsOneWidget);
    expect(find.textContaining('Fiber Signal: Good'), findsOneWidget);
    expect(find.textContaining('ABSNET PULWAMA OLT'), findsNothing);
    expect(find.textContaining('1/1/1/2/4'), findsNothing);
    expect(find.textContaining('192.168.66.44'), findsNothing);
    expect(find.textContaining('Optical RX:'), findsNothing);
  });

  test('Silent speed and wifi polls preserve assignedOnt and wirelessAp without unlinked flicker', () async {
    SharedPreferences.setMockInitialValues({});
    final client = MockClient((http.Request req) async {
      if (req.url.path == '/api/customer/dashboard') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'customer': {
              'id': 640,
              'username': '7006282930',
              'full_name': 'Musabir Ahmad Bhat',
              'phone': '7006282930',
              'status': 'Active',
              'connection_type': 'Optical Fiber',
              'company_name': 'ABSNET Broadband',
            },
            'is_online': true,
            'router': {
              'id': 3,
              'serial_number': 'ALCLB40CE781',
              'model': 'G-2425G-A',
              'manufacturer': 'Nokia',
              'status': 'online',
              'is_online': true,
            },
            'assigned_ont': {
              'serial_number': 'ALCLB40CE781',
              'vendor': 'Nokia',
              'model': 'G-2425G-A',
              'status': 'online',
              'is_online': true,
              'rx_power': '-18.5 dBm',
            },
            'speed': {'status': 'online', 'download_mbps': 100, 'upload_mbps': 100},
            'usage_month': {'month': '2026-12', 'download_gb': 1, 'upload_gb': 0.5, 'total_gb': 1.5},
            'sparkline_7d': [],
            'billing_summary': {'unpaid_count': 0, 'unpaid_total': 0},
            'open_tickets_count': 0,
            'advertisements': [],
          }),
          200,
        );
      }
      if (req.url.path == '/api/customer/speed/live') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'speed': {'status': 'online', 'current_download': 25.0, 'current_upload': 6.0},
          }),
          200,
        );
      }
      if (req.url.path == '/api/customer/wifi') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'has_router': false,
            'has_ont': true,
            'assigned_ont': {
              'serial_number': 'ALCLB40CE781',
              'vendor': 'Nokia',
              'model': 'G-2425G-A',
              'status': 'online',
              'is_online': true,
              'rx_power': '-18.5 dBm',
            },
            'device': null,
            'wifi_2g': null,
            'wifi_5g': null,
            'hosts': [],
          }),
          200,
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final state = CustomerAppState(
      apiClient: CustomerApiClient(baseUrl: 'https://example.invalid', httpClient: client),
    );
    state.api.token = 'tok_keep_ont';
    await state.refreshDashboard();
    expect(state.dashboard?.assignedOnt?.serialNumber, 'ALCLB40CE781');

    await state.refreshLiveSpeedSilently();
    expect(state.dashboard?.assignedOnt?.serialNumber, 'ALCLB40CE781');

    await state.refreshWifiSilently();
    expect(state.dashboard?.assignedOnt?.serialNumber, 'ALCLB40CE781');
    expect(state.wifi?.hasOnt, isTrue);
  });

  testWidgets('Home Hero shows Wireless AP availability when wireless and 6-tab bottom bar fits without Plan clutter', (tester) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    SharedPreferences.setMockInitialValues({});
    final client = MockClient((http.Request req) async {
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final state = CustomerAppState(
      apiClient: CustomerApiClient(baseUrl: 'https://example.invalid', httpClient: client),
    );
    state.initialized = true;
    state.api.token = 'tok_wireless';
    final profile = CustomerProfile.fromJson({
      'id': 77,
      'username': 'wisp_77',
      'full_name': 'Tariq Wireless',
      'phone': '9906778899',
      'status': 'Active',
      'connection_type': 'Wireless',
      'plan_name': 'AirFiber HiddenFromHero 100M',
      'download_mbps': 100,
      'upload_mbps': 50,
      'monthly_price': 799,
      'wireless_ap_id': 4,
      'wireless_ap_name': 'Pampore-Tower-AP2',
      'wireless_ap_ssid': 'ABSNET-AIR-2',
      'wireless_ap_status': 'Online',
      'wireless_ap_available': true,
      'wireless_signal': '-55 dBm',
      'company_name': 'ABSNET Broadband',
    });
    state.customer = profile;
    state.dashboard = DashboardPayload(
      customer: profile,
      isOnline: true,
      wirelessAp: WirelessApInfo(
        assigned: true,
        available: true,
        status: 'available',
        statusLabel: 'Wireless AP Available',
        name: 'Pampore-Tower-AP2',
        ssid: 'ABSNET-AIR-2',
        signalDbm: '-55 dBm',
      ),
      speed: CustomerSpeedData.fromJson({
        'status': 'online',
        'download_mbps': 100,
        'upload_mbps': 50,
        'current_download': 18,
        'current_upload': 4,
        'ping_ms': 8,
        'utilization_percent': 18,
      }),
      usageMonth: UsageMonth.fromJson({
        'month': '2026-12',
        'download_gb': 40,
        'upload_gb': 10,
        'total_gb': 50,
      }),
      sparkline7d: const [],
      billingSummary: BillingSummary.fromJson({
        'unpaid_count': 0,
        'unpaid_total': 0,
        'monthly_base': 799,
        'gst_percent': 18,
        'tax_amount': 143.82,
        'renewal_total': 942.82,
      }),
      openTicketsCount: 0,
      advertisements: const [],
    );

    await tester.pumpWidget(MaterialApp(home: CustomerShellScreen(state: state, enableLivePolling: false)));
    await tester.pumpAndSettle();

    expect(find.text('Connection Online'), findsOneWidget);
    expect(find.text('AirFiber HiddenFromHero 100M'), findsNothing);
    expect(find.text('WIRELESS AP'), findsNWidgets(2));
    expect(find.textContaining('Pampore-Tower-AP2'), findsWidgets);
    expect(find.text('Plan'), findsOneWidget);
  });

  testWidgets('WifiScreen does not flash UNLINKED on initial load failure and allows retry', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final client = MockClient((http.Request req) async {
      return http.Response(jsonEncode({'status': 'error', 'message': 'Temporary timeout'}), 503);
    });
    final state = CustomerAppState(
      apiClient: CustomerApiClient(baseUrl: 'https://example.invalid', httpClient: client),
    );
    state.initialized = true;
    state.api.token = 'tok_retry';
    state.customer = CustomerProfile.fromJson({
      'id': 88,
      'username': 'tr069_user',
      'full_name': 'Firdous Check',
      'phone': '7006706169',
      'status': 'Active',
      'company_name': 'ABSNET Broadband',
    });

    await tester.pumpWidget(MaterialApp(home: WifiScreen(state: state)));
    await tester.pumpAndSettle();

    expect(find.text('UNLINKED'), findsNothing);
    expect(find.text('RETRY'), findsOneWidget);
  });
}
