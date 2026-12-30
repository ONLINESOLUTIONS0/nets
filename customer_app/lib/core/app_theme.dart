import 'package:material_ui/material_ui.dart';

class AppTheme {
  // 2026 Modern Ocean Cobalt & Slate-Teal Palette
  static const Color cyan = Color(0xFF0EA5E9); // Crisp Optical Sky
  static const Color skyDeep = Color(0xFF1D4ED8); // Deep Cobalt Accent
  static const Color indigo = Color(0xFF2563EB); // Primary Brand Ocean Cobalt CTA
  static const Color violet = Color(0xFF0D9488); // Modern Teal Accent (replaces harsh purple)
  static const Color emerald = Color(0xFF10B981); // Fresh Emerald Online/Success
  static const Color amber = Color(0xFFF59E0B); // Warm Amber Attention
  static const Color crimson = Color(0xFFEF4444); // Soft Coral Critical

  // Deep Midnight Slate Dark tokens
  static const Color darkBg = Color(0xFF0A0F1A);
  static const Color darkSurface = Color(0xFF111827);
  static const Color darkCard = Color(0xFF162032);
  static const Color darkBorder = Color(0xFF243247);
  static const Color darkMuted = Color(0xFFCBD5E1);

  // Clean Alabaster Daylight tokens (Primary Default)
  static const Color lightBg = Color(0xFFF5F7FA);
  static const Color lightSurface = Color(0xFFFFFFFF);
  static const Color lightCard = Color(0xFFFFFFFF);
  static const Color lightBorder = Color(0xFFE5ECF4);
  static const Color lightMuted = Color(0xFF475569); // Clean Slate 600 ink

  static const LinearGradient heroGradient = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [Color(0xFF0F172A), Color(0xFF162C51), Color(0xFF0D4F6B)],
  );

  static const LinearGradient accentGradient = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [Color(0xFF2563EB), Color(0xFF0EA5E9)],
  );

  static bool isDark(BuildContext context) => Theme.of(context).brightness == Brightness.dark;

  static Color bgOf(BuildContext context) => isDark(context) ? darkBg : lightBg;
  static Color surfaceOf(BuildContext context) => isDark(context) ? darkSurface : lightSurface;
  static Color cardOf(BuildContext context) => isDark(context) ? darkCard : lightCard;
  static Color borderOf(BuildContext context) => isDark(context) ? darkBorder : lightBorder;
  static Color mutedOf(BuildContext context) => isDark(context) ? darkMuted : lightMuted;
  static Color textOf(BuildContext context) => isDark(context) ? const Color(0xFFFAFAFA) : const Color(0xFF09090B);

  static List<BoxShadow> cardShadow(BuildContext context) => isDark(context)
      ? [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.28),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ]
      : [
          BoxShadow(
            color: const Color(0xFF09090B).withValues(alpha: 0.045),
            blurRadius: 14,
            offset: const Offset(0, 4),
          ),
        ];

  static ThemeData dark() {
    final base = ThemeData.dark(useMaterial3: true);
    return base.copyWith(
      scaffoldBackgroundColor: darkBg,
      colorScheme: const ColorScheme.dark(
        primary: Color(0xFF60A5FA),
        secondary: Color(0xFF38BDF8),
        surface: darkSurface,
        error: Color(0xFFF87171),
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: darkBg,
        surfaceTintColor: Colors.transparent,
        foregroundColor: Color(0xFFF8FAFC),
        elevation: 0,
        centerTitle: false,
        titleTextStyle: TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: Color(0xFFF8FAFC), letterSpacing: -0.3),
      ),
      cardTheme: CardThemeData(
        color: darkCard,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(20),
          side: const BorderSide(color: darkBorder, width: 1),
        ),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: darkSurface,
        surfaceTintColor: Colors.transparent,
        height: 66,
        indicatorColor: const Color(0xFF2563EB).withValues(alpha: 0.22),
        indicatorShape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        labelTextStyle: WidgetStateProperty.resolveWith((states) {
          final active = states.contains(WidgetState.selected);
          return TextStyle(
            fontSize: 11.5,
            fontWeight: active ? FontWeight.w700 : FontWeight.w500,
            color: active ? const Color(0xFF93C5FD) : darkMuted,
          );
        }),
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: darkSurface,
        surfaceTintColor: Colors.transparent,
        showDragHandle: true,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: darkSurface,
        contentPadding: const EdgeInsets.symmetric(horizontal: 15, vertical: 15),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: darkBorder),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: darkBorder),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFF60A5FA), width: 1.5),
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: const Color(0xFF2563EB),
          foregroundColor: Colors.white,
          elevation: 0,
          minimumSize: const Size(48, 48),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          textStyle: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14.5, letterSpacing: -0.2),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: Colors.white,
          minimumSize: const Size(48, 48),
          side: const BorderSide(color: darkBorder, width: 1),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          textStyle: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14),
        ),
      ),
    );
  }

  static ThemeData light() {
    final base = ThemeData.light(useMaterial3: true);
    return base.copyWith(
      scaffoldBackgroundColor: lightBg,
      colorScheme: const ColorScheme.light(
        primary: indigo,
        secondary: cyan,
        surface: lightSurface,
        error: crimson,
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: lightSurface,
        surfaceTintColor: Colors.transparent,
        foregroundColor: Color(0xFF09090B),
        elevation: 0,
        centerTitle: false,
        titleTextStyle: TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: Color(0xFF09090B), letterSpacing: -0.3),
      ),
      cardTheme: CardThemeData(
        color: lightCard,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(20),
          side: const BorderSide(color: lightBorder, width: 1),
        ),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: lightSurface,
        surfaceTintColor: Colors.transparent,
        height: 66,
        indicatorColor: const Color(0xFFDBEAFE),
        indicatorShape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        labelTextStyle: WidgetStateProperty.resolveWith((states) {
          final active = states.contains(WidgetState.selected);
          return TextStyle(
            fontSize: 11.5,
            fontWeight: active ? FontWeight.w700 : FontWeight.w600,
            color: active ? indigo : const Color(0xFF475569),
          );
        }),
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: lightSurface,
        surfaceTintColor: Colors.transparent,
        showDragHandle: true,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: const Color(0xFFF8FAFC),
        hintStyle: const TextStyle(color: Color(0xFF475569)),
        labelStyle: const TextStyle(color: Color(0xFF1E293B), fontWeight: FontWeight.w500),
        contentPadding: const EdgeInsets.symmetric(horizontal: 15, vertical: 15),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFFCBD5E1)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFFCBD5E1)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: indigo, width: 1.6),
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: indigo,
          foregroundColor: Colors.white,
          elevation: 0,
          minimumSize: const Size(48, 48),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          textStyle: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14.5, letterSpacing: -0.2),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: const Color(0xFF09090B),
          minimumSize: const Size(48, 48),
          side: const BorderSide(color: Color(0xFFCBD5E1), width: 1),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          textStyle: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14),
        ),
      ),
    );
  }

  /// Parses "-18.4 dBm" and returns semantic optical health color.
  static Color opticalColor(String? rxPower) {
    if (rxPower == null || rxPower.isEmpty) return Colors.grey;
    final match = RegExp(r'-?\d+(\.\d+)?').firstMatch(rxPower);
    if (match == null) return Colors.grey;
    final val = double.tryParse(match.group(0)!);
    if (val == null) return Colors.grey;
    if (val >= -24.0) return emerald;
    if (val >= -27.5) return amber;
    return crimson;
  }

  /// Parses "-18.4 dBm" and returns Good / Fair / Weak quality label.
  static String opticalLabel(String? rxPower) {
    if (rxPower == null || rxPower.isEmpty) return 'N/A';
    final match = RegExp(r'-?\d+(\.\d+)?').firstMatch(rxPower);
    if (match == null) return 'N/A';
    final val = double.tryParse(match.group(0)!);
    if (val == null) return 'N/A';
    if (val >= -24.0) return 'Good';
    if (val >= -27.5) return 'Fair';
    return 'Weak';
  }

  static Color statusColor(String? status) {
    final s = (status ?? '').toLowerCase();
    if (s == 'active' || s == 'online' || s == 'resolved' || s == 'closed' || s == 'paid') {
      return emerald;
    }
    if (s == 'not activated' || s == 'pending' || s == 'unauthorized' || s == 'unpaid') {
      return amber;
    }
    if (s == 'offline' || s == 'los' || s == 'suspended' || s == 'expired') {
      return crimson;
    }
    return cyan;
  }
}
