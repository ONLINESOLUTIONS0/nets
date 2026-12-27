import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';
import '../services/precision_location_service.dart';
import '../state/app_state.dart';
import '../widgets/native_ui.dart';
import '../widgets/precision_gps_sheet.dart';

class HrScreen extends StatefulWidget {
  final AppState appState;
  final PrecisionLocationService? locationService;

  const HrScreen({
    super.key,
    required this.appState,
    this.locationService,
  });

  @override
  State<HrScreen> createState() => _HrScreenState();
}

class _HrScreenState extends State<HrScreen> {
  bool _loading = true;
  String? _error;
  Map<String, dynamic> _data = const {};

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
      final res = await widget.appState.api.hrStatus();
      if (!mounted) return;
      if (res['user'] is Map) {
        widget.appState.user = EngineerUser.fromJson(Map<String, dynamic>.from(res['user'] as Map));
      }
      setState(() => _data = res);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _punch(bool checkIn) async {
    final res = await PrecisionGpsSheet.open<Map<String, dynamic>>(
      context,
      title: checkIn ? 'Shift Check-In (GPS Attendance)' : 'Shift Check-Out (GPS Attendance)',
      subtitle: 'Auto Google GPS • Target ≤ 4.0m accuracy required',
      landmarkLabel: 'Work Location / Note (Optional)',
      landmarkHint: 'e.g. Pulwama OLT Maintenance',
      locationService: widget.locationService,
      onComplete: (r) => checkIn
          ? widget.appState.api.hrCheckIn(
              latitude: r.latitude,
              longitude: r.longitude,
              accuracyM: r.accuracyMeters,
              notes: r.landmark,
            )
          : widget.appState.api.hrCheckOut(
              latitude: r.latitude,
              longitude: r.longitude,
              accuracyM: r.accuracyMeters,
              notes: r.landmark,
            ),
    );
    if (res != null && mounted) {
      if (res['user'] is Map) {
        widget.appState.user = EngineerUser.fromJson(Map<String, dynamic>.from(res['user'] as Map));
      }
      setState(() => _data = res);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(checkIn ? 'Checked IN & GPS traced cleanly!' : 'Checked OUT & shift logged cleanly!'),
          backgroundColor: AppTheme.emerald,
        ),
      );
    }
  }

  Future<void> _pingLiveLocation() async {
    final res = await PrecisionGpsSheet.open<Map<String, dynamic>>(
      context,
      title: 'Send Live Location to HRMS Portal',
      subtitle: 'Updates live staff location map & route trail (≤ 4.0m)',
      landmarkLabel: 'Field Visit / Activity Note',
      landmarkHint: 'e.g. Splicing at Shopian FAT',
      locationService: widget.locationService,
      onComplete: (r) => widget.appState.api.hrPingLocation(
        latitude: r.latitude,
        longitude: r.longitude,
        accuracyM: r.accuracyMeters,
        eventType: 'ping',
        note: r.landmark.isNotEmpty ? r.landmark : 'Manual Field Ping',
      ),
    );
    if (res != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Live location updated on HRMS portal!'),
          backgroundColor: AppTheme.cyan,
        ),
      );
      _load();
    }
  }

  Future<void> _openApplyLeave() async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _ApplyLeaveSheet(appState: widget.appState),
    );
    if (saved == true && mounted) _load();
  }

  @override
  Widget build(BuildContext context) {
    final duty = (_data['duty_status'] ?? widget.appState.user?.dutyStatus ?? 'off_duty').toString();
    final isOnDuty = duty == 'on_duty';
    final todayAtt = _data['today_attendance'] is Map
        ? Map<String, dynamic>.from(_data['today_attendance'] as Map)
        : null;
    final recentAtt = (_data['recent_attendance'] as List? ?? [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
    final leaves = (_data['leaves'] as List? ?? [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
    final payrolls = (_data['payrolls'] as List? ?? [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
    final leaveBalance = _data['leave_balance'] is Map
        ? Map<String, dynamic>.from(_data['leave_balance'] as Map)
        : null;
    final pointsCount = _data['today_points_count'] ?? 0;
    final shiftLabel = '${widget.appState.user?.shiftStart ?? '09:30'} - ${widget.appState.user?.shiftEnd ?? '18:30'}';

    return Scaffold(
      appBar: AppBar(
        title: const Text('HRMS, Duty & Tracking'),
        actions: [
          IconButton(icon: const Icon(Icons.refresh_rounded), onPressed: _load),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!, style: const TextStyle(color: AppTheme.crimson)),
                        const SizedBox(height: 10),
                        ElevatedButton(onPressed: _load, child: const Text('Retry')),
                      ],
                    ),
                  ),
                )
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
                    children: [
                      TactileCard(
                        borderColor: (isOnDuty ? AppTheme.emerald : AppTheme.amber).withValues(alpha: 0.45),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Container(
                                  padding: const EdgeInsets.all(10),
                                  decoration: BoxDecoration(
                                    color: (isOnDuty ? AppTheme.emerald : AppTheme.amber).withValues(alpha: 0.16),
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  child: Icon(
                                    isOnDuty ? Icons.work_history_rounded : Icons.fingerprint_rounded,
                                    color: isOnDuty ? AppTheme.emerald : AppTheme.amber,
                                    size: 22,
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        isOnDuty ? 'ON DUTY • GPS Tracked' : 'OFF DUTY',
                                        style: TextStyle(
                                          fontWeight: FontWeight.w900,
                                          fontSize: 15,
                                          color: isOnDuty ? AppTheme.emerald : AppTheme.amber,
                                        ),
                                      ),
                                      Text(
                                        todayAtt != null && todayAtt['check_in_at'] != null
                                            ? 'Checked in today • $pointsCount GPS pts • Shift $shiftLabel'
                                            : 'Shift $shiftLabel • Punch In with GPS (≤ 4.0m)',
                                        style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 12),
                            Row(
                              children: [
                                Expanded(
                                  child: ElevatedButton.icon(
                                    style: ElevatedButton.styleFrom(
                                      minimumSize: const Size(0, 46),
                                      backgroundColor: isOnDuty ? AppTheme.crimson : AppTheme.emerald,
                                    ),
                                    onPressed: () => _punch(!isOnDuty),
                                    icon: Icon(isOnDuty ? Icons.logout_rounded : Icons.login_rounded, size: 17),
                                    label: Text(isOnDuty ? 'Shift Check-Out' : 'Shift Check-In'),
                                  ),
                                ),
                                const SizedBox(width: 8),
                                OutlinedButton.icon(
                                  style: OutlinedButton.styleFrom(
                                    minimumSize: const Size(0, 46),
                                    padding: const EdgeInsets.symmetric(horizontal: 12),
                                  ),
                                  onPressed: _pingLiveLocation,
                                  icon: const Icon(Icons.my_location_rounded, size: 17),
                                  label: const Text('Ping GPS'),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 14),
                      if (leaveBalance != null) ...[
                        Row(
                          children: [
                            Expanded(
                              child: TactileCard(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                child: Text(
                                  'Casual Leave Left: ${leaveBalance['casual_remaining'] ?? 0}/${leaveBalance['casual_quota'] ?? 12}',
                                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5, color: AppTheme.cyan),
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: TactileCard(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                child: Text(
                                  'Sick Leave Left: ${leaveBalance['sick_remaining'] ?? 0}/${leaveBalance['sick_quota'] ?? 8}',
                                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5, color: AppTheme.emerald),
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                      ],
                      SectionEyebrow(
                        title: 'Leave Applications',
                        badge: '${leaves.length}',
                        trailing: TextButton.icon(
                          onPressed: _openApplyLeave,
                          icon: const Icon(Icons.add_rounded, size: 16),
                          label: const Text('Apply Leave'),
                        ),
                      ),
                      const SizedBox(height: 8),
                      if (leaves.isEmpty)
                        TactileCard(
                          child: Text('No leave applications submitted.', style: TextStyle(color: AppTheme.mutedOf(context))),
                        )
                      else
                        ...leaves.take(5).map((l) => TactileCard(
                              margin: const EdgeInsets.only(bottom: 8),
                              padding: const EdgeInsets.all(12),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          '${(l['leave_type'] ?? '').toString().toUpperCase()} • ${l['days_count'] ?? 1}d',
                                          style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5),
                                        ),
                                        Text(
                                          '${l['start_date']} → ${l['end_date']} • ${l['reason'] ?? ''}',
                                          maxLines: 2,
                                          overflow: TextOverflow.ellipsis,
                                          style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                                        ),
                                      ],
                                    ),
                                  ),
                                  StatusPill(
                                    label: (l['status'] ?? 'pending').toString().toUpperCase(),
                                    color: l['status'] == 'approved'
                                        ? AppTheme.emerald
                                        : (l['status'] == 'rejected' ? AppTheme.crimson : AppTheme.amber),
                                  ),
                                ],
                              ),
                            )),
                      const SizedBox(height: 14),
                      SectionEyebrow(title: 'Recent Attendance', badge: '${recentAtt.length}'),
                      const SizedBox(height: 8),
                      if (recentAtt.isEmpty)
                        TactileCard(
                          child: Text('No attendance log recorded yet.', style: TextStyle(color: AppTheme.mutedOf(context))),
                        )
                      else
                        ...recentAtt.take(7).map((a) => TactileCard(
                              margin: const EdgeInsets.only(bottom: 8),
                              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text('${a['work_date']}', style: const TextStyle(fontWeight: FontWeight.w800)),
                                        Text(
                                          'In: ${a['check_in_at'] ?? '--'} • Out: ${a['check_out_at'] ?? '--'}',
                                          style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                                        ),
                                      ],
                                    ),
                                  ),
                                  StatusPill(
                                    label: (a['status'] ?? '').toString().toUpperCase(),
                                    color: a['status'] == 'present' ? AppTheme.emerald : AppTheme.amber,
                                  ),
                                ],
                              ),
                            )),
                      if (payrolls.isNotEmpty) ...[
                        const SizedBox(height: 14),
                        SectionEyebrow(title: 'Recent Payroll / Salary', badge: '${payrolls.length}', badgeColor: AppTheme.emerald),
                        const SizedBox(height: 8),
                        ...payrolls.map((p) => TactileCard(
                              margin: const EdgeInsets.only(bottom: 8),
                              padding: const EdgeInsets.all(12),
                              onTap: () => _showPayslipSheet(p),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text('Month: ${p['pay_month']} • Tap for Slip', style: const TextStyle(fontWeight: FontWeight.w800)),
                                        Text(
                                          'Net: ₹${p['net_salary']} • ${p['present_days']}P / ${p['leave_days']}L',
                                          style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
                                        ),
                                      ],
                                    ),
                                  ),
                                  StatusPill(
                                    label: (p['status'] ?? 'draft').toString().toUpperCase(),
                                    color: p['status'] == 'paid' ? AppTheme.emerald : AppTheme.cyan,
                                  ),
                                ],
                              ),
                            )),
                      ],
                    ],
                  ),
                ),
    );
  }

  void _showPayslipSheet(Map<String, dynamic> p) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => Padding(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 28),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              'Salary Slip — ${p['pay_month']}',
              style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w900),
            ),
            const SizedBox(height: 10),
            _slipRow('Basic Salary', '₹${p['base_salary'] ?? 0}'),
            _slipRow('Allowances', '+₹${p['allowances'] ?? 0}'),
            _slipRow('Overtime / Bonus', '+₹${p['overtime_bonus'] ?? 0}'),
            _slipRow('Absence Deductions', '-₹${p['deductions'] ?? 0}'),
            _slipRow('Advance Recovery', '-₹${p['advance_deduction'] ?? 0}'),
            const Divider(height: 18),
            _slipRow('Net Salary', '₹${p['net_salary'] ?? 0}', bold: true),
            if ((p['payment_mode'] ?? '').toString().isNotEmpty)
              _slipRow('Mode', p['payment_mode'].toString().toUpperCase()),
            if ((p['payment_reference'] ?? '').toString().isNotEmpty)
              _slipRow('Reference', p['payment_reference'].toString()),
            if ((p['notes'] ?? '').toString().isNotEmpty)
              _slipRow('Notes', p['notes'].toString()),
          ],
        ),
      ),
    );
  }

  Widget _slipRow(String label, String val, {bool bold = false}) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 4),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(label, style: TextStyle(fontWeight: bold ? FontWeight.w800 : FontWeight.w500)),
            Text(
              val,
              style: TextStyle(
                fontWeight: bold ? FontWeight.w900 : FontWeight.w700,
                color: bold ? AppTheme.emerald : null,
              ),
            ),
          ],
        ),
      );
}

class _ApplyLeaveSheet extends StatefulWidget {
  final AppState appState;

  const _ApplyLeaveSheet({required this.appState});

  @override
  State<_ApplyLeaveSheet> createState() => _ApplyLeaveSheetState();
}

class _ApplyLeaveSheetState extends State<_ApplyLeaveSheet> {
  String _leaveType = 'casual';
  late final TextEditingController _startCtrl;
  late final TextEditingController _endCtrl;
  final _reasonCtrl = TextEditingController();
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    final today = DateTime.now().toIso8601String().split('T').first;
    _startCtrl = TextEditingController(text: today);
    _endCtrl = TextEditingController(text: today);
  }

  @override
  void dispose() {
    _startCtrl.dispose();
    _endCtrl.dispose();
    _reasonCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.fromLTRB(20, 4, 20, MediaQuery.of(context).viewInsets.bottom + 24),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text('Apply for Leave', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: _leaveType,
              decoration: const InputDecoration(labelText: 'Leave Type'),
              items: const [
                DropdownMenuItem(value: 'casual', child: Text('Casual Leave')),
                DropdownMenuItem(value: 'sick', child: Text('Sick Leave')),
                DropdownMenuItem(value: 'earned', child: Text('Earned Leave')),
                DropdownMenuItem(value: 'unpaid', child: Text('Unpaid Leave')),
              ],
              onChanged: (v) => setState(() => _leaveType = v ?? 'casual'),
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _startCtrl,
                    decoration: const InputDecoration(labelText: 'From (YYYY-MM-DD)'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: _endCtrl,
                    decoration: const InputDecoration(labelText: 'To (YYYY-MM-DD)'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _reasonCtrl,
              maxLines: 2,
              decoration: const InputDecoration(labelText: 'Reason *'),
            ),
            const SizedBox(height: 14),
            ElevatedButton(
              onPressed: _submitting
                  ? null
                  : () async {
                      if (_reasonCtrl.text.trim().isEmpty) return;
                      setState(() => _submitting = true);
                      try {
                        await widget.appState.api.hrSubmitLeave(
                          leaveType: _leaveType,
                          startDate: _startCtrl.text.trim(),
                          endDate: _endCtrl.text.trim(),
                          reason: _reasonCtrl.text.trim(),
                        );
                        if (context.mounted) Navigator.pop(context, true);
                      } catch (e) {
                        if (mounted) setState(() => _submitting = false);
                        if (context.mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.crimson),
                          );
                        }
                      }
                    },
              child: Text(_submitting ? 'Submitting...' : 'Submit Leave Request'),
            ),
          ],
        ),
      ),
    );
  }
}
