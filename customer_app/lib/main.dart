import 'package:material_ui/material_ui.dart';
import 'app.dart';
import 'state/customer_app_state.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  final state = CustomerAppState();
  state.boot();
  runApp(AbsnetCustomerApp(state: state));
}
