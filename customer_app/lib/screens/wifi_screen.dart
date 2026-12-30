import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:qr_flutter/qr_flutter.dart';
import '../core/app_theme.dart';
import '../models/customer_models.dart';
import '../state/customer_app_state.dart';
import '../widgets/native_ui.dart';

class WifiScreen extends StatefulWidget {
  final CustomerAppState state;

  const WifiScreen({super.key, required this.state});

  @override
  State<WifiScreen> createState() => _WifiScreenState();
}

class _WifiScreenState extends State<WifiScreen> {
  bool _loading = false;
  bool _rebooting = false;
  String? _blockingMac;
  String? _error;
  String? _diagnosticBanner;
  bool _show2gPass = false;
  bool _show5gPass = false;
  String _section = 'all'; // 'all' | '2g' | '5g' | 'hosts'
  String _hostFilter = 'all'; // 'all' | 'active' | 'blocked'

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await widget.state.refreshWifi();
    } catch (e) {
      _error = e.toString();
    }
    if (mounted) setState(() => _loading = false);
  }

  Future<void> _refreshRouterBands() async {
    try {
      await widget.state.api.updateWifi('RefreshWiFi2G', null);
      if (widget.state.wifi?.wifi5g != null) {
        await widget.state.api.updateWifi('RefreshWiFi5G', null);
      }
      await _load();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Router refresh command synced.'),
          backgroundColor: AppTheme.cyan,
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
      );
    }
  }

  Future<void> _testConnectivity() async {
    try {
      final msg = await widget.state.api.testWifi();
      if (!mounted) return;
      setState(() => _diagnosticBanner = msg);
    } catch (e) {
      if (!mounted) return;
      setState(() => _diagnosticBanner = e.toString());
    }
  }

  Future<void> _confirmAndRebootRouter() async {
    if (_rebooting) return;
    final dev = widget.state.wifi?.device;
    final confirmed = await showModalBottomSheet<bool>(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (ctx) {
        final isDark = Theme.of(ctx).brightness == Brightness.dark;
        return Container(
          decoration: BoxDecoration(
            color: isDark ? const Color(0xFF0F172A) : Colors.white,
            borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
            border: Border.all(
              color: const Color(0xFFF97316).withValues(alpha: 0.35),
            ),
          ),
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
          child: SafeArea(
            top: false,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: Container(
                    width: 42,
                    height: 4,
                    decoration: BoxDecoration(
                      color: AppTheme.mutedOf(ctx).withValues(alpha: 0.3),
                      borderRadius: BorderRadius.circular(99),
                    ),
                  ),
                ),
                const SizedBox(height: 18),
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        gradient: const LinearGradient(
                          colors: [Color(0xFFF97316), Color(0xFFEF4444)],
                        ),
                        borderRadius: BorderRadius.circular(14),
                      ),
                      child: const Icon(
                        Icons.power_settings_new_rounded,
                        color: Colors.white,
                        size: 24,
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Reboot Wi-Fi Router?',
                            style: TextStyle(
                              fontSize: 17,
                              fontWeight: FontWeight.w900,
                              color: AppTheme.textOf(ctx),
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            dev?.model ?? 'TR-069 ONT / CPE',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.mutedOf(ctx),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF97316).withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: const Color(0xFFF97316).withValues(alpha: 0.3),
                    ),
                  ),
                  child: Text(
                    'Restarting your router drops Wi-Fi and broadband connectivity for about 60–90 seconds while it reconnects.',
                    style: TextStyle(
                      fontSize: 12.5,
                      height: 1.4,
                      color: AppTheme.textOf(ctx),
                    ),
                  ),
                ),
                const SizedBox(height: 18),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: () => Navigator.of(ctx).pop(false),
                        child: const Text('Cancel'),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Container(
                        decoration: BoxDecoration(
                          gradient: const LinearGradient(
                            colors: [Color(0xFFF97316), Color(0xFFEF4444)],
                          ),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: ElevatedButton.icon(
                          key: const ValueKey('confirm_reboot_router_btn'),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.transparent,
                            shadowColor: Colors.transparent,
                            foregroundColor: Colors.white,
                          ),
                          onPressed: () => Navigator.of(ctx).pop(true),
                          icon: const Icon(Icons.restart_alt_rounded, size: 18),
                          label: const Text('Reboot Now'),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        );
      },
    );

    if (confirmed != true || !mounted) return;
    setState(() => _rebooting = true);
    try {
      final msg = await widget.state.api.rebootRouter();
      if (!mounted) return;
      setState(() => _diagnosticBanner = msg);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(msg),
          backgroundColor: const Color(0xFFF97316),
        ),
      );
      await widget.state.refreshWifi().catchError((_) {});
    } catch (e) {
      if (!mounted) return;
      setState(() => _diagnosticBanner = e.toString());
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
      );
    } finally {
      if (mounted) setState(() => _rebooting = false);
    }
  }

  Future<void> _confirmAndToggleHostBlock(ConnectedHost host) async {
    if (_blockingMac != null || host.mac.trim().isEmpty || host.mac == 'N/A') {
      return;
    }
    final isBlocking = !host.blocked;
    final action = isBlocking ? 'block' : 'unblock';
    final confirmed = await showModalBottomSheet<bool>(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (ctx) {
        final isDark = Theme.of(ctx).brightness == Brightness.dark;
        final accent = isBlocking ? AppTheme.crimson : AppTheme.emerald;
        return Container(
          decoration: BoxDecoration(
            color: isDark ? AppTheme.darkCard : Colors.white,
            borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
            border: Border.all(color: accent.withValues(alpha: 0.35)),
          ),
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
          child: SafeArea(
            top: false,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: Container(
                    width: 42,
                    height: 4,
                    decoration: BoxDecoration(
                      color: AppTheme.mutedOf(ctx).withValues(alpha: 0.3),
                      borderRadius: BorderRadius.circular(99),
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(11),
                      decoration: BoxDecoration(
                        color: accent.withValues(alpha: 0.14),
                        borderRadius: BorderRadius.circular(14),
                      ),
                      child: Icon(
                        isBlocking ? Icons.block_rounded : Icons.lock_open_rounded,
                        color: accent,
                        size: 24,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            isBlocking ? 'Block Wi-Fi Device?' : 'Unblock Wi-Fi Device?',
                            style: TextStyle(
                              fontSize: 17,
                              fontWeight: FontWeight.w900,
                              color: AppTheme.textOf(ctx),
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            '${host.name} • ${host.mac}',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 12,
                              fontFamily: 'monospace',
                              color: AppTheme.mutedOf(ctx),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: accent.withValues(alpha: 0.09),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: accent.withValues(alpha: 0.28)),
                  ),
                  child: Text(
                    isBlocking
                        ? 'This phone/device will be disconnected immediately, blocked from reconnecting to your Wi-Fi, and lose all internet access until unblocked.'
                        : 'This device will be allowed to connect to your Wi-Fi network and use internet again.',
                    style: TextStyle(
                      fontSize: 12.5,
                      height: 1.4,
                      color: AppTheme.textOf(ctx),
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: () => Navigator.of(ctx).pop(false),
                        child: const Text('Cancel'),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: ElevatedButton.icon(
                        key: const ValueKey('confirm_host_block_btn'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: accent,
                          foregroundColor: Colors.white,
                        ),
                        onPressed: () => Navigator.of(ctx).pop(true),
                        icon: Icon(
                          isBlocking ? Icons.block_rounded : Icons.check_circle_outline_rounded,
                          size: 18,
                        ),
                        label: Text(isBlocking ? 'Block Device' : 'Unblock'),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        );
      },
    );

    if (confirmed != true || !mounted) return;
    setState(() => _blockingMac = host.mac);
    try {
      final msg = await widget.state.api.toggleHostBlock(
        mac: host.mac,
        action: action,
        name: host.name,
        ip: host.ip,
      );
      if (!mounted) return;
      setState(() => _diagnosticBanner = msg);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(msg),
          backgroundColor: isBlocking ? AppTheme.crimson : AppTheme.emerald,
        ),
      );
      await widget.state.refreshWifi().catchError((_) {});
    } catch (e) {
      if (!mounted) return;
      setState(() => _diagnosticBanner = e.toString());
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
      );
    } finally {
      if (mounted) setState(() => _blockingMac = null);
    }
  }

  Future<void> _editBand(String bandLabel, WifiBandConfig band, bool is5g) async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _EditWifiBandSheet(
        state: widget.state,
        bandLabel: bandLabel,
        band: band,
        is5g: is5g,
      ),
    );
    if (saved == true && mounted) {
      await _load();
    }
  }

  String _escapeWifiQr(String raw) => raw
      .replaceAll('\\', '\\\\')
      .replaceAll(';', '\\;')
      .replaceAll(',', '\\,')
      .replaceAll(':', '\\:')
      .replaceAll('"', '\\"');

  void _shareBand(String bandLabel, WifiBandConfig band) {
    final isOpen = band.isOpenNetwork;
    final authType = isOpen ? 'nopass' : 'WPA';
    var showSecretInModal = false;
    final manualPassCtrl = TextEditingController(text: band.password);

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) {
          final effectivePass = isOpen ? '' : manualPassCtrl.text.trim();
          final canRenderQr = band.ssid.trim().isNotEmpty && (isOpen || effectivePass.isNotEmpty);
          final escapedSsid = _escapeWifiQr(band.ssid.trim());
          final escapedPass = _escapeWifiQr(effectivePass);
          final hiddenFlag = band.isHidden ? 'H:true;' : '';
          final wifiQrPayload = isOpen
              ? 'WIFI:T:nopass;S:$escapedSsid;$hiddenFlag;'
              : 'WIFI:T:$authType;S:$escapedSsid;P:$escapedPass;$hiddenFlag;';

          return SafeArea(
            child: SingleChildScrollView(
              padding: EdgeInsets.fromLTRB(
                20,
                12,
                20,
                MediaQuery.viewInsetsOf(ctx).bottom + 24,
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    'Share $bandLabel Wi-Fi',
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900),
                  ),
                  const SizedBox(height: 12),
                  if (canRenderQr)
                    Center(
                      child: Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(18),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withValues(alpha: 0.16),
                              blurRadius: 14,
                              offset: const Offset(0, 6),
                            ),
                          ],
                        ),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            QrImageView(
                              key: ValueKey('wifi_qr_image_${band.idx}'),
                              data: wifiQrPayload,
                              version: QrVersions.auto,
                              size: 188,
                              backgroundColor: Colors.white,
                              eyeStyle: const QrEyeStyle(
                                eyeShape: QrEyeShape.square,
                                color: Color(0xFF0B1220),
                              ),
                              dataModuleStyle: const QrDataModuleStyle(
                                dataModuleShape: QrDataModuleShape.square,
                                color: Color(0xFF0B1220),
                              ),
                            ),
                            const SizedBox(height: 6),
                            const Text(
                              'Scan with phone camera to join Wi-Fi',
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w700,
                                color: Color(0xFF475569),
                              ),
                            ),
                          ],
                        ),
                      ),
                    )
                  else
                    TactileCard(
                      borderColor: AppTheme.amber.withValues(alpha: 0.5),
                      backgroundColor: AppTheme.amber.withValues(alpha: 0.08),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Row(
                            children: [
                              Icon(Icons.lock_outline_rounded, color: AppTheme.amber, size: 18),
                              SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  'Password Masked by Router',
                                  style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 6),
                          Text(
                            'Your router hides the existing WPA2 password for security. Enter it below to generate a scannable QR code:',
                            style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(ctx)),
                          ),
                          const SizedBox(height: 10),
                          TextField(
                            key: ValueKey('share_qr_pass_input_${band.idx}'),
                            controller: manualPassCtrl,
                            obscureText: !showSecretInModal,
                            onChanged: (_) => setModalState(() {}),
                            decoration: InputDecoration(
                              labelText: 'Enter current Wi-Fi password',
                              isDense: true,
                              suffixIcon: IconButton(
                                onPressed: () => setModalState(() => showSecretInModal = !showSecretInModal),
                                icon: Icon(
                                  showSecretInModal
                                      ? Icons.visibility_outlined
                                      : Icons.visibility_off_outlined,
                                  size: 19,
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  const SizedBox(height: 12),
                  TactileCard(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Network SSID', style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(ctx))),
                        const SizedBox(height: 2),
                        Text(band.ssid, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                        const SizedBox(height: 12),
                        Text('Wi-Fi Security', style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(ctx))),
                        const SizedBox(height: 2),
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                isOpen
                                    ? 'Open Network (No Password)'
                                    : (effectivePass.isEmpty
                                        ? 'WPA2 Protected (Hidden on Router)'
                                        : (showSecretInModal ? effectivePass : '••••••••••••')),
                                key: ValueKey('share_pass_value_${band.idx}'),
                                style: TextStyle(
                                  fontWeight: FontWeight.w800,
                                  fontSize: 15,
                                  color: isOpen ? AppTheme.amber : AppTheme.cyan,
                                ),
                              ),
                            ),
                            if (!isOpen && effectivePass.isNotEmpty)
                              IconButton(
                                key: ValueKey('share_pass_toggle_${band.idx}'),
                                tooltip: showSecretInModal ? 'Hide password' : 'Show password',
                                onPressed: () => setModalState(() => showSecretInModal = !showSecretInModal),
                                icon: Icon(
                                  showSecretInModal
                                      ? Icons.visibility_outlined
                                      : Icons.visibility_off_outlined,
                                  size: 19,
                                ),
                              ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),
                  ElevatedButton.icon(
                    onPressed: (isOpen || effectivePass.isNotEmpty)
                        ? () {
                            final text = isOpen
                                ? 'SSID: ${band.ssid}\nSecurity: Open'
                                : 'SSID: ${band.ssid}\nPassword: $effectivePass';
                            Clipboard.setData(ClipboardData(text: text));
                            Navigator.of(ctx).pop();
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(
                                content: Text('Wi-Fi credentials copied!'),
                                backgroundColor: AppTheme.emerald,
                              ),
                            );
                          }
                        : null,
                    icon: const Icon(Icons.copy_rounded),
                    label: const Text('Copy Wi-Fi Details'),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    ).whenComplete(manualPassCtrl.dispose);
  }

  @override
  Widget build(BuildContext context) {
    final wifi = widget.state.wifi;
    final c = widget.state.customer;
    final dash = widget.state.dashboard;
    final dev = wifi?.device ?? dash?.router;
    final ont = wifi?.assignedOnt ?? dash?.assignedOnt ?? AssignedOntInfo.fromProfileFallback(c);
    final ap = wifi?.wirelessAp ?? dash?.wirelessAp ?? WirelessApInfo.fromProfileFallback(c);
    final connState = wifi?.connectionState ?? dash?.connectionState;
    final hasAnyDevice = dev != null || ont != null || (wifi?.hasRouter == true);
    final isSyncingInitial = _loading && wifi == null && !hasAnyDevice && ap == null;
    final hasTransientErrorOnly = _error != null && wifi == null && !hasAnyDevice && ap == null;
    final effectiveStatus = dev?.isRebooting == true
        ? 'rebooting'
        : (connState != null && (hasAnyDevice || ap != null)
            ? connState.statusKey
            : (dev != null
                ? dev.status
                : (ont != null
                    ? ont.badgeStatus
                    : (ap != null
                        ? (ap.available ? 'available' : 'offline')
                        : 'unlinked'))));
    final badgeStatus = hasAnyDevice || ap != null
        ? effectiveStatus
        : (isSyncingInitial ? 'syncing' : (hasTransientErrorOnly ? 'retry' : 'unlinked'));
    final displayTitle = (dev?.model?.isNotEmpty == true)
        ? dev!.model!
        : (ont?.model?.isNotEmpty == true
            ? ont!.model!
            : (ap != null ? (ap.name ?? 'Wireless Broadband Hub') : 'Home Wi-Fi Gateway'));
    final displaySub = dev?.isRebooting == true
        ? 'Home Wi-Fi Router • Rebooting'
        : connState != null && (hasAnyDevice || ap != null)
            ? 'Home Wi-Fi Router • ${connState.reasonLabel}'
            : dev != null
                ? 'Home Wi-Fi Router • ${dev.isOnline ? 'Connected & Ready' : 'Currently Offline'}'
                : ont != null
                    ? 'Home Fiber Gateway • ${ont.isOnline ? 'Connected & Healthy' : 'Line Attention Needed'}'
                    : ap != null
                        ? '${ap.statusLabel}${ap.ssid != null ? ' • ${ap.ssid}' : ''}'
                        : isSyncingInitial
                            ? 'Checking your home router...'
                            : hasTransientErrorOnly
                                ? 'Unable to reach server — pull to retry'
                                : 'Cloud Wi-Fi control pending router sync';

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
        children: [
          TactileCard(
            gradient: AppTheme.heroGradient,
            borderColor: AppTheme.cyan.withValues(alpha: 0.35),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                SmoothReveal(
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(11),
                        decoration: BoxDecoration(
                          color: AppTheme.cyan.withValues(alpha: 0.16),
                          borderRadius: BorderRadius.circular(14),
                        ),
                        child: const Icon(Icons.router_rounded, color: AppTheme.cyan),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              displayTitle,
                              style: const TextStyle(
                                color: Colors.white,
                                fontWeight: FontWeight.w800,
                                fontSize: 15.5,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              displaySub,
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                            ),
                            if (ont?.rxPower != null && ont!.rxPower!.isNotEmpty) ...[
                              const SizedBox(height: 5),
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                decoration: BoxDecoration(
                                  color: Colors.white.withValues(alpha: 0.12),
                                  borderRadius: BorderRadius.circular(999),
                                ),
                                child: Text(
                                  'Fiber Signal: ${AppTheme.opticalLabel(ont.rxPower)}',
                                  style: const TextStyle(
                                    color: Color(0xFF7DD3FC),
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                      Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              LiveStatusBadge(
                                key: const ValueKey('router_live_status_badge'),
                                status: badgeStatus,
                                onDark: true,
                              ),
                              if (dev?.isOnline == true && dev?.latencyMs != null) ...[
                                const SizedBox(height: 4),
                                Text(
                                  '${dev!.latencyMs} ms',
                                  style: const TextStyle(
                                    color: AppTheme.emerald,
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                              ] else if (dev?.lastInformHuman != null &&
                                  dev!.lastInformHuman!.isNotEmpty) ...[
                                const SizedBox(height: 4),
                                Text(
                                  dev.lastInformHuman!,
                                  style: const TextStyle(
                                    color: Colors.white60,
                                    fontSize: 10,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ],
                            ],
                          ),
                          const SizedBox(width: 6),
                          Material(
                            color: Colors.white.withValues(alpha: 0.1),
                            shape: const CircleBorder(),
                            child: IconButton(
                              tooltip: 'Refresh Router',
                              constraints: const BoxConstraints.tightFor(
                                width: 34,
                                height: 34,
                              ),
                              padding: EdgeInsets.zero,
                              iconSize: 18,
                              color: Colors.white,
                              onPressed: wifi?.hasRouter == true
                                  ? _refreshRouterBands
                                  : _load,
                              icon: const Icon(Icons.refresh_rounded),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                AnimatedSize(
                  duration: const Duration(milliseconds: 240),
                  curve: Curves.easeOutCubic,
                  child: (dev?.isOffline == true ||
                          dev?.isRebooting == true ||
                          connState?.isOnline == false ||
                          connState?.statusKey == 'power_high')
                      ? Container(
                          key: ValueKey(
                            dev?.isRebooting == true
                                ? 'router_rebooting_alert'
                                : (connState?.statusKey == 'power_high' && connState?.isOnline == true
                                    ? 'router_power_high_alert'
                                    : 'router_offline_alert'),
                          ),
                          margin: const EdgeInsets.only(top: 12),
                          padding: const EdgeInsets.symmetric(
                            horizontal: 12,
                            vertical: 10,
                          ),
                          decoration: BoxDecoration(
                            color: (dev?.isRebooting == true || connState?.statusKey == 'power_high'
                                    ? AppTheme.amber
                                    : AppTheme.crimson)
                                .withValues(alpha: 0.16),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: (dev?.isRebooting == true || connState?.statusKey == 'power_high'
                                      ? AppTheme.amber
                                      : AppTheme.crimson)
                                  .withValues(alpha: 0.5),
                            ),
                          ),
                          child: Row(
                            children: [
                              Icon(
                                dev?.isRebooting == true
                                    ? Icons.restart_alt_rounded
                                    : (connState?.statusKey == 'power_issue'
                                        ? Icons.power_off_rounded
                                        : (connState?.statusKey == 'power_high'
                                            ? Icons.warning_amber_rounded
                                            : Icons.wifi_off_rounded)),
                                size: 18,
                                color: dev?.isRebooting == true || connState?.statusKey == 'power_high'
                                    ? AppTheme.amber
                                    : const Color(0xFFFCA5A5),
                              ),
                              const SizedBox(width: 9),
                              Expanded(
                                child: Text(
                                  dev?.isRebooting == true
                                      ? 'Router is REBOOTING — Wi-Fi & internet will reconnect in ~60 seconds.'
                                      : (connState?.reasonDetail.isNotEmpty == true
                                          ? '${connState!.reasonLabel}: ${connState.reasonDetail}'
                                          : 'Router is OFFLINE / unreachable. Please check fiber patch cord & power adapter.'),
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w700,
                                    height: 1.3,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        )
                      : const SizedBox.shrink(),
                ),
                if (_diagnosticBanner != null) ...[
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Text(
                      _diagnosticBanner!,
                      style: const TextStyle(color: Colors.white, fontSize: 12.5, fontWeight: FontWeight.w600),
                    ),
                  ),
                ],
                const SizedBox(height: 14),
                Row(
                  children: [
                    Expanded(
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          minimumSize: const Size.fromHeight(44),
                        ),
                        onPressed: wifi?.hasRouter == true ? _testConnectivity : null,
                        icon: const Icon(Icons.network_check_rounded, size: 17),
                        label: const Text(
                          'Ping Diagnostic',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Container(
                        decoration: BoxDecoration(
                          gradient: wifi?.hasRouter == true && !_rebooting
                              ? const LinearGradient(
                                  begin: Alignment.centerLeft,
                                  end: Alignment.centerRight,
                                  colors: [Color(0xFFF97316), Color(0xFFEF4444)],
                                )
                              : null,
                          color: wifi?.hasRouter == true && !_rebooting
                              ? null
                              : Colors.white.withValues(alpha: 0.08),
                          borderRadius: BorderRadius.circular(13),
                          boxShadow: wifi?.hasRouter == true && !_rebooting
                              ? [
                                  BoxShadow(
                                    color: const Color(0xFFEF4444).withValues(alpha: 0.28),
                                    blurRadius: 12,
                                    offset: const Offset(0, 4),
                                  ),
                                ]
                              : null,
                        ),
                        child: ElevatedButton.icon(
                          key: const ValueKey('reboot_router_btn'),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.transparent,
                            shadowColor: Colors.transparent,
                            disabledBackgroundColor: Colors.transparent,
                            disabledForegroundColor: Colors.white70,
                            foregroundColor: Colors.white,
                            minimumSize: const Size.fromHeight(44),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(13),
                            ),
                          ),
                          onPressed: (wifi?.hasRouter == true && !_rebooting)
                              ? _confirmAndRebootRouter
                              : null,
                          icon: _rebooting
                              ? const SizedBox(
                                  width: 16,
                                  height: 16,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: Colors.white,
                                  ),
                                )
                              : const Icon(Icons.power_settings_new_rounded, size: 17),
                          label: Text(
                            _rebooting ? 'Rebooting...' : 'Reboot',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontWeight: FontWeight.w800),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          SectionOptionStrip(
            key: const ValueKey('wifi_section_strip'),
            items: [
              SectionOptionItem(
                label: 'All Controls',
                icon: Icons.tune_rounded,
                color: AppTheme.indigo,
                selected: _section == 'all',
                onTap: () => setState(() => _section = 'all'),
              ),
              if (wifi?.wifi2g != null)
                SectionOptionItem(
                  label: '2.4 GHz',
                  icon: Icons.wifi_rounded,
                  color: AppTheme.cyan,
                  selected: _section == '2g',
                  onTap: () => setState(() => _section = '2g'),
                ),
              if (wifi?.wifi5g != null)
                SectionOptionItem(
                  label: '5 GHz',
                  icon: Icons.wifi_tethering_rounded,
                  color: AppTheme.emerald,
                  selected: _section == '5g',
                  onTap: () => setState(() => _section = '5g'),
                ),
              SectionOptionItem(
                label: 'Devices',
                icon: Icons.devices_rounded,
                color: AppTheme.amber,
                badge: '${wifi?.hosts.length ?? 0}',
                selected: _section == 'hosts',
                onTap: () => setState(() => _section = 'hosts'),
              ),
              if (wifi?.hasRouter == true)
                SectionOptionItem(
                  label: 'Sync Bands',
                  icon: Icons.refresh_rounded,
                  color: AppTheme.violet,
                  onTap: _refreshRouterBands,
                ),
            ],
          ),
          const SizedBox(height: 14),
          if (_loading && wifi == null)
            const Padding(
              padding: EdgeInsets.all(36),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_error != null && wifi == null)
            TactileCard(child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)))
          else if (wifi == null || !wifi.hasRouter)
            if (ont != null)
              Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  TactileCard(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Row(
                          children: [
                            const Expanded(
                              child: SectionEyebrow(
                                title: 'Home Fiber Gateway',
                                badge: 'FIBER ACTIVE',
                                badgeColor: AppTheme.emerald,
                              ),
                            ),
                            LiveStatusBadge(status: ont.badgeStatus),
                          ],
                        ),
                        const SizedBox(height: 12),
                        _OntDetailRow(label: 'Gateway Model', value: '${ont.vendor ?? 'ABSNET'} • ${ont.model ?? 'Wi-Fi Router'}'),
                        _OntDetailRow(
                          label: 'Connection Health',
                          value: ont.isOnline ? 'Connected & Online' : 'Offline — Check Power / Fiber Cord',
                          valueColor: ont.isOnline ? AppTheme.emerald : AppTheme.crimson,
                        ),
                        if (ont.rxPower != null && ont.rxPower!.isNotEmpty)
                          _OntDetailRow(
                            label: 'Fiber Signal Quality',
                            value: AppTheme.opticalLabel(ont.rxPower),
                            valueColor: AppTheme.opticalColor(ont.rxPower),
                          ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                  TactileCard(
                    borderColor: AppTheme.cyan.withValues(alpha: 0.35),
                    backgroundColor: AppTheme.cyan.withValues(alpha: 0.06),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Icon(Icons.info_outline_rounded, size: 20, color: AppTheme.cyan),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            'Your fiber connection is active & monitored by ABSNET. Need help updating your Wi-Fi password? Reach out via Care Desk anytime.',
                            style: TextStyle(fontSize: 12, height: 1.4, color: AppTheme.mutedOf(context)),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              )
            else if (ap != null)
              TactileCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: SectionEyebrow(
                            title: 'Wireless AP Link Status',
                            badge: ap.available ? 'AP AVAILABLE' : 'AP OFFLINE',
                            badgeColor: ap.available ? AppTheme.emerald : AppTheme.amber,
                          ),
                        ),
                        LiveStatusBadge(status: ap.available ? 'available' : 'offline'),
                      ],
                    ),
                    const SizedBox(height: 12),
                    _OntDetailRow(label: 'AP Status', value: ap.statusLabel),
                    if (ap.name != null) _OntDetailRow(label: 'Access Point', value: ap.name!),
                    if (ap.ssid != null) _OntDetailRow(label: 'Network SSID', value: ap.ssid!),
                    if (ap.signalDbm != null) _OntDetailRow(label: 'Link Quality', value: 'Connected (${ap.signalDbm})'),
                  ],
                ),
              )
            else
              const TactileCard(
                child: Padding(
                  padding: EdgeInsets.all(22),
                  child: Column(
                    children: [
                      Icon(Icons.router_outlined, size: 42, color: AppTheme.amber),
                      SizedBox(height: 10),
                      Text(
                        'Router Control Pending Activation',
                        style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
                        textAlign: TextAlign.center,
                      ),
                      SizedBox(height: 6),
                      Text(
                        'Your broadband line is managed directly by ABSNET. App-based Wi-Fi & device controls unlock automatically once cloud router sync is enabled.',
                        textAlign: TextAlign.center,
                        style: TextStyle(fontSize: 12.5),
                      ),
                    ],
                  ),
                ),
              )
          else ...[
            if (wifi.wifi2g != null && (_section == 'all' || _section == '2g'))
              Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: _BandSummaryCard(
                  title: '2.4 GHz Network',
                  band: wifi.wifi2g!,
                  showPassword: _show2gPass,
                  onTogglePassword: () => setState(() => _show2gPass = !_show2gPass),
                  onEdit: () => _editBand('2.4 GHz', wifi.wifi2g!, false),
                  onShare: () => _shareBand('2.4 GHz', wifi.wifi2g!),
                ),
              ),
            if (wifi.wifi5g != null && (_section == 'all' || _section == '5g'))
              Padding(
                padding: const EdgeInsets.only(bottom: 14),
                child: _BandSummaryCard(
                  title: '5 GHz Network',
                  band: wifi.wifi5g!,
                  showPassword: _show5gPass,
                  onTogglePassword: () => setState(() => _show5gPass = !_show5gPass),
                  onEdit: () => _editBand('5 GHz', wifi.wifi5g!, true),
                  onShare: () => _shareBand('5 GHz', wifi.wifi5g!),
                ),
              ),
            if (_section == 'all' || _section == 'hosts') SmoothReveal(
              child: TactileCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: SectionEyebrow(
                            title: 'Connected Devices',
                            badge: '${wifi.hosts.length}',
                          ),
                        ),
                        if (wifi.hosts.any((h) => h.active && !h.blocked))
                          Padding(
                            padding: const EdgeInsets.only(right: 6),
                            child: StatusPill(
                              label: '${wifi.hosts.where((h) => h.active && !h.blocked).length} Online',
                              color: AppTheme.emerald,
                              icon: Icons.circle,
                            ),
                          ),
                        if (wifi.hosts.any((h) => h.blocked))
                          StatusPill(
                            label: '${wifi.hosts.where((h) => h.blocked).length} Blocked',
                            color: AppTheme.crimson,
                            icon: Icons.block_rounded,
                          ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    Wrap(
                      spacing: 8,
                      runSpacing: 6,
                      children: [
                        for (final hf in const [('all', 'All Devices'), ('active', 'Active'), ('blocked', 'Blocked Only')])
                          ChoiceChip(
                            label: Text(hf.$2, style: const TextStyle(fontSize: 12)),
                            selected: _hostFilter == hf.$1,
                            onSelected: (_) => setState(() => _hostFilter = hf.$1),
                          ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    Builder(
                      builder: (context) {
                        final visibleHosts = wifi.hosts.where((h) {
                          if (_hostFilter == 'active') return h.active && !h.blocked;
                          if (_hostFilter == 'blocked') return h.blocked;
                          return true;
                        }).toList();
                        if (visibleHosts.isEmpty) {
                          return Padding(
                            padding: const EdgeInsets.symmetric(vertical: 14),
                            child: Text(
                              wifi.hosts.isEmpty
                                  ? 'No connected LAN/Wi-Fi devices reported right now.'
                                  : 'No devices match the selected filter.',
                              style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
                            ),
                          );
                        }
                        return Column(
                          children: [
                            for (final host in visibleHosts)
                        AnimatedContainer(
                          duration: const Duration(milliseconds: 220),
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          decoration: BoxDecoration(
                            border: Border(bottom: BorderSide(color: AppTheme.borderOf(context))),
                          ),
                          child: Row(
                            children: [
                              Container(
                                width: 9,
                                height: 9,
                                decoration: BoxDecoration(
                                  color: host.blocked
                                      ? AppTheme.crimson
                                      : (host.active ? AppTheme.emerald : AppTheme.mutedOf(context)),
                                  shape: BoxShape.circle,
                                ),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Flexible(
                                          child: Text(
                                            host.name,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: TextStyle(
                                              fontWeight: FontWeight.w700,
                                              fontSize: 13.5,
                                              color: host.blocked ? AppTheme.crimson : null,
                                            ),
                                          ),
                                        ),
                                        const SizedBox(width: 6),
                                        StatusPill(
                                          label: host.blocked
                                              ? 'Blocked'
                                              : (host.active ? 'Active' : 'Idle'),
                                          color: host.blocked
                                              ? AppTheme.crimson
                                              : (host.active
                                                  ? AppTheme.emerald
                                                  : AppTheme.mutedOf(context)),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      '${host.ip} • ${host.mac}',
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontSize: 11,
                                        fontFamily: 'monospace',
                                        color: AppTheme.mutedOf(context),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(width: 8),
                              TextButton(
                                key: ValueKey(
                                  '${host.blocked ? 'unblock' : 'block'}_host_btn_${host.mac}',
                                ),
                                style: TextButton.styleFrom(
                                  padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 7),
                                  minimumSize: Size.zero,
                                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                                  backgroundColor: (host.blocked ? AppTheme.emerald : AppTheme.crimson)
                                      .withValues(alpha: 0.14),
                                  foregroundColor:
                                      host.blocked ? AppTheme.emerald : AppTheme.crimson,
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(9),
                                  ),
                                ),
                                onPressed: _blockingMac == host.mac
                                    ? null
                                    : () => _confirmAndToggleHostBlock(host),
                                child: Text(
                                  _blockingMac == host.mac
                                      ? '...'
                                      : (host.blocked ? 'Unblock' : 'Block'),
                                  style: const TextStyle(
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                          ],
                        );
                      },
                    ),
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _BandSummaryCard extends StatelessWidget {
  final String title;
  final WifiBandConfig band;
  final bool showPassword;
  final VoidCallback onTogglePassword;
  final VoidCallback onEdit;
  final VoidCallback onShare;

  const _BandSummaryCard({
    required this.title,
    required this.band,
    required this.showPassword,
    required this.onTogglePassword,
    required this.onEdit,
    required this.onShare,
  });

  @override
  Widget build(BuildContext context) {
    return TactileCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              const Icon(Icons.wifi_rounded, color: AppTheme.cyan, size: 20),
              const SizedBox(width: 8),
              Expanded(
                child: Text(title, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15.5)),
              ),
              StatusPill(
                label: band.isEnabled ? 'Enabled' : 'Disabled',
                color: band.isEnabled ? AppTheme.emerald : AppTheme.amber,
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('SSID Name', style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context))),
                    const SizedBox(height: 2),
                    Text(
                      band.ssid.isEmpty ? 'Not configured' : band.ssid,
                      style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                    ),
                  ],
                ),
              ),
              Expanded(
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('Password', style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context))),
                          const SizedBox(height: 2),
                          Text(
                            band.isOpenNetwork
                                ? 'Open'
                                : (band.isPasswordHiddenByRouter
                                    ? 'Protected (Hidden)'
                                    : (showPassword ? band.password : '••••••••')),
                            key: ValueKey('band_pass_text_${band.idx}'),
                            style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                          ),
                        ],
                      ),
                    ),
                    if (!band.isOpenNetwork)
                      IconButton(
                        key: ValueKey('band_pass_toggle_${band.idx}'),
                        onPressed: band.isPasswordHiddenByRouter
                            ? () {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  const SnackBar(
                                    content: Text(
                                      'Router hides existing password for security. Tap Configure to set a new password.',
                                    ),
                                  ),
                                );
                              }
                            : onTogglePassword,
                        icon: Icon(
                          band.isPasswordHiddenByRouter
                              ? Icons.lock_outline_rounded
                              : (showPassword ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                          size: 19,
                        ),
                      ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 6,
            children: [
              StatusPill(
                label: 'Ch: ${band.channel == '0' ? 'Auto' : band.channel}',
                color: AppTheme.indigo,
              ),
              StatusPill(label: 'Power: ${band.power}%', color: AppTheme.cyan),
              if (band.isHidden) const StatusPill(label: 'Hidden SSID', color: AppTheme.amber),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: ElevatedButton.icon(
                  onPressed: onEdit,
                  icon: const Icon(Icons.edit_rounded, size: 17),
                  label: const Text('Configure'),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: onShare,
                  icon: const Icon(Icons.qr_code_rounded, size: 17),
                  label: const Text('Share'),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _EditWifiBandSheet extends StatefulWidget {
  final CustomerAppState state;
  final String bandLabel;
  final WifiBandConfig band;
  final bool is5g;

  const _EditWifiBandSheet({
    required this.state,
    required this.bandLabel,
    required this.band,
    required this.is5g,
  });

  @override
  State<_EditWifiBandSheet> createState() => _EditWifiBandSheetState();
}

class _EditWifiBandSheetState extends State<_EditWifiBandSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _ssidCtrl;
  late final TextEditingController _passCtrl;
  late bool _enabled;
  late bool _hidden;
  late String _channel;
  late String _power;
  late String _beaconType;
  bool _saving = false;
  String? _err;

  @override
  void initState() {
    super.initState();
    _ssidCtrl = TextEditingController(text: widget.band.ssid);
    _passCtrl = TextEditingController(text: widget.band.password);
    _enabled = widget.band.isEnabled;
    _hidden = widget.band.isHidden;
    _channel = widget.band.channel;
    _power = ['100', '70', '50', '35', '15'].contains(widget.band.power)
        ? widget.band.power
        : '100';
    _beaconType = ['None', '11i', 'WPAand11i'].contains(widget.band.beaconType)
        ? widget.band.beaconType
        : '11i';
  }

  @override
  void dispose() {
    _ssidCtrl.dispose();
    _passCtrl.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() {
      _saving = true;
      _err = null;
    });
    try {
      final msg = await widget.state.api.updateWifi(
        widget.is5g ? 'ChangeWiFi5G' : 'ChangeWiFi2G',
        {
          'idx': widget.band.idx,
          'enable': _enabled ? '1' : '0',
          'ssid': _ssidCtrl.text.trim(),
          'hidden': _hidden ? '1' : '0',
          'standard': widget.band.standard,
          'channel': _channel,
          'power': _power,
          'beacon_type': _beaconType,
          'wpa_cipher': widget.band.wpaCipher,
          'password': _passCtrl.text.trim(),
        },
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(msg), backgroundColor: AppTheme.emerald),
      );
      Navigator.of(context).pop(true);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _saving = false;
        _err = e.toString();
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final inset = MediaQuery.viewInsetsOf(context).bottom;
    final channels = widget.is5g
        ? const ['0', '36', '40', '44', '48', '52', '56', '60', '64', '149', '153', '157', '161']
        : ['0', for (var i = 1; i <= 13; i++) i.toString()];

    return SafeArea(
      child: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(20, 8, 20, inset + 24),
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                'Configure ${widget.bandLabel} Wi-Fi',
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900),
              ),
              const SizedBox(height: 12),
              if (_err != null) ...[
                Text(_err!, style: const TextStyle(color: AppTheme.crimson, fontSize: 12.5)),
                const SizedBox(height: 8),
              ],
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('Enable Wireless Radio'),
                value: _enabled,
                onChanged: (v) => setState(() => _enabled = v),
              ),
              TextFormField(
                controller: _ssidCtrl,
                decoration: const InputDecoration(labelText: 'SSID Name *'),
                validator: (v) => (v == null || v.trim().isEmpty) ? 'SSID name is required' : null,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _passCtrl,
                decoration: InputDecoration(
                  labelText: widget.band.isPasswordHiddenByRouter
                      ? 'New Wi-Fi Password (leave blank to keep current)'
                      : 'Wi-Fi Password (min 8 chars)',
                ),
                validator: (v) {
                  if (_beaconType == 'None') return null;
                  final trimmed = (v ?? '').trim();
                  if (trimmed.isEmpty && widget.band.isPasswordHiddenByRouter) {
                    return null;
                  }
                  if (trimmed.length < 8) {
                    return 'WPA2 password must be at least 8 characters';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 8),
              ExpansionTile(
                tilePadding: EdgeInsets.zero,
                title: const Text(
                  'Advanced Wi-Fi Settings',
                  style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
                ),
                children: [
                  const SizedBox(height: 6),
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: channels.contains(_channel) ? _channel : '0',
                          decoration: const InputDecoration(labelText: 'Channel'),
                          items: channels
                              .map((c) => DropdownMenuItem(value: c, child: Text(c == '0' ? 'Auto' : c)))
                              .toList(),
                          onChanged: (v) => setState(() => _channel = v ?? '0'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: _power,
                          decoration: const InputDecoration(labelText: 'Signal Range'),
                          items: const ['100', '70', '50', '35', '15']
                              .map((p) => DropdownMenuItem(value: p, child: Text('$p%')))
                              .toList(),
                          onChanged: (v) => setState(() => _power = v ?? '100'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                ],
              ),
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: _beaconType,
                decoration: const InputDecoration(labelText: 'Security Authentication'),
                items: const [
                  DropdownMenuItem(value: '11i', child: Text('WPA2 Personal (Recommended)')),
                  DropdownMenuItem(value: 'WPAand11i', child: Text('WPA / WPA2 Mixed')),
                  DropdownMenuItem(value: 'None', child: Text('Open (No Password)')),
                ],
                onChanged: (v) => setState(() => _beaconType = v ?? '11i'),
              ),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('Hide SSID Broadcast'),
                value: _hidden,
                onChanged: (v) => setState(() => _hidden = v),
              ),
              const SizedBox(height: 10),
              ElevatedButton(
                onPressed: _saving ? null : _save,
                child: Text(_saving ? 'Applying to Router...' : 'Save & Apply'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _OntDetailRow extends StatelessWidget {
  final String label;
  final String value;
  final Color? valueColor;

  const _OntDetailRow({
    required this.label,
    required this.value,
    this.valueColor,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 7),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            flex: 4,
            child: Text(
              label,
              style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            flex: 6,
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.w700,
                color: valueColor ?? AppTheme.textOf(context),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
