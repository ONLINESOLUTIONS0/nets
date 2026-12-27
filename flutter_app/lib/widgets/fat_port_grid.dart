import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';

class FatPortGrid extends StatefulWidget {
  final FatBox fat;
  final List<FatSlot> slots;
  final int? selectedPort;
  final bool loading;
  final bool selectionMode;
  final ValueChanged<int>? onSelectPort;
  final ValueChanged<FatSlot>? onOpenCustomer;
  final bool defaultFreeOnly;

  const FatPortGrid({
    super.key,
    required this.fat,
    required this.slots,
    this.selectedPort,
    this.onSelectPort,
    this.onOpenCustomer,
    this.loading = false,
    this.selectionMode = true,
    this.defaultFreeOnly = false,
  });

  @override
  State<FatPortGrid> createState() => _FatPortGridState();
}

class _FatPortGridState extends State<FatPortGrid> {
  // 'all' | 'free' | 'used'
  late String _filter;

  @override
  void initState() {
    super.initState();
    _filter = widget.defaultFreeOnly ? 'free' : 'all';
  }

  void _showPortInfoSheet(FatSlot slot, String fullCode) {
    final isFree = slot.state == 'free';
    final statusCol = isFree
        ? AppTheme.emerald
        : (slot.state == 'faulty' ? AppTheme.crimson : AppTheme.amber);
    final statusLabel = isFree ? 'FREE • AVAILABLE' : slot.state.toUpperCase();

    showModalBottomSheet<void>(
      context: context,
      builder: (ctx) => Padding(
        padding: const EdgeInsets.fromLTRB(20, 4, 20, 26),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Text(
                  fullCode,
                  style: const TextStyle(fontFamily: 'monospace', fontSize: 18, fontWeight: FontWeight.w900),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                  decoration: BoxDecoration(
                    color: AppTheme.surfaceOf(ctx),
                    borderRadius: BorderRadius.circular(6),
                    border: Border.all(color: AppTheme.borderOf(ctx)),
                  ),
                  child: Text('P${slot.port}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
                ),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: statusCol.withValues(alpha: 0.16),
                    borderRadius: BorderRadius.circular(999),
                    border: Border.all(color: statusCol.withValues(alpha: 0.4)),
                  ),
                  child: Text(
                    statusLabel,
                    style: TextStyle(color: statusCol, fontWeight: FontWeight.w800, fontSize: 11),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            _TelemetryRow(label: 'FAT Splitter', value: '${widget.fat.code} (${widget.fat.splitRatio})'),
            if (widget.fat.ponPort != null && widget.fat.ponPort!.isNotEmpty)
              _TelemetryRow(label: 'PON Port', value: widget.fat.ponPort!),
            _TelemetryRow(
              label: 'Assigned Customer',
              value: isFree ? 'None (Port is Free)' : (slot.label ?? 'Unavailable'),
              valueColor: statusCol,
            ),
            if (slot.label != null && slot.label!.isNotEmpty && slot.label != fullCode)
              _TelemetryRow(label: 'Port Note', value: slot.label!),
            const SizedBox(height: 10),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(11),
              decoration: BoxDecoration(
                color: statusCol.withValues(alpha: 0.10),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: statusCol.withValues(alpha: 0.35)),
              ),
              child: Text(
                isFree
                    ? 'No ONT or customer is connected on drop port $fullCode.'
                    : 'Drop port $fullCode is marked ${slot.state.toUpperCase()}.',
                style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: statusCol),
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _showOccupiedSheet(FatSlot slot, String fullCode) {
    final up = slot.isUp;
    final statusCol = up ? AppTheme.emerald : AppTheme.crimson;
    final optCol = AppTheme.opticalColor(slot.rxPower);

    showModalBottomSheet<void>(
      context: context,
      builder: (ctx) => Padding(
        padding: const EdgeInsets.fromLTRB(20, 4, 20, 26),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Text(
                  fullCode,
                  style: const TextStyle(fontFamily: 'monospace', fontSize: 18, fontWeight: FontWeight.w900),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                  decoration: BoxDecoration(
                    color: AppTheme.surfaceOf(ctx),
                    borderRadius: BorderRadius.circular(6),
                    border: Border.all(color: AppTheme.borderOf(ctx)),
                  ),
                  child: Text('P${slot.port}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
                ),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: statusCol.withValues(alpha: 0.16),
                    borderRadius: BorderRadius.circular(999),
                    border: Border.all(color: statusCol.withValues(alpha: 0.4)),
                  ),
                  child: Text(
                    up ? 'ONT UP (${slot.operStatus ?? 'ONLINE'})' : 'ONT DOWN (${slot.operStatus ?? 'OFFLINE'})',
                    style: TextStyle(color: statusCol, fontWeight: FontWeight.w800, fontSize: 11),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            if (slot.subscriberId != null && widget.onOpenCustomer != null)
              InkWell(
                borderRadius: BorderRadius.circular(12),
                onTap: () {
                  Navigator.pop(ctx);
                  widget.onOpenCustomer!(slot);
                },
                child: Container(
                  padding: const EdgeInsets.all(12),
                  margin: const EdgeInsets.only(bottom: 10),
                  decoration: BoxDecoration(
                    color: AppTheme.cyan.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: AppTheme.cyan.withValues(alpha: 0.4)),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.person_rounded, color: AppTheme.cyan, size: 22),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              slot.subscriberName ?? 'Assigned Customer',
                              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                            ),
                            const Text(
                              'Tap Customer Name for Full Usage, Data Limit & Live Speed',
                              style: TextStyle(fontSize: 11, color: AppTheme.cyan, fontWeight: FontWeight.w600),
                            ),
                          ],
                        ),
                      ),
                      const Icon(Icons.arrow_forward_ios_rounded, color: AppTheme.cyan, size: 15),
                    ],
                  ),
                ),
              )
            else
              _TelemetryRow(label: 'Customer', value: slot.subscriberName ?? 'Assigned Customer'),
            if (slot.subscriberPhone != null && slot.subscriberPhone!.isNotEmpty)
              _TelemetryRow(label: 'Phone', value: slot.subscriberPhone!),
            _TelemetryRow(label: 'ONT Serial', value: slot.serialNumber ?? '—'),
            _TelemetryRow(
              label: 'Optical Rx Power',
              value: (slot.rxPower != null && slot.rxPower!.isNotEmpty) ? slot.rxPower! : 'Not measured',
              valueColor: optCol,
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (widget.loading) {
      return Container(
        padding: const EdgeInsets.symmetric(vertical: 24),
        decoration: BoxDecoration(
          color: AppTheme.cardOf(context),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AppTheme.borderOf(context)),
        ),
        child: const Center(child: CircularProgressIndicator()),
      );
    }

    final freeSlots = widget.slots.where((s) => s.state == 'free').toList();
    final usedSlots = widget.slots.where((s) => s.state != 'free').toList();
    final visibleSlots = _filter == 'free'
        ? freeSlots
        : _filter == 'used'
            ? usedSlots
            : widget.slots;

    return Container(
      decoration: BoxDecoration(
        color: AppTheme.cardOf(context),
        borderRadius: BorderRadius.circular(16),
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
                      style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${freeSlots.length} Free • ${usedSlots.length} Used / ${widget.slots.length} Total',
                      style: TextStyle(color: AppTheme.mutedOf(context), fontSize: 11.5),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                _PortFilterPill(
                  label: 'All (${widget.slots.length})',
                  active: _filter == 'all',
                  accent: AppTheme.cyan,
                  onTap: () => setState(() => _filter = 'all'),
                ),
                const SizedBox(width: 6),
                _PortFilterPill(
                  label: 'Free (${freeSlots.length})',
                  active: _filter == 'free',
                  accent: AppTheme.emerald,
                  onTap: () => setState(() => _filter = 'free'),
                ),
                const SizedBox(width: 6),
                _PortFilterPill(
                  label: 'Used (${usedSlots.length})',
                  active: _filter == 'used',
                  accent: AppTheme.indigo,
                  onTap: () => setState(() => _filter = 'used'),
                ),
              ],
            ),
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
                      'No matching drop ports in this filter.',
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
                crossAxisCount: 2,
                crossAxisSpacing: 8,
                mainAxisSpacing: 8,
                childAspectRatio: 1.56,
              ),
              itemCount: visibleSlots.length,
              itemBuilder: (context, index) {
                final slot = visibleSlots[index];
                final fullCode = slot.codeForFat(widget.fat.code);
                final isSelected = widget.selectionMode && widget.selectedPort == slot.port;
                final isFree = slot.state == 'free';
                final isFaulty = slot.state == 'faulty' || slot.state == 'reserved';
                final isOccupied = !isFree && !isFaulty;
                final up = slot.isUp;

                Color border;
                Color bg;
                Color badgeCol;
                String statusBadge;
                if (isSelected) {
                  bg = AppTheme.cyan;
                  border = AppTheme.cyan;
                  badgeCol = Colors.white;
                  statusBadge = 'SELECTED';
                } else if (isFree) {
                  bg = AppTheme.emerald.withValues(alpha: 0.08);
                  border = AppTheme.emerald.withValues(alpha: 0.45);
                  badgeCol = AppTheme.emerald;
                  statusBadge = 'FREE';
                } else if (isFaulty) {
                  bg = AppTheme.amber.withValues(alpha: 0.09);
                  border = AppTheme.amber.withValues(alpha: 0.45);
                  badgeCol = AppTheme.amber;
                  statusBadge = slot.state.toUpperCase();
                } else {
                  bg = (up ? AppTheme.indigo : AppTheme.crimson).withValues(alpha: 0.09);
                  border = (up ? AppTheme.indigo : AppTheme.crimson).withValues(alpha: 0.45);
                  badgeCol = up ? AppTheme.emerald : AppTheme.crimson;
                  statusBadge = up ? 'UP' : 'DOWN';
                }

                final titleColor = isSelected ? Colors.white : AppTheme.textOf(context);
                final mutedColor = isSelected ? Colors.white70 : AppTheme.mutedOf(context);

                return InkWell(
                  borderRadius: BorderRadius.circular(13),
                  onTap: isOccupied
                      ? () => _showOccupiedSheet(slot, fullCode)
                      : (isFree && widget.selectionMode && widget.onSelectPort != null)
                          ? () => widget.onSelectPort!(slot.port)
                          : () => _showPortInfoSheet(slot, fullCode),
                  child: AnimatedContainer(
                    duration: const Duration(milliseconds: 160),
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: bg,
                      borderRadius: BorderRadius.circular(13),
                      border: Border.all(color: border, width: isSelected ? 1.8 : 1),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                fullCode,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontFamily: 'monospace',
                                  fontWeight: FontWeight.w800,
                                  fontSize: 11.5,
                                  color: titleColor,
                                ),
                              ),
                            ),
                            const SizedBox(width: 4),
                            Text(
                              'P${slot.port}',
                              style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w700, color: mutedColor),
                            ),
                          ],
                        ),
                        if (isOccupied) ...[
                          Text(
                            slot.subscriberName ?? 'Assigned User',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: titleColor),
                          ),
                          Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                                decoration: BoxDecoration(
                                  color: badgeCol.withValues(alpha: 0.16),
                                  borderRadius: BorderRadius.circular(4),
                                ),
                                child: Text(
                                  statusBadge,
                                  style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w900, color: badgeCol),
                                ),
                              ),
                              const SizedBox(width: 5),
                              Expanded(
                                child: Text(
                                  (slot.rxPower != null && slot.rxPower!.isNotEmpty)
                                      ? slot.rxPower!
                                      : (slot.serialNumber ?? '—'),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(
                                    fontFamily: 'monospace',
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w700,
                                    color: (slot.rxPower != null && slot.rxPower!.isNotEmpty)
                                        ? AppTheme.opticalColor(slot.rxPower)
                                        : mutedColor,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ] else ...[
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                isFree ? 'Free Port' : slot.state.toUpperCase(),
                                style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: isSelected ? Colors.white : badgeCol),
                              ),
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1.5),
                                decoration: BoxDecoration(
                                  color: isSelected
                                      ? Colors.white.withValues(alpha: 0.22)
                                      : badgeCol.withValues(alpha: 0.16),
                                  borderRadius: BorderRadius.circular(5),
                                ),
                                child: Text(
                                  statusBadge,
                                  style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w900, color: badgeCol),
                                ),
                              ),
                            ],
                          ),
                          Text(
                            isFree
                                ? (widget.selectionMode ? 'Tap to select port' : 'Tap to check port')
                                : (slot.label ?? 'Unavailable'),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(fontSize: 10, color: mutedColor),
                          ),
                        ],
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

class _PortFilterPill extends StatelessWidget {
  final String label;
  final bool active;
  final Color accent;
  final VoidCallback onTap;

  const _PortFilterPill({
    required this.label,
    required this.active,
    required this.accent,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      borderRadius: BorderRadius.circular(999),
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 5),
        decoration: BoxDecoration(
          color: active ? accent.withValues(alpha: 0.16) : AppTheme.surfaceOf(context),
          borderRadius: BorderRadius.circular(999),
          border: Border.all(color: active ? accent : AppTheme.borderOf(context)),
        ),
        child: Text(
          label,
          style: TextStyle(
            color: active ? accent : AppTheme.mutedOf(context),
            fontWeight: FontWeight.w800,
            fontSize: 11,
          ),
        ),
      ),
    );
  }
}

class _TelemetryRow extends StatelessWidget {
  final String label;
  final String value;
  final Color? valueColor;

  const _TelemetryRow({required this.label, required this.value, this.valueColor});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context))),
          Text(
            value,
            style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: valueColor),
          ),
        ],
      ),
    );
  }
}
