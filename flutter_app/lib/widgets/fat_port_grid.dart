import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';

class FatPortGrid extends StatefulWidget {
  final FatBox fat;
  final List<FatSlot> slots;
  final int? selectedPort;
  final bool loading;
  final ValueChanged<int> onSelectPort;
  final bool defaultFreeOnly;

  const FatPortGrid({
    super.key,
    required this.fat,
    required this.slots,
    required this.selectedPort,
    required this.onSelectPort,
    this.loading = false,
    this.defaultFreeOnly = true,
  });

  @override
  State<FatPortGrid> createState() => _FatPortGridState();
}

class _FatPortGridState extends State<FatPortGrid> {
  late bool _freeOnly;

  @override
  void initState() {
    super.initState();
    _freeOnly = widget.defaultFreeOnly;
  }

  @override
  Widget build(BuildContext context) {
    if (widget.loading) {
      return Container(
        padding: const EdgeInsets.symmetric(vertical: 24),
        decoration: BoxDecoration(
          color: AppTheme.cardOf(context),
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: AppTheme.borderOf(context)),
        ),
        child: const Center(child: CircularProgressIndicator()),
      );
    }

    final freeSlots = widget.slots.where((s) => s.state == 'free').toList();
    final visibleSlots = _freeOnly ? freeSlots : widget.slots;

    return Container(
      decoration: BoxDecoration(
        color: AppTheme.cardOf(context),
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppTheme.borderOf(context)),
        boxShadow: AppTheme.cardShadow(context),
      ),
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(7),
                decoration: BoxDecoration(
                  color: AppTheme.cyan.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(Icons.hub_outlined, color: AppTheme.cyan, size: 17),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'FAT ${widget.fat.code} (${widget.fat.splitRatio}) • ${widget.fat.ponPort ?? 'PON'}',
                      style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${freeSlots.length} of ${widget.slots.length} drop ports available',
                      style: TextStyle(color: AppTheme.mutedOf(context), fontSize: 11.5),
                    ),
                  ],
                ),
              ),
              InkWell(
                borderRadius: BorderRadius.circular(999),
                onTap: () => setState(() => _freeOnly = !_freeOnly),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: _freeOnly
                        ? AppTheme.emerald.withValues(alpha: 0.15)
                        : AppTheme.surfaceOf(context),
                    borderRadius: BorderRadius.circular(999),
                    border: Border.all(
                      color: _freeOnly
                          ? AppTheme.emerald.withValues(alpha: 0.55)
                          : AppTheme.borderOf(context),
                    ),
                  ),
                  child: Text(
                    _freeOnly ? 'Free (${freeSlots.length})' : 'All (${widget.slots.length})',
                    style: TextStyle(
                      color: _freeOnly ? AppTheme.emerald : AppTheme.mutedOf(context),
                      fontWeight: FontWeight.w700,
                      fontSize: 11.5,
                    ),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (visibleSlots.isEmpty)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 12),
              decoration: BoxDecoration(
                color: AppTheme.amber.withValues(alpha: 0.09),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppTheme.amber.withValues(alpha: 0.35)),
              ),
              child: const Row(
                children: [
                  Icon(Icons.warning_amber_rounded, color: AppTheme.amber, size: 18),
                  SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'No free drop ports on this FAT box. Select another empty FAT.',
                      style: TextStyle(color: AppTheme.amber, fontSize: 12, fontWeight: FontWeight.w600),
                    ),
                  ),
                ],
              ),
            )
          else
            GridView.builder(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 4,
                crossAxisSpacing: 8,
                mainAxisSpacing: 8,
                childAspectRatio: 1.48,
              ),
              itemCount: visibleSlots.length,
              itemBuilder: (context, index) {
                final slot = visibleSlots[index];
                final isSelected = widget.selectedPort == slot.port;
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
                  border = AppTheme.emerald.withValues(alpha: 0.50);
                  textCol = AppTheme.emerald;
                } else if (isFaulty) {
                  bg = AppTheme.amber.withValues(alpha: 0.10);
                  border = AppTheme.amber.withValues(alpha: 0.50);
                  textCol = AppTheme.amber;
                } else {
                  bg = AppTheme.crimson.withValues(alpha: 0.08);
                  border = AppTheme.crimson.withValues(alpha: 0.30);
                  textCol = AppTheme.crimson;
                }

                return InkWell(
                  borderRadius: BorderRadius.circular(12),
                  onTap: isFree ? () => widget.onSelectPort(slot.port) : null,
                  child: AnimatedContainer(
                    duration: const Duration(milliseconds: 160),
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
                    decoration: BoxDecoration(
                      color: bg,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: border, width: isSelected ? 2 : 1),
                    ),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text(
                          'P${slot.port}',
                          style: TextStyle(fontWeight: FontWeight.w800, color: textCol, fontSize: 13.5),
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
    );
  }
}
