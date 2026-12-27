import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';

class ZoneSelectorBar extends StatelessWidget {
  final List<ZoneModel> zones;
  final int? selectedZoneId;
  final ValueChanged<int?> onChanged;
  final bool allowAll;

  const ZoneSelectorBar({
    super.key,
    required this.zones,
    required this.selectedZoneId,
    required this.onChanged,
    this.allowAll = true,
  });

  @override
  Widget build(BuildContext context) {
    if (zones.isEmpty) {
      return Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        decoration: BoxDecoration(
          color: AppTheme.amber.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AppTheme.amber.withValues(alpha: 0.4)),
        ),
        child: const Row(
          children: [
            Icon(Icons.location_off_outlined, color: AppTheme.amber, size: 18),
            SizedBox(width: 8),
            Expanded(
              child: Text(
                'No service area assigned yet. Contact NOC admin.',
                style: TextStyle(color: AppTheme.amber, fontSize: 12.5, fontWeight: FontWeight.w600),
              ),
            ),
          ],
        ),
      );
    }

    return SizedBox(
      height: 40,
      child: ListView(
        scrollDirection: Axis.horizontal,
        children: [
          if (allowAll && zones.length > 1)
            _ZonePill(
              label: 'All Districts & OLTs',
              icon: Icons.public_rounded,
              selected: selectedZoneId == null,
              onTap: () => onChanged(null),
            ),
          ...zones.map(
            (z) {
              final hasDistinctDist = z.district != null &&
                  z.district!.trim().isNotEmpty &&
                  z.district!.trim().toLowerCase() != z.name.trim().toLowerCase();
              final distPrefix = hasDistinctDist ? '${z.district} • ' : '';
              return _ZonePill(
                label: '$distPrefix${z.name} (${z.code})',
                icon: Icons.location_on_rounded,
                selected: selectedZoneId == z.id,
                onTap: () => onChanged(z.id),
              );
            },
          ),
        ],
      ),
    );
  }
}

class _ZonePill extends StatelessWidget {
  final String label;
  final IconData icon;
  final bool selected;
  final VoidCallback onTap;

  const _ZonePill({
    required this.label,
    required this.icon,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(999),
        onTap: onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 160),
          padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 8),
          decoration: BoxDecoration(
            gradient: selected ? AppTheme.accentGradient : null,
            color: selected ? null : AppTheme.cardOf(context),
            borderRadius: BorderRadius.circular(999),
            border: Border.all(
              color: selected ? AppTheme.cyan : AppTheme.borderOf(context),
            ),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(icon, size: 14, color: selected ? Colors.white : AppTheme.cyan),
              const SizedBox(width: 6),
              Text(
                label,
                style: TextStyle(
                  fontSize: 12.5,
                  fontWeight: FontWeight.w700,
                  color: selected ? Colors.white : AppTheme.textOf(context),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
