import 'package:material_ui/material_ui.dart';

class AppTheme {
  // Default 2026 Modern Ocean Cobalt & Slate-Teal Palette (overridable live from Admin Portal)
  static const Color _defaultCyan = Color(0xFF0EA5E9);
  static const Color _defaultSkyDeep = Color(0xFF1D4ED8);
  static const Color _defaultIndigo = Color(0xFF2563EB);
  static const Color _defaultViolet = Color(0xFF0D9488);
  static const Color _defaultHeroStart = Color(0xFF0F172A);
  static const Color _defaultHeroMid = Color(0xFF162C51);
  static const Color _defaultHeroEnd = Color(0xFF0D4F6B);
  static const Color _defaultDarkBg = Color(0xFF0A0F1A);
  static const Color _defaultLightBg = Color(0xFFF5F7FA);

  static Color _cyan = _defaultCyan;
  static Color _skyDeep = _defaultSkyDeep;
  static Color _indigo = _defaultIndigo;
  static Color _violet = _defaultViolet;
  static Color _heroStart = _defaultHeroStart;
  static Color _heroMid = _defaultHeroMid;
  static Color _heroEnd = _defaultHeroEnd;
  static Color _darkBg = _defaultDarkBg;
  static Color _lightBg = _defaultLightBg;
  static String _defaultMode = 'user_choice';
  static String _signature = '';

  static Color get cyan => _cyan;
  static Color get skyDeep => _skyDeep;
  static Color get indigo => _indigo;
  static Color get violet => _violet;
  static Color get darkBg => _darkBg;
  static Color get lightBg => _lightBg;
  static String get defaultMode => _defaultMode;

  static const Color emerald = Color(0xFF10B981); // Fresh Emerald Online/Success
  static const Color amber = Color(0xFFF59E0B); // Warm Amber Attention
  static const Color crimson = Color(0xFFEF4444); // Soft Coral Critical

  // Deep Midnight Slate Dark tokens
  static const Color darkSurface = Color(0xFF111827);
  static const Color darkCard = Color(0xFF162032);
  static const Color darkBorder = Color(0xFF243247);
  static const Color darkMuted = Color(0xFFCBD5E1);

  // Clean Alabaster Daylight tokens (Primary Default)
  static const Color lightSurface = Color(0xFFFFFFFF);
  static const Color lightCard = Color(0xFFFFFFFF);
  static const Color lightBorder = Color(0xFFE5ECF4);
  static const Color lightMuted = Color(0xFF475569); // Clean Slate 600 ink

  static LinearGradient get heroGradient => LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [_heroStart, _heroMid, _heroEnd],
      );

  static LinearGradient get accentGradient => LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [_indigo, _cyan],
      );

  static Color _parseHex(dynamic raw, Color fallback) {
    final s = (raw ?? '').toString().trim().toUpperCase();
    final m = RegExp(r'^#?([0-9A-F]{6})$').firstMatch(s);
    if (m == null) return fallback;
    final val = int.tryParse('FF${m.group(1)!}', radix: 16);
    return val != null ? Color(val) : fallback;
  }

  /// Apply remote theme JSON from Admin Portal. Returns true if visual palette changed.
  static bool applyRemoteConfig(Map<String, dynamic>? cfg) {
    if (cfg == null || cfg.isEmpty) return false;
    final nextPrimary = _parseHex(cfg['primary_color'], _defaultIndigo);
    final nextSecondary = _parseHex(cfg['secondary_color'], _defaultCyan);
    final nextDeep = _parseHex(cfg['accent_deep_color'], _defaultSkyDeep);
    final nextTeal = _parseHex(cfg['teal_color'], _defaultViolet);
    final nextHeroStart = _parseHex(cfg['hero_start'], _defaultHeroStart);
    final nextHeroMid = _parseHex(cfg['hero_mid'], _defaultHeroMid);
    final nextHeroEnd = _parseHex(cfg['hero_end'], _defaultHeroEnd);
    final nextLightBg = _parseHex(cfg['light_bg'], _defaultLightBg);
    final nextDarkBg = _parseHex(cfg['dark_bg'], _defaultDarkBg);
    final rawMode = (cfg['default_mode'] ?? 'user_choice').toString().trim().toLowerCase();
    final nextMode = (rawMode == 'light' || rawMode == 'dark') ? rawMode : 'user_choice';

    final nextSig = [
      nextPrimary.toARGB32(),
      nextSecondary.toARGB32(),
      nextDeep.toARGB32(),
      nextTeal.toARGB32(),
      nextHeroStart.toARGB32(),
      nextHeroMid.toARGB32(),
      nextHeroEnd.toARGB32(),
      nextLightBg.toARGB32(),
      nextDarkBg.toARGB32(),
      nextMode,
    ].join(':');

    if (nextSig == _signature) {
      return false;
    }

    _indigo = nextPrimary;
    _cyan = nextSecondary;
    _skyDeep = nextDeep;
    _violet = nextTeal;
    _heroStart = nextHeroStart;
    _heroMid = nextHeroMid;
    _heroEnd = nextHeroEnd;
    _lightBg = nextLightBg;
    _darkBg = nextDarkBg;
    _defaultMode = nextMode;
    _signature = nextSig;
    return true;
  }

  static void resetToDefaults() {
    _indigo = _defaultIndigo;
    _cyan = _defaultCyan;
    _skyDeep = _defaultSkyDeep;
    _violet = _defaultViolet;
    _heroStart = _defaultHeroStart;
    _heroMid = _defaultHeroMid;
    _heroEnd = _defaultHeroEnd;
    _lightBg = _defaultLightBg;
    _darkBg = _defaultDarkBg;
    _defaultMode = 'user_choice';
    _signature = '';
  }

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
      colorScheme: ColorScheme.dark(
        primary: cyan,
        secondary: indigo,
        surface: darkSurface,
        error: const Color(0xFFF87171),
      ),
      appBarTheme: AppBarTheme(
        backgroundColor: darkBg,
        surfaceTintColor: Colors.transparent,
        foregroundColor: const Color(0xFFF8FAFC),
        elevation: 0,
        centerTitle: false,
        titleTextStyle: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: Color(0xFFF8FAFC), letterSpacing: -0.3),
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
        indicatorColor: indigo.withValues(alpha: 0.22),
        indicatorShape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        labelTextStyle: WidgetStateProperty.resolveWith((states) {
          final active = states.contains(WidgetState.selected);
          return TextStyle(
            fontSize: 11.5,
            fontWeight: active ? FontWeight.w700 : FontWeight.w500,
            color: active ? cyan : darkMuted,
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
          borderSide: BorderSide(color: cyan, width: 1.5),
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
      colorScheme: ColorScheme.light(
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
        indicatorColor: indigo.withValues(alpha: 0.14),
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
          borderSide: BorderSide(color: indigo, width: 1.6),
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
