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
          borderRadius: BorderRadius.circular(12),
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
            Padding(
              padding: const EdgeInsets.only(right: 8),
              child: ChoiceChip(
                label: const Text('All Areas'),
                selected: selectedZoneId == null,
                onSelected: (_) => onChanged(null),
              ),
            ),
          ...zones.map(
            (z) => Padding(
              padding: const EdgeInsets.only(right: 8),
              child: ChoiceChip(
                avatar: Icon(
                  Icons.location_on,
                  size: 16,
                  color: selectedZoneId == z.id ? Colors.white : AppTheme.cyan,
                ),
                label: Text('${z.name} (${z.code})'),
                selected: selectedZoneId == z.id,
                onSelected: (_) => onChanged(z.id),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
