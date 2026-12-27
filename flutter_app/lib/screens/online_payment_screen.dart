import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../state/app_state.dart';

class OnlinePaymentScreen extends StatefulWidget {
  final AppState appState;
  final PaymentOrder order;

  const OnlinePaymentScreen({
    super.key,
    required this.appState,
    required this.order,
  });

  @override
  State<OnlinePaymentScreen> createState() => _OnlinePaymentScreenState();
}

class _OnlinePaymentScreenState extends State<OnlinePaymentScreen> {
  WebViewController? _webController;
  Timer? _pollTimer;
  bool _paid = false;
  String? _receiptNumber;
  String? _statusMsg;

  bool get _webViewSupported =>
      !kIsWeb &&
      (defaultTargetPlatform == TargetPlatform.android ||
          defaultTargetPlatform == TargetPlatform.iOS);

  @override
  void initState() {
    super.initState();
    if (_webViewSupported) {
      _webController = WebViewController()
        ..setJavaScriptMode(JavaScriptMode.unrestricted)
        ..setNavigationDelegate(
          NavigationDelegate(
            onPageFinished: (_) => _checkOrderStatus(),
          ),
        )
        ..loadRequest(Uri.parse(widget.order.checkoutUrl));
    }
    _pollTimer = Timer.periodic(const Duration(seconds: 3), (_) => _checkOrderStatus());
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    super.dispose();
  }

  Future<void> _checkOrderStatus() async {
    if (_paid) return;
    try {
      final res = await widget.appState.api.paymentOrderStatus(widget.order.orderToken);
      final orderMap = Map<String, dynamic>.from(res['order'] as Map? ?? {});
      if (orderMap['status'] == 'paid' && mounted) {
        _pollTimer?.cancel();
        setState(() {
          _paid = true;
          _receiptNumber = orderMap['receipt_number']?.toString();
          _statusMsg = 'Payment verified! Receipt #$_receiptNumber';
        });
      }
    } catch (_) {}
  }

  Future<void> _openExternal() async {
    final uri = Uri.parse(widget.order.checkoutUrl);
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('${widget.order.gateway.toUpperCase()} Online Checkout'),
        actions: [
          IconButton(
            tooltip: 'Open in Browser',
            onPressed: _openExternal,
            icon: const Icon(Icons.open_in_browser),
          ),
          IconButton(
            tooltip: 'Verify Status',
            onPressed: _checkOrderStatus,
            icon: const Icon(Icons.refresh),
          ),
        ],
      ),
      body: _paid
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Card(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.verified_rounded, color: AppTheme.emerald, size: 64),
                        const SizedBox(height: 14),
                        const Text('Online Payment Verified', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 8),
                        Text('₹${widget.order.amount.toStringAsFixed(2)} • ${widget.order.customerName}'),
                        if (_statusMsg != null) ...[
                          const SizedBox(height: 6),
                          Text(_statusMsg!, style: const TextStyle(color: AppTheme.emerald, fontWeight: FontWeight.w700)),
                        ],
                        const SizedBox(height: 20),
                        ElevatedButton.icon(
                          style: ElevatedButton.styleFrom(backgroundColor: AppTheme.emerald),
                          onPressed: () => Navigator.pop(context, true),
                          icon: const Icon(Icons.check),
                          label: const Text('Continue'),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            )
          : _webController != null
              ? WebViewWidget(controller: _webController!)
              : Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Card(
                      child: Padding(
                        padding: const EdgeInsets.all(20),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const Icon(Icons.qr_code_2_rounded, size: 54, color: AppTheme.cyan),
                            const SizedBox(height: 12),
                            Text('Pay ₹${widget.order.amount.toStringAsFixed(2)} Online', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                            const SizedBox(height: 8),
                            Text('Gateway Order: ${widget.order.gatewayOrderId}', style: const TextStyle(fontFamily: 'monospace', fontSize: 12)),
                            const SizedBox(height: 18),
                            ElevatedButton.icon(
                              onPressed: _openExternal,
                              icon: const Icon(Icons.open_in_new),
                              label: const Text('Open Razorpay Checkout Page'),
                            ),
                            const SizedBox(height: 10),
                            OutlinedButton(
                              onPressed: _checkOrderStatus,
                              child: const Text('I Completed Payment — Check Status'),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
    );
  }
}
