import 'dart:math' as math;
import 'package:material_ui/material_ui.dart';
import '../core/app_theme.dart';
import '../models/customer_models.dart';

/// Automotive-style analog + digital speedometer dial for Download & Upload speeds.
class CarSpeedometerGauge extends StatelessWidget {
  final String title;
  final double valueMbps;
  final int valueBps;
  final double maxScaleMbps;
  final List<Color> gradientColors;
  final IconData icon;

  const CarSpeedometerGauge({
    super.key,
    required this.title,
    required this.valueMbps,
    this.valueBps = 0,
    this.maxScaleMbps = 100,
    required this.gradientColors,
    required this.icon,
  });

  double _effectiveScaleMax(double current) {
    final base = maxScaleMbps > 0 ? maxScaleMbps : 100.0;
    if (current <= base) return base;
    return (current * 1.2).ceilToDouble();
  }

  @override
  Widget build(BuildContext context) {
    final effectiveMbps = valueBps > 0 && valueMbps <= 0
        ? (valueBps / 1000000.0)
        : valueMbps;
    final scaleMax = _effectiveScaleMax(effectiveMbps);
    final fraction = (effectiveMbps / scaleMax).clamp(0.0, 1.0);
    final formatted = CustomerSpeedData.formatRate(valueMbps, valueBps);
    final parts = formatted.split(' ');
    final numText = parts.isNotEmpty ? parts.first : '0';
    final unitText = parts.length > 1 ? parts.last : 'Mbps';

    return Container(
      padding: const EdgeInsets.fromLTRB(8, 10, 8, 10),
      decoration: BoxDecoration(
        color: Colors.black.withValues(alpha: 0.28),
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: Colors.white.withValues(alpha: 0.12)),
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, size: 13, color: gradientColors.first),
              const SizedBox(width: 4),
              Text(
                title.toUpperCase(),
                style: TextStyle(
                  color: Colors.white.withValues(alpha: 0.8),
                  fontSize: 10.5,
                  fontWeight: FontWeight.w800,
                  letterSpacing: 0.9,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          SizedBox(
            height: 122,
            width: 136,
            child: TweenAnimationBuilder<double>(
              tween: Tween<double>(begin: 0, end: fraction),
              duration: const Duration(milliseconds: 620),
              curve: Curves.easeOutCubic,
              builder: (context, animFraction, _) {
                return CustomPaint(
                  painter: _CarDialPainter(
                    fraction: animFraction,
                    gradientColors: gradientColors,
                    scaleMax: scaleMax,
                  ),
                  child: Center(
                    child: Padding(
                      padding: const EdgeInsets.only(top: 52),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            numText,
                            style: const TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.w900,
                              fontSize: 17,
                              height: 1.0,
                              letterSpacing: -0.4,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            unitText,
                            style: TextStyle(
                              color: gradientColors.first,
                              fontWeight: FontWeight.w800,
                              fontSize: 10,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}

class _CarDialPainter extends CustomPainter {
  final double fraction;
  final List<Color> gradientColors;
  final double scaleMax;

  const _CarDialPainter({
    required this.fraction,
    required this.gradientColors,
    required this.scaleMax,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height * 0.56);
    final radius = math.min(size.width, size.height) * 0.44;
    const startAngle = math.pi * 0.83; // ~150 deg (bottom-left)
    const sweepTotal = math.pi * 1.34; // ~240 deg (car dial sweep)

    // Subtle dark inner dial plate
    final bgPlatePaint = Paint()
      ..color = Colors.white.withValues(alpha: 0.04)
      ..style = PaintingStyle.fill;
    canvas.drawCircle(center, radius, bgPlatePaint);

    // Outer metallic rim
    final rimPaint = Paint()
      ..color = Colors.white.withValues(alpha: 0.14)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.4;
    canvas.drawArc(
      Rect.fromCircle(center: center, radius: radius),
      startAngle,
      sweepTotal,
      false,
      rimPaint,
    );

    // Base background arc track
    final trackRect = Rect.fromCircle(center: center, radius: radius - 7);
    final trackPaint = Paint()
      ..color = Colors.white.withValues(alpha: 0.12)
      ..style = PaintingStyle.stroke
      ..strokeCap = StrokeCap.round
      ..strokeWidth = 8.5;
    canvas.drawArc(trackRect, startAngle, sweepTotal, false, trackPaint);

    // Glowing active arc
    if (fraction > 0.005) {
      final activeSweep = sweepTotal * fraction.clamp(0.0, 1.0);
      final glowPaint = Paint()
        ..color = gradientColors.first.withValues(alpha: 0.28)
        ..style = PaintingStyle.stroke
        ..strokeCap = StrokeCap.round
        ..strokeWidth = 14
        ..maskFilter = const MaskFilter.blur(BlurStyle.normal, 5);
      canvas.drawArc(trackRect, startAngle, activeSweep, false, glowPaint);

      final sweepShader = SweepGradient(
        startAngle: startAngle,
        endAngle: startAngle + sweepTotal,
        colors: gradientColors,
        transform: const GradientRotation(0),
      );
      final activePaint = Paint()
        ..shader = sweepShader.createShader(trackRect)
        ..style = PaintingStyle.stroke
        ..strokeCap = StrokeCap.round
        ..strokeWidth = 8.5;
      canvas.drawArc(trackRect, startAngle, activeSweep, false, activePaint);
    }

    // Automotive tick marks (major + minor)
    const totalTicks = 24;
    for (var i = 0; i <= totalTicks; i++) {
      final t = i / totalTicks;
      final angle = startAngle + sweepTotal * t;
      final isMajor = i % 6 == 0;
      final innerR = radius - (isMajor ? 20 : 15);
      final outerR = radius - 11.5;
      final tickPaint = Paint()
        ..color = t <= fraction
            ? gradientColors.last.withValues(alpha: isMajor ? 0.95 : 0.65)
            : Colors.white.withValues(alpha: isMajor ? 0.45 : 0.22)
        ..strokeWidth = isMajor ? 2.0 : 1.1
        ..strokeCap = StrokeCap.round;

      final p1 = Offset(center.dx + math.cos(angle) * innerR, center.dy + math.sin(angle) * innerR);
      final p2 = Offset(center.dx + math.cos(angle) * outerR, center.dy + math.sin(angle) * outerR);
      canvas.drawLine(p1, p2, tickPaint);
    }

    // Automotive tapered needle pointing to exact speed fraction
    final needleAngle = startAngle + sweepTotal * fraction.clamp(0.0, 1.0);
    final tip = Offset(
      center.dx + math.cos(needleAngle) * (radius - 13),
      center.dy + math.sin(needleAngle) * (radius - 13),
    );
    final tail = Offset(
      center.dx - math.cos(needleAngle) * 10,
      center.dy - math.sin(needleAngle) * 10,
    );
    final perpAngle = needleAngle + math.pi / 2;
    final leftBase = Offset(center.dx + math.cos(perpAngle) * 3.2, center.dy + math.sin(perpAngle) * 3.2);
    final rightBase = Offset(center.dx - math.cos(perpAngle) * 3.2, center.dy - math.sin(perpAngle) * 3.2);

    final needlePath = Path()
      ..moveTo(tip.dx, tip.dy)
      ..lineTo(leftBase.dx, leftBase.dy)
      ..lineTo(tail.dx, tail.dy)
      ..lineTo(rightBase.dx, rightBase.dy)
      ..close();

    final needleColor = fraction >= 0.85 ? AppTheme.amber : gradientColors.first;
    canvas.drawPath(
      needlePath,
      Paint()
        ..color = needleColor.withValues(alpha: 0.32)
        ..maskFilter = const MaskFilter.blur(BlurStyle.normal, 4),
    );
    canvas.drawPath(needlePath, Paint()..color = needleColor);

    // Center hub cap
    canvas.drawCircle(center, 7.2, Paint()..color = const Color(0xFF0F172A));
    canvas.drawCircle(center, 5.2, Paint()..color = needleColor);
    canvas.drawCircle(center, 2.2, Paint()..color = Colors.white);
  }

  @override
  bool shouldRepaint(covariant _CarDialPainter oldDelegate) =>
      oldDelegate.fraction != fraction ||
      oldDelegate.scaleMax != scaleMax ||
      oldDelegate.gradientColors != gradientColors;
}
