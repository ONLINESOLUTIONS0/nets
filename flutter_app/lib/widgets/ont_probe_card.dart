import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';

class OntProbeCard extends StatelessWidget {
  final OltNode olt;
  final PrimarySplitter? primary;
  final String? selectedSerial;
  final OntProbeResult? result;
  final bool loading;
  final bool diagnosticMode;
  final VoidCallback onRefreshProbe;
  final ValueChanged<UnprovisionedOnt> onPickUnprovisioned;
  final void Function(int subscriberId, String? name, String? phone)? onOpenCustomer;

  const OntProbeCard({
    super.key,
    required this.olt,
    this.primary,
    this.selectedSerial,
    required this.result,
    required this.loading,
    this.diagnosticMode = false,
    required this.onRefreshProbe,
    required this.onPickUnprovisioned,
    this.onOpenCustomer,
  });

  @override
  Widget build(BuildContext context) {
    final match = result?.matchState ?? 'idle';
    final ponScope = primary?.ponPort ?? result?.primaryPonPort;
    Color accent = AppTheme.cyan;
    IconData icon = Icons.router_outlined;

    if (match == 'unprovisioned_connected') {
      accent = AppTheme.emerald;
      icon = Icons.verified_rounded;
    } else if (match == 'already_provisioned' || match == 'connected_other_olt' || match == 'wrong_pon_port') {
      accent = AppTheme.amber;
      icon = Icons.warning_amber_rounded;
    } else if (match == 'not_found') {
      accent = AppTheme.crimson;
      icon = Icons.search_off_rounded;
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppTheme.cardOf(context),
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: accent.withValues(alpha: 0.55), width: 1.2),
        boxShadow: AppTheme.cardShadow(context),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(7),
                decoration: BoxDecoration(
                  color: accent.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(icon, color: accent, size: 18),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  primary != null
                      ? 'OLT Check (${olt.name} • ${primary!.code}${ponScope != null ? ' • $ponScope' : ''})'
                      : 'Live OLT Check (${olt.name})',
                  style: TextStyle(fontWeight: FontWeight.w800, color: accent, fontSize: 13),
                ),
              ),
              TextButton.icon(
                style: TextButton.styleFrom(
                  visualDensity: VisualDensity.compact,
                  foregroundColor: accent,
                ),
                onPressed: loading ? null : onRefreshProbe,
                icon: loading
                    ? const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2))
                    : const Icon(Icons.radar_rounded, size: 16),
                label: Text(loading ? 'Scanning...' : 'Scan OLT'),
              ),
            ],
          ),
          if (result != null) ...[
            const SizedBox(height: 8),
            Text(
              result!.headline,
              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
            ),
            if (result!.detectedOnt != null) ...[
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 6,
                children: [
                  _Badge(
                    label: 'PON: ${result!.detectedOnt!['pon_port'] ?? 'Unknown'}',
                    color: AppTheme.cyan,
                  ),
                  if (result!.detectedOnt!['signal_strength'] != null &&
                      result!.detectedOnt!['signal_strength'] != 'N/A')
                    _Badge(
                      label: 'Signal: ${result!.detectedOnt!['signal_strength']}',
                      color: AppTheme.opticalColor(result!.detectedOnt!['signal_strength']?.toString()),
                    ),
                  if (result!.ponMatchesFat != null)
                    _Badge(
                      label: result!.ponMatchesFat! ? 'PON Matches FAT' : 'PON Mismatch!',
                      color: result!.ponMatchesFat! ? AppTheme.emerald : AppTheme.crimson,
                    ),
                  _Badge(
                    label: result!.liveReachable ? 'Live OLT' : 'Cached OLT DB',
                    color: result!.liveReachable ? AppTheme.emerald : AppTheme.amber,
                  ),
                ],
              ),
              if (result!.detectedOnt!['subscriber_id'] != null && onOpenCustomer != null) ...[
                const SizedBox(height: 10),
                InkWell(
                  borderRadius: BorderRadius.circular(12),
                  onTap: () {
                    final rawId = result!.detectedOnt!['subscriber_id'];
                    final subId = rawId is int ? rawId : int.tryParse(rawId.toString());
                    if (subId != null) {
                      onOpenCustomer!(
                        subId,
                        result!.detectedOnt!['subscriber_name']?.toString(),
                        result!.detectedOnt!['subscriber_phone']?.toString(),
                      );
                    }
                  },
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    decoration: BoxDecoration(
                      color: AppTheme.cyan.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: AppTheme.cyan.withValues(alpha: 0.4)),
                    ),
                    child: Row(
                      children: [
                        const Icon(Icons.person_rounded, color: AppTheme.cyan, size: 20),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                result!.detectedOnt!['subscriber_name']?.toString() ?? 'Provisioned Customer',
                                style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5),
                              ),
                              const Text(
                                'Tap to inspect Full Usage, Data Limit & Live Speed',
                                style: TextStyle(fontSize: 11, color: AppTheme.cyan, fontWeight: FontWeight.w600),
                              ),
                            ],
                          ),
                        ),
                        const Icon(Icons.arrow_forward_ios_rounded, color: AppTheme.cyan, size: 14),
                      ],
                    ),
                  ),
                ),
              ],
            ],
            if (result!.warning != null && result!.warning!.isNotEmpty) ...[
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: AppTheme.amber.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: AppTheme.amber.withValues(alpha: 0.35)),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.warning_amber_rounded, color: AppTheme.amber, size: 17),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        result!.warning!,
                        style: const TextStyle(color: AppTheme.amber, fontSize: 12, fontWeight: FontWeight.w600),
                      ),
                    ),
                  ],
                ),
              ),
            ],
            if (result!.unprovisionedOnOlt.isNotEmpty) ...[
              const SizedBox(height: 12),
              Text(
                primary != null
                    ? (diagnosticMode
                        ? 'Unprovisioned ONTs waiting on ${primary!.code} (${ponScope ?? 'PON'}) — tap to inspect signal:'
                        : 'Unprovisioned ONTs on ${primary!.code} (${ponScope ?? 'PON'}) — tap to select & provision:')
                    : (diagnosticMode
                        ? 'Unprovisioned ONTs waiting on ${olt.name} — tap to inspect signal:'
                        : 'Unprovisioned ONTs on ${olt.name} — tap to select & provision:'),
                style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context), fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 8),
              ...result!.unprovisionedOnOlt.map((u) {
                final picked = (selectedSerial ?? '').trim().toUpperCase() == u.serialNumber.trim().toUpperCase();
                return Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: InkWell(
                    borderRadius: BorderRadius.circular(14),
                    onTap: () => onPickUnprovisioned(u),
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 160),
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                      decoration: BoxDecoration(
                        color: picked ? AppTheme.emerald.withValues(alpha: 0.14) : AppTheme.surfaceOf(context),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(
                          color: picked ? AppTheme.emerald : AppTheme.borderOf(context),
                          width: picked ? 1.6 : 1,
                        ),
                      ),
                      child: Row(
                        children: [
                          Container(
                            width: 10,
                            height: 10,
                            decoration: const BoxDecoration(
                              color: AppTheme.emerald,
                              shape: BoxShape.circle,
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  u.serialNumber,
                                  style: const TextStyle(fontFamily: 'monospace', fontWeight: FontWeight.w800, fontSize: 13.5),
                                ),
                                Text(
                                  '${u.ponPort}${u.signalStrength != null && u.signalStrength != 'N/A' ? ' • Signal ${u.signalStrength}' : ''}',
                                  style: TextStyle(fontSize: 11, color: AppTheme.mutedOf(context)),
                                ),
                              ],
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                            decoration: BoxDecoration(
                              color: picked ? AppTheme.emerald : AppTheme.cyan.withValues(alpha: 0.14),
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: Text(
                              picked
                                  ? (diagnosticMode ? 'Checked' : 'Selected')
                                  : (diagnosticMode ? 'Check Signal' : 'Select'),
                              style: TextStyle(
                                color: picked ? Colors.white : AppTheme.cyan,
                                fontWeight: FontWeight.w800,
                                fontSize: 11.5,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                );
              }),
            ] else ...[
              const SizedBox(height: 10),
              Text(
                ponScope != null
                    ? 'No unprovisioned ONTs currently waiting on $ponScope.'
                    : 'No unprovisioned ONTs detected on ${olt.name}.',
                style: TextStyle(fontSize: 12, color: AppTheme.mutedOf(context)),
              ),
            ],
          ] else ...[
            const SizedBox(height: 6),
            Text(
              ponScope != null
                  ? 'Tap "Check OLT" or "Scan OLT" to detect unprovisioned ONTs connected on $ponScope.'
                  : 'Enter ONT serial number and tap "Check OLT" to verify live unprovisioned connection on this OLT.',
              style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
            ),
          ],
        ],
      ),
    );
  }
}

class _Badge extends StatelessWidget {
  final String label;
  final Color color;

  const _Badge({required this.label, required this.color});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: color.withValues(alpha: 0.35)),
      ),
      child: Text(label, style: TextStyle(color: color, fontWeight: FontWeight.w700, fontSize: 11.5)),
    );
  }
}
