import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';

class FatPortGrid extends StatelessWidget {
  final FatBox fat;
  final List<FatSlot> slots;
  final int? selectedPort;
  final bool loading;
  final ValueChanged<int> onSelectPort;

  const FatPortGrid({
    super.key,
    required this.fat,
    required this.slots,
    required this.selectedPort,
    required this.onSelectPort,
    this.loading = false,
  });

  @override
  Widget build(BuildContext context) {
    if (loading) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 20),
        child: Center(child: CircularProgressIndicator()),
      );
    }

    return Card(
      margin: EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.hub_outlined, color: AppTheme.cyan, size: 18),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'FAT ${fat.code} (${fat.splitRatio}) • ${fat.ponPort ?? 'PON'}',
                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: AppTheme.emerald.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    '${slots.where((s) => s.state == 'free').length}/${slots.length} Free',
                    style: const TextStyle(color: AppTheme.emerald, fontWeight: FontWeight.w700, fontSize: 11.5),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            GridView.builder(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 4,
                crossAxisSpacing: 8,
                mainAxisSpacing: 8,
                childAspectRatio: 1.55,
              ),
              itemCount: slots.length,
              itemBuilder: (context, index) {
                final slot = slots[index];
                final isSelected = selectedPort == slot.port;
                final isFree = slot.state == 'free';
                final isFaulty = slot.state == 'faulty' || slot.state == 'reserved';

                Color border;
                Color bg;
                Color textCol;
                if (isSelected) {
                  bg = AppTheme.cyan;
                  border = AppTheme.cyan;
                  textCol = Colors.white;
                } else if (isFree) {
                  bg = AppTheme.emerald.withValues(alpha: 0.10);
                  border = AppTheme.emerald.withValues(alpha: 0.55);
                  textCol = AppTheme.emerald;
                } else if (isFaulty) {
                  bg = AppTheme.amber.withValues(alpha: 0.10);
                  border = AppTheme.amber.withValues(alpha: 0.55);
                  textCol = AppTheme.amber;
                } else {
                  bg = AppTheme.crimson.withValues(alpha: 0.10);
                  border = AppTheme.crimson.withValues(alpha: 0.35);
                  textCol = AppTheme.crimson;
                }

                return InkWell(
                  borderRadius: BorderRadius.circular(10),
                  onTap: isFree ? () => onSelectPort(slot.port) : null,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
                    decoration: BoxDecoration(
                      color: bg,
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: border, width: isSelected ? 2 : 1),
                    ),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text(
                          'P${slot.port}',
                          style: TextStyle(fontWeight: FontWeight.w800, color: textCol, fontSize: 13),
                        ),
                        Text(
                          isSelected
                              ? 'Selected'
                              : isFree
                                  ? 'Free'
                                  : (slot.subscriberName ?? slot.state).split(' ').first,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            color: isSelected ? Colors.white : textCol.withValues(alpha: 0.9),
                            fontSize: 10,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ],
        ),
      ),
    );
  }
}
