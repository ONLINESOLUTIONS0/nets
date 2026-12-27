import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';
import '../core/app_theme.dart';
import '../models/customer_models.dart';
import '../state/customer_app_state.dart';
import '../widgets/native_ui.dart';

class CheckoutScreen extends StatefulWidget {
  final CustomerAppState state;
  final CustomerPaymentOrder order;

  const CheckoutScreen({
    super.key,
    required this.state,
    required this.order,
  });

  @override
  State<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends State<CheckoutScreen> {
  WebViewController? _webController;
  Timer? _pollTimer;
  late CustomerPaymentOrder _currentOrder;
  bool _loadingPage = true;
  bool _paid = false;

  bool get _supportsWebView =>
      !kIsWeb &&
      (defaultTargetPlatform == TargetPlatform.android ||
          defaultTargetPlatform == TargetPlatform.iOS);

  @override
  void initState() {
    super.initState();
    _currentOrder = widget.order;
    if (_supportsWebView && _currentOrder.checkoutUrl.isNotEmpty) {
      try {
        _webController = WebViewController()
          ..setJavaScriptMode(JavaScriptMode.unrestricted)
          ..setNavigationDelegate(
            NavigationDelegate(
              onPageStarted: (_) {
                if (mounted) setState(() => _loadingPage = true);
              },
              onNavigationRequest: (NavigationRequest request) {
                final uri = Uri.tryParse(request.url);
                if (uri != null &&
                    uri.scheme != 'http' &&
                    uri.scheme != 'https' &&
                    uri.scheme != 'about') {
                  launchUrl(uri, mode: LaunchMode.externalApplication);
                  return NavigationDecision.prevent;
                }
                return NavigationDecision.navigate;
              },
              onPageFinished: (url) {
                if (mounted) setState(() => _loadingPage = false);
                if (url.contains('/callback')) {
                  _checkStatus();
                }
              },
            ),
          )
          ..loadRequest(Uri.parse(_currentOrder.checkoutUrl));
      } catch (_) {
        _loadingPage = false;
      }
    } else {
      _loadingPage = false;
    }

    _pollTimer = Timer.periodic(const Duration(seconds: 3), (_) => _checkStatus());
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    super.dispose();
  }

  Future<void> _checkStatus() async {
    if (_paid || _currentOrder.orderToken.isEmpty) return;
    try {
      final updated = await widget.state.api.fetchOrderStatus(_currentOrder.orderToken);
      if (!mounted) return;
      setState(() => _currentOrder = updated);
      if (updated.isPaid) {
        _pollTimer?.cancel();
        setState(() => _paid = true);
        await Future.wait([
          widget.state.refreshDashboard(),
          widget.state.refreshBilling(),
        ]);
      }
    } catch (_) {}
  }

  Future<void> _openExternal() async {
    final uri = Uri.tryParse(_currentOrder.checkoutUrl);
    if (uri != null) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('${_currentOrder.gateway.toUpperCase()} Checkout'),
        actions: [
          IconButton(
            tooltip: 'Check Payment Status',
            onPressed: _checkStatus,
            icon: const Icon(Icons.sync_rounded),
          ),
          if (_currentOrder.checkoutUrl.isNotEmpty)
            IconButton(
              tooltip: 'Open in Browser',
              onPressed: _openExternal,
              icon: const Icon(Icons.open_in_browser_rounded),
            ),
        ],
      ),
      body: _paid
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: TactileCard(
                  borderColor: AppTheme.emerald.withValues(alpha: 0.5),
                  padding: const EdgeInsets.all(24),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        padding: const EdgeInsets.all(18),
                        decoration: BoxDecoration(
                          color: AppTheme.emerald.withValues(alpha: 0.14),
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.check_circle_rounded,
                          color: AppTheme.emerald,
                          size: 54,
                        ),
                      ),
                      const SizedBox(height: 16),
                      const Text(
                        'Payment Confirmed!',
                        style: TextStyle(fontSize: 20, fontWeight: FontWeight.w900),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        '₹${_currentOrder.amount.toStringAsFixed(2)} received for ${_currentOrder.planName}',
                        textAlign: TextAlign.center,
                        style: TextStyle(color: AppTheme.mutedOf(context)),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        'Receipt Ref: ${_currentOrder.receipt}',
                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5),
                      ),
                      const SizedBox(height: 20),
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton(
                          onPressed: () => Navigator.of(context).pop(true),
                          child: const Text('Done'),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            )
          : Stack(
              children: [
                if (_webController != null)
                  WebViewWidget(controller: _webController!)
                else
                  Center(
                    child: Padding(
                      padding: const EdgeInsets.all(24),
                      child: TactileCard(
                        padding: const EdgeInsets.all(20),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const Icon(Icons.payments_outlined, size: 48, color: AppTheme.cyan),
                            const SizedBox(height: 12),
                            Text(
                              '₹${_currentOrder.amount.toStringAsFixed(2)} • ${_currentOrder.planName}',
                              style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                            ),
                            const SizedBox(height: 8),
                            Text(
                              'Tap below to complete payment in your browser. This screen updates automatically.',
                              textAlign: TextAlign.center,
                              style: TextStyle(color: AppTheme.mutedOf(context), fontSize: 13),
                            ),
                            const SizedBox(height: 16),
                            ElevatedButton.icon(
                              onPressed: _openExternal,
                              icon: const Icon(Icons.open_in_new_rounded),
                              label: const Text('Proceed to Checkout'),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                if (_loadingPage)
                  const LinearProgressIndicator(minHeight: 3, color: AppTheme.cyan),
              ],
            ),
    );
  }
}
