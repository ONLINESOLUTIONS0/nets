import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';

class TactileCard extends StatelessWidget {
  final Widget child;
  final EdgeInsetsGeometry padding;
  final EdgeInsetsGeometry? margin;
  final Color? borderColor;
  final Color? backgroundColor;
  final Gradient? gradient;
  final VoidCallback? onTap;

  const TactileCard({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(15),
    this.margin,
    this.borderColor,
    this.backgroundColor,
    this.gradient,
    this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final box = Container(
      margin: margin,
      decoration: BoxDecoration(
        color: gradient == null ? (backgroundColor ?? AppTheme.cardOf(context)) : null,
        gradient: gradient,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: borderColor ?? AppTheme.borderOf(context)),
        boxShadow: AppTheme.cardShadow(context),
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(20),
        child: InkWell(
          borderRadius: BorderRadius.circular(20),
          onTap: onTap,
          child: Padding(padding: padding, child: child),
        ),
      ),
    );
    return box;
  }
}

class SectionEyebrow extends StatelessWidget {
  final String title;
  final String? badge;
  final Color? badgeColor;
  final Widget? trailing;

  const SectionEyebrow({
    super.key,
    required this.title,
    this.badge,
    this.badgeColor,
    this.trailing,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Row(
            children: [
              Container(
                width: 3,
                height: 12,
                margin: const EdgeInsets.only(right: 7),
                decoration: BoxDecoration(
                  color: badgeColor ?? AppTheme.cyan,
                  borderRadius: BorderRadius.circular(99),
                ),
              ),
              Flexible(
                child: Text(
                  title.toUpperCase(),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.75,
                    color: AppTheme.mutedOf(context),
                  ),
                ),
              ),
              if (badge != null) ...[
                const SizedBox(width: 8),
                StatusPill(label: badge!, color: badgeColor ?? AppTheme.cyan),
              ],
            ],
          ),
        ),
        ?trailing,
      ],
    );
  }
}

class LiveStatusBadge extends StatelessWidget {
  final String status;
  final bool onDark;
  final String? prefix;

  const LiveStatusBadge({
    super.key,
    required this.status,
    this.onDark = false,
    this.prefix,
  });

  @override
  Widget build(BuildContext context) {
    final norm = status.trim().toLowerCase();
    final isOnline = norm == 'online' || norm == 'available' || norm == 'connected';
    final isSyncing = norm == 'syncing';
    final isAmber = norm == 'rebooting' ||
        isSyncing ||
        norm == 'retry' ||
        norm == 'power_high' ||
        norm == 'weak_signal';
    final darkMode = onDark || AppTheme.isDark(context);
    final baseColor = isOnline
        ? AppTheme.emerald
        : (isAmber ? AppTheme.amber : AppTheme.crimson);
    final fgColor = darkMode
        ? (isOnline ? const Color(0xFF6EE7B7) : (isAmber ? const Color(0xFFFCD34D) : const Color(0xFFFCA5A5)))
        : (Color.lerp(baseColor, Colors.black, 0.28) ?? baseColor);
    final bgColor = darkMode
        ? baseColor.withValues(alpha: 0.22)
        : (Color.lerp(baseColor, Colors.white, 0.87) ?? baseColor.withValues(alpha: 0.14));
    final coreLabel = switch (norm) {
      'online' || 'connected' => 'ONLINE',
      'available' => 'AVAILABLE',
      'rebooting' => 'REBOOTING',
      'syncing' => 'SYNCING',
      'retry' => 'RETRY',
      'los' || 'fiber_los' => 'FIBER LOS',
      'power_fail' || 'dying_gasp' || 'power_issue' => 'POWER ISSUE',
      'power_high' || 'weak_signal' => 'POWER HIGH',
      'ap_offline' => 'AP OFFLINE',
      'unlinked' => 'UNLINKED',
      _ => 'OFFLINE',
    };
    final label = (prefix != null && prefix!.trim().isNotEmpty)
        ? '${prefix!.trim().toUpperCase()}: $coreLabel'
        : coreLabel;

    return AnimatedContainer(
      duration: const Duration(milliseconds: 260),
      curve: Curves.easeOutCubic,
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: baseColor.withValues(alpha: darkMode ? 0.48 : 0.35)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 7.5,
            height: 7.5,
            decoration: BoxDecoration(
              color: darkMode ? fgColor : baseColor,
              shape: BoxShape.circle,
            ),
          ),
          const SizedBox(width: 6),
          Text(
            label,
            style: TextStyle(
              color: fgColor,
              fontWeight: FontWeight.w800,
              fontSize: 10.5,
              letterSpacing: 0.5,
            ),
          ),
        ],
      ),
    );
  }
}

class SmoothReveal extends StatelessWidget {
  final Widget child;
  final Duration duration;
  final double offsetY;

  const SmoothReveal({
    super.key,
    required this.child,
    this.duration = const Duration(milliseconds: 280),
    this.offsetY = 10,
  });

  @override
  Widget build(BuildContext context) {
    return TweenAnimationBuilder<double>(
      tween: Tween<double>(begin: 0.0, end: 1.0),
      duration: duration,
      curve: Curves.easeOutCubic,
      child: child,
      builder: (context, t, childWidget) {
        return Opacity(
          opacity: t,
          child: Transform.translate(
            offset: Offset(0, (1.0 - t) * offsetY),
            child: childWidget,
          ),
        );
      },
    );
  }
}

class StatusPill extends StatelessWidget {
  final String label;
  final Color color;
  final IconData? icon;
  final bool onDark;

  const StatusPill({
    super.key,
    required this.label,
    required this.color,
    this.icon,
    this.onDark = false,
  });

  @override
  Widget build(BuildContext context) {
    final darkMode = onDark || AppTheme.isDark(context);
    final fgColor = darkMode
        ? (Color.lerp(color, Colors.white, 0.55) ?? Colors.white)
        : (Color.lerp(color, Colors.black, 0.30) ?? color);
    final bgColor = darkMode
        ? color.withValues(alpha: 0.20)
        : (Color.lerp(color, Colors.white, 0.87) ?? color.withValues(alpha: 0.12));

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4.5),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: color.withValues(alpha: darkMode ? 0.42 : 0.34)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon != null) ...[
            Icon(icon, size: 12, color: fgColor),
            const SizedBox(width: 4),
          ],
          Text(
            label,
            style: TextStyle(
              color: fgColor,
              fontWeight: FontWeight.w700,
              fontSize: 11,
            ),
          ),
        ],
      ),
    );
  }
}

/// Strictly two physical Connection Technologies: Optical Fiber or Wireless.
class ConnectionTechToggle extends StatelessWidget {
  final String selected;
  final ValueChanged<String> onChanged;
  final bool compact;

  const ConnectionTechToggle({
    super.key,
    required this.selected,
    required this.onChanged,
    this.compact = false,
  });

  @override
  Widget build(BuildContext context) {
    final normalized = selected == 'Wireless' ? 'Wireless' : 'Optical Fiber';
    return Row(
      children: [
        Expanded(
          child: _TechTile(
            title: 'Optical Fiber',
            subtitle: 'FTTH • OLT & FAT',
            icon: Icons.settings_input_component_rounded,
            active: normalized == 'Optical Fiber',
            accent: AppTheme.cyan,
            compact: compact,
            onTap: () => onChanged('Optical Fiber'),
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: _TechTile(
            title: 'Wireless',
            subtitle: 'AirFiber • Tower AP',
            icon: Icons.cell_tower_rounded,
            active: normalized == 'Wireless',
            accent: AppTheme.indigo,
            compact: compact,
            onTap: () => onChanged('Wireless'),
          ),
        ),
      ],
    );
  }
}

class _TechTile extends StatelessWidget {
  final String title;
  final String subtitle;
  final IconData icon;
  final bool active;
  final Color accent;
  final bool compact;
  final VoidCallback onTap;

  const _TechTile({
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.active,
    required this.accent,
    required this.compact,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        padding: EdgeInsets.symmetric(horizontal: 12, vertical: compact ? 10 : 13),
        decoration: BoxDecoration(
          gradient: active
              ? LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [accent.withValues(alpha: 0.22), accent.withValues(alpha: 0.09)],
                )
              : null,
          color: active ? null : AppTheme.cardOf(context),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
            color: active ? accent : AppTheme.borderOf(context),
            width: active ? 1.5 : 1,
          ),
        ),
        child: Row(
          children: [
            Container(
              padding: EdgeInsets.all(compact ? 7 : 9),
              decoration: BoxDecoration(
                color: active ? accent : accent.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(11),
              ),
              child: Icon(icon, size: compact ? 18 : 20, color: active ? Colors.white : accent),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: compact ? 13 : 13.5,
                      color: active ? AppTheme.textOf(context) : AppTheme.textOf(context).withValues(alpha: 0.85),
                    ),
                  ),
                  if (!compact) ...[
                    const SizedBox(height: 1),
                    Text(
                      subtitle,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontSize: 10.5, color: AppTheme.mutedOf(context)),
                    ),
                  ],
                ],
              ),
            ),
            if (active) Icon(Icons.check_circle_rounded, color: accent, size: 17),
          ],
        ),
      ),
    );
  }
}

class SectionOptionItem {
  final Key? key;
  final String label;
  final IconData icon;
  final Color color;
  final bool selected;
  final String? badge;
  final VoidCallback onTap;

  const SectionOptionItem({
    this.key,
    required this.label,
    required this.icon,
    required this.color,
    this.selected = false,
    this.badge,
    required this.onTap,
  });
}

/// Reusable horizontal quick-option strip for section-wise actions across all tabs.
class SectionOptionStrip extends StatelessWidget {
  final List<SectionOptionItem> items;

  const SectionOptionStrip({super.key, required this.items});

  @override
  Widget build(BuildContext context) {
    final isDark = AppTheme.isDark(context);
    return SizedBox(
      height: 36,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: items.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (ctx, i) {
          final item = items[i];
          final active = item.selected;
          final fg = active
              ? Colors.white
              : (isDark ? item.color : (Color.lerp(item.color, Colors.black, 0.24) ?? item.color));
          return Material(
            key: item.key,
            color: active ? item.color : AppTheme.cardOf(context),
            borderRadius: BorderRadius.circular(999),
            child: InkWell(
              borderRadius: BorderRadius.circular(999),
              onTap: item.onTap,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 6),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(999),
                  border: Border.all(
                    color: active ? item.color : item.color.withValues(alpha: isDark ? 0.35 : 0.28),
                  ),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(item.icon, size: 15, color: fg),
                    const SizedBox(width: 6),
                    Text(
                      item.label,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: active ? Colors.white : AppTheme.textOf(context),
                      ),
                    ),
                    if (item.badge != null && item.badge!.isNotEmpty) ...[
                      const SizedBox(width: 6),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                        decoration: BoxDecoration(
                          color: active
                              ? Colors.white.withValues(alpha: 0.24)
                              : item.color.withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Text(
                          item.badge!,
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.w800,
                            color: active ? Colors.white : fg,
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}
