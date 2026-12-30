import 'package:flutter/foundation.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';
import '../core/app_theme.dart';
import '../models/customer_models.dart';
import '../services/customer_api_client.dart';
import 'plans_screen.dart';
import '../state/customer_app_state.dart';
import '../widgets/native_ui.dart';
import '../widgets/speedometer_gauge.dart';
import '../widgets/usage_bar_chart.dart';

class UsageScreen extends StatefulWidget {
  final CustomerAppState state;
  final VoidCallback? onOpenPlans;

  const UsageScreen({super.key, required this.state, this.onOpenPlans});

  @override
  State<UsageScreen> createState() => _UsageScreenState();
}

class _UsageScreenState extends State<UsageScreen> {
  String _sectionFilter = 'all'; // 'all' | 'speed' | 'analytics' | 'logs'
  String _period = 'daily';
  UsageReport? _report;
  bool _loading = true;
  String? _error;

  bool _testingSpeed = false;
  String? _speedPhase;
  SpeedTestProgress? _liveProgress;
  SpeedTestResult? _speedResult;
  CustomerSpeedData? _liveRouterSpeed;

  @override
  void initState() {
    super.initState();
    _loadReport();
  }

  Future<void> _loadReport() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait([
        widget.state.api.fetchUsage(_period),
        widget.state.api.fetchLiveSpeed().catchError(
              (_) => widget.state.dashboard?.speed ??
                  const CustomerSpeedData(
                    status: 'offline',
                    downloadMbps: 0,
                    uploadMbps: 0,
                    currentDownload: 0,
                    currentUpload: 0,
                    pingMs: 0,
                    maxDownload: 100,
                    maxUpload: 100,
                    utilizationPercent: 0,
                  ),
            ),
      ]);
      if (!mounted) return;
      setState(() {
        _report = results[0] as UsageReport;
        _liveRouterSpeed = results[1] as CustomerSpeedData;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  Future<void> _startSpeedTest() async {
    if (_testingSpeed) return;
    setState(() {
      _testingSpeed = true;
      _speedPhase = 'Connecting to Fast.com...';
      _liveProgress = const SpeedTestProgress(
        phaseKey: 'connecting',
        phaseLabel: 'Connecting to Fast.com...',
        progress: 0.05,
      );
    });
    try {
      final res = await widget.state.api.runSpeedTest(
        onPhase: (phase) {
          if (!mounted) return;
          setState(() => _speedPhase = phase);
        },
        onProgress: (prog) {
          if (!mounted) return;
          setState(() {
            _liveProgress = prog;
            _speedPhase = prog.phaseLabel;
          });
        },
      );
      if (!mounted) return;
      setState(() {
        _testingSpeed = false;
        _speedPhase = null;
        _liveProgress = null;
        _speedResult = res;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _testingSpeed = false;
        _speedPhase = null;
        _liveProgress = null;
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Speed test error: $e'), backgroundColor: AppTheme.crimson),
      );
    }
  }

  Future<void> _openFastComWebModal() async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => const _FastComWebSheet(),
    );
  }

  @override
  Widget build(BuildContext context) {
    final report = _report;
    final live = widget.state.dashboard?.speed ?? _liveRouterSpeed;
    return RefreshIndicator(
      onRefresh: () async {
        await Future.wait([
          _loadReport(),
          widget.state.refreshLiveSpeedSilently(),
        ]);
      },
      child: ListView(
        key: const ValueKey('usage_scroll_view'),
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 28),
        children: [
          SectionOptionStrip(
            key: const ValueKey('usage_section_strip'),
            items: [
              SectionOptionItem(
                label: 'All',
                icon: Icons.dashboard_customize_rounded,
                color: AppTheme.indigo,
                selected: _sectionFilter == 'all',
                onTap: () => setState(() => _sectionFilter = 'all'),
              ),
              SectionOptionItem(
                label: 'Fast.com Speed',
                icon: Icons.bolt_rounded,
                color: const Color(0xFFE11D48),
                selected: _sectionFilter == 'speed',
                onTap: () => setState(() => _sectionFilter = 'speed'),
              ),
              SectionOptionItem(
                label: 'Data Graph',
                icon: Icons.bar_chart_rounded,
                color: AppTheme.cyan,
                selected: _sectionFilter == 'analytics',
                onTap: () => setState(() => _sectionFilter = 'analytics'),
              ),
              SectionOptionItem(
                label: 'Daily Logs',
                icon: Icons.receipt_long_rounded,
                color: AppTheme.emerald,
                selected: _sectionFilter == 'logs',
                onTap: () => setState(() => _sectionFilter = 'logs'),
              ),
              SectionOptionItem(
                label: 'Plans',
                icon: Icons.layers_rounded,
                color: AppTheme.violet,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => PlansScreen(state: widget.state)),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (_sectionFilter == 'all' || _sectionFilter == 'speed') ...[
          TactileCard(
            gradient: AppTheme.heroGradient,
            borderColor: AppTheme.cyan.withValues(alpha: 0.35),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        gradient: const LinearGradient(
                          colors: [Color(0xFFE11D48), Color(0xFF0EA5E9)],
                        ),
                        borderRadius: BorderRadius.circular(13),
                      ),
                      child: const Icon(Icons.speed_rounded, color: Colors.white),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Real-Time Speed Diagnostic',
                            style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.w800,
                              fontSize: 15.5,
                            ),
                          ),
                          Text(
                            _liveProgress?.serverLabel ??
                                _speedResult?.serverLabel ??
                                (live != null
                                    ? 'Plan: ${live.downloadMbps.toStringAsFixed(0)}/${live.uploadMbps.toStringAsFixed(0)} Mbps • ${live.status.toUpperCase()}'
                                    : 'Powered by Fast.com OCA Servers'),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(color: Colors.white70, fontSize: 12),
                          ),
                        ],
                      ),
                    ),
                    Container(
                      key: const ValueKey('fastcom_server_badge'),
                      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                      decoration: BoxDecoration(
                        color: (_speedResult != null && !_speedResult!.usedFastCom)
                            ? AppTheme.cyan.withValues(alpha: 0.2)
                            : const Color(0xFF0EA5E9).withValues(alpha: 0.2),
                        borderRadius: BorderRadius.circular(999),
                        border: Border.all(
                          color: (_speedResult != null && !_speedResult!.usedFastCom)
                              ? AppTheme.cyan.withValues(alpha: 0.5)
                              : const Color(0xFF38BDF8).withValues(alpha: 0.55),
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            Icons.bolt_rounded,
                            size: 13,
                            color: const Color(0xFF38BDF8),
                          ),
                          const SizedBox(width: 3),
                          Text(
                            (_speedResult != null && !_speedResult!.usedFastCom) ? 'EDGE' : 'FAST.COM',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 10,
                              fontWeight: FontWeight.w800,
                              letterSpacing: 0.5,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                if (live != null) ...[
                  const SizedBox(height: 12),
                  Container(
                    key: const ValueKey('live_router_traffic_bar'),
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: Colors.white12),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          Icons.sensors_rounded,
                          size: 16,
                          color: live.isOnline ? AppTheme.emerald : AppTheme.amber,
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Live Router Traffic: ↓ ${live.formattedDownload}  •  ↑ ${live.formattedUpload}',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                        Text(
                          '${live.utilizationPercent.toStringAsFixed(0)}%',
                          style: const TextStyle(
                            color: AppTheme.cyan,
                            fontSize: 11.5,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 14),
                SmoothReveal(
                  child: Row(
                    children: [
                      Expanded(
                        child: CarSpeedometerGauge(
                          key: const ValueKey('download_speedometer_gauge'),
                          title: 'Download',
                          valueMbps: _testingSpeed
                              ? (_liveProgress?.liveDownloadMbps ?? 0)
                              : (_speedResult != null
                                  ? _speedResult!.downloadMbps
                                  : (live?.currentDownload ?? 0)),
                          valueBps: (_testingSpeed || _speedResult != null)
                              ? 0
                              : (live?.currentDownloadBps ?? 0),
                          maxScaleMbps: live != null && live.maxDownload > 0
                              ? live.maxDownload
                              : (widget.state.customer?.downloadMbps ?? 100),
                          gradientColors: const [
                            Color(0xFF38BDF8),
                            Color(0xFF34D399),
                          ],
                          icon: Icons.arrow_downward_rounded,
                          darkSurface: true,
                          isActive: _testingSpeed &&
                              (_liveProgress?.phaseKey == 'download' ||
                                  _liveProgress?.phaseKey == 'connecting' ||
                                  _liveProgress?.phaseKey == 'ping'),
                          animateFast: _testingSpeed,
                          dialHeight: 132,
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: CarSpeedometerGauge(
                          key: const ValueKey('upload_speedometer_gauge'),
                          title: 'Upload',
                          valueMbps: _testingSpeed
                              ? (_liveProgress?.liveUploadMbps ?? 0)
                              : (_speedResult != null
                                  ? _speedResult!.uploadMbps
                                  : (live?.currentUpload ?? 0)),
                          valueBps: (_testingSpeed || _speedResult != null)
                              ? 0
                              : (live?.currentUploadBps ?? 0),
                          maxScaleMbps: live != null && live.maxUpload > 0
                              ? live.maxUpload
                              : (widget.state.customer?.uploadMbps ?? 100),
                          gradientColors: const [
                            Color(0xFF10B981),
                            Color(0xFF0EA5E9),
                          ],
                          icon: Icons.arrow_upward_rounded,
                          darkSurface: true,
                          isActive: _testingSpeed && _liveProgress?.phaseKey == 'upload',
                          animateFast: _testingSpeed,
                          dialHeight: 132,
                        ),
                      ),
                    ],
                  ),
                ),
                if (_testingSpeed && (_liveProgress?.progress ?? 0) > 0) ...[
                  const SizedBox(height: 10),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(999),
                    child: LinearProgressIndicator(
                      value: _liveProgress!.progress.clamp(0.05, 1.0),
                      minHeight: 5,
                      backgroundColor: Colors.white.withValues(alpha: 0.12),
                      valueColor: AlwaysStoppedAnimation<Color>(
                        _liveProgress!.phaseKey == 'upload'
                            ? const Color(0xFF34D399)
                            : const Color(0xFF38BDF8),
                      ),
                    ),
                  ),
                ],
                if (_testingSpeed && (_liveProgress?.samples.isNotEmpty ?? false)) ...[
                  const SizedBox(height: 10),
                  SpeedWaveformChart(
                    samples: _liveProgress!.samples,
                    lineColor: _liveProgress!.phaseKey == 'upload'
                        ? const Color(0xFF34D399)
                        : const Color(0xFF38BDF8),
                    label: _liveProgress!.phaseKey == 'upload'
                        ? 'Live Fast.com Upload Wave'
                        : 'Live Fast.com Download Wave',
                  ),
                ] else if (!_testingSpeed &&
                    _speedResult != null &&
                    _speedResult!.downloadSamples.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  SpeedWaveformChart(
                    samples: _speedResult!.downloadSamples,
                    lineColor: const Color(0xFF38BDF8),
                    label: 'Download Stability Curve (${_speedResult!.serverLabel})',
                  ),
                ],
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: _SpeedMetricBox(
                        label: 'Latency',
                        value: _testingSpeed && (_liveProgress?.pingMs ?? 0) > 0
                            ? '${_liveProgress!.pingMs} ms'
                            : (_speedResult != null
                                ? '${_speedResult!.pingMs} ms'
                                : (live != null && live.pingMs > 0 ? '${live.pingMs} ms' : '--')),
                        color: const Color(0xFF34D399),
                        icon: Icons.network_ping_rounded,
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _SpeedMetricBox(
                        label: ((_testingSpeed && (_liveProgress?.loadedPingMs ?? 0) > 0) ||
                                (_speedResult?.loadedPingMs ?? 0) > 0)
                            ? 'Loaded'
                            : 'Jitter',
                        value: _testingSpeed && (_liveProgress?.loadedPingMs ?? 0) > 0
                            ? '${_liveProgress!.loadedPingMs} ms'
                            : ((_speedResult?.loadedPingMs ?? 0) > 0
                                ? '${_speedResult!.loadedPingMs} ms'
                                : (_testingSpeed && (_liveProgress?.jitterMs ?? 0) > 0
                                    ? '${_liveProgress!.jitterMs} ms'
                                    : (_speedResult != null ? '${_speedResult!.jitterMs} ms' : '--'))),
                        color: const Color(0xFF38BDF8),
                        icon: Icons.graphic_eq_rounded,
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _SpeedMetricBox(
                        label: 'Plan Cap',
                        value:
                            '${(live?.maxDownload ?? widget.state.customer?.downloadMbps ?? 100).toStringAsFixed(0)} Mbps',
                        color: AppTheme.amber,
                        icon: Icons.bolt_rounded,
                      ),
                    ),
                  ],
                ),
                if (_speedResult != null) ...[
                  const SizedBox(height: 8),
                  Text(
                    'Server: ${_speedResult!.serverLabel}'
                    '${_speedResult!.clientIp.isNotEmpty ? ' • IP ${_speedResult!.clientIp}' : ''}'
                    ' • Jitter ${_speedResult!.jitterMs} ms',
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: Colors.white60, fontSize: 11),
                  ),
                ],
                const SizedBox(height: 14),
                Container(
                  decoration: BoxDecoration(
                    gradient: _testingSpeed
                        ? null
                        : const LinearGradient(
                            colors: [Color(0xFF0EA5E9), Color(0xFF2563EB)],
                          ),
                    color: _testingSpeed ? Colors.white.withValues(alpha: 0.14) : null,
                    borderRadius: BorderRadius.circular(14),
                    boxShadow: _testingSpeed
                        ? null
                        : [
                            BoxShadow(
                              color: const Color(0xFF0EA5E9).withValues(alpha: 0.32),
                              blurRadius: 14,
                              offset: const Offset(0, 5),
                            ),
                          ],
                  ),
                  child: ElevatedButton.icon(
                    key: const ValueKey('run_speed_test_btn'),
                    onPressed: _testingSpeed ? null : _startSpeedTest,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: Colors.transparent,
                      shadowColor: Colors.transparent,
                      foregroundColor: Colors.white,
                      disabledForegroundColor: Colors.white70,
                      disabledBackgroundColor: Colors.transparent,
                      minimumSize: const Size.fromHeight(48),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                    ),
                    icon: _testingSpeed
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(strokeWidth: 2.2, color: Colors.white),
                          )
                        : const Icon(Icons.bolt_rounded),
                    label: Text(
                      _testingSpeed ? (_speedPhase ?? 'Stabilizing Fast.com Test...') : 'Run Fast.com Speed Test',
                      style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                    ),
                  ),
                ),
                const SizedBox(height: 8),
                OutlinedButton.icon(
                  key: const ValueKey('verify_fastcom_web_btn'),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFF93C5FD),
                    side: BorderSide(color: Colors.white.withValues(alpha: 0.18)),
                    minimumSize: const Size.fromHeight(40),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  onPressed: _openFastComWebModal,
                  icon: const Icon(Icons.open_in_browser_rounded, size: 16),
                  label: const Text(
                    'Verify Directly on Fast.com Web',
                    style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          ],
          if (_sectionFilter == 'all' || _sectionFilter == 'analytics') ...[
          TactileCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                SectionEyebrow(
                  title: 'Data Consumption Analytics',
                  badge: report?.month.isNotEmpty == true ? report!.month : null,
                  trailing: TextButton(
                    style: TextButton.styleFrom(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                      minimumSize: Size.zero,
                      tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                    ),
                    onPressed: () {
                      if (widget.onOpenPlans != null) {
                        widget.onOpenPlans!();
                      } else {
                        Navigator.of(context).push(
                          MaterialPageRoute(builder: (_) => PlansScreen(state: widget.state)),
                        );
                      }
                    },
                    child: const Text('Plans →', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                  ),
                ),
                const SizedBox(height: 12),
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: [
                      for (final p in const [
                        ('daily', 'Daily'),
                        ('weekly', 'Weekly'),
                        ('monthly', 'Monthly'),
                        ('yearly', 'Yearly'),
                      ])
                        Padding(
                          padding: const EdgeInsets.only(right: 8),
                          child: ChoiceChip(
                            label: Text(p.$2),
                            selected: _period == p.$1,
                            onSelected: (sel) {
                              if (!sel || _period == p.$1) return;
                              setState(() => _period = p.$1);
                              _loadReport();
                            },
                          ),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                if (_loading)
                  const SizedBox(
                    height: 180,
                    child: Center(child: CircularProgressIndicator()),
                  )
                else if (_error != null)
                  Padding(
                    padding: const EdgeInsets.all(16),
                    child: Text(_error!, style: const TextStyle(color: AppTheme.crimson)),
                  )
                else if (report != null) ...[
                  UsageBarChart(
                    labels: report.chart.labels,
                    downloadGb: report.chart.download,
                    uploadGb: report.chart.upload,
                  ),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Expanded(
                        child: _UsageTotalTile(
                          label: 'Downloaded',
                          value: '${report.monthDownloadGb.toStringAsFixed(2)} GB',
                          color: AppTheme.cyan,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: _UsageTotalTile(
                          label: 'Uploaded',
                          value: '${report.monthUploadGb.toStringAsFixed(2)} GB',
                          color: AppTheme.indigo,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: _UsageTotalTile(
                          label: 'Month Total',
                          value: '${report.monthTotalGb.toStringAsFixed(2)} GB',
                          color: AppTheme.emerald,
                        ),
                      ),
                    ],
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 16),
          ],
          if ((_sectionFilter == 'all' || _sectionFilter == 'logs') && report != null) ...[
            TactileCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  SectionEyebrow(
                    title: 'Daily Session Ledger',
                    badge: '${report.dailyRecords.length}',
                  ),
                  const SizedBox(height: 12),
                  if (report.dailyRecords.isEmpty)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 16),
                      child: Text(
                        'No daily data logs found for this billing month.',
                        textAlign: TextAlign.center,
                        style: TextStyle(fontSize: 13, color: AppTheme.mutedOf(context)),
                      ),
                    )
                  else
                    for (final row in report.dailyRecords)
                      Container(
                        padding: const EdgeInsets.symmetric(vertical: 10),
                        decoration: BoxDecoration(
                          border: Border(bottom: BorderSide(color: AppTheme.borderOf(context))),
                        ),
                        child: Row(
                          children: [
                            Expanded(
                              flex: 3,
                              child: Text(
                                row.date,
                                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                              ),
                            ),
                            Expanded(
                              flex: 2,
                              child: Text(
                                '↓ ${row.downloadGb.toStringAsFixed(2)} GB',
                                style: const TextStyle(color: AppTheme.cyan, fontSize: 12, fontWeight: FontWeight.w700),
                              ),
                            ),
                            Expanded(
                              flex: 2,
                              child: Text(
                                '↑ ${row.uploadGb.toStringAsFixed(2)} GB',
                                style: const TextStyle(color: AppTheme.indigo, fontSize: 12, fontWeight: FontWeight.w700),
                              ),
                            ),
                            Expanded(
                              flex: 2,
                              child: Text(
                                '${row.totalGb.toStringAsFixed(2)} GB',
                                textAlign: TextAlign.right,
                                style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 12.5),
                              ),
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

class _SpeedMetricBox extends StatelessWidget {
  final String label;
  final String value;
  final Color color;
  final IconData icon;

  const _SpeedMetricBox({
    required this.label,
    required this.value,
    required this.color,
    required this.icon,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.07),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: color.withValues(alpha: 0.25)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 13, color: color),
              const SizedBox(width: 4),
              Expanded(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(color: Colors.white70, fontSize: 10.5, fontWeight: FontWeight.w600),
                ),
              ),
            ],
          ),
          const SizedBox(height: 5),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: Alignment.centerLeft,
            child: Text(
              value,
              maxLines: 1,
              style: const TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 14,
                fontFeatures: [FontFeature.tabularFigures()],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _UsageTotalTile extends StatelessWidget {
  final String label;
  final String value;
  final Color color;

  const _UsageTotalTile({
    required this.label,
    required this.value,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.25)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: TextStyle(fontSize: 10.5, color: AppTheme.mutedOf(context))),
          const SizedBox(height: 3),
          Text(
            value,
            style: TextStyle(fontWeight: FontWeight.w900, fontSize: 13.5, color: color),
          ),
        ],
      ),
    );
  }
}

class _FastComWebSheet extends StatefulWidget {
  const _FastComWebSheet();

  @override
  State<_FastComWebSheet> createState() => _FastComWebSheetState();
}

class _FastComWebSheetState extends State<_FastComWebSheet> {
  WebViewController? _ctrl;
  bool _loading = true;

  bool get _supportsWebView =>
      !kIsWeb &&
      (defaultTargetPlatform == TargetPlatform.android ||
          defaultTargetPlatform == TargetPlatform.iOS);

  @override
  void initState() {
    super.initState();
    if (_supportsWebView) {
      try {
        _ctrl = WebViewController()
          ..setJavaScriptMode(JavaScriptMode.unrestricted)
          ..setNavigationDelegate(
            NavigationDelegate(
              onPageStarted: (_) {
                if (mounted) setState(() => _loading = true);
              },
              onPageFinished: (_) {
                if (mounted) setState(() => _loading = false);
              },
            ),
          )
          ..loadRequest(Uri.parse('https://fast.com/'));
      } catch (_) {
        _ctrl = null;
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final h = MediaQuery.sizeOf(context).height;
    return Container(
      height: (h * 0.84).clamp(420.0, 720.0),
      decoration: BoxDecoration(
        color: AppTheme.bgOf(context),
        borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
        border: Border.all(color: AppTheme.borderOf(context)),
      ),
      child: SafeArea(
        top: false,
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 12, 10),
              child: Row(
                children: [
                  const Icon(Icons.speed_rounded, color: AppTheme.cyan),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Fast.com Live Verification',
                      style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AppTheme.textOf(context)),
                    ),
                  ),
                  IconButton(
                    tooltip: 'Refresh',
                    onPressed: _ctrl == null ? null : () => _ctrl!.reload(),
                    icon: const Icon(Icons.refresh_rounded),
                  ),
                  IconButton(
                    tooltip: 'Close',
                    onPressed: () => Navigator.of(context).pop(),
                    icon: const Icon(Icons.close_rounded),
                  ),
                ],
              ),
            ),
            if (_loading && _ctrl != null) const LinearProgressIndicator(minHeight: 2),
            Expanded(
              child: _ctrl != null
                  ? WebViewWidget(controller: _ctrl!)
                  : Center(
                      child: Padding(
                        padding: const EdgeInsets.all(24),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const Text(
                              'Live browser preview runs on Android/iOS devices.',
                              textAlign: TextAlign.center,
                            ),
                            const SizedBox(height: 12),
                            ElevatedButton.icon(
                              onPressed: () => launchUrl(
                                Uri.parse('https://fast.com/'),
                                mode: LaunchMode.externalApplication,
                              ),
                              icon: const Icon(Icons.open_in_new_rounded),
                              label: const Text('Open Fast.com in Browser'),
                            ),
                          ],
                        ),
                      ),
                    ),
            ),
          ],
        ),
      ),
    );
  }
}
