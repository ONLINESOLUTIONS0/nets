import 'dart:math' as math;
import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/customer_models.dart';

/// Precision segmented radial + digital cockpit speedometer dial for Download & Upload speeds.
class CarSpeedometerGauge extends StatelessWidget {
  final String title;
  final double valueMbps;
  final int valueBps;
  final double maxScaleMbps;
  final List<Color> gradientColors;
  final IconData icon;
  final bool darkSurface;
  final bool isActive;
  final bool animateFast;
  final double dialHeight;

  const CarSpeedometerGauge({
    super.key,
    required this.title,
    required this.valueMbps,
    this.valueBps = 0,
    this.maxScaleMbps = 100,
    required this.gradientColors,
    required this.icon,
    this.darkSurface = false,
    this.isActive = false,
    this.animateFast = false,
    this.dialHeight = 142,
  });

  double _effectiveScaleMax(double current) {
    final base = maxScaleMbps > 0 ? maxScaleMbps : 100.0;
    if (current <= base) return base;
    // Snap upward to a clean step (nearest 25/50/100) so dial ticks stay readable.
    final step = base >= 200 ? 100.0 : (base >= 50 ? 25.0 : 10.0);
    return ((current * 1.18) / step).ceil() * step;
  }

  @override
  Widget build(BuildContext context) {
    final effectiveMbps = valueBps > 0 && valueMbps <= 0
        ? (valueBps / 1000000.0)
        : valueMbps;
    final scaleMax = _effectiveScaleMax(effectiveMbps);
    final fraction = (effectiveMbps / scaleMax).clamp(0.0, 1.0);
    final pct = (fraction * 100).round();
    final formatted = CustomerSpeedData.formatRate(valueMbps, valueBps);
    final parts = formatted.split(' ');
    final numText = parts.isNotEmpty ? parts.first : '0';
    final unitText = parts.length > 1 ? parts.last : 'Mbps';

    final effectiveDark = darkSurface || AppTheme.isDark(context);
    final boxGradient = effectiveDark
        ? const LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [Color(0xFF0C1426), Color(0xFF111C33)],
          )
        : const LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [Color(0xFFFFFFFF), Color(0xFFF1F5F9)],
          );
    final boxBorder = isActive
        ? gradientColors.first.withValues(alpha: 0.78)
        : (effectiveDark ? Colors.white.withValues(alpha: 0.14) : const Color(0xFFCBD5E1));
    final numColor = effectiveDark ? Colors.white : const Color(0xFF09090B);
    final titleColor = effectiveDark ? Colors.white.withValues(alpha: 0.88) : const Color(0xFF1E293B);
    final unitColor = effectiveDark
        ? gradientColors.first
        : (Color.lerp(gradientColors.first, Colors.black, 0.25) ?? gradientColors.first);

    return AnimatedContainer(
      duration: const Duration(milliseconds: 220),
      padding: const EdgeInsets.fromLTRB(10, 11, 10, 10),
      decoration: BoxDecoration(
        gradient: boxGradient,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: boxBorder, width: isActive ? 1.5 : 1.0),
        boxShadow: isActive
            ? [
                BoxShadow(
                  color: gradientColors.first.withValues(alpha: 0.24),
                  blurRadius: 16,
                  offset: const Offset(0, 4),
                ),
              ]
            : null,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(4),
                      decoration: BoxDecoration(
                        color: unitColor.withValues(alpha: effectiveDark ? 0.18 : 0.12),
                        borderRadius: BorderRadius.circular(7),
                      ),
                      child: Icon(icon, size: 12, color: unitColor),
                    ),
                    const SizedBox(width: 6),
                    Flexible(
                      child: Text(
                        title.toUpperCase(),
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          color: titleColor,
                          fontSize: 10.5,
                          fontWeight: FontWeight.w800,
                          letterSpacing: 0.7,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(
                  color: (isActive ? gradientColors.last : unitColor)
                      .withValues(alpha: effectiveDark ? 0.16 : 0.10),
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  '$pct%',
                  style: TextStyle(
                    color: unitColor,
                    fontSize: 9.5,
                    fontWeight: FontWeight.w800,
                    fontFeatures: const [FontFeature.tabularFigures()],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          LayoutBuilder(
            builder: (context, constraints) {
              final maxW = constraints.hasBoundedWidth && constraints.maxWidth.isFinite
                  ? constraints.maxWidth
                  : dialHeight + 18;
              final w = math.min(dialHeight + 18, maxW);
              final h = w < dialHeight ? w * 0.92 : dialHeight;
              return SizedBox(
                height: h,
                width: w,
                child: TweenAnimationBuilder<double>(
              tween: Tween<double>(begin: 0, end: fraction),
              duration: Duration(milliseconds: animateFast ? 150 : 560),
              curve: Curves.easeOutCubic,
              builder: (context, animFraction, _) {
                return CustomPaint(
                  painter: _ModernTelemetryDialPainter(
                    fraction: animFraction,
                    gradientColors: gradientColors,
                    scaleMax: scaleMax,
                    darkSurface: effectiveDark,
                    isActive: isActive,
                  ),
                  child: Align(
                    alignment: const Alignment(0, 0.76),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        FittedBox(
                          fit: BoxFit.scaleDown,
                          child: Text(
                            numText,
                            style: TextStyle(
                              color: numColor,
                              fontWeight: FontWeight.w900,
                              fontSize: 21,
                              height: 1.0,
                              letterSpacing: -0.6,
                              fontFeatures: const [FontFeature.tabularFigures()],
                            ),
                          ),
                        ),
                        const SizedBox(height: 3),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 1.5),
                          decoration: BoxDecoration(
                            color: unitColor.withValues(alpha: effectiveDark ? 0.16 : 0.10),
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            unitText,
                            style: TextStyle(
                              color: unitColor,
                              fontWeight: FontWeight.w800,
                              fontSize: 9.5,
                              letterSpacing: 0.3,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          );
            },
          ),
        ],
      ),
    );
  }
}

class _ModernTelemetryDialPainter extends CustomPainter {
  final double fraction;
  final List<Color> gradientColors;
  final double scaleMax;
  final bool darkSurface;
  final bool isActive;

  const _ModernTelemetryDialPainter({
    required this.fraction,
    required this.gradientColors,
    required this.scaleMax,
    required this.darkSurface,
    required this.isActive,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height * 0.56);
    final radius = math.min(size.width, size.height) * 0.45;
    const startAngle = math.pi * 0.82;
    const sweepTotal = math.pi * 1.36;

    // Subtle radial dial well
    final plateRect = Rect.fromCircle(center: center, radius: radius);
    final platePaint = Paint()
      ..shader = RadialGradient(
        colors: darkSurface
            ? [const Color(0xFF1A2744).withValues(alpha: 0.72), const Color(0xFF0A101E).withValues(alpha: 0.92)]
            : [const Color(0xFFFFFFFF), const Color(0xFFE2E8F0).withValues(alpha: 0.55)],
      ).createShader(plateRect);
    canvas.drawCircle(center, radius, platePaint);

    // Outer precision chrome bezel
    final outerBezel = Paint()
      ..color = darkSurface ? Colors.white.withValues(alpha: 0.15) : const Color(0xFFCBD5E1)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.2;
    canvas.drawCircle(center, radius, outerBezel);

    // Background gauge track
    final trackRadius = radius - 8.5;
    final trackRect = Rect.fromCircle(center: center, radius: trackRadius);
    final trackPaint = Paint()
      ..color = darkSurface ? Colors.white.withValues(alpha: 0.10) : const Color(0xFFE2E8F0)
      ..style = PaintingStyle.stroke
      ..strokeCap = StrokeCap.round
      ..strokeWidth = 9.0;
    canvas.drawArc(trackRect, startAngle, sweepTotal, false, trackPaint);

    // Segmented luminous active arc + glowing tip orb
    final clampedFrac = fraction.clamp(0.0, 1.0);
    if (clampedFrac > 0.004) {
      final activeSweep = sweepTotal * clampedFrac;
      final glowPaint = Paint()
        ..color = gradientColors.first.withValues(alpha: isActive ? 0.42 : 0.25)
        ..style = PaintingStyle.stroke
        ..strokeCap = StrokeCap.round
        ..strokeWidth = 15
        ..maskFilter = const MaskFilter.blur(BlurStyle.normal, 6);
      canvas.drawArc(trackRect, startAngle, activeSweep, false, glowPaint);

      final sweepShader = SweepGradient(
        startAngle: startAngle,
        endAngle: startAngle + sweepTotal,
        colors: gradientColors,
      );
      final activePaint = Paint()
        ..shader = sweepShader.createShader(trackRect)
        ..style = PaintingStyle.stroke
        ..strokeCap = StrokeCap.round
        ..strokeWidth = 9.0;
      canvas.drawArc(trackRect, startAngle, activeSweep, false, activePaint);

      // Luminous leading tip dot on arc
      final tipAngle = startAngle + activeSweep;
      final tipDot = Offset(
        center.dx + math.cos(tipAngle) * trackRadius,
        center.dy + math.sin(tipAngle) * trackRadius,
      );
      canvas.drawCircle(tipDot, 3.6, Paint()..color = Colors.white);
      canvas.drawCircle(
        tipDot,
        6.5,
        Paint()..color = gradientColors.last.withValues(alpha: 0.35),
      );
    }

    // 32 radial segmented tick marks
    const totalTicks = 32;
    for (var i = 0; i <= totalTicks; i++) {
      final t = i / totalTicks;
      final angle = startAngle + sweepTotal * t;
      final isMajor = i % 8 == 0;
      final innerR = radius - (isMajor ? 22.5 : 17.5);
      final outerR = radius - 14.2;
      final lit = t <= clampedFrac;
      final tickColor = lit
          ? Color.lerp(gradientColors.first, gradientColors.last, t)!
          : (darkSurface
              ? Colors.white.withValues(alpha: isMajor ? 0.46 : 0.18)
              : const Color(0xFF94A3B8).withValues(alpha: isMajor ? 0.85 : 0.48));
      final tickPaint = Paint()
        ..color = tickColor
        ..strokeWidth = isMajor ? 2.1 : 1.05
        ..strokeCap = StrokeCap.round;

      final p1 = Offset(center.dx + math.cos(angle) * innerR, center.dy + math.sin(angle) * innerR);
      final p2 = Offset(center.dx + math.cos(angle) * outerR, center.dy + math.sin(angle) * outerR);
      canvas.drawLine(p1, p2, tickPaint);

      // Draw crisp min/mid/max scale numerals on cardinal ticks (0, 50%, 100%)
      if (i == 0 || i == 16 || i == 32) {
        final labelVal = (scaleMax * t).round().toString();
        final tp = TextPainter(
          text: TextSpan(
            text: labelVal,
            style: TextStyle(
              color: darkSurface ? Colors.white.withValues(alpha: 0.56) : const Color(0xFF64748B),
              fontSize: 8.2,
              fontWeight: FontWeight.w700,
              fontFeatures: const [FontFeature.tabularFigures()],
            ),
          ),
          textDirection: TextDirection.ltr,
        )..layout();
        final labelR = radius - 29.0;
        final pos = Offset(
          center.dx + math.cos(angle) * labelR - tp.width / 2,
          center.dy + math.sin(angle) * labelR - tp.height / 2,
        );
        tp.paint(canvas, pos);
      }
    }

    // Razor laser needle with counterweight & machined center hub
    final needleAngle = startAngle + sweepTotal * clampedFrac;
    final needleLen = radius - 16.0;
    final tip = Offset(
      center.dx + math.cos(needleAngle) * needleLen,
      center.dy + math.sin(needleAngle) * needleLen,
    );
    final tail = Offset(
      center.dx - math.cos(needleAngle) * 10.5,
      center.dy - math.sin(needleAngle) * 10.5,
    );
    final perpAngle = needleAngle + math.pi / 2;
    final leftBase = Offset(center.dx + math.cos(perpAngle) * 2.5, center.dy + math.sin(perpAngle) * 2.5);
    final rightBase = Offset(center.dx - math.cos(perpAngle) * 2.5, center.dy - math.sin(perpAngle) * 2.5);

    final needlePath = Path()
      ..moveTo(tip.dx, tip.dy)
      ..lineTo(leftBase.dx, leftBase.dy)
      ..lineTo(tail.dx, tail.dy)
      ..lineTo(rightBase.dx, rightBase.dy)
      ..close();

    final needleColor = clampedFrac >= 0.85 ? AppTheme.amber : gradientColors.first;
    canvas.drawPath(
      needlePath,
      Paint()
        ..color = needleColor.withValues(alpha: 0.42)
        ..maskFilter = const MaskFilter.blur(BlurStyle.normal, 4),
    );
    canvas.drawPath(needlePath, Paint()..color = needleColor);

    // Anodized multi-ring hub
    canvas.drawCircle(
      center,
      8.2,
      Paint()..color = darkSurface ? const Color(0xFF090D16) : const Color(0xFF1E293B),
    );
    canvas.drawCircle(
      center,
      6.0,
      Paint()
        ..color = Colors.white.withValues(alpha: 0.22)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 1.0,
    );
    canvas.drawCircle(center, 4.4, Paint()..color = needleColor);
    canvas.drawCircle(center, 1.8, Paint()..color = Colors.white);
  }

  @override
  bool shouldRepaint(covariant _ModernTelemetryDialPainter oldDelegate) =>
      oldDelegate.fraction != fraction ||
      oldDelegate.scaleMax != scaleMax ||
      oldDelegate.gradientColors != gradientColors ||
      oldDelegate.darkSurface != darkSurface ||
      oldDelegate.isActive != isActive;
}

/// Smooth real-time throughput waveform chart rendered below speed meters during & after tests.
class SpeedWaveformChart extends StatelessWidget {
  final List<double> samples;
  final Color lineColor;
  final double height;
  final String label;

  const SpeedWaveformChart({
    super.key,
    required this.samples,
    required this.lineColor,
    this.height = 54,
    this.label = 'Live Throughput Curve',
  });

  @override
  Widget build(BuildContext context) {
    final peak = samples.isEmpty ? 0.0 : samples.reduce(math.max);
    return Container(
      padding: const EdgeInsets.fromLTRB(12, 8, 12, 8),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.06),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.white.withValues(alpha: 0.10)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(color: Colors.white70, fontSize: 10.5, fontWeight: FontWeight.w600),
                ),
              ),
              const SizedBox(width: 8),
              Text(
                peak >= 1000
                    ? 'Peak: ${(peak / 1000).toStringAsFixed(2)} Gbps'
                    : 'Peak: ${peak.toStringAsFixed(1)} Mbps',
                style: TextStyle(color: lineColor, fontSize: 10.5, fontWeight: FontWeight.w800),
              ),
            ],
          ),
          const SizedBox(height: 6),
          SizedBox(
            height: height,
            child: CustomPaint(
              painter: _WaveformPainter(samples: samples, color: lineColor),
            ),
          ),
        ],
      ),
    );
  }
}

class _WaveformPainter extends CustomPainter {
  final List<double> samples;
  final Color color;

  const _WaveformPainter({required this.samples, required this.color});

  @override
  void paint(Canvas canvas, Size size) {
    if (samples.isEmpty) return;

    // Subtle horizontal grid baseline
    final gridPaint = Paint()
      ..color = Colors.white.withValues(alpha: 0.08)
      ..strokeWidth = 1.0;
    canvas.drawLine(Offset(0, size.height * 0.5), Offset(size.width, size.height * 0.5), gridPaint);
    canvas.drawLine(Offset(0, size.height - 1), Offset(size.width, size.height - 1), gridPaint);

    final effective = samples.length == 1 ? [samples.first * 0.6, samples.first] : samples;
    final maxVal = math.max(1.0, effective.reduce(math.max) * 1.15);

    final pts = <Offset>[];
    for (var i = 0; i < effective.length; i++) {
      final x = (i / (effective.length - 1)) * size.width;
      final y = size.height - ((effective[i] / maxVal).clamp(0.05, 1.0) * (size.height - 6)) - 2;
      pts.add(Offset(x, y));
    }

    final linePath = Path()..moveTo(pts.first.dx, pts.first.dy);
    for (var i = 0; i < pts.length - 1; i++) {
      final midX = (pts[i].dx + pts[i + 1].dx) / 2;
      linePath.cubicTo(midX, pts[i].dy, midX, pts[i + 1].dy, pts[i + 1].dx, pts[i + 1].dy);
    }

    final fillPath = Path.from(linePath)
      ..lineTo(pts.last.dx, size.height)
      ..lineTo(pts.first.dx, size.height)
      ..close();

    final fillPaint = Paint()
      ..shader = LinearGradient(
        begin: Alignment.topCenter,
        end: Alignment.bottomCenter,
        colors: [color.withValues(alpha: 0.34), color.withValues(alpha: 0.0)],
      ).createShader(Rect.fromLTWH(0, 0, size.width, size.height));
    canvas.drawPath(fillPath, fillPaint);

    canvas.drawPath(
      linePath,
      Paint()
        ..color = color
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2.2
        ..strokeCap = StrokeCap.round,
    );

    canvas.drawCircle(pts.last, 3.2, Paint()..color = Colors.white);
  }

  @override
  bool shouldRepaint(covariant _WaveformPainter oldDelegate) =>
      oldDelegate.samples != samples || oldDelegate.color != color;
}
