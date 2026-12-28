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
              Text(
                title.toUpperCase(),
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  letterSpacing: 1.05,
                  color: AppTheme.mutedOf(context),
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

class StatusPill extends StatelessWidget {
  final String label;
  final Color color;
  final IconData? icon;

  const StatusPill({
    super.key,
    required this.label,
    required this.color,
    this.icon,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = AppTheme.isDark(context);
    final fgColor = isDark
        ? (Color.lerp(color, Colors.white, 0.52) ?? Colors.white)
        : (Color.lerp(color, Colors.black, 0.30) ?? color);
    final bgColor = isDark
        ? color.withValues(alpha: 0.20)
        : (Color.lerp(color, Colors.white, 0.87) ?? color.withValues(alpha: 0.14));

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4.5),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: color.withValues(alpha: isDark ? 0.42 : 0.34)),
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
