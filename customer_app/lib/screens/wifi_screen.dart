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
  String? _error;
  String? _diagnosticBanner;
  bool _show2gPass = false;
  bool _show5gPass = false;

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
    final dev = wifi?.device;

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
                Row(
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
                            dev?.model ?? 'Customer Wi-Fi Router (TR-069)',
                            style: const TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.w800,
                              fontSize: 15.5,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            dev != null
                                ? 'SN: ${dev.serialNumber} • ${dev.ipAddress ?? 'Auto IP'}'
                                : 'No linked ACS router synced yet',
                            style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                          ),
                        ],
                      ),
                    ),
                    StatusPill(
                      label: dev?.isOnline == true ? 'Online' : (wifi?.hasRouter == true ? 'Offline' : 'Unlinked'),
                      color: dev?.isOnline == true ? AppTheme.emerald : AppTheme.amber,
                    ),
                  ],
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
                      child: OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(
                          foregroundColor: Colors.white,
                          side: const BorderSide(color: Colors.white24),
                        ),
                        onPressed: wifi?.hasRouter == true ? _refreshRouterBands : _load,
                        icon: const Icon(Icons.refresh_rounded, size: 18),
                        label: const Text('Refresh Router'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: wifi?.hasRouter == true ? _testConnectivity : null,
                        icon: const Icon(Icons.network_check_rounded, size: 18),
                        label: const Text('Ping Diagnostic'),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          if (_loading && wifi == null)
            const Padding(
              padding: EdgeInsets.all(36),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_error != null && wifi == null)
            TactileCard(child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)))
          else if (wifi == null || !wifi.hasRouter)
            const TactileCard(
              child: Padding(
                padding: EdgeInsets.all(22),
                child: Column(
                  children: [
                    Icon(Icons.wifi_off_rounded, size: 42, color: AppTheme.amber),
                    SizedBox(height: 10),
                    Text(
                      'ONT / Router Not Linked for Cloud Control',
                      style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
                      textAlign: TextAlign.center,
                    ),
                    SizedBox(height: 6),
                    Text(
                      'Your broadband router has not registered with ABSNET Cloud ACS yet. Raise a Support Ticket if you need remote Wi-Fi management enabled.',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 12.5),
                    ),
                  ],
                ),
              ),
            )
          else ...[
            if (wifi.wifi2g != null)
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
            if (wifi.wifi5g != null)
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
            TactileCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  SectionEyebrow(
                    title: 'Connected Devices',
                    badge: '${wifi.hosts.length}',
                  ),
                  const SizedBox(height: 12),
                  if (wifi.hosts.isEmpty)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      child: Text(
                        'No connected LAN/Wi-Fi devices reported right now.',
                        style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
                      ),
                    )
                  else
                    for (final host in wifi.hosts)
                      Container(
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
                                color: host.active ? AppTheme.emerald : AppTheme.mutedOf(context),
                                shape: BoxShape.circle,
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    host.name,
                                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5),
                                  ),
                                  Text(
                                    '${host.ip} • ${host.mac}',
                                    style: TextStyle(
                                      fontSize: 11.5,
                                      fontFamily: 'monospace',
                                      color: AppTheme.mutedOf(context),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            StatusPill(
                              label: host.active ? 'Active' : 'Idle',
                              color: host.active ? AppTheme.emerald : AppTheme.mutedOf(context),
                            ),
                          ],
                        ),
                      ),
                ],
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
              const SizedBox(height: 12),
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
                      decoration: const InputDecoration(labelText: 'TX Power'),
                      items: const ['100', '70', '50', '35', '15']
                          .map((p) => DropdownMenuItem(value: p, child: Text('$p%')))
                          .toList(),
                      onChanged: (v) => setState(() => _power = v ?? '100'),
                    ),
                  ),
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
