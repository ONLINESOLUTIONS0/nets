import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/customer_models.dart';
import '../services/customer_api_client.dart';
import '../state/customer_app_state.dart';
import '../widgets/native_ui.dart';
import '../widgets/speedometer_gauge.dart';
import '../widgets/usage_bar_chart.dart';

class UsageScreen extends StatefulWidget {
  final CustomerAppState state;

  const UsageScreen({super.key, required this.state});

  @override
  State<UsageScreen> createState() => _UsageScreenState();
}

class _UsageScreenState extends State<UsageScreen> {
  String _period = 'daily';
  UsageReport? _report;
  bool _loading = true;
  String? _error;

  bool _testingSpeed = false;
  String? _speedPhase;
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
      _speedPhase = 'Starting test...';
    });
    try {
      final res = await widget.state.api.runSpeedTest(
        onPhase: (phase) {
          if (!mounted) return;
          setState(() => _speedPhase = phase);
        },
      );
      if (!mounted) return;
      setState(() {
        _testingSpeed = false;
        _speedPhase = null;
        _speedResult = res;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _testingSpeed = false;
        _speedPhase = null;
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Speed test error: $e'), backgroundColor: AppTheme.crimson),
      );
    }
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
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: AppTheme.cyan.withValues(alpha: 0.16),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Icon(Icons.speed_rounded, color: AppTheme.cyan),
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
                            live != null
                                ? 'Plan Line: ${live.downloadMbps.toStringAsFixed(0)} / ${live.uploadMbps.toStringAsFixed(0)} Mbps • ${live.status.toUpperCase()}'
                                : 'Test your live connection throughput',
                            style: const TextStyle(color: Colors.white70, fontSize: 12),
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
                          valueMbps: _speedResult != null
                              ? _speedResult!.downloadMbps
                              : (live?.currentDownload ?? 0),
                          valueBps: _speedResult != null
                              ? 0
                              : (live?.currentDownloadBps ?? 0),
                          maxScaleMbps: live != null && live.maxDownload > 0
                              ? live.maxDownload
                              : (widget.state.customer?.downloadMbps ?? 100),
                          gradientColors: const [
                            AppTheme.cyan,
                            Color(0xFF34D399),
                          ],
                          icon: Icons.arrow_downward_rounded,
                          darkSurface: true,
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: CarSpeedometerGauge(
                          key: const ValueKey('upload_speedometer_gauge'),
                          title: 'Upload',
                          valueMbps: _speedResult != null
                              ? _speedResult!.uploadMbps
                              : (live?.currentUpload ?? 0),
                          valueBps: _speedResult != null
                              ? 0
                              : (live?.currentUploadBps ?? 0),
                          maxScaleMbps: live != null && live.maxUpload > 0
                              ? live.maxUpload
                              : (widget.state.customer?.uploadMbps ?? 100),
                          gradientColors: const [
                            Color(0xFF34D399),
                            AppTheme.indigo,
                          ],
                          icon: Icons.arrow_upward_rounded,
                          darkSurface: true,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: _SpeedMetricBox(
                        label: 'Latency',
                        value: _speedResult != null
                            ? '${_speedResult!.pingMs} ms'
                            : (live != null && live.pingMs > 0 ? '${live.pingMs} ms' : '--'),
                        color: AppTheme.emerald,
                        icon: Icons.network_ping_rounded,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: _SpeedMetricBox(
                        label: 'Plan Cap',
                        value:
                            '${(live?.maxDownload ?? widget.state.customer?.downloadMbps ?? 100).toStringAsFixed(0)} Mbps',
                        color: AppTheme.amber,
                        icon: Icons.speed_rounded,
                      ),
                    ),
                  ],
                ),
                if (_speedResult != null && _speedResult!.jitterMs > 0) ...[
                  const SizedBox(height: 8),
                  Text(
                    'Jitter: ${_speedResult!.jitterMs} ms • Multi-stream TCP test over ABSNET Edge',
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: Colors.white60, fontSize: 11),
                  ),
                ],
                const SizedBox(height: 14),
                ElevatedButton.icon(
                  key: const ValueKey('run_speed_test_btn'),
                  onPressed: _testingSpeed ? null : _startSpeedTest,
                  icon: _testingSpeed
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                        )
                      : const Icon(Icons.play_arrow_rounded),
                  label: Text(_testingSpeed ? (_speedPhase ?? 'Testing...') : 'Run Live Speed Test'),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          TactileCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                SectionEyebrow(
                  title: 'Data Consumption Analytics',
                  badge: report?.month.isNotEmpty == true ? report!.month : null,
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
          if (report != null) ...[
            TactileCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SectionEyebrow(title: 'Daily Session Ledger'),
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
        color: Colors.white.withValues(alpha: 0.06),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.white.withValues(alpha: 0.1)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 13, color: color),
              const SizedBox(width: 4),
              Text(label, style: const TextStyle(color: Colors.white70, fontSize: 11)),
            ],
          ),
          const SizedBox(height: 5),
          Text(
            value,
            style: const TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w900,
              fontSize: 14,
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
