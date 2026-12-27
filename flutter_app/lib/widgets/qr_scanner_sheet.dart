import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import '../services/abs_tune_service.dart';
import '../core/app_theme.dart';

class QrScannerSheet extends StatefulWidget {
  final String title;
  final String initialValue;

  const QrScannerSheet({
    super.key,
    this.title = 'Scan Serial / MAC Barcode',
    this.initialValue = '',
  });

  static Future<String?> open(
    BuildContext context, {
    String? title,
    String? initialValue,
  }) {
    return showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppTheme.cardOf(context),
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (_) => QrScannerSheet(
        title: title ?? 'Scan Serial / MAC Barcode',
        initialValue: initialValue ?? '',
      ),
    );
  }

  @override
  State<QrScannerSheet> createState() => _QrScannerSheetState();
}

class _QrScannerSheetState extends State<QrScannerSheet> {
  late final TextEditingController _ctrl =
      TextEditingController(text: widget.initialValue);
  MobileScannerController? _scannerCtrl;
  bool _handled = false;
  bool _checkingPermission = true;
  bool _hasPermission = false;
  bool _torchOn = false;
  String? _cameraError;

  @override
  void initState() {
    super.initState();
    _initCamera();
  }

  @override
  void dispose() {
    _scannerCtrl?.dispose();
    _ctrl.dispose();
    super.dispose();
  }

  Future<void> _initCamera() async {
    if (!mounted) return;
    setState(() {
      _checkingPermission = true;
      _cameraError = null;
    });

    final granted = await AbsTuneService.ensureCameraPermission();
    if (!mounted) return;

    if (!granted) {
      setState(() {
        _checkingPermission = false;
        _hasPermission = false;
        _cameraError =
            'Camera permission was denied. Allow Camera access or open App Settings to enable barcode scanning.';
      });
      return;
    }

    await _scannerCtrl?.dispose();
    final ctrl = MobileScannerController(
      detectionSpeed: DetectionSpeed.noDuplicates,
      facing: CameraFacing.back,
      torchEnabled: false,
      autoStart: true,
    );
    if (!mounted) {
      await ctrl.dispose();
      return;
    }
    setState(() {
      _scannerCtrl = ctrl;
      _hasPermission = true;
      _checkingPermission = false;
      _torchOn = false;
    });
  }

  void _complete(String code) {
    if (_handled) return;
    final trimmed = code.trim();
    if (trimmed.isEmpty) return;
    _handled = true;
    Navigator.of(context).pop(trimmed);
  }

  Future<void> _toggleTorch() async {
    final ctrl = _scannerCtrl;
    if (ctrl == null) return;
    try {
      await ctrl.toggleTorch();
      if (mounted) setState(() => _torchOn = !_torchOn);
    } catch (_) {}
  }

  Future<void> _switchCamera() async {
    final ctrl = _scannerCtrl;
    if (ctrl == null) return;
    try {
      await ctrl.switchCamera();
    } catch (_) {}
  }

  Widget _buildCameraArea(BuildContext context) {
    if (_checkingPermission) {
      return const Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            CircularProgressIndicator(strokeWidth: 2.5),
            SizedBox(height: 10),
            Text(
              'Starting camera scanner...',
              style: TextStyle(color: Colors.white70, fontSize: 12),
            ),
          ],
        ),
      );
    }

    if (!_hasPermission || _scannerCtrl == null) {
      return Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(14),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(
                Icons.no_photography_rounded,
                color: Colors.amberAccent,
                size: 32,
              ),
              const SizedBox(height: 6),
              Text(
                _cameraError ?? 'Camera is not ready yet.',
                textAlign: TextAlign.center,
                style: const TextStyle(color: Colors.white, fontSize: 12),
              ),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 6,
                alignment: WrapAlignment.center,
                children: [
                  ElevatedButton.icon(
                    onPressed: _initCamera,
                    icon: const Icon(Icons.camera_alt_rounded, size: 16),
                    label: const Text('Grant / Retry Camera'),
                  ),
                  OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(foregroundColor: Colors.white),
                    onPressed: AbsTuneService.openAppSettings,
                    icon: const Icon(Icons.settings_outlined, size: 16),
                    label: const Text('App Settings'),
                  ),
                ],
              ),
            ],
          ),
        ),
      );
    }

    return Stack(
      fit: StackFit.expand,
      children: [
        MobileScanner(
          controller: _scannerCtrl!,
          onDetect: (capture) {
            final barcode =
                capture.barcodes.isNotEmpty ? capture.barcodes.first : null;
            final raw = barcode?.rawValue;
            if (raw != null && raw.trim().isNotEmpty) {
              _complete(raw);
            }
          },
          errorBuilder: (context, error, _) {
            return Container(
              color: Colors.black,
              alignment: Alignment.center,
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(14),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(
                      Icons.videocam_off_rounded,
                      color: AppTheme.crimson,
                      size: 30,
                    ),
                    const SizedBox(height: 6),
                    Text(
                      'Camera unavailable (${error.errorCode.name})',
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.w700,
                        fontSize: 13,
                      ),
                    ),
                    if ((error.errorDetails?.message ?? '').isNotEmpty)
                      Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Text(
                          error.errorDetails!.message!,
                          textAlign: TextAlign.center,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: Colors.white70,
                            fontSize: 11,
                          ),
                        ),
                      ),
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 8,
                      children: [
                        ElevatedButton.icon(
                          onPressed: _initCamera,
                          icon: const Icon(Icons.refresh_rounded, size: 16),
                          label: const Text('Retry'),
                        ),
                        OutlinedButton.icon(
                          style: OutlinedButton.styleFrom(
                            foregroundColor: Colors.white,
                          ),
                          onPressed: AbsTuneService.openAppSettings,
                          icon: const Icon(Icons.settings_outlined, size: 16),
                          label: const Text('Settings'),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            );
          },
        ),
        Positioned(
          top: 8,
          right: 8,
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              CircleAvatar(
                radius: 18,
                backgroundColor: Colors.black54,
                child: IconButton(
                  tooltip: 'Toggle Flash',
                  padding: EdgeInsets.zero,
                  iconSize: 18,
                  color: _torchOn ? Colors.amberAccent : Colors.white,
                  onPressed: _toggleTorch,
                  icon: Icon(
                    _torchOn ? Icons.flash_on_rounded : Icons.flash_off_rounded,
                  ),
                ),
              ),
              const SizedBox(width: 6),
              CircleAvatar(
                radius: 18,
                backgroundColor: Colors.black54,
                child: IconButton(
                  tooltip: 'Switch Camera',
                  padding: EdgeInsets.zero,
                  iconSize: 18,
                  color: Colors.white,
                  onPressed: _switchCamera,
                  icon: const Icon(Icons.cameraswitch_rounded),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(
        left: 16,
        right: 16,
        top: 16,
        bottom: MediaQuery.of(context).viewInsets.bottom + 20,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              const Icon(Icons.qr_code_scanner, color: AppTheme.cyan),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  widget.title,
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              IconButton(
                onPressed: () => Navigator.pop(context),
                icon: const Icon(Icons.close),
              ),
            ],
          ),
          const SizedBox(height: 10),
          ClipRRect(
            borderRadius: BorderRadius.circular(14),
            child: Container(
              height: 230,
              color: Colors.black,
              child: _buildCameraArea(context),
            ),
          ),
          const SizedBox(height: 14),
          Text(
            'Or enter / paste Serial / MAC manually:',
            style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: TextField(
                  controller: _ctrl,
                  textCapitalization: TextCapitalization.characters,
                  decoration: const InputDecoration(
                    hintText: 'e.g. ALCLB1234567 or AA:BB:CC:DD:EE:FF',
                    prefixIcon: Icon(Icons.keyboard),
                  ),
                  onSubmitted: _complete,
                ),
              ),
              const SizedBox(width: 8),
              ElevatedButton(
                onPressed: () => _complete(_ctrl.text),
                child: const Text('Use'),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
