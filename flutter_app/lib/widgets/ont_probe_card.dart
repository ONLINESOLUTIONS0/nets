import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';

class OntProbeCard extends StatelessWidget {
  final OltNode olt;
  final OntProbeResult? result;
  final bool loading;
  final VoidCallback onRefreshProbe;
  final ValueChanged<UnprovisionedOnt> onPickUnprovisioned;

  const OntProbeCard({
    super.key,
    required this.olt,
    required this.result,
    required this.loading,
    required this.onRefreshProbe,
    required this.onPickUnprovisioned,
  });

  @override
  Widget build(BuildContext context) {
    final match = result?.matchState ?? 'idle';
    Color accent = AppTheme.cyan;
    IconData icon = Icons.router_outlined;

    if (match == 'unprovisioned_connected') {
      accent = AppTheme.emerald;
      icon = Icons.verified_outlined;
    } else if (match == 'already_provisioned' || match == 'connected_other_olt') {
      accent = AppTheme.amber;
      icon = Icons.warning_amber_rounded;
    } else if (match == 'not_found') {
      accent = AppTheme.crimson;
      icon = Icons.search_off;
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: accent.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: accent.withValues(alpha: 0.45)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, color: accent, size: 20),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  'Live OLT Check (${olt.name})',
                  style: TextStyle(fontWeight: FontWeight.w800, color: accent, fontSize: 13.5),
                ),
              ),
              TextButton.icon(
                onPressed: loading ? null : onRefreshProbe,
                icon: loading
                    ? const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2))
                    : const Icon(Icons.radar, size: 16),
                label: Text(loading ? 'Scanning...' : 'Scan OLT'),
              ),
            ],
          ),
          if (result != null) ...[
            const SizedBox(height: 6),
            Text(
              result!.headline,
              style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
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
            ],
            if (result!.warning != null && result!.warning!.isNotEmpty) ...[
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: AppTheme.amber.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.warning_amber, color: AppTheme.amber, size: 16),
                    const SizedBox(width: 6),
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
              const SizedBox(height: 10),
              Text(
                'Unprovisioned ONTs on ${olt.name} (tap to select):',
                style: TextStyle(fontSize: 11.5, color: Theme.of(context).textTheme.bodySmall?.color, fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 6),
              Wrap(
                spacing: 8,
                runSpacing: 6,
                children: result!.unprovisionedOnOlt.map((u) {
                  return ActionChip(
                    avatar: const Icon(Icons.fiber_manual_record, color: AppTheme.emerald, size: 12),
                    label: Text('${u.serialNumber} (${u.ponPort})', style: const TextStyle(fontFamily: 'monospace', fontSize: 12)),
                    onPressed: () => onPickUnprovisioned(u),
                  );
                }).toList(),
              ),
            ],
          ] else ...[
            const SizedBox(height: 4),
            const Text(
              'Enter ONT serial number and tap "Check OLT" to verify live unprovisioned connection on this OLT.',
              style: TextStyle(fontSize: 12.5),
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
