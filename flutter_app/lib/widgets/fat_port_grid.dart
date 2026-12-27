import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/engineer_models.dart';

class FatPortGrid extends StatefulWidget {
  final FatBox fat;
  final List<FatSlot> slots;
  final int? selectedPort;
  final bool loading;
  final bool selectionMode;
  final bool rowLayout;
  final ValueChanged<int>? onSelectPort;
  final ValueChanged<FatSlot>? onOpenCustomer;
  final Future<void> Function(FatSlot slot)? onLinkCustomer;
  final bool defaultFreeOnly;

  const FatPortGrid({
    super.key,
    required this.fat,
    required this.slots,
    this.selectedPort,
    this.onSelectPort,
    this.onOpenCustomer,
    this.onLinkCustomer,
    this.loading = false,
    this.selectionMode = true,
    this.rowLayout = false,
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

  Color _downStatusColor(FatSlot slot) {
    if (slot.isUp) return AppTheme.emerald;
    final code = slot.resolvedStatusCode;
    if (code == 'DOWN_GASP' || code == 'DOWN_INACT') return AppTheme.amber;
    if (code == 'DOWN_DISABLED') return Colors.blueGrey;
    return AppTheme.crimson;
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
    final statusCol = _downStatusColor(slot);
    final optCol = AppTheme.opticalColor(slot.rxPower);
    final statusTitle = up
        ? 'ONT UP (${slot.operStatus ?? 'ONLINE'})'
        : slot.resolvedStatusLabel.toUpperCase();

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
                    statusTitle,
                    style: TextStyle(color: statusCol, fontWeight: FontWeight.w800, fontSize: 10.5),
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
            else ...[
              Container(
                padding: const EdgeInsets.all(11),
                margin: const EdgeInsets.only(bottom: 10),
                decoration: BoxDecoration(
                  color: AppTheme.amber.withValues(alpha: 0.10),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: AppTheme.amber.withValues(alpha: 0.4)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Row(
                      children: [
                        const Icon(Icons.link_off_rounded, color: AppTheme.amber, size: 19),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            slot.subscriberName?.isNotEmpty == true
                                ? '${slot.subscriberName!} (Customer billing account not linked)'
                                : 'ONT ${slot.serialNumber ?? 'Unknown'} — No customer linked yet',
                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: AppTheme.amber),
                          ),
                        ),
                      ],
                    ),
                    if (slot.onuId != null && widget.onLinkCustomer != null) ...[
                      const SizedBox(height: 10),
                      ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(backgroundColor: AppTheme.cyan),
                        onPressed: () {
                          Navigator.pop(ctx);
                          widget.onLinkCustomer!(slot);
                        },
                        icon: const Icon(Icons.person_add_alt_1_rounded, size: 18),
                        label: const Text('Link Customer to this Port'),
                      ),
                    ],
                  ],
                ),
              ),
            ],
            if (slot.subscriberPhone != null && slot.subscriberPhone!.isNotEmpty)
              _TelemetryRow(label: 'Phone', value: slot.subscriberPhone!),
            _TelemetryRow(label: 'ONT Serial', value: slot.serialNumber ?? '—'),
            if (slot.ponPort != null || slot.ontId != null)
              _TelemetryRow(
                label: 'OLT Mapping',
                value: '${slot.ponPort ?? widget.fat.ponPort ?? 'PON'}${slot.ontId != null ? ' • ONT #${slot.ontId}' : ''}',
                valueColor: AppTheme.cyan,
              ),
            if (slot.onuModel != null && slot.onuModel!.isNotEmpty)
              _TelemetryRow(label: 'ONT Model', value: slot.onuModel!),
            _TelemetryRow(
              label: 'Optical Rx Power',
              value: (slot.rxPower != null && slot.rxPower!.isNotEmpty) ? slot.rxPower! : 'Not measured',
              valueColor: optCol,
            ),
            if (slot.txPower != null && slot.txPower!.isNotEmpty && slot.txPower != 'N/A')
              _TelemetryRow(label: 'ONT Tx Power', value: slot.txPower!),
            if (!up && slot.offlineReason != null && slot.offlineReason!.isNotEmpty)
              _TelemetryRow(label: 'Down Reason', value: slot.offlineReason!, valueColor: statusCol),
            if (slot.statusDuration != null && slot.statusDuration!.isNotEmpty)
              _TelemetryRow(
                label: up ? 'Uptime' : 'Downtime',
                value: slot.statusDuration!,
                valueColor: statusCol,
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildRowItem(BuildContext context, FatSlot slot, String fullCode) {
    final isSelected = widget.selectionMode && widget.selectedPort == slot.port;
    final isFree = slot.state == 'free';
    final isFaulty = slot.state == 'faulty' || slot.state == 'reserved';
    final isOccupied = !isFree && !isFaulty;
    final up = slot.isUp;

    final Color badgeCol;
    final Color borderCol;
    final Color bgCol;
    final String statusBadge;

    if (isSelected) {
      bgCol = AppTheme.cyan.withValues(alpha: 0.16);
      borderCol = AppTheme.cyan;
      badgeCol = AppTheme.cyan;
      statusBadge = 'SELECTED';
    } else if (isFree) {
      bgCol = AppTheme.emerald.withValues(alpha: 0.06);
      borderCol = AppTheme.emerald.withValues(alpha: 0.36);
      badgeCol = AppTheme.emerald;
      statusBadge = 'FREE';
    } else if (isFaulty) {
      bgCol = AppTheme.amber.withValues(alpha: 0.09);
      borderCol = AppTheme.amber.withValues(alpha: 0.42);
      badgeCol = AppTheme.amber;
      statusBadge = slot.state.toUpperCase();
    } else {
      badgeCol = _downStatusColor(slot);
      bgCol = badgeCol.withValues(alpha: 0.07);
      borderCol = badgeCol.withValues(alpha: 0.42);
      statusBadge = slot.shortBadge;
    }

    final displayPrimaryName = isOccupied
        ? (slot.subscriberName != null && slot.subscriberName!.trim().isNotEmpty
            ? slot.subscriberName!
            : 'ONT ${slot.serialNumber ?? 'Unlinked'} (Tap to Link Customer)')
        : (isFree ? 'Free Port' : slot.state.toUpperCase());

    return InkWell(
      borderRadius: BorderRadius.circular(14),
      onTap: isOccupied
          ? () => _showOccupiedSheet(slot, fullCode)
          : (isFree && widget.selectionMode && widget.onSelectPort != null)
              ? () => widget.onSelectPort!(slot.port)
              : () => _showPortInfoSheet(slot, fullCode),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
        decoration: BoxDecoration(
          color: bgCol,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: borderCol, width: isSelected ? 1.8 : 1.1),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            // Port code & number pill
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 7),
              decoration: BoxDecoration(
                color: badgeCol.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    'P${slot.port}',
                    style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w900, color: badgeCol),
                  ),
                  Text(
                    fullCode,
                    style: TextStyle(
                      fontFamily: 'monospace',
                      fontSize: 9.5,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.mutedOf(context),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 11),
            // Customer name, serial, reason & downtime
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    displayPrimaryName,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w800,
                      color: (isOccupied && slot.subscriberId == null && slot.subscriberName == null)
                          ? AppTheme.amber
                          : AppTheme.textOf(context),
                    ),
                  ),
                  const SizedBox(height: 2),
                  if (isOccupied) ...[
                    Text(
                      '${slot.serialNumber ?? '—'}'
                      '${slot.ponPort != null ? ' • ${slot.ponPort}${slot.ontId != null ? ' #${slot.ontId}' : ''}' : ''}'
                      '${slot.subscriberPhone != null && slot.subscriberPhone!.isNotEmpty ? ' • ${slot.subscriberPhone}' : ''}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontFamily: 'monospace', fontSize: 11, color: AppTheme.mutedOf(context)),
                    ),
                    const SizedBox(height: 3),
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            up
                                ? (slot.statusDuration ?? 'Online')
                                : '${slot.resolvedStatusLabel}${slot.statusDuration != null ? ' • ${slot.statusDuration}' : ''}',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                              color: badgeCol,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ] else
                    Text(
                      isFree
                          ? 'No customer connected • Tap to inspect'
                          : (slot.label ?? 'Port marked ${slot.state}'),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontSize: 11.5, color: AppTheme.mutedOf(context)),
                    ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            // Right status & optical power column
            Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: badgeCol.withValues(alpha: 0.16),
                    borderRadius: BorderRadius.circular(999),
                    border: Border.all(color: badgeCol.withValues(alpha: 0.35)),
                  ),
                  child: Text(
                    statusBadge,
                    style: TextStyle(fontSize: 10, fontWeight: FontWeight.w900, color: badgeCol),
                  ),
                ),
                if (isOccupied) ...[
                  const SizedBox(height: 4),
                  Text(
                    (slot.rxPower != null && slot.rxPower!.isNotEmpty) ? slot.rxPower! : 'Rx N/A',
                    style: TextStyle(
                      fontFamily: 'monospace',
                      fontSize: 11.5,
                      fontWeight: FontWeight.w800,
                      color: (slot.rxPower != null && slot.rxPower!.isNotEmpty)
                          ? AppTheme.opticalColor(slot.rxPower)
                          : AppTheme.mutedOf(context),
                    ),
                  ),
                ],
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildGridTile(BuildContext context, FatSlot slot, String fullCode) {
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
      badgeCol = _downStatusColor(slot);
      bg = (up ? AppTheme.indigo : badgeCol).withValues(alpha: 0.09);
      border = (up ? AppTheme.indigo : badgeCol).withValues(alpha: 0.45);
      statusBadge = slot.shortBadge;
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
                slot.subscriberName ?? slot.serialNumber ?? 'ONT Connected',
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
                      style: TextStyle(fontSize: 9, fontWeight: FontWeight.w900, color: badgeCol),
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
          else if (widget.rowLayout)
            ListView.separated(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: visibleSlots.length,
              separatorBuilder: (_, _) => const SizedBox(height: 8),
              itemBuilder: (context, index) {
                final slot = visibleSlots[index];
                return _buildRowItem(context, slot, slot.codeForFat(widget.fat.code));
              },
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
                return _buildGridTile(context, slot, slot.codeForFat(widget.fat.code));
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
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.end,
              style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: valueColor),
            ),
          ),
        ],
      ),
    );
  }
}
