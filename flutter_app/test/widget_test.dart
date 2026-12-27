import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:absnet_engineer/app.dart';

void main() {
  testWidgets('App initializes cleanly to Login Screen when unauthenticated', (tester) async {
    SharedPreferences.setMockInitialValues({});
    await tester.pumpWidget(const AbsnetEngineerApp());
    await tester.pumpAndSettle();

    expect(find.byType(MaterialApp), findsOneWidget);
    expect(find.text('ABSNET Field Work'), findsOneWidget);
  });
}
