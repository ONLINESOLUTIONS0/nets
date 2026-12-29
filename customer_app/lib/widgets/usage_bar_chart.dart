import 'dart:math' as math;
import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';

class UsageBarChart extends StatelessWidget {
  final List<String> labels;
  final List<double> downloadGb;
  final List<double> uploadGb;
  final double height;
  final bool showLegend;

  const UsageBarChart({
    super.key,
    required this.labels,
    required this.downloadGb,
    required this.uploadGb,
    this.height = 175,
    this.showLegend = true,
  });

  @override
  Widget build(BuildContext context) {
    final count = labels.length;
    if (count == 0) {
      return SizedBox(
        height: height,
        child: Center(
          child: Text(
            'No usage activity recorded yet for this period.',
            style: TextStyle(fontSize: 12.5, color: AppTheme.mutedOf(context)),
          ),
        ),
      );
    }

    double maxVal = 0.25;
    for (var i = 0; i < count; i++) {
      final dl = i < downloadGb.length ? downloadGb[i] : 0.0;
      final ul = i < uploadGb.length ? uploadGb[i] : 0.0;
      maxVal = math.max(maxVal, math.max(dl, ul));
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (showLegend) ...[
          Wrap(
            spacing: 12,
            runSpacing: 6,
            crossAxisAlignment: WrapCrossAlignment.center,
            alignment: WrapAlignment.spaceBetween,
            children: [
              const _LegendDot(color: AppTheme.cyan, label: 'Download (GB)'),
              const _LegendDot(color: AppTheme.indigo, label: 'Upload (GB)'),
              Text(
                'Peak ${maxVal.toStringAsFixed(1)} GB',
                style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppTheme.mutedOf(context)),
              ),
            ],
          ),
          const SizedBox(height: 10),
        ],
        SizedBox(
          height: height,
          child: LayoutBuilder(
            builder: (context, constraints) {
              return Row(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: List.generate(count, (i) {
                  final dl = i < downloadGb.length ? downloadGb[i] : 0.0;
                  final ul = i < uploadGb.length ? uploadGb[i] : 0.0;
                  final dlFrac = (dl / maxVal).clamp(0.03, 1.0);
                  final ulFrac = (ul / maxVal).clamp(0.02, 1.0);
                  final barMaxH = height - 28;
                  return Expanded(
                    child: Tooltip(
                      message: '${labels[i]}\n↓ ${dl.toStringAsFixed(2)} GB\n↑ ${ul.toStringAsFixed(2)} GB',
                      child: Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 2),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.end,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              crossAxisAlignment: CrossAxisAlignment.end,
                              children: [
                                Flexible(
                                  child: Container(
                                    width: count > 12 ? 5 : 9,
                                    height: math.max(3, barMaxH * dlFrac),
                                    decoration: BoxDecoration(
                                      gradient: const LinearGradient(
                                        begin: Alignment.topCenter,
                                        end: Alignment.bottomCenter,
                                        colors: [AppTheme.cyan, Color(0xFF0284C7)],
                                      ),
                                      borderRadius: BorderRadius.circular(4),
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 2),
                                Flexible(
                                  child: Container(
                                    width: count > 12 ? 4 : 7,
                                    height: math.max(2, barMaxH * ulFrac),
                                    decoration: BoxDecoration(
                                      color: AppTheme.indigo.withValues(alpha: 0.85),
                                      borderRadius: BorderRadius.circular(4),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 6),
                            Text(
                              labels[i],
                              maxLines: 1,
                              overflow: TextOverflow.clip,
                              style: TextStyle(
                                fontSize: count > 10 ? 9 : 10.5,
                                fontWeight: FontWeight.w700,
                                color: AppTheme.mutedOf(context),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  );
                }),
              );
            },
          ),
        ),
      ],
    );
  }
}

class _LegendDot extends StatelessWidget {
  final Color color;
  final String label;
  const _LegendDot({required this.color, required this.label});

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 8,
          height: 8,
          decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(3)),
        ),
        const SizedBox(width: 5),
        Flexible(
          child: Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppTheme.mutedOf(context)),
          ),
        ),
      ],
    );
  }
}
