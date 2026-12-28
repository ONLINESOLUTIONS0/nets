import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:absnet_engineer/app.dart';
import 'package:absnet_engineer/core/validators.dart';
import 'package:absnet_engineer/models/engineer_models.dart';
import 'package:absnet_engineer/screens/activation_wizard_screen.dart';
import 'package:absnet_engineer/screens/customers_screen.dart';
import 'package:absnet_engineer/screens/hr_screen.dart';
import 'package:absnet_engineer/screens/login_screen.dart';
import 'package:absnet_engineer/screens/odn_checker_screen.dart';
import 'package:absnet_engineer/screens/ont_alerts_screen.dart';
import 'package:absnet_engineer/screens/ont_recoveries_screen.dart';
import 'package:absnet_engineer/screens/profile_screen.dart';
import 'package:absnet_engineer/screens/settings_screen.dart';
import 'package:absnet_engineer/services/abs_tune_service.dart';
import 'package:absnet_engineer/services/api_client.dart';
import 'package:absnet_engineer/services/apk_file_writer.dart';
import 'package:absnet_engineer/services/app_update_service.dart';
import 'package:absnet_engineer/services/biometric_service.dart';
import 'package:absnet_engineer/services/precision_location_service.dart';
import 'package:absnet_engineer/state/app_state.dart';
import 'package:absnet_engineer/widgets/qr_scanner_sheet.dart';

class _CapturedRequests {
  Map<String, dynamic>? lastProbeBody;
  Map<String, dynamic>? lastActivateBody;
  Map<String, dynamic>? lastProfileBody;
  Map<String, dynamic>? lastLinkOnuBody;
}

MockClient _buildMockHttp([_CapturedRequests? captured]) {
  return MockClient((http.Request req) async {
    final path = req.url.path;

    if (path == '/api/engineer/leads') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'counts': {'new': 2, 'contacted': 0, 'feasible': 0, 'converted': 0, 'cancelled': 0},
          'leads': [
            {
              'id': 301,
              'booking_code': 'LD-20261227-1001',
              'full_name': 'Online Web Customer',
              'phone': '9906887766',
              'zone_id': 2,
              'zone_name': 'Main Town',
              'address': 'Main Bazar Lane 2',
              'connection_type': 'Optical Fiber',
              'plan_name': 'Fiber 100M',
              'source': 'web_booking',
              'status': 'new',
            }
          ],
        }),
        200,
      );
    }

    if (path == '/api/engineer/login') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'token': 'mock_bearer_token_123',
          'user': {
            'id': 5,
            'username': 'tariq_eng',
            'full_name': 'Tariq Engineer',
            'phone': '9906000111',
            'employee_code': 'ENG-05',
            'role': 'Field Engineer',
            'is_admin': false,
            'is_active': true,
            'wallet_balance': 0,
            'zones': [
              {'id': 2, 'name': 'Main Town', 'code': 'TWN-01', 'city': 'Pulwama', 'default_vlan': 200, 'is_primary': true}
            ],
          },
        }),
        200,
      );
    }

    if (path == '/api/engineer/dashboard') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'zones': [
            {'id': 2, 'name': 'Main Town', 'code': 'TWN-01', 'city': 'Pulwama', 'default_vlan': 200}
          ],
          'kpis': {
            'pending_kyc_installs': 2,
            'open_tickets': 1,
            'open_leads': 2,
            'active_customers': 48,
            'expiring_soon': 3,
            'today_online_collected': 1598,
            'today_total_collected': 1598,
            'olts_online': 1,
            'olts_total': 1,
            'unprovisioned_onus': 1,
          },
          'urgent_leads': [
            {
              'id': 301,
              'booking_code': 'LD-20261227-1001',
              'full_name': 'Online Web Customer',
              'phone': '9906887766',
              'zone_id': 2,
              'zone_name': 'Main Town',
              'address': 'Main Bazar Lane 2',
              'connection_type': 'Optical Fiber',
              'plan_name': 'Fiber 100M',
              'source': 'web_booking',
              'status': 'new',
            }
          ],
          'urgent_installs': [
            {
              'subscriber_id': 91,
              'caf_number': 'CAF-ABS101',
              'full_name': 'Aamir KYC Customer',
              'phone': '9906554433',
              'address': 'Main Town Lane 4',
              'zone_id': 2,
              'zone_name': 'Main Town',
              'connection_type': 'Optical Fiber',
              'status': 'Not Activated',
              'plan_id': 1,
              'plan_name': 'Fiber 100M',
              'plan_price': 799,
              'gst_percentage': 18,
              'gst_amount': 143.82,
              'installation_charges': 500,
              'security_deposit': 0,
              'total_payable': 1442.82,
              'paid_amount': 0,
              'payment_status': 'unpaid',
            }
          ],
          'urgent_tickets': [
            {
              'id': 41,
              'subscriber_id': 77,
              'subscriber_name': 'Zubair Ahmad',
              'category': 'los',
              'subject': 'Red LOS Alarm',
              'description': 'Signal dropped after storm',
              'status': 'Open',
              'priority': 'High',
              'comments': [],
            }
          ],
        }),
        200,
      );
    }

    if (path == '/api/engineer/install/context') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'selected_zone_id': 2,
          'zones': [
            {'id': 2, 'name': 'Main Town', 'code': 'TWN-01', 'default_vlan': 200}
          ],
          'olts': [
            {
              'id': 2,
              'name': 'MainTown-OLT',
              'ip_address': '192.168.77.251',
              'vendor': 'Nokia',
              'status': 'online',
              'zone_id': 2,
              'pon_port_capacity': 16,
              'ports': [],
              'primaries': [
                {
                  'id': 10,
                  'code': 'PRI-TWN-01',
                  'name': 'Primary TWN 01',
                  'pon_port': 'GPON 1/1/1/2',
                  'split_ratio': '1:16',
                  'total_ports': 16,
                  'fats': [
                    {
                      'id': 19,
                      'olt_id': 2,
                      'parent_odb_id': 10,
                      'pon_port': 'GPON 1/1/1/2',
                      'zone_id': 2,
                      'code': 'FAT-FULL-02',
                      'name': 'FAT FULL 02',
                      'split_ratio': '1:8',
                      'total_ports': 8,
                      'used_ports': 8,
                      'connected_customers_count': 8,
                      'free_ports': 0,
                    },
                    {
                      'id': 20,
                      'olt_id': 2,
                      'parent_odb_id': 10,
                      'pon_port': 'GPON 1/1/1/2',
                      'zone_id': 2,
                      'code': 'FAT-TWN-01',
                      'name': 'FAT TWN 01',
                      'split_ratio': '1:8',
                      'total_ports': 8,
                      'used_ports': 1,
                      'connected_customers_count': 1,
                      'free_ports': 7,
                    },
                  ],
                },
                {
                  'id': 11,
                  'code': 'PRI-TWN-02',
                  'name': 'Primary TWN 02',
                  'pon_port': 'GPON 1/1/1/4',
                  'split_ratio': '1:16',
                  'total_ports': 16,
                  'fats': [
                    {
                      'id': 21,
                      'olt_id': 2,
                      'parent_odb_id': 11,
                      'pon_port': 'GPON 1/1/1/4',
                      'zone_id': 2,
                      'code': 'FAT-TWN-03',
                      'name': 'FAT TWN 03',
                      'split_ratio': '1:8',
                      'total_ports': 8,
                      'used_ports': 0,
                      'free_ports': 8,
                    },
                  ],
                },
              ],
              'orphan_fats': [],
            }
          ],
          'wireless_aps': [
            {
              'id': 5,
              'name': 'Tower-MainTown-AP1',
              'ip_address': '10.99.2.10',
              'ssid': 'ABSNET-MT-N',
              'frequency': '5.8 GHz',
              'zone_id': 2,
              'status': 'online',
            }
          ],
          'unprovisioned_onus': [],
          'plans': [
            {
              'id': 1,
              'plan_name': 'Fiber 100M',
              'download_mbps': 100,
              'upload_mbps': 100,
              'monthly_price': 799,
              'gst_percentage': 18,
              'total_price': 942.82,
              'duration_months': 1,
            }
          ],
          'routers': [
            {'id': 1, 'name': 'Core-MikroTik', 'ip_address': '10.0.0.1'}
          ],
          'gateways': {
            'razorpay': {'enabled': true, 'label': 'Razorpay'}
          },
          'olt_write_mode': 'dry_run',
        }),
        200,
      );
    }

    if (path == '/api/engineer/customers/77') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'customer': {
            'id': 77,
            'full_name': 'Existing User',
            'phone': '9906000222',
            'status': 'Active',
            'connection_type': 'Optical Fiber',
            'plan_name': 'Fiber 100M',
            'monthly_price': 799,
            'balance': 0,
            'pppoe_username': '9906000222',
            'usage': {
              'data_used_bytes': 153008209920,
              'data_used_gb': 142.50,
              'download_gb': 128.40,
              'upload_gb': 14.10,
              'today_used_gb': 4.20,
              'data_cap_gb': 500,
              'remaining_gb': 357.50,
              'usage_percent': 28.5,
            },
            'live_speed': {
              'status': 'online',
              'plan_download_mbps': 100,
              'plan_upload_mbps': 100,
              'current_download_mbps': 24.5,
              'current_upload_mbps': 3.2,
              'utilization_percent': 24.5,
            },
          },
        }),
        200,
      );
    }

    if (path == '/api/engineer/installations') {
      return http.Response(jsonEncode({'status': 'ok', 'installations': []}), 200);
    }

    if (path == '/api/engineer/profile') {
      final body = req.body.isNotEmpty ? Map<String, dynamic>.from(jsonDecode(req.body) as Map) : <String, dynamic>{};
      captured?.lastProfileBody = body;
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'message': 'Profile updated successfully.',
          'user': {
            'id': 5,
            'username': 'tariq_eng',
            'full_name': body['full_name'] ?? 'Tariq Engineer',
            'phone': body['phone'] ?? '9906000111',
            'profile_photo': 'uploads/profiles/eng_5_mock.png',
            'profile_photo_url': 'http://127.0.0.1:8080/uploads/profiles/eng_5_mock.png',
            'employee_code': 'ENG-05',
            'role': 'Field Engineer',
            'is_admin': false,
            'is_active': true,
            'wallet_balance': 0,
            'zones': [
              {'id': 2, 'name': 'Main Town', 'code': 'TWN-01', 'city': 'Pulwama', 'default_vlan': 200, 'is_primary': true}
            ],
          },
        }),
        200,
      );
    }

    if (path == '/api/engineer/customers') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'customers': [
            {
              'id': 77,
              'full_name': 'Existing User',
              'phone': '9906000222',
              'status': 'Active',
              'connection_type': 'Optical Fiber',
              'plan_name': 'Fiber 100M',
              'monthly_price': 799,
              'balance': 0,
            }
          ],
        }),
        200,
      );
    }

    if (path == '/api/engineer/tickets') {
      return http.Response(jsonEncode({'status': 'ok', 'tickets': []}), 200);
    }

    if (path == '/api/engineer/fats/20/ports') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'fat': {
            'id': 20,
            'code': 'FAT-TWN-01',
            'slots': [
              {
                'port': 1,
                'port_code': 'FAT-TWN-0101',
                'state': 'occupied',
                'onu_id': 701,
                'ont_id': 24,
                'pon_port': 'GPON 1/1/1/2',
                'subscriber_id': 77,
                'subscriber_name': 'Existing User',
                'subscriber_phone': '9906000222',
                'serial_number': 'ALCL11223344',
                'rx_power': '-18.9 dBm',
                'oper_status': 'online',
                'link_status': 'UP',
              },
              for (int i = 2; i <= 8; i++)
                {
                  'port': i,
                  'port_code': 'FAT-TWN-010$i',
                  'state': 'free',
                },
            ],
          },
        }),
        200,
      );
    }

    if (path == '/api/engineer/fats/21/ports') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'fat': {
            'id': 21,
            'code': 'FAT-TWN-03',
            'slots': [
              for (int i = 1; i <= 8; i++)
                {
                  'port': i,
                  'port_code': 'FAT-TWN-030$i',
                  'state': 'free',
                },
            ],
          },
        }),
        200,
      );
    }

    if (path == '/api/engineer/fats/22/ports') {
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'fat': {
            'id': 22,
            'code': 'ABS010101',
            'slots': [
              {
                'port': 1,
                'port_code': 'ABS01010101',
                'state': 'occupied',
                'onu_id': 91,
                'subscriber_id': 77,
                'subscriber_name': 'Existing User',
                'subscriber_phone': '9906000222',
                'serial_number': 'ALCL11223344',
                'rx_power': '-18.9 dBm',
                'oper_status': 'online',
                'link_status': 'UP',
                'status_code': 'UP',
                'status_label': 'UP',
                'status_duration': 'Online • 2d 3h (since 25 Dec 17:00)',
              },
              {
                'port': 2,
                'port_code': 'ABS01010102',
                'state': 'occupied',
                'onu_id': 92,
                'subscriber_id': 78,
                'subscriber_name': 'Sajad Ahmad',
                'serial_number': 'HWTC99002233',
                'rx_power': 'N/A',
                'oper_status': 'power_fail',
                'link_status': 'DOWN',
                'status_code': 'DOWN_GASP',
                'status_label': 'Down (Dying Gasp)',
                'offline_reason': 'Power failure (Dying Gasp)',
                'status_duration': 'Down 3h 15m (since 27 Dec 17:20)',
              },
              {
                'port': 3,
                'port_code': 'ABS01010103',
                'state': 'occupied',
                'onu_id': 93,
                'subscriber_id': 79,
                'subscriber_name': 'Bilal Khan',
                'serial_number': 'ZTEG44556677',
                'rx_power': 'N/A',
                'oper_status': 'inactive',
                'link_status': 'DOWN',
                'status_code': 'DOWN_INACT',
                'status_label': 'Down Inactive',
                'offline_reason': 'ONT PLOAM Inactive',
                'status_duration': 'Down 45m (since 27 Dec 19:50)',
              },
              {
                'port': 4,
                'port_code': 'ABS01010104',
                'state': 'occupied',
                'onu_id': 99,
                'subscriber_id': null,
                'subscriber_name': null,
                'serial_number': 'ALCL77884411',
                'rx_power': '-19.553 dBm',
                'oper_status': 'online',
                'link_status': 'UP',
                'status_code': 'UP',
                'status_label': 'UP',
              },
              for (int i = 5; i <= 8; i++)
                {
                  'port': i,
                  'port_code': 'ABS0101010$i',
                  'state': 'free',
                },
            ],
          },
        }),
        200,
        headers: {'content-type': 'application/json; charset=utf-8'},
      );
    }

    if (path == '/api/engineer/onus/99/link-subscriber') {
      final body = req.body.isNotEmpty ? Map<String, dynamic>.from(jsonDecode(req.body) as Map) : <String, dynamic>{};
      captured?.lastLinkOnuBody = body;
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'message': 'Customer linked to ONT/FAT port successfully.',
          'subscriber_id': body['subscriber_id'],
          'subscriber_name': 'Existing User',
        }),
        200,
      );
    }

    if (path == '/api/engineer/olts/2/check-unprovisioned-ont') {
      final body = req.body.isNotEmpty ? Map<String, dynamic>.from(jsonDecode(req.body) as Map) : <String, dynamic>{};
      captured?.lastProbeBody = body;
      final pon = body['pon_port']?.toString() ?? 'GPON 1/1/1/2';
      final serial = body['serial_number']?.toString() ?? '';
      if (serial.toUpperCase() == 'ALCL11223344') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'match_state': 'already_provisioned',
            'headline': 'ONT ALCL11223344 is ALREADY provisioned on OLT MainTown-OLT ($pon, ONT-ID 1).',
            'olt': {'id': 2, 'name': 'MainTown-OLT', 'live_reachable': true, 'source': 'live_olt'},
            'primary_pon_port': pon,
            'detected_ont': {
              'id': 9,
              'olt_id': 2,
              'pon_port': pon,
              'serial_number': 'ALCL11223344',
              'signal_strength': '-18.9 dBm',
              'rx_power': '-18.9 dBm',
              'status': 'authorized',
              'oper_status': 'online',
              'ont_id': 1,
              'subscriber_id': 77,
              'subscriber_name': 'Existing User',
              'subscriber_phone': '9906000222',
              'odb_code': 'FAT-TWN-01',
              'odb_port': 1,
            },
            'pon_matches_fat': true,
            'warning': null,
            'unprovisioned_on_olt': [],
          }),
          200,
        );
      }
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'match_state': serial.isNotEmpty ? 'unprovisioned_connected' : 'list_only',
          'headline': serial.isNotEmpty
              ? 'Unprovisioned ONT ALCL99887766 is connected on Primary PRI-TWN-01 ($pon) of OLT MainTown-OLT.'
              : '1 unprovisioned ONT(s) detected on Primary PRI-TWN-01 ($pon).',
          'olt': {'id': 2, 'name': 'MainTown-OLT', 'live_reachable': true, 'source': 'live_olt'},
          'primary_pon_port': pon,
          'detected_ont': serial.isNotEmpty
              ? {
                  'serial_number': 'ALCL99887766',
                  'pon_port': pon,
                  'signal_strength': '-18.4 dBm',
                }
              : null,
          'pon_matches_fat': serial.isNotEmpty ? true : null,
          'warning': null,
          'unprovisioned_on_olt': [
            {
              'id': 1,
              'olt_id': 2,
              'pon_port': pon,
              'serial_number': 'ALCL99887766',
              'signal_strength': '-18.4 dBm',
              'status': 'unauthorized',
              'live_verified': true,
            }
          ],
        }),
        200,
      );
    }

    if (path == '/api/engineer/install/activate') {
      final body = req.body.isNotEmpty ? Map<String, dynamic>.from(jsonDecode(req.body) as Map) : <String, dynamic>{};
      captured?.lastActivateBody = body;
      return http.Response(
        jsonEncode({
          'status': 'ok',
          'message': 'Installation saved & configured.',
          'subscriber': {
            'subscriber_id': 91,
            'caf_number': 'CAF-ABS101',
            'full_name': 'Aamir KYC Customer',
            'phone': '9906554433',
            'zone_id': 2,
            'zone_name': 'Main Town',
            'connection_type': 'Optical Fiber',
            'status': 'Active',
            'plan_id': 1,
            'plan_name': 'Fiber 100M',
            'plan_price': 799,
            'gst_percentage': 18,
            'gst_amount': 143.82,
            'installation_charges': 500,
            'security_deposit': 0,
            'total_payable': 1442.82,
            'paid_amount': 0,
            'payment_status': 'unpaid',
            'ont_serial': 'ALCL99887766',
            'odb_code': 'FAT-TWN-01',
            'odb_port': 2,
          },
          'olt_result': {
            'olt_name': 'MainTown-OLT',
            'pon_port': 'GPON 1/1/1/2',
            'ont_id': 24,
            'vlan': 200,
            'dry_run': false,
          },
          'credentials': {'pppoe_username': '9906554433', 'pppoe_password': 'pass1234'},
          'warnings': [],
        }),
        200,
      );
    }

    return http.Response(jsonEncode({'status': 'error', 'message': 'Unmocked $path'}), 404);
  });
}

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  test('InstallContext & OntProbeResult parse OLT and ONT probe JSON accurately', () {
    final ctx = InstallContext.fromJson({
      'selected_zone_id': 2,
      'zones': [
        {'id': 2, 'name': 'Main Town', 'code': 'TWN-01'}
      ],
      'olts': [
        {'id': 2, 'name': 'MainTown-OLT', 'ip_address': '192.168.77.251', 'vendor': 'Nokia', 'primaries': [], 'orphan_fats': []}
      ],
      'wireless_aps': [],
      'unprovisioned_onus': [],
      'plans': [],
      'routers': [],
      'gateways': {},
      'olt_write_mode': 'dry_run',
    });
    expect(ctx.selectedZoneId, 2);
    expect(ctx.olts.single.name, 'MainTown-OLT');

    final probe = OntProbeResult.fromJson({
      'match_state': 'unprovisioned_connected',
      'headline': 'Unprovisioned ONT ALCL99887766 is connected to OLT MainTown-OLT.',
      'olt': {'live_reachable': true, 'source': 'live_olt'},
      'primary_pon_port': 'GPON 1/1/1/2',
      'pon_matches_fat': true,
      'unprovisioned_on_olt': [],
    });
    expect(probe.matchState, 'unprovisioned_connected');
    expect(probe.primaryPonPort, 'GPON 1/1/1/2');
    expect(probe.ponMatchesFat, isTrue);
    expect(probe.liveReachable, isTrue);
  });

  testWidgets('Login flows to Engineer Command Center and shows urgent KYC jobs', (tester) async {
    final api = EngineerApiClient(baseUrl: 'http://127.0.0.1:8080', client: _buildMockHttp());
    final appState = AppState(apiClient: api)..initialized = true;

    await tester.pumpWidget(AbsnetEngineerApp(appStateOverride: appState));
    await tester.pumpAndSettle();

    expect(find.text('ABSNET Field Work'), findsOneWidget);
    expect(find.text('Sign In to Field App'), findsOneWidget);

    await tester.enterText(find.byType(TextFormField).at(0), 'tariq_eng');
    await tester.enterText(find.byType(TextFormField).at(1), 'secret123');
    await tester.tap(find.text('Sign In to Field App'));
    await tester.pumpAndSettle();

    expect(find.text('Tariq Engineer'), findsOneWidget);
    expect(find.text('Pending KYC Installs'), findsOneWidget);
    expect(find.text('Area Leads'), findsOneWidget);
    expect(find.text('Area Active Users'), findsNothing);
    expect(find.text('48'), findsNothing);
    expect(find.text('Pulwama • Main Town (TWN-01)'), findsOneWidget);
    await tester.scrollUntilVisible(find.text('Aamir KYC Customer'), 250, scrollable: find.byType(Scrollable).first);
    await tester.pumpAndSettle();
    expect(find.text('Aamir KYC Customer'), findsOneWidget);

    await tester.scrollUntilVisible(find.text('Area Leads'), -250, scrollable: find.byType(Scrollable).first);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Area Leads'));
    await tester.pumpAndSettle();
    expect(find.text('LD-20261227-1001'), findsOneWidget);
    expect(find.text('Online Web Customer'), findsOneWidget);
  });

  testWidgets('Activation Wizard filters Empty FATs under Primary, probes Primary PON ONT, and provisions', (tester) async {
    final captured = _CapturedRequests();
    final api = EngineerApiClient(
      baseUrl: 'http://127.0.0.1:8080',
      token: 'mock_bearer_token_123',
      client: _buildMockHttp(captured),
    );
    final appState = AppState(apiClient: api)
      ..initialized = true
      ..user = EngineerUser(
        id: 5,
        username: 'tariq_eng',
        fullName: 'Tariq Engineer',
        role: 'Field Engineer',
        isAdmin: false,
        isActive: true,
        walletBalance: 0,
        zones: [ZoneModel(id: 2, name: 'Main Town', code: 'TWN-01', defaultVlan: 200, isPrimary: true)],
      )
      ..selectedZoneId = 2;

    final kycJob = InstallJob.fromJson({
      'subscriber_id': 91,
      'caf_number': 'CAF-ABS101',
      'full_name': 'Aamir KYC Customer',
      'phone': '9906554433',
      'address': 'Main Town Lane 4',
      'zone_id': 2,
      'zone_name': 'Main Town',
      'connection_type': 'Optical Fiber',
      'status': 'Not Activated',
      'plan_id': 1,
      'plan_name': 'Fiber 100M',
      'plan_price': 799,
      'gst_percentage': 18,
      'gst_amount': 143.82,
      'installation_charges': 500,
      'security_deposit': 0,
      'total_payable': 1442.82,
      'paid_amount': 0,
      'payment_status': 'unpaid',
    });

    await tester.pumpWidget(
      MaterialApp(
        home: ActivationWizardScreen(appState: appState, job: kycJob),
      ),
    );
    await tester.pumpAndSettle();

    // Only Optical Fiber & Wireless technologies exist
    expect(find.text('Optical Fiber'), findsOneWidget);
    expect(find.text('Wireless'), findsOneWidget);
    expect(find.text('PPPoE'), findsNothing);

    expect(find.textContaining('Aamir KYC Customer'), findsWidgets);
    await tester.tap(find.text('Next: Select OLT, FAT & Check ONT'));
    await tester.pumpAndSettle();

    // Hardware toggle sits at top of Hardware step; toggling Wireless hides Fiber cascade & shows AP list directly
    await tester.tap(find.text('Wireless'));
    await tester.pumpAndSettle();
    expect(find.text('Tower-MainTown-AP1'), findsOneWidget);
    expect(find.textContaining('ABSNET-MT-N'), findsOneWidget);
    expect(find.text('FAT FAT-TWN-01 (1:8) • GPON 1/1/1/2'), findsNothing);

    await tester.tap(find.text('Optical Fiber'));
    await tester.pumpAndSettle();

    // OLT name shows cleanly WITHOUT exposing IP address
    expect(find.text('MainTown-OLT'), findsOneWidget);
    expect(find.textContaining('192.168.77.251'), findsNothing);

    // Full FAT under PRI-TWN-01 (FAT-FULL-02) is filtered out; only empty FAT-TWN-01 shows!
    expect(find.text('1 full hidden'), findsOneWidget);
    expect(find.text('FAT-FULL-02'), findsNothing);
    expect(find.text('FAT FAT-TWN-01 (1:8) • GPON 1/1/1/2'), findsOneWidget);

    // Hierarchical port codes + customer + ONT power + UP/DOWN visible directly in FatPortGrid
    expect(find.text('FAT-TWN-0101'), findsOneWidget);
    expect(find.text('FAT-TWN-0102'), findsOneWidget);
    expect(find.text('Existing User'), findsOneWidget);
    expect(find.text('-18.9 dBm'), findsOneWidget);
    expect(find.text('UP'), findsOneWidget);
    expect(find.text('P2'), findsOneWidget);

    // Tapping an occupied port shows full ONT & optical power sheet -> tapping customer opens Usage/Limit/Speed sheet
    await tester.ensureVisible(find.text('FAT-TWN-0101'));
    await tester.tap(find.text('FAT-TWN-0101'));
    await tester.pumpAndSettle();
    expect(find.text('ONT UP (online)'), findsOneWidget);
    expect(find.text('Tap Customer Name for Full Usage, Data Limit & Live Speed'), findsOneWidget);
    await tester.tap(find.text('Tap Customer Name for Full Usage, Data Limit & Live Speed'));
    await tester.pumpAndSettle();
    expect(find.text('DATA USAGE, LIMIT & LIVE SPEED'), findsOneWidget);
    expect(find.text('142.50 GB'), findsOneWidget);
    expect(find.text('↓24.5 ↑3.2 Mbps'), findsOneWidget);
    Navigator.of(tester.element(find.text('DATA USAGE, LIMIT & LIVE SPEED'))).pop();
    await tester.pumpAndSettle();

    // Primary PON auto-probed with primary_id=10 & pon_port=GPON 1/1/1/2
    expect(captured.lastProbeBody?['primary_id'], 10);
    expect(captured.lastProbeBody?['pon_port'], 'GPON 1/1/1/2');
    expect(find.text('ALCL99887766'), findsOneWidget);

    // Tap the detected unprovisioned ONT card to select & verify it
    await tester.ensureVisible(find.text('ALCL99887766'));
    await tester.tap(find.text('ALCL99887766'));
    await tester.pumpAndSettle();

    await tester.ensureVisible(find.textContaining('Unprovisioned ONT ALCL99887766 is connected'));
    expect(find.textContaining('Unprovisioned ONT ALCL99887766 is connected'), findsOneWidget);
    expect(find.text('PON Matches FAT'), findsOneWidget);

    await tester.ensureVisible(find.text('Next: Plan & Credentials'));
    await tester.tap(find.text('Next: Plan & Credentials'));
    await tester.pumpAndSettle();

    await tester.ensureVisible(find.text('Activate Customer Now'));
    await tester.tap(find.text('Activate Customer Now'));
    await tester.pumpAndSettle();

    expect(captured.lastActivateBody?['primary_id'], 10);
    expect(captured.lastActivateBody?['odb_id'], 20);
    expect(captured.lastActivateBody?['odb_port'], 2);
    expect(captured.lastActivateBody?['serial_number'], 'ALCL99887766');

    expect(find.text('Installation Provisioned'), findsOneWidget);
    expect(find.text('OLT Provisioned: MainTown-OLT • GPON 1/1/1/2 • ONT #24 • VLAN 200'), findsOneWidget);
    expect(find.textContaining('Collect Online Payment'), findsOneWidget);
  });

  testWidgets('Settings hosts OTA Updater and disables reinstall button when already on latest', (tester) async {
    int mockBuild = 99;
    final githubMock = MockClient((http.Request req) async {
      if (req.url.path.contains('/releases/tags/field-app-latest')) {
        return http.Response(
          jsonEncode({
            'name': 'ABSNET Field Work v1.0.$mockBuild (Build #$mockBuild)',
            'body': 'Version: 1.0.$mockBuild | Build: #$mockBuild | Commit: deadbeef1234',
            'published_at': '2026-12-27T12:55:00Z',
            'assets': [
              {
                'name': 'absnet-field-engineer.apk',
                'size': 70000000,
                'browser_download_url': 'https://github.com/ONLINESOLUTIONS0/nets/releases/download/field-app-latest/absnet-field-engineer.apk',
              },
            ],
          }),
          200,
        );
      }
      return http.Response('{}', 404);
    });

    final updater = AppUpdateService(client: githubMock, isAndroidOverride: () => false);
    final info = await updater.checkForUpdate();
    expect(info.hasUpdate, isTrue);
    expect(info.latestBuildNumber, 99);

    final api = EngineerApiClient(
      baseUrl: 'http://127.0.0.1:8080',
      token: 'mock_bearer_token_123',
      client: _buildMockHttp(),
    );
    final appState = AppState(apiClient: api, updateClient: updater)
      ..initialized = true
      ..user = EngineerUser(
        id: 5,
        username: 'tariq_eng',
        fullName: 'Tariq Engineer',
        role: 'Field Engineer',
        isAdmin: false,
        isActive: true,
        walletBalance: 0,
        zones: [ZoneModel(id: 2, name: 'Main Town', code: 'TWN-01', defaultVlan: 200, isPrimary: true)],
      )
      ..selectedZoneId = 2;

    await tester.pumpWidget(AbsnetEngineerApp(appStateOverride: appState));
    await tester.pumpAndSettle();

    await tester.tap(find.byTooltip('Settings'));
    await tester.pumpAndSettle();

    expect(find.text('App Settings'), findsOneWidget);
    expect(find.text('Connected ISP Server'), findsNothing);
    expect(find.text('http://127.0.0.1:8080'), findsNothing);
    await tester.tap(find.text('App Update (GitHub Release)'));
    await tester.pumpAndSettle();

    expect(find.text('App Update (GitHub OTA)'), findsOneWidget);
    expect(find.text('NEW UPDATE AVAILABLE'), findsOneWidget);
    expect(find.text('Download & Install Update'), findsOneWidget);

    // Close sheet and re-check when GitHub matches local build (#1) -> button must be disabled!
    Navigator.of(tester.element(find.text('App Update (GitHub OTA)'))).pop();
    await tester.pumpAndSettle();

    mockBuild = 1;
    await tester.tap(find.text('App Update (GitHub Release)'));
    await tester.pumpAndSettle();

    expect(find.text('UP TO DATE'), findsOneWidget);
    expect(find.text('Up to Date — Already Latest APK'), findsOneWidget);
    final btn = tester.widget<ElevatedButton>(
      find.ancestor(of: find.text('Up to Date — Already Latest APK'), matching: find.byType(ElevatedButton)),
    );
    expect(btn.onPressed, isNull);
  });

  test('Engineer OTA writer caches verified APK and prevents repeated downloads on retry', () async {
    final tmp = await Directory.systemTemp.createTemp('absnet_eng_ota_test_');
    try {
      final apkBytes = List<int>.filled(1100 * 1024, 0x4B);
      var httpCalls = 0;
      final client = MockClient((req) async {
        httpCalls++;
        return http.Response.bytes(apkBytes, 200);
      });

      final p1 = await streamUrlToFile(
        client: client,
        url: Uri.parse('https://example.invalid/absnet-field-engineer.apk'),
        directoryPath: tmp.path,
        fileName: 'absnet-field-engineer.apk',
        releaseKey: '1.0.23+23+abc123',
        expectedBytes: apkBytes.length,
        onProgress: (_, _) {},
      );
      expect(httpCalls, 1);

      final p2 = await streamUrlToFile(
        client: client,
        url: Uri.parse('https://example.invalid/absnet-field-engineer.apk'),
        directoryPath: tmp.path,
        fileName: 'absnet-field-engineer.apk',
        releaseKey: '1.0.23+23+abc123',
        expectedBytes: apkBytes.length,
        onProgress: (_, _) {},
      );
      expect(p2, p1);
      expect(httpCalls, 1);
    } finally {
      await tmp.delete(recursive: true);
    }
  });

  testWidgets('OLT & ODN Checker opens FAT ports directly without SELECTED and drills into customer usage', (tester) async {
    final api = EngineerApiClient(
      baseUrl: 'http://127.0.0.1:8080',
      token: 'mock_bearer_token_123',
      client: _buildMockHttp(),
    );
    final appState = AppState(apiClient: api)
      ..initialized = true
      ..user = EngineerUser(
        id: 5,
        username: 'tariq_eng',
        fullName: 'Tariq Engineer',
        role: 'Field Engineer',
        isAdmin: false,
        isActive: true,
        walletBalance: 0,
        zones: [ZoneModel(id: 2, name: 'Main Town', code: 'TWN-01', defaultVlan: 200, isPrimary: true)],
      )
      ..selectedZoneId = 2;

    await tester.pumpWidget(MaterialApp(home: OdnCheckerScreen(appState: appState)));
    await tester.pumpAndSettle();

    // Pure diagnostic view: OLT name shown without IP, no installation wording
    expect(find.text('OLT & ODN Checker'), findsOneWidget);
    expect(find.text('MainTown-OLT'), findsOneWidget);
    expect(find.textContaining('192.168.77.251'), findsNothing);
    expect(find.textContaining('tap to select & provision'), findsNothing);

    // Primary summary pill displays FATs & Connected Customers count cleanly
    expect(find.textContaining('2 FATs • 9 Customers'), findsOneWidget);

    // Select PRI-TWN-02 (whose FAT-TWN-03 has all 8 ports free) and tap the FAT card to open it
    await tester.ensureVisible(find.textContaining('PRI-TWN-02'));
    await tester.tap(find.textContaining('PRI-TWN-02'));
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(find.text('FAT-TWN-03'), 200, scrollable: find.byType(Scrollable).first);
    await tester.pumpAndSettle();
    expect(find.text('FAT-TWN-03'), findsOneWidget);
    expect(find.textContaining('All Ports Free'), findsOneWidget);
    await tester.tap(find.text('FAT-TWN-03'));
    await tester.pumpAndSettle();

    // Dedicated FAT Ports screen opens -> all ports free, NO SELECTED badge
    expect(find.text('FAT FAT-TWN-03'), findsOneWidget);
    expect(find.text('0 Customers • ALL 8 FREE'), findsOneWidget);
    expect(find.text('SELECTED'), findsNothing);
    expect(find.text('FAT-TWN-0302'), findsOneWidget);

    // Tapping FAT-TWN-0302 opens the Free Port Status Sheet instead of showing SELECTED
    await tester.tap(find.text('FAT-TWN-0302'));
    await tester.pumpAndSettle();
    expect(find.text('FREE • AVAILABLE'), findsOneWidget);
    expect(find.text('None (Port is Free)'), findsOneWidget);

    Navigator.of(tester.element(find.text('FREE • AVAILABLE'))).pop();
    await tester.pumpAndSettle();
    Navigator.of(tester.element(find.text('FAT FAT-TWN-03'))).pop();
    await tester.pumpAndSettle();

    // Switch back to PRI-TWN-01 and open occupied FAT-TWN-01
    await tester.scrollUntilVisible(find.textContaining('PRI-TWN-01').first, -200, scrollable: find.byType(Scrollable).first);
    await tester.pumpAndSettle();
    await tester.tap(find.textContaining('PRI-TWN-01').first);
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(find.text('FAT-TWN-01'), 200, scrollable: find.byType(Scrollable).first);
    await tester.pumpAndSettle();
    await tester.tap(find.text('FAT-TWN-01'));
    await tester.pumpAndSettle();

    expect(find.text('1 Customers • 7 FREE'), findsOneWidget);
    expect(find.text('FAT-TWN-0101'), findsOneWidget);
    expect(find.textContaining('GPON 1/1/1/2 #24'), findsOneWidget);
    expect(find.text('FAT-TWN-0102'), findsOneWidget);
    expect(find.text('SELECTED'), findsNothing);

    // Tap free FAT-TWN-0102 -> opens Free Port Sheet
    await tester.tap(find.text('FAT-TWN-0102'));
    await tester.pumpAndSettle();
    expect(find.text('FREE • AVAILABLE'), findsOneWidget);
    Navigator.of(tester.element(find.text('FREE • AVAILABLE'))).pop();
    await tester.pumpAndSettle();

    // Tap occupied FAT-TWN-0101 -> opens customer sheet -> drills to Full Usage & Live Speed
    await tester.tap(find.text('FAT-TWN-0101'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Tap Customer Name for Full Usage, Data Limit & Live Speed'));
    await tester.pumpAndSettle();
    expect(find.text('DATA USAGE, LIMIT & LIVE SPEED'), findsOneWidget);
    expect(find.text('142.50 GB'), findsOneWidget);
    Navigator.of(tester.element(find.text('DATA USAGE, LIMIT & LIVE SPEED'))).pop();
    await tester.pumpAndSettle();
    Navigator.of(tester.element(find.text('FAT FAT-TWN-01'))).pop();
    await tester.pumpAndSettle();

    // Switch to PON & ONT Signal tab -> verify diagnosticMode buttons & customer lookup
    await tester.scrollUntilVisible(find.text('PON & ONT Signal'), -200, scrollable: find.byType(Scrollable).first);
    await tester.pumpAndSettle();
    await tester.tap(find.text('PON & ONT Signal'));
    await tester.pumpAndSettle();
    expect(find.text('Check Signal'), findsOneWidget);
    expect(find.text('Select'), findsNothing);
    await tester.enterText(find.byType(TextField).last, 'ALCL11223344');
    await tester.tap(find.text('Check'));
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(
      find.text('Tap to inspect Full Usage, Data Limit & Live Speed'),
      200,
      scrollable: find.byType(Scrollable).first,
    );
    expect(find.text('Tap to inspect Full Usage, Data Limit & Live Speed'), findsOneWidget);
  });

  testWidgets('Back button returns from inner tabs to Home and only exits on Home', (tester) async {
    final api = EngineerApiClient(
      baseUrl: 'http://127.0.0.1:8080',
      token: 'mock_bearer_token_123',
      client: _buildMockHttp(),
    );
    final appState = AppState(apiClient: api)
      ..initialized = true
      ..user = EngineerUser(
        id: 5,
        username: 'tariq_eng',
        fullName: 'Tariq Engineer',
        role: 'Field Engineer',
        isAdmin: false,
        isActive: true,
        walletBalance: 0,
        zones: [ZoneModel(id: 2, name: 'Main Town', code: 'TWN-01', defaultVlan: 200, isPrimary: true)],
      )
      ..selectedZoneId = 2;

    await tester.pumpWidget(AbsnetEngineerApp(appStateOverride: appState));
    await tester.pumpAndSettle();

    Finder shellPopFinder() => find.byWidgetPredicate((w) => w is PopScope);

    // On Home tab: PopScope allows closing app (canPop == true)
    expect(tester.widget<PopScope>(shellPopFinder()).canPop, isTrue);

    // Switch to Customers tab: PopScope intercepts back -> switches back to Home instead of closing
    await tester.tap(find.text('Customers'));
    await tester.pumpAndSettle();
    expect(find.text('Area Customers'), findsOneWidget);
    expect(tester.widget<PopScope>(shellPopFinder()).canPop, isFalse);

    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();
    expect(find.text('Tariq Engineer'), findsOneWidget);
    expect(find.text('Pending KYC Installs'), findsOneWidget);
    expect(tester.widget<PopScope>(shellPopFinder()).canPop, isTrue);

    // Switch to Tickets tab and use Back to Home AppBar arrow
    await tester.tap(find.text('Tickets'));
    await tester.pumpAndSettle();
    expect(find.text('Complaints & Fault Jobs'), findsOneWidget);
    await tester.tap(find.byTooltip('Back to Home'));
    await tester.pumpAndSettle();
    expect(tester.widget<PopScope>(shellPopFinder()).canPop, isTrue);
  });

  testWidgets('Profile screen updates Engineer Name, Photo, Mobile and Password cleanly', (tester) async {
    final captured = _CapturedRequests();
    final api = EngineerApiClient(
      baseUrl: 'http://127.0.0.1:8080',
      token: 'mock_bearer_token_123',
      client: _buildMockHttp(captured),
    );
    final appState = AppState(apiClient: api)
      ..initialized = true
      ..user = EngineerUser(
        id: 5,
        username: 'tariq_eng',
        fullName: 'Tariq Engineer',
        phone: '9906000111',
        role: 'Field Engineer',
        isAdmin: false,
        isActive: true,
        walletBalance: 0,
        zones: [ZoneModel(id: 2, name: 'Main Town', code: 'TWN-01', defaultVlan: 200, isPrimary: true)],
      )
      ..selectedZoneId = 2;

    final fakePng = base64Decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    await tester.pumpWidget(
      MaterialApp(
        home: ProfileScreen(
          appState: appState,
          pickPhotoOverride: (ImageSource src) async => Uint8List.fromList(fakePng),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('My Profile'), findsOneWidget);
    await tester.tap(find.text('Gallery'));
    await tester.pumpAndSettle();

    await tester.enterText(find.widgetWithText(TextFormField, 'Full Name *'), 'Tariq Field Lead');
    await tester.enterText(find.widgetWithText(TextFormField, 'Mobile Number *'), '9906778899');
    await tester.scrollUntilVisible(find.text('Save Profile Changes'), 250, scrollable: find.byType(Scrollable).first);
    await tester.enterText(find.widgetWithText(TextFormField, 'Current Password'), 'oldpass');
    await tester.enterText(find.widgetWithText(TextFormField, 'New Password (min 6 chars)'), 'newpass123');
    await tester.enterText(find.widgetWithText(TextFormField, 'Confirm New Password'), 'newpass123');

    await tester.tap(find.text('Save Profile Changes'));
    await tester.pumpAndSettle();

    expect(captured.lastProfileBody?['full_name'], 'Tariq Field Lead');
    expect(captured.lastProfileBody?['phone'], '9906778899');
    expect(captured.lastProfileBody?['current_password'], 'oldpass');
    expect(captured.lastProfileBody?['new_password'], 'newpass123');
    expect(captured.lastProfileBody?['new_password_confirmation'], 'newpass123');
    expect(captured.lastProfileBody?['photo_base64'], isNotEmpty);
    expect(appState.user?.fullName, 'Tariq Field Lead');
    expect(appState.user?.phone, '9906778899');
  });

  testWidgets('FatPortsInspectorScreen renders full-width rows with Down Dying Gasp, Down Inactive, downtime and unlinked ONT link flow', (tester) async {
    final captured = _CapturedRequests();
    final api = EngineerApiClient(
      baseUrl: 'http://127.0.0.1:8080',
      token: 'mock_bearer_token_123',
      client: _buildMockHttp(captured),
    );
    final appState = AppState(apiClient: api)
      ..initialized = true
      ..user = EngineerUser(
        id: 5,
        username: 'tariq_eng',
        fullName: 'Tariq Engineer',
        role: 'Field Engineer',
        isAdmin: false,
        isActive: true,
        walletBalance: 0,
        zones: [ZoneModel(id: 2, name: 'Main Town', code: 'TWN-01', defaultVlan: 200, isPrimary: true)],
      )
      ..selectedZoneId = 2;

    final fat = FatBox.fromJson({
      'id': 22,
      'olt_id': 2,
      'pon_port': 'GPON 1/1/1/1',
      'code': 'ABS010101',
      'name': 'ABS010101',
      'split_ratio': '1:8',
      'total_ports': 8,
      'used_ports': 4,
      'free_ports': 4,
    });

    await tester.pumpWidget(
      MaterialApp(
        home: FatPortsInspectorScreen(
          appState: appState,
          oltName: 'pulwama',
          ponOrPrimaryLabel: 'GPON 1/1/1/1',
          fat: fat,
        ),
      ),
    );
    await tester.pumpAndSettle();

    // Row layout displays customer names, detailed down reasons & downtime
    expect(find.text('Existing User'), findsOneWidget);
    expect(find.text('Sajad Ahmad'), findsOneWidget);
    expect(find.text('DOWN • GASP'), findsOneWidget);
    expect(find.textContaining('Down (Dying Gasp) • Down 3h 15m'), findsOneWidget);
    expect(find.text('Bilal Khan'), findsOneWidget);
    expect(find.text('DOWN • INACT'), findsOneWidget);
    expect(find.textContaining('Down Inactive • Down 45m'), findsOneWidget);

    // Unlinked ONT shows serial & prompt to link customer instead of generic placeholder
    await tester.scrollUntilVisible(find.textContaining('ONT ALCL77884411'), 200, scrollable: find.byType(Scrollable).first);
    await tester.ensureVisible(find.textContaining('ONT ALCL77884411'));
    await tester.pumpAndSettle();
    expect(find.textContaining('ONT ALCL77884411'), findsOneWidget);
    await tester.tap(find.textContaining('ONT ALCL77884411'));
    await tester.pumpAndSettle();

    expect(find.text('Link Customer to this Port'), findsOneWidget);
    await tester.tap(find.text('Link Customer to this Port'));
    await tester.pumpAndSettle();
    expect(find.text('Link Customer to ABS01010104'), findsOneWidget);
    await tester.tap(find.text('Existing User').last);
    await tester.pumpAndSettle();

    expect(captured.lastLinkOnuBody?['subscriber_id'], 77);
  });

  testWidgets('Multi-OLT Engineer sees Multiple OLTs & District Zones in OdnCheckerScreen', (tester) async {
    final multiClient = MockClient((http.Request req) async {
      final path = req.url.path;
      final zoneParam = req.url.queryParameters['zone_id'];
      if (path == '/api/engineer/install/context') {
        final allOlts = [
          {
            'id': 1,
            'name': 'Pulwama-Core-OLT',
            'ip_address': '10.1.1.1',
            'vendor': 'Nokia',
            'status': 'online',
            'zone_id': 1,
            'zone_name': 'Pulwama North',
            'district': 'Pulwama',
            'pon_port_capacity': 16,
            'ports': [
              {'id': 10, 'port_number': '1', 'name': 'GPON 1/1/1/1', 'display_name': 'GPON 1/1/1/1', 'onu_count': 2, 'active_count': 2}
            ],
            'primaries': [
              {'id': 100, 'code': 'ABS0101', 'name': 'ABS0101', 'pon_port': 'GPON 1/1/1/1', 'pon_port_number': 1, 'olt_port_id': 10, 'split_ratio': '1:8', 'total_ports': 8, 'fats': []}
            ],
            'orphan_fats': [],
          },
          {
            'id': 2,
            'name': 'Shopian-Edge-OLT',
            'ip_address': '10.1.2.1',
            'vendor': 'Nokia',
            'status': 'online',
            'zone_id': 2,
            'zone_name': 'Shopian Main',
            'district': 'Shopian',
            'pon_port_capacity': 8,
            'ports': [
              {'id': 20, 'port_number': '1', 'name': 'GPON 1/1/1/1', 'display_name': 'GPON 1/1/1/1', 'onu_count': 1, 'active_count': 1}
            ],
            'primaries': [
              {'id': 200, 'code': 'SHP0101', 'name': 'SHP0101', 'pon_port': 'GPON 1/1/1/1', 'pon_port_number': 1, 'olt_port_id': 20, 'split_ratio': '1:8', 'total_ports': 8, 'fats': []}
            ],
            'orphan_fats': [],
          },
        ];
        final filtered = zoneParam != null
            ? allOlts.where((o) => '${o['zone_id']}' == zoneParam).toList()
            : allOlts;
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'selected_zone_id': zoneParam != null ? int.tryParse(zoneParam) : null,
            'zones': [
              {'id': 1, 'name': 'Pulwama North', 'code': 'PUL-N', 'district': 'Pulwama'},
              {'id': 2, 'name': 'Shopian Main', 'code': 'SHP-M', 'district': 'Shopian'},
            ],
            'olts': filtered,
            'wireless_aps': [],
            'unprovisioned_onus': [],
            'plans': [],
            'routers': [],
            'vlans': [],
            'qos_profiles': [],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (path.contains('check-unprovisioned-ont')) {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'match_state': 'list_only',
            'headline': '0 unprovisioned',
            'olt': {'live_reachable': true, 'source': 'live_olt'},
            'unprovisioned_on_olt': [],
          }),
          200,
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final api = EngineerApiClient(
      baseUrl: 'http://127.0.0.1:8080',
      token: 'tok',
      client: multiClient,
    );
    final appState = AppState(apiClient: api)
      ..initialized = true
      ..user = EngineerUser(
        id: 5,
        username: 'tariq_eng',
        fullName: 'Tariq Engineer',
        role: 'Field Engineer',
        isAdmin: false,
        isActive: true,
        walletBalance: 0,
        assignedOltIds: [1, 2],
        zones: [
          ZoneModel(id: 1, name: 'Pulwama North', code: 'PUL-N', district: 'Pulwama'),
          ZoneModel(id: 2, name: 'Shopian Main', code: 'SHP-M', district: 'Shopian'),
        ],
      );

    await tester.pumpWidget(MaterialApp(home: OdnCheckerScreen(appState: appState)));
    await tester.pumpAndSettle();

    expect(find.text('All Districts & OLTs'), findsOneWidget);
    expect(find.text('Nokia Network OLT • 2 OLTs Assigned'), findsOneWidget);
    expect(find.text('Pulwama-Core-OLT'), findsOneWidget);

    await tester.tap(find.byType(DropdownButtonFormField<OltNode>));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Shopian-Edge-OLT').last);
    await tester.pumpAndSettle();

    expect(find.textContaining('SHP0101'), findsWidgets);
  });

  testWidgets('ONT Power & LOS Alerts notify Engineer on Home and filter in OntAlertsScreen', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final alertListPayload = [
      {
        'id': 801,
        'olt_id': 2,
        'olt_name': 'Shopian-Edge-OLT',
        'zone_id': 2,
        'zone_name': 'Shopian Main',
        'pon_port': 'GPON 1/1/2/1',
        'ont_id': 11,
        'pon_label': 'GPON 1/1/2/1 • ONT #11',
        'odb_id': 50,
        'odb_code': 'ABS010101',
        'odb_port': 3,
        'fat_port_code': 'ABS01010103',
        'serial_number': 'ALCLCRIT2680',
        'subscriber_id': 401,
        'customer_name': 'Imran Shopian Fiber',
        'customer_phone': '9906123123',
        'rx_power': '-27.80 dBm',
        'rx_dbm': -27.8,
        'alert_type': 'high_power',
        'is_down': false,
        'is_high_power': true,
        'severity': 'critical',
        'status_code': 'UP',
        'status_label': 'UP',
        'ticket_id': 91,
        'title': 'Weak Optical Signal (-27.80 dBm) • Imran Shopian Fiber',
        'message': 'Shopian-Edge-OLT • GPON 1/1/2/1 • ONT #11 • FAT ABS01010103 • Rx -27.80 dBm (<= -27 dBm limit)',
      },
      {
        'id': 802,
        'olt_id': 2,
        'olt_name': 'Shopian-Edge-OLT',
        'zone_id': 2,
        'zone_name': 'Shopian Main',
        'pon_port': 'GPON 1/1/2/4',
        'ont_id': 14,
        'pon_label': 'GPON 1/1/2/4 • ONT #14',
        'serial_number': 'ALCLLOS99001',
        'subscriber_id': 402,
        'customer_name': 'Aamir LOS Customer',
        'customer_phone': '9906456456',
        'rx_power': '-20.10 dBm',
        'rx_dbm': -20.1,
        'alert_type': 'los',
        'is_down': true,
        'is_high_power': false,
        'severity': 'critical',
        'status_code': 'DOWN_LOS',
        'status_label': 'Down (LOS)',
        'status_duration': 'Down 18m',
        'title': 'Down (LOS) • Aamir LOS Customer',
        'message': 'Shopian-Edge-OLT • GPON 1/1/2/4 • ONT #14 • Loss of Signal (LOS)',
      },
    ];

    final dashboardPayload = {
      'status': 'ok',
      'zones': [
        {'id': 2, 'name': 'Shopian Main', 'code': 'SHP-M', 'district': 'Shopian'}
      ],
      'kpis': {
        'pending_kyc_installs': 0,
        'open_tickets': 0,
        'open_leads': 0,
        'active_customers': 12,
        'expiring_soon': 0,
        'today_online_collected': 0,
        'today_total_collected': 0,
        'olts_online': 1,
        'olts_total': 1,
        'unprovisioned_onus': 0,
        'ont_alerts_count': 2,
        'high_power_alerts_count': 1,
        'los_down_alerts_count': 1,
      },
      'urgent_leads': [],
      'urgent_installs': [],
      'urgent_tickets': [],
      'urgent_alerts': alertListPayload,
    };

    final alertsClient = MockClient((http.Request req) async {
      final path = req.url.path;
      if (path == '/api/engineer/dashboard') {
        return http.Response(
          jsonEncode(dashboardPayload),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (path == '/api/engineer/alerts') {
        final type = req.url.queryParameters['type'] ?? 'all';
        final list = type == 'high_power'
            ? alertListPayload.where((a) => a['is_high_power'] == true).toList()
            : type == 'los_down'
                ? alertListPayload.where((a) => a['is_down'] == true).toList()
                : alertListPayload;
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'counts': {'total': 2, 'high_power': 1, 'los_down': 1, 'critical': 2},
            'alerts': list,
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final api = EngineerApiClient(
      baseUrl: 'http://127.0.0.1:8080',
      token: 'tok',
      client: alertsClient,
    );
    final appState = AppState(apiClient: api)
      ..initialized = true
      ..user = EngineerUser(
        id: 5,
        username: 'tariq_eng',
        fullName: 'Tariq Engineer',
        role: 'Field Engineer',
        isAdmin: false,
        isActive: true,
        walletBalance: 0,
        assignedOltIds: [2],
        zones: [ZoneModel(id: 2, name: 'Shopian Main', code: 'SHP-M', district: 'Shopian')],
      );
    await appState.refreshHome();

    await tester.pumpWidget(AbsnetEngineerApp(appStateOverride: appState));
    await tester.pumpAndSettle();

    expect(find.textContaining('ONT Alert: Weak Optical Signal (-27.80 dBm)'), findsOneWidget);
    expect(find.text('Direct ONT Alerts (2)'), findsOneWidget);
    expect(find.text('1 Power <= -27 dBm • 1 LOS'), findsOneWidget);

    await tester.tap(find.byTooltip('ONT Power & LOS Alerts'));
    await tester.pumpAndSettle();

    expect(find.byType(OntAlertsScreen), findsOneWidget);
    expect(find.text('Imran Shopian Fiber'), findsOneWidget);
    expect(find.text('Aamir LOS Customer'), findsOneWidget);
    expect(find.text('Rx -27.80 dBm'), findsOneWidget);
    expect(find.text('Complaint #91'), findsOneWidget);

    await tester.tap(find.text('Power <= -27 dBm (1)'));
    await tester.pumpAndSettle();

    expect(find.text('Imran Shopian Fiber'), findsOneWidget);
    expect(find.text('Aamir LOS Customer'), findsNothing);
  });

  testWidgets('ODN Checker locks FAT Google coordinates when accuracy <= 4.0m', (tester) async {
    SharedPreferences.setMockInitialValues({});
    var currentReading = const PrecisionGpsReading(
      hasPermission: true,
      gpsEnabled: true,
      hasFix: true,
      latitude: 33.871234,
      longitude: 74.892345,
      accuracyMeters: 5.4,
      sampleCount: 1,
    );
    Map<String, dynamic>? savedGpsBody;

    final client = MockClient((http.Request req) async {
      final path = req.url.path;
      if (path == '/api/engineer/install/context') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'selected_zone_id': 2,
            'zones': [
              {'id': 2, 'name': 'Pulwama Town', 'code': 'PUL-01', 'district': 'Pulwama'}
            ],
            'olts': [
              {
                'id': 1,
                'name': 'Pulwama-OLT',
                'ip_address': '10.1.1.1',
                'vendor': 'Nokia',
                'status': 'online',
                'zone_id': 2,
                'zone_name': 'Pulwama Town',
                'district': 'Pulwama',
                'pon_port_capacity': 8,
                'ports': [
                  {'id': 10, 'port_number': '1', 'name': 'GPON 1/1/1/1', 'display_name': 'GPON 1/1/1/1', 'onu_count': 0, 'active_count': 0}
                ],
                'primaries': [
                  {
                    'id': 100,
                    'code': 'ABS0101',
                    'name': 'ABS0101',
                    'pon_port': 'GPON 1/1/1/1',
                    'pon_port_number': 1,
                    'olt_port_id': 10,
                    'split_ratio': '1:8',
                    'total_ports': 8,
                    'fats': [
                      {
                        'id': 501,
                        'olt_id': 1,
                        'parent_odb_id': 100,
                        'parent_port': 1,
                        'pon_port': 'GPON 1/1/1/1',
                        'zone_id': 2,
                        'code': 'ABS010101',
                        'name': 'ABS010101',
                        'split_ratio': '1:8',
                        'total_ports': 8,
                        'used_ports': savedGpsBody != null ? 1 : 0,
                        'connected_customers_count': 0,
                        'free_ports': 8,
                        'location': savedGpsBody != null ? 'Near Mosque Pole' : null,
                        'latitude': savedGpsBody?['latitude'],
                        'longitude': savedGpsBody?['longitude'],
                        'gps_accuracy_m': savedGpsBody?['accuracy_m'],
                        'google_maps_url': savedGpsBody != null
                            ? 'https://maps.google.com/?q=33.871234,74.892345'
                            : null,
                      }
                    ],
                  }
                ],
                'orphan_fats': [],
              }
            ],
            'wireless_aps': [],
            'unprovisioned_onus': [],
            'plans': [],
            'routers': [],
            'vlans': [],
            'qos_profiles': [],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (path == '/api/engineer/check-unprovisioned-ont') {
        return http.Response(jsonEncode({'status': 'ok', 'olt': {'live_reachable': true}, 'unprovisioned_on_olt': []}), 200);
      }
      if (path == '/api/engineer/fats/501/location' && req.method == 'POST') {
        savedGpsBody = jsonDecode(req.body) as Map<String, dynamic>;
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'fat': {
              'id': 501,
              'olt_id': 1,
              'parent_odb_id': 100,
              'parent_port': 1,
              'pon_port': 'GPON 1/1/1/1',
              'zone_id': 2,
              'code': 'ABS010101',
              'name': 'ABS010101',
              'split_ratio': '1:8',
              'total_ports': 8,
              'used_ports': 0,
              'connected_customers_count': 0,
              'free_ports': 8,
              'location': 'Near Mosque Pole',
              'latitude': savedGpsBody!['latitude'],
              'longitude': savedGpsBody!['longitude'],
              'gps_accuracy_m': savedGpsBody!['accuracy_m'],
              'google_maps_url': 'https://maps.google.com/?q=33.871234,74.892345',
            }
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final api = EngineerApiClient(baseUrl: 'http://127.0.0.1:8080', token: 'tok', client: client);
    final appState = AppState(apiClient: api)
      ..initialized = true
      ..user = EngineerUser(
        id: 5,
        username: 'tariq_eng',
        fullName: 'Tariq Engineer',
        role: 'Field Engineer',
        isAdmin: false,
        isActive: true,
        walletBalance: 0,
        assignedOltIds: [1],
        zones: [ZoneModel(id: 2, name: 'Pulwama Town', code: 'PUL-01', district: 'Pulwama')],
      );
    final mockGps = PrecisionLocationService(pollOverride: () async => currentReading);

    await tester.pumpWidget(
      MaterialApp(
        home: OdnCheckerScreen(appState: appState, locationService: mockGps),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Add Location'), findsOneWidget);
    await tester.scrollUntilVisible(find.text('Add Location'), 150, scrollable: find.byType(Scrollable).first);
    await tester.ensureVisible(find.text('Add Location'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Add Location'));
    await tester.pumpAndSettle();

    // Initially 5.4m (> 4.0m target): save button stays disabled & shows waiting message
    expect(find.textContaining('Refining Accuracy • ±5.40m (Need ≤ 4.0m)'), findsOneWidget);
    expect(find.text('Waiting ≤ 4.0m (±5.4m)'), findsOneWidget);
    expect(find.text('33.871234, 74.892345'), findsOneWidget);

    // Next GPS poll tightens <= 4.0m (3.20m): unlocks save automatically
    currentReading = const PrecisionGpsReading(
      hasPermission: true,
      gpsEnabled: true,
      hasFix: true,
      latitude: 33.871234,
      longitude: 74.892345,
      accuracyMeters: 3.20,
      sampleCount: 5,
    );
    await tester.pump(const Duration(milliseconds: 700));
    await tester.pumpAndSettle();

    expect(find.textContaining('Precision Locked • ±3.20m (≤ 4.0m OK)'), findsOneWidget);
    expect(find.text('Save Coordinates (±3.20m)'), findsOneWidget);

    await tester.tap(find.text('Save Coordinates (±3.20m)'));
    await tester.pumpAndSettle();

    expect(savedGpsBody?['accuracy_m'], 3.2);
    expect(savedGpsBody?['latitude'], 33.871234);
    expect(find.text('Update Location'), findsOneWidget);
    expect(find.text('Map'), findsOneWidget);
  });

  testWidgets('CustomerDetailSheet locks Customer Google coordinates when accuracy <= 4.0m', (tester) async {
    SharedPreferences.setMockInitialValues({});
    var currentReading = const PrecisionGpsReading(
      hasPermission: true,
      gpsEnabled: true,
      hasFix: true,
      latitude: 33.881234,
      longitude: 74.901234,
      accuracyMeters: 6.1,
      sampleCount: 2,
    );
    Map<String, dynamic>? savedCustomerGpsBody;

    final client = MockClient((http.Request req) async {
      final path = req.url.path;
      if (path == '/api/engineer/customers/901') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'customer': {
              'id': 901,
              'full_name': 'Fayaz Customer',
              'phone': '9906554433',
              'status': 'Active',
              'connection_type': 'Optical Fiber',
              'monthly_price': 799,
              'balance': 0,
              'latitude': savedCustomerGpsBody?['latitude'],
              'longitude': savedCustomerGpsBody?['longitude'],
              'gps_accuracy_m': savedCustomerGpsBody?['accuracy_m'],
              'gps_coordinates': savedCustomerGpsBody != null ? '33.881234, 74.901234' : null,
              'google_maps_url': savedCustomerGpsBody != null
                  ? 'https://maps.google.com/?q=33.881234,74.901234'
                  : null,
              'usage': {'data_used_gb': 12.4, 'download_gb': 10.0, 'upload_gb': 2.4, 'today_used_gb': 1.2},
              'live_speed': {'line_status': 'online', 'plan_download_mbps': 100, 'plan_upload_mbps': 100, 'current_download_mbps': 24.5, 'current_upload_mbps': 8.2, 'utilization_percent': 25},
            },
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (path == '/api/engineer/customers/901/location' && req.method == 'POST') {
        savedCustomerGpsBody = jsonDecode(req.body) as Map<String, dynamic>;
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'customer': {
              'id': 901,
              'full_name': 'Fayaz Customer',
              'phone': '9906554433',
              'status': 'Active',
              'connection_type': 'Optical Fiber',
              'monthly_price': 799,
              'balance': 0,
              'latitude': savedCustomerGpsBody!['latitude'],
              'longitude': savedCustomerGpsBody!['longitude'],
              'gps_accuracy_m': savedCustomerGpsBody!['accuracy_m'],
              'gps_coordinates': '33.881234, 74.901234',
              'google_maps_url': 'https://maps.google.com/?q=33.881234,74.901234',
              'usage': {'data_used_gb': 12.4, 'download_gb': 10.0, 'upload_gb': 2.4, 'today_used_gb': 1.2},
              'live_speed': {'line_status': 'online', 'plan_download_mbps': 100, 'plan_upload_mbps': 100, 'current_download_mbps': 24.5, 'current_upload_mbps': 8.2, 'utilization_percent': 25},
            },
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final api = EngineerApiClient(baseUrl: 'http://127.0.0.1:8080', token: 'tok', client: client);
    final appState = AppState(apiClient: api)
      ..initialized = true
      ..user = EngineerUser(
        id: 5,
        username: 'tariq_eng',
        fullName: 'Tariq Engineer',
        role: 'Field Engineer',
        isAdmin: false,
        isActive: true,
        walletBalance: 0,
        assignedOltIds: [1],
        zones: [ZoneModel(id: 2, name: 'Pulwama Town', code: 'PUL-01', district: 'Pulwama')],
      );
    final mockGps = PrecisionLocationService(pollOverride: () async => currentReading);

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: Builder(
            builder: (ctx) => ElevatedButton(
              onPressed: () => CustomerDetailSheet.open(
                ctx,
                appState: appState,
                subscriberId: 901,
                initialName: 'Fayaz Customer',
                initialPhone: '9906554433',
                locationService: mockGps,
              ),
              child: const Text('Open Customer'),
            ),
          ),
        ),
      ),
    );
    await tester.tap(find.text('Open Customer'));
    await tester.pumpAndSettle();

    await tester.scrollUntilVisible(
      find.text('Add Location'),
      200,
      scrollable: find.byType(Scrollable).last,
    );
    await tester.ensureVisible(find.text('Add Location'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Add Location'));
    await tester.pumpAndSettle();

    // Initially 6.1m: Save blocked until <= 4.0m
    expect(find.text('Waiting ≤ 4.0m (±6.1m)'), findsOneWidget);
    expect(find.text('33.881234, 74.901234'), findsOneWidget);

    // Next GPS fix locks within 4.0m (2.80m)
    currentReading = const PrecisionGpsReading(
      hasPermission: true,
      gpsEnabled: true,
      hasFix: true,
      latitude: 33.881234,
      longitude: 74.901234,
      accuracyMeters: 2.80,
      sampleCount: 4,
    );
    await tester.pump(const Duration(milliseconds: 700));
    await tester.pumpAndSettle();

    expect(find.text('Save Coordinates (±2.80m)'), findsOneWidget);
    await tester.tap(find.text('Save Coordinates (±2.80m)'));
    await tester.pumpAndSettle();

    expect(savedCustomerGpsBody?['accuracy_m'], 2.8);
    expect(find.text('Update Location'), findsOneWidget);
    expect(find.text('Maps'), findsOneWidget);
  });

  testWidgets('HrScreen checks in with <= 4.0m GPS lock and submits leave cleanly', (tester) async {
    SharedPreferences.setMockInitialValues({});
    var currentReading = const PrecisionGpsReading(
      hasPermission: true,
      gpsEnabled: true,
      hasFix: true,
      latitude: 33.875001,
      longitude: 74.895001,
      accuracyMeters: 5.5,
      sampleCount: 1,
    );
    String dutyStatus = 'off_duty';
    Map<String, dynamic>? lastCheckInBody;
    Map<String, dynamic>? lastLeaveBody;

    final client = MockClient((http.Request req) async {
      final path = req.url.path;
      if (path == '/api/engineer/hr/status') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'duty_status': dutyStatus,
            'today_points_count': dutyStatus == 'on_duty' ? 1 : 0,
            'user': {
              'id': 5,
              'username': 'tariq_eng',
              'full_name': 'Tariq Engineer',
              'role': 'Field Engineer',
              'duty_status': dutyStatus,
              'is_admin': false,
              'is_active': true,
              'wallet_balance': 0,
              'zones': [],
            },
            'leave_balance': {
              'casual_quota': 12,
              'casual_used': 2,
              'casual_remaining': 10,
              'sick_quota': 8,
              'sick_used': 0,
              'sick_remaining': 8,
            },
            'today_attendance': dutyStatus == 'on_duty'
                ? {'status': 'present', 'check_in_at': '2026-12-27T09:00:00Z'}
                : null,
            'recent_attendance': [],
            'leaves': lastLeaveBody != null
                ? [
                    {
                      'id': 11,
                      'leave_type': lastLeaveBody!['leave_type'],
                      'start_date': lastLeaveBody!['start_date'],
                      'end_date': lastLeaveBody!['end_date'],
                      'days_count': 1,
                      'reason': lastLeaveBody!['reason'],
                      'status': 'pending',
                    }
                  ]
                : [],
            'payrolls': [
              {
                'id': 1,
                'pay_month': '2026-12',
                'base_salary': 22000,
                'allowances': 500,
                'overtime_bonus': 1500,
                'deductions': 0,
                'advance_deduction': 0,
                'net_salary': 24000,
                'present_days': 26,
                'leave_days': 1,
                'status': 'paid',
                'payment_mode': 'upi',
                'payment_reference': 'PAY-ABS123',
              }
            ],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (path == '/api/engineer/hr/check-in' && req.method == 'POST') {
        lastCheckInBody = jsonDecode(req.body) as Map<String, dynamic>;
        dutyStatus = 'on_duty';
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'duty_status': 'on_duty',
            'today_points_count': 1,
            'user': {
              'id': 5,
              'username': 'tariq_eng',
              'full_name': 'Tariq Engineer',
              'role': 'Field Engineer',
              'duty_status': 'on_duty',
              'is_admin': false,
              'is_active': true,
              'wallet_balance': 0,
              'zones': [],
            },
            'today_attendance': {'status': 'present', 'check_in_at': '2026-12-27T09:00:00Z'},
            'recent_attendance': [
              {'work_date': '2026-12-27', 'status': 'present', 'check_in_at': '09:00'}
            ],
            'leaves': [],
            'payrolls': [],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (path == '/api/engineer/hr/leaves' && req.method == 'POST') {
        lastLeaveBody = jsonDecode(req.body) as Map<String, dynamic>;
        return http.Response(jsonEncode({'status': 'ok', 'leave_id': 11}), 200);
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final api = EngineerApiClient(baseUrl: 'http://127.0.0.1:8080', token: 'tok', client: client);
    final appState = AppState(apiClient: api)
      ..initialized = true
      ..user = EngineerUser(
        id: 5,
        username: 'tariq_eng',
        fullName: 'Tariq Engineer',
        role: 'Field Engineer',
        dutyStatus: 'off_duty',
        isAdmin: false,
        isActive: true,
        walletBalance: 0,
        zones: const [],
      );
    final mockGps = PrecisionLocationService(pollOverride: () async => currentReading);

    await tester.pumpWidget(
      MaterialApp(
        home: HrScreen(appState: appState, locationService: mockGps),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('OFF DUTY'), findsOneWidget);
    await tester.tap(find.text('Shift Check-In'));
    await tester.pumpAndSettle();

    // 5.5m blocked until <= 4.0m
    expect(find.text('Waiting ≤ 4.0m (±5.5m)'), findsOneWidget);

    currentReading = const PrecisionGpsReading(
      hasPermission: true,
      gpsEnabled: true,
      hasFix: true,
      latitude: 33.875001,
      longitude: 74.895001,
      accuracyMeters: 3.0,
      sampleCount: 3,
    );
    await tester.pump(const Duration(milliseconds: 700));
    await tester.pumpAndSettle();

    expect(find.text('Save Coordinates (±3.00m)'), findsOneWidget);
    await tester.tap(find.text('Save Coordinates (±3.00m)'));
    await tester.pumpAndSettle();

    expect(lastCheckInBody?['accuracy_m'], 3.0);
    expect(find.text('ON DUTY • GPS Tracked'), findsOneWidget);
    expect(find.text('Shift Check-Out'), findsOneWidget);

    // Apply Leave flow
    await tester.tap(find.text('Apply Leave'));
    await tester.pumpAndSettle();
    await tester.enterText(find.widgetWithText(TextField, 'Reason *'), 'Medical checkup');
    await tester.tap(find.text('Submit Leave Request'));
    await tester.pumpAndSettle();

    expect(lastLeaveBody?['reason'], 'Medical checkup');
    expect(find.textContaining('Medical checkup'), findsOneWidget);
    expect(find.text('Casual Leave Left: 10/12'), findsOneWidget);
    expect(find.text('Sick Leave Left: 8/8'), findsOneWidget);

    // Scroll to and tap Payroll Slip breakdown card
    await tester.drag(find.byType(ListView), const Offset(0, -350));
    await tester.pumpAndSettle();
    expect(find.textContaining('2026-12'), findsWidgets);
    await tester.tap(find.textContaining('Tap for Slip'));
    await tester.pumpAndSettle();
    expect(find.text('Salary Slip — 2026-12'), findsOneWidget);
    expect(find.text('+₹500'), findsOneWidget);
    expect(find.text('PAY-ABS123'), findsOneWidget);
  });

  testWidgets('Branded LoginScreen loads ABSNet logo & AppState syncs auto GPS when on duty', (WidgetTester tester) async {
    SharedPreferences.setMockInitialValues({});
    Map<String, dynamic>? syncedPing;
    final mockHttp = MockClient((http.Request req) async {
      if (req.url.path == '/api/engineer/dashboard') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'zones': [],
            'kpis': {'active_subscribers': 10, 'online_subscribers': 9, 'open_tickets': 0, 'open_leads': 0, 'new_leads': 0, 'olts_online': 1, 'olts_total': 1, 'unprovisioned_onus': 0, 'ont_alerts': 0},
            'urgent_alerts': [],
            'olts': [],
            'recent_tickets': [],
          }),
          200,
        );
      }
      if (req.url.path == '/api/engineer/hr/location' && req.method == 'POST') {
        syncedPing = jsonDecode(req.body) as Map<String, dynamic>;
        return http.Response(jsonEncode({'status': 'ok'}), 200);
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final api = EngineerApiClient(baseUrl: 'http://127.0.0.1:8080', token: 'tok', client: mockHttp);
    final gps = PrecisionLocationService(
      pollOverride: () async => const PrecisionGpsReading(
        hasPermission: true,
        gpsEnabled: true,
        hasFix: true,
        latitude: 33.876543,
        longitude: 74.891234,
        accuracyMeters: 2.9,
        sampleCount: 2,
      ),
    );
    final appState = AppState(apiClient: api, locationService: gps, enableAutoDutySync: true)
      ..initialized = true
      ..availableUpdate = const AppUpdateInfo(
        currentVersion: '1.0.21',
        currentBuildNumber: 21,
        currentCommitSha: 'local',
        latestVersion: '1.0.21',
        latestBuildNumber: 21,
        latestCommitSha: 'local',
        apkUrl: 'https://github.com/ONLINESOLUTIONS0/nets/releases/download/field-app-latest/absnet-field-engineer.apk',
        apkSizeBytes: 0,
        releaseNotes: 'Up to date',
        hasUpdate: false,
      );

    await tester.pumpWidget(AbsnetEngineerApp(appStateOverride: appState));
    await tester.pumpAndSettle();
    expect(find.byType(Image), findsOneWidget);

    appState.user = EngineerUser(
      id: 9,
      username: 'eng_auto',
      fullName: 'Auto Sync Eng',
      role: 'Field Engineer',
      dutyStatus: 'on_duty',
      isAdmin: false,
      isActive: true,
      walletBalance: 0,
      zones: const [],
    );
    await appState.refreshHome();
    expect(syncedPing?['event_type'], 'ping');
    expect(syncedPing?['note'], 'Auto Duty Sync');
    expect(syncedPing?['accuracy_m'], 2.9);
  });

  test('FormValidators enforces strict Indian mobile, email, Aadhaar, PAN, PIN, GST & ONT rules', () {
    expect(FormValidators.phone('9906112233'), isNull);
    expect(FormValidators.phone('+91 99061-12233'), isNull);
    expect(FormValidators.phone('1234567890'), isNotNull);
    expect(FormValidators.phone('99061'), isNotNull);
    expect(FormValidators.email('tech@absnet.in'), isNull);
    expect(FormValidators.email('invalid-email'), isNotNull);
    expect(FormValidators.aadhaar('1234 5678 9012'), isNull);
    expect(FormValidators.aadhaar('000000000000'), isNotNull);
    expect(FormValidators.aadhaar('12345'), isNotNull);
    expect(FormValidators.pan('abcde1234f'), isNull);
    expect(FormValidators.pan('BADPAN123'), isNotNull);
    expect(FormValidators.pinCode('192301'), isNull);
    expect(FormValidators.pinCode('092301'), isNotNull);
    expect(FormValidators.gst('01AAAAA0000A1Z5'), isNull);
    expect(FormValidators.gst('INVALID'), isNotNull);
    expect(FormValidators.ontSerial('ALCLB1234567'), isNull);
    expect(FormValidators.ontSerial('AB12'), isNotNull);
  });

  testWidgets('LoginScreen hides Server URL/Update button & supports Forgot Username/Password modal', (WidgetTester tester) async {
    SharedPreferences.setMockInitialValues({});
    Map<String, dynamic>? resetPayload;
    final mockHttp = MockClient((http.Request req) async {
      if (req.url.path == '/api/engineer/forgot/username') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'username': 'tariq_eng',
            'message': "Account found! Your login username is 'tariq_eng'.",
          }),
          200,
        );
      }
      if (req.url.path == '/api/engineer/forgot/send-otp') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'verified': true,
            'reset_token': 'reset_tok_999',
            'username': 'tariq_eng',
            'message': 'Identity verified via Employee Code & Mobile.',
          }),
          200,
        );
      }
      if (req.url.path == '/api/engineer/forgot/reset') {
        resetPayload = jsonDecode(req.body) as Map<String, dynamic>;
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'username': 'tariq_eng',
            'message': 'Password updated for tariq_eng.',
          }),
          200,
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final api = EngineerApiClient(baseUrl: 'https://user.absnet.in', client: mockHttp);
    final appState = AppState(apiClient: api)..initialized = true;

    await tester.pumpWidget(MaterialApp(home: LoginScreen(appState: appState)));
    await tester.pumpAndSettle();

    // Server URL and Check for App Update must NOT be on LoginScreen
    expect(find.textContaining('Server:'), findsNothing);
    expect(find.text('ISP Server Base URL'), findsNothing);
    expect(find.textContaining('Check for App Update'), findsNothing);
    expect(find.text('Forgot Username?'), findsOneWidget);
    expect(find.text('Forgot Password?'), findsOneWidget);

    // Recover username flow
    await tester.tap(find.text('Forgot Username?'));
    await tester.pumpAndSettle();
    await tester.enterText(find.widgetWithText(TextField, 'Registered Mobile, Email or Emp Code'), '9906112233');
    await tester.tap(find.text('Find My Username'));
    await tester.pumpAndSettle();
    expect(find.textContaining('tariq_eng'), findsWidgets);

    // Switch to Forgot Password -> Employee Code + Mobile verification -> reset
    await tester.tap(find.text('Forgot Password'));
    await tester.pumpAndSettle();
    await tester.enterText(find.widgetWithText(TextField, 'Username / Registered Mobile / Email / Emp Code'), 'tariq_eng');
    await tester.tap(find.text('SMS OTP (Registered Mobile)'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Mobile + Employee Code').last);
    await tester.pumpAndSettle();
    await tester.enterText(find.widgetWithText(TextField, 'Registered 10-digit Mobile *'), '9906112233');
    await tester.enterText(find.widgetWithText(TextField, 'Employee Code * (e.g. EMP-001)'), 'EMP-009');
    await tester.tap(find.text('Verify Staff Identity'));
    await tester.pumpAndSettle();

    await tester.enterText(find.widgetWithText(TextField, 'New Password (min 6 chars) *'), 'NewPass@123');
    await tester.enterText(find.widgetWithText(TextField, 'Confirm New Password *'), 'NewPass@123');
    await tester.tap(find.text('Reset Password'));
    await tester.pumpAndSettle();

    expect(resetPayload?['reset_token'], 'reset_tok_999');
    expect(resetPayload?['new_password'], 'NewPass@123');
  });

  testWidgets('SettingsScreen Fingerprint Unlock + Lock Screen & ABS Notification Tune controls work', (WidgetTester tester) async {
    SharedPreferences.setMockInitialValues({});
    addTearDown(() {
      BiometricService.availableOverride = null;
      BiometricService.authOverride = null;
      AbsTuneService.playTuneOverride = null;
    });
    BiometricService.availableOverride = () async => true;
    BiometricService.authOverride = (t, s) async => true;
    var tunePlayedCount = 0;
    AbsTuneService.playTuneOverride = () async {
      tunePlayedCount++;
      return true;
    };

    final api = EngineerApiClient(baseUrl: 'http://127.0.0.1:8080', token: 'tok', client: _buildMockHttp());
    final appState = AppState(apiClient: api)
      ..initialized = true
      ..user = EngineerUser(
        id: 12,
        username: 'eng_bio',
        fullName: 'Bio Engineer',
        role: 'Field Engineer',
        isAdmin: false,
        isActive: true,
        walletBalance: 0,
        zones: const [],
      );

    await tester.pumpWidget(
      MaterialApp(
        home: SettingsScreen(appState: appState),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Fingerprint / Screen Unlock'), findsOneWidget);
    expect(find.text('ABS Alert Notification Tune'), findsOneWidget);

    await tester.scrollUntilVisible(find.text('Test ABS Tune'), 200);
    await tester.tap(find.text('Test ABS Tune'));
    await tester.pumpAndSettle();
    expect(tunePlayedCount, 1);

    await tester.tap(find.text('Fingerprint / Screen Unlock'));
    await tester.pumpAndSettle();
    expect(appState.biometricEnabled, isTrue);

    // Verify AbsnetEngineerApp renders BiometricLockScreen when biometricLocked = true & unlocks
    appState.lockApp();
    await tester.pumpWidget(AbsnetEngineerApp(appStateOverride: appState));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));
    expect(appState.biometricLocked, isFalse);
  });

  testWidgets('QrScannerSheet handles denied camera permission cleanly and accepts manual serial entry', (WidgetTester tester) async {
    addTearDown(() {
      AbsTuneService.cameraPermissionOverride = null;
    });
    AbsTuneService.cameraPermissionOverride = () async => false;

    String? result;
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: Builder(
            builder: (ctx) => ElevatedButton(
              onPressed: () async {
                result = await QrScannerSheet.open(ctx);
              },
              child: const Text('Scan'),
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.text('Scan'));
    await tester.pumpAndSettle();

    expect(find.text('Grant / Retry Camera'), findsOneWidget);
    expect(find.text('App Settings'), findsOneWidget);
    await tester.enterText(find.byType(TextField).last, 'HWTC1234ABCD');
    await tester.tap(find.text('Use'));
    await tester.pumpAndSettle();
    expect(result, 'HWTC1234ABCD');
  });

  testWidgets('OntRecoveriesScreen displays hardware list and completes ONT + Adapter + Patch Cord pickup', (tester) async {
    SharedPreferences.setMockInitialValues({});
    Map<String, dynamic>? postedRecoveryBody;
    var currentStatus = 'Pending';

    final client = MockClient((http.Request req) async {
      if (req.url.path == '/api/engineer/recoveries') {
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'counts': {
              'pending': currentStatus == 'Pending' ? 1 : 0,
              'in_progress': currentStatus == 'In Progress' ? 1 : 0,
              'recovered': currentStatus == 'Recovered' ? 1 : 0,
            },
            'recoveries': [
              {
                'id': 31,
                'subscriber_id': 77,
                'olt_id': 1,
                'olt_name': 'Pulwama-OLT',
                'odb_id': 3,
                'zone_id': 2,
                'zone_name': 'Pulwama Town',
                'requested_by_name': 'Admin',
                'customer_name': 'Bilal Disconnected',
                'customer_phone': '9906778899',
                'customer_address': 'Main Chowk Pulwama',
                'ont_serial': 'ALCLREC3131',
                'ont_model': 'Nokia G-140W',
                'pon_port': 'GPON 1/1/1/1',
                'fat_code': 'ABS010101',
                'fat_port': 4,
                'recover_ont': true,
                'recover_adapter': true,
                'recover_patch_cord': true,
                'recover_router': false,
                'requested_items': ['ONT Device', 'Power Adapter', 'Patch Cord / Drop Cable'],
                'reason': 'Permanent Disconnection',
                'notes': 'Collect dual-band Nokia ONT & 12V adapter',
                'status': currentStatus,
              },
            ],
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      if (req.url.path == '/api/engineer/recoveries/31/status') {
        postedRecoveryBody = jsonDecode(req.body) as Map<String, dynamic>;
        currentStatus = postedRecoveryBody!['status'].toString();
        return http.Response(
          jsonEncode({
            'status': 'ok',
            'message': 'ONT Recovery #31 marked $currentStatus.',
            'recovery': {
              'id': 31,
              'subscriber_id': 77,
              'requested_by_name': 'Admin',
              'customer_name': 'Bilal Disconnected',
              'ont_serial': 'ALCLREC3131',
              'fat_code': 'ABS010101',
              'fat_port': 4,
              'recover_ont': true,
              'recover_adapter': true,
              'recover_patch_cord': true,
              'recover_router': false,
              'requested_items': ['ONT Device', 'Power Adapter', 'Patch Cord / Drop Cable'],
              'status': currentStatus,
            },
          }),
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }
      return http.Response(jsonEncode({'status': 'ok'}), 200);
    });

    final api = EngineerApiClient(
      baseUrl: 'http://127.0.0.1:8080',
      token: 'tok',
      client: client,
    );
    final appState = AppState(apiClient: api)
      ..initialized = true
      ..user = EngineerUser(
        id: 5,
        username: 'tariq_eng',
        fullName: 'Tariq Engineer',
        role: 'Field Engineer',
        isAdmin: false,
        isActive: true,
        walletBalance: 0,
        zones: [ZoneModel(id: 2, name: 'Pulwama Town', code: 'PUL', district: 'Pulwama')],
      );

    await tester.pumpWidget(MaterialApp(home: OntRecoveriesScreen(appState: appState)));
    await tester.pumpAndSettle();

    expect(find.text('Bilal Disconnected'), findsOneWidget);
    expect(find.text('ONT Device'), findsOneWidget);
    expect(find.text('Power Adapter'), findsOneWidget);
    expect(find.text('Patch Cord / Drop Cable'), findsOneWidget);
    expect(find.text('SN: ALCLREC3131'), findsOneWidget);

    await tester.tap(find.text('Mark Recovered'));
    await tester.pumpAndSettle();

    expect(find.text('Confirm Recovered Hardware • #31'), findsOneWidget);
    await tester.tap(find.text('Confirm Hardware Recovered'));
    await tester.pumpAndSettle();

    expect(postedRecoveryBody, isNotNull);
    expect(postedRecoveryBody!['status'], 'Recovered');
    expect(postedRecoveryBody!['collected_ont'], isTrue);
    expect(postedRecoveryBody!['collected_adapter'], isTrue);
    expect(postedRecoveryBody!['collected_patch_cord'], isTrue);
    expect(find.text('Recovered (1)'), findsOneWidget);
  });
}
