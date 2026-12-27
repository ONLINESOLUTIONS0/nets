import 'dart:async';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/app_theme.dart';
import '../services/precision_location_service.dart';
import '../widgets/native_ui.dart';

class PrecisionGpsLockResult {
  final double latitude;
  final double longitude;
  final double accuracyMeters;
  final String coordinatesText;
  final String landmark;
  final String notes;

  const PrecisionGpsLockResult({
    required this.latitude,
    required this.longitude,
    required this.accuracyMeters,
    required this.coordinatesText,
    this.landmark = '',
    this.notes = '',
  });
}

class PrecisionGpsSheet<T> extends StatefulWidget {
  final String title;
  final String subtitle;
  final String landmarkLabel;
  final String landmarkHint;
  final String? initialLandmark;
  final String? initialNotes;
  final bool showLandmarkField;
  final bool showNotesField;
  final PrecisionLocationService? locationService;
  final Future<T> Function(PrecisionGpsLockResult result) onComplete;

  const PrecisionGpsSheet({
    super.key,
    required this.title,
    this.subtitle = 'Automatic Google GPS coordinates • Target ≤ 4.0m accuracy',
    this.landmarkLabel = 'Landmark / Street Name (Optional)',
    this.landmarkHint = 'e.g. Electric Pole #4, Main Road Pulwama',
    this.initialLandmark,
    this.initialNotes,
    this.showLandmarkField = true,
    this.showNotesField = false,
    this.locationService,
    required this.onComplete,
  });

  static Future<T?> open<T>(
    BuildContext context, {
    required String title,
    String subtitle = 'Automatic Google GPS coordinates • Target ≤ 4.0m accuracy',
    String landmarkLabel = 'Landmark / Street Name (Optional)',
    String landmarkHint = 'e.g. Electric Pole #4, Main Road Pulwama',
    String? initialLandmark,
    String? initialNotes,
    bool showLandmarkField = true,
    bool showNotesField = false,
    PrecisionLocationService? locationService,
    required Future<T> Function(PrecisionGpsLockResult result) onComplete,
  }) {
    return showModalBottomSheet<T>(
      context: context,
      isScrollControlled: true,
      builder: (_) => PrecisionGpsSheet<T>(
        title: title,
        subtitle: subtitle,
        landmarkLabel: landmarkLabel,
        landmarkHint: landmarkHint,
        initialLandmark: initialLandmark,
        initialNotes: initialNotes,
        showLandmarkField: showLandmarkField,
        showNotesField: showNotesField,
        locationService: locationService,
        onComplete: onComplete,
      ),
    );
  }

  @override
  State<PrecisionGpsSheet<T>> createState() => _PrecisionGpsSheetState<T>();
}

class _PrecisionGpsSheetState<T> extends State<PrecisionGpsSheet<T>> {
  late final PrecisionLocationService _gps;
  late final TextEditingController _landmarkCtrl;
  late final TextEditingController _notesCtrl;
  Timer? _pollTimer;

  PrecisionGpsReading? _reading;
  String? _error;
  bool _starting = true;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _gps = widget.locationService ?? PrecisionLocationService();
    _landmarkCtrl = TextEditingController(text: widget.initialLandmark ?? '');
    _notesCtrl = TextEditingController(text: widget.initialNotes ?? '');
    _initGpsLock();
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    _gps.stopTracking();
    _landmarkCtrl.dispose();
    _notesCtrl.dispose();
    super.dispose();
  }

  Future<void> _initGpsLock() async {
    _pollTimer?.cancel();
    setState(() {
      _starting = true;
      _error = null;
    });
    try {
      final granted = await _gps.requestPermission();
      if (!mounted) return;
      if (!granted) {
        setState(() {
          _starting = false;
          _error = 'Fine GPS location permission is required to lock Google coordinates within 4.0 meters.';
        });
        return;
      }

      final first = await _gps.startTracking();
      if (!mounted) return;
      setState(() {
        _reading = first;
        _starting = false;
      });

      _pollTimer = Timer.periodic(const Duration(milliseconds: 650), (_) => _pollOnce());
    } catch (e) {
      if (mounted) {
        setState(() {
          _starting = false;
          _error = e.toString();
        });
      }
    }
  }

  Future<void> _pollOnce() async {
    try {
      final sample = await _gps.getCurrentSample();
      if (!mounted) return;
      setState(() => _reading = sample);
    } catch (_) {}
  }

  Future<void> _openMapsPreview(double lat, double lng) async {
    final uri = Uri.parse('https://maps.google.com/?q=$lat,$lng');
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  Future<void> _saveLocation() async {
    final r = _reading;
    if (r == null || !r.isLockedBelowTarget || _saving) return;

    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final res = await widget.onComplete(
        PrecisionGpsLockResult(
          latitude: r.latitude!,
          longitude: r.longitude!,
          accuracyMeters: r.accuracyMeters!,
          coordinatesText: r.coordinatesText,
          landmark: _landmarkCtrl.text.trim(),
          notes: _notesCtrl.text.trim(),
        ),
      );
      if (mounted) {
        Navigator.pop(context, res);
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _saving = false;
          _error = e.toString().replaceFirst('Exception: ', '');
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final r = _reading;
    final acc = r?.accuracyMeters;
    final locked = r?.isLockedBelowTarget == true;
    final gpsDisabled = r != null && !r.gpsEnabled;
    final color = locked ? AppTheme.emerald : (acc != null && acc <= 8.0 ? AppTheme.amber : AppTheme.crimson);

    return Padding(
      padding: EdgeInsets.fromLTRB(20, 4, 20, MediaQuery.of(context).viewInsets.bottom + 24),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: AppTheme.cyan.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(Icons.my_location_rounded, color: AppTheme.cyan, size: 22),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(widget.title, style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800)),
                      Text(widget.subtitle, style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context))),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),

            if (gpsDisabled)
              TactileCard(
                margin: const EdgeInsets.only(bottom: 12),
                borderColor: AppTheme.crimson.withValues(alpha: 0.5),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Phone GPS / Location Service is OFF',
                      style: TextStyle(fontWeight: FontWeight.w800, color: AppTheme.crimson),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Enable High-Accuracy GPS in Android settings so Google coordinates can lock within 4 meters.',
                      style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                    ),
                    const SizedBox(height: 8),
                    OutlinedButton.icon(
                      onPressed: () async {
                        await _gps.openLocationSettings();
                        await Future.delayed(const Duration(milliseconds: 500));
                        _pollOnce();
                      },
                      icon: const Icon(Icons.settings_rounded, size: 16),
                      label: const Text('Turn On GPS Settings'),
                    ),
                  ],
                ),
              ),

            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.09),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: color.withValues(alpha: 0.45)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Icon(
                        locked ? Icons.gps_fixed_rounded : Icons.gps_not_fixed_rounded,
                        color: color,
                        size: 20,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          _starting
                              ? 'Initializing high-precision GNSS satellites...'
                              : r == null || !r.hasFix
                                  ? 'Searching Google GNSS satellites...'
                                  : locked
                                      ? 'Precision Locked • ±${acc!.toStringAsFixed(2)}m (≤ 4.0m OK)'
                                      : 'Refining Accuracy • ±${acc!.toStringAsFixed(2)}m (Need ≤ 4.0m)',
                          style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5, color: color),
                        ),
                      ),
                      if (r != null && r.sampleCount > 0) StatusPill(label: '${r.sampleCount} fixes', color: color),
                    ],
                  ),
                  const SizedBox(height: 10),
                  if (r != null && r.hasFix) ...[
                    Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'AUTO GOOGLE COORDINATES',
                                style: TextStyle(
                                  fontSize: 10,
                                  fontWeight: FontWeight.w800,
                                  letterSpacing: 0.7,
                                  color: AppTheme.mutedOf(context),
                                ),
                              ),
                              const SizedBox(height: 2),
                              SelectableText(
                                r.coordinatesText,
                                style: const TextStyle(
                                  fontFamily: 'monospace',
                                  fontWeight: FontWeight.w900,
                                  fontSize: 15,
                                ),
                              ),
                            ],
                          ),
                        ),
                        IconButton(
                          tooltip: 'Preview on Google Maps',
                          onPressed: () => _openMapsPreview(r.latitude!, r.longitude!),
                          icon: const Icon(Icons.map_rounded, color: AppTheme.cyan),
                        ),
                      ],
                    ),
                    if (!locked) ...[
                      const SizedBox(height: 6),
                      Text(
                        'Stand outdoors with clear sky view until accuracy reaches 4.0m or better.',
                        style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                      ),
                    ],
                  ] else ...[
                    const LinearProgressIndicator(),
                    const SizedBox(height: 8),
                    Text(
                      'Acquiring Google GPS coordinates (≤ 4.0m target)...',
                      style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                    ),
                  ],
                ],
              ),
            ),

            if (widget.showLandmarkField) ...[
              const SizedBox(height: 12),
              TextField(
                controller: _landmarkCtrl,
                decoration: InputDecoration(
                  labelText: widget.landmarkLabel,
                  hintText: widget.landmarkHint,
                  prefixIcon: const Icon(Icons.place_outlined),
                ),
              ),
            ],
            if (widget.showNotesField) ...[
              const SizedBox(height: 10),
              TextField(
                controller: _notesCtrl,
                decoration: const InputDecoration(
                  labelText: 'Field Tracing Notes (Optional)',
                  hintText: 'e.g. Mounted on concrete pole, green splice box',
                  prefixIcon: Icon(Icons.notes_rounded),
                ),
              ),
            ],
            if (_error != null) ...[
              const SizedBox(height: 10),
              Text(
                _error!,
                style: const TextStyle(color: AppTheme.crimson, fontSize: 12.5, fontWeight: FontWeight.w600),
              ),
            ],
            const SizedBox(height: 14),
            Row(
              children: [
                OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(
                    minimumSize: const Size(0, 46),
                    padding: const EdgeInsets.symmetric(horizontal: 14),
                  ),
                  onPressed: _initGpsLock,
                  icon: const Icon(Icons.refresh_rounded, size: 17),
                  label: const Text('Re-lock'),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: (locked && !_saving) ? _saveLocation : null,
                    icon: _saving
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                          )
                        : const Icon(Icons.check_circle_rounded, size: 18),
                    label: Text(
                      _saving
                          ? 'Saving...'
                          : locked
                              ? 'Save Coordinates (±${acc!.toStringAsFixed(2)}m)'
                              : acc != null
                                  ? 'Waiting ≤ 4.0m (±${acc.toStringAsFixed(1)}m)'
                                  : 'Waiting for GPS Fix...',
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
