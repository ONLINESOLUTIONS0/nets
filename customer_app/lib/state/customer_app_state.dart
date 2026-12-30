import 'dart:convert';
import 'package:material_ui/material_ui.dart';
import '../core/app_config.dart';
import '../core/app_theme.dart';
import '../models/customer_models.dart';
import '../services/abs_tune_service.dart';
import '../services/app_update_service.dart';
import '../services/biometric_service.dart';
import '../services/customer_api_client.dart';

class CustomerAppState extends ChangeNotifier {
  CustomerApiClient api;

  bool initialized = false;
  bool isBusy = false;
  bool darkMode = false;
  bool biometricAvailable = false;
  bool biometricEnabled = false;
  bool biometricLocked = false;
  bool absTuneEnabled = true;
  String? errorMessage;

  CustomerProfile? customer;
  DashboardPayload? dashboard;
  BillingOverview? billing;
  List<PlanItem> plans = const [];
  WifiOverview? wifi;
  List<CustomerTicket> tickets = const [];
  AppUpdateRelease? availableUpdate;
  bool _alertNotifiedThisSession = false;
  bool promoPopupDismissed = false;
  final Set<int> dismissedAdIds = <int>{};

  int remoteThemeRevision = 0;

  CustomerAppState({CustomerApiClient? apiClient})
      : api = apiClient ?? CustomerApiClient(baseUrl: AppConfig.defaultBaseUrl) {
    api.onAppThemeReceived = applyRemoteTheme;
  }

  ThemeMode get resolvedThemeMode {
    switch (AppTheme.defaultMode) {
      case 'light':
        return ThemeMode.light;
      case 'dark':
        return ThemeMode.dark;
      default:
        return darkMode ? ThemeMode.dark : ThemeMode.light;
    }
  }

  void applyRemoteTheme(Map<String, dynamic> themeMap) {
    final changed = AppTheme.applyRemoteConfig(themeMap);
    try {
      AppConfig.setRemoteThemeJson(jsonEncode(themeMap));
    } catch (_) {}
    if (changed) {
      remoteThemeRevision++;
      notifyListeners();
    }
  }

  Future<void> refreshRemoteThemeSilently() async {
    try {
      final map = await api.fetchAppTheme();
      if (map != null) {
        applyRemoteTheme(map);
      }
    } catch (_) {}
  }

  bool get isLoggedIn => (api.token != null && api.token!.isNotEmpty) && customer != null;

  void clearError() {
    if (errorMessage != null) {
      errorMessage = null;
      notifyListeners();
    }
  }

  Future<void> boot({bool checkUpdates = true}) async {
    final baseUrl = await AppConfig.getBaseUrl();
    final savedToken = await AppConfig.getToken();
    darkMode = await AppConfig.getDarkTheme();
    biometricEnabled = await AppConfig.getBiometricEnabled();
    absTuneEnabled = await AppConfig.getAbsTuneEnabled();
    biometricAvailable = await BiometricService.canAuthenticate();

    try {
      final cachedThemeRaw = await AppConfig.getRemoteThemeJson();
      if (cachedThemeRaw != null) {
        final decoded = jsonDecode(cachedThemeRaw);
        if (decoded is Map<String, dynamic>) {
          AppTheme.applyRemoteConfig(decoded);
        }
      }
    } catch (_) {}

    api.baseUrl = baseUrl;
    api.token = savedToken;

    if (savedToken != null && savedToken.isNotEmpty) {
      try {
        final d = await api.fetchDashboard();
        dashboard = d;
        customer = d.customer;
        biometricLocked = biometricEnabled && biometricAvailable;
        _syncExpiryReminders(d);
        _maybeFireBillingAlert(d);
      } on CustomerApiException catch (e) {
        if (e.statusCode == 401) {
          await AppConfig.setToken(null);
          api.token = null;
          customer = null;
          dashboard = null;
        }
      } catch (_) {}
    } else {
      await refreshRemoteThemeSilently();
    }

    initialized = true;
    notifyListeners();

    if (checkUpdates) {
      checkForUpdates(silent: true);
    }
    refreshRemoteThemeSilently();
  }

  Future<bool> login(String username, String password) async {
    isBusy = true;
    errorMessage = null;
    notifyListeners();
    try {
      final profile = await api.login(username, password);
      customer = profile;
      await AppConfig.setToken(api.token);
      biometricLocked = false;
      try {
        await Future.wait([
          refreshDashboard(),
          refreshWifiSilently(),
        ]);
        if (absTuneEnabled) {
          AbsTuneService.ensureNotificationPermission();
        }
      } catch (_) {}
      isBusy = false;
      notifyListeners();
      return true;
    } on CustomerApiException catch (e) {
      errorMessage = e.message;
    } catch (e) {
      errorMessage = 'Connection error: $e';
    }
    isBusy = false;
    notifyListeners();
    return false;
  }

  Future<void> logout() async {
    await api.logout();
    await AppConfig.setToken(null);
    customer = null;
    dashboard = null;
    billing = null;
    plans = const [];
    wifi = null;
    tickets = const [];
    biometricLocked = false;
    _alertNotifiedThisSession = false;
    promoPopupDismissed = false;
    dismissedAdIds.clear();
    errorMessage = null;
    await AbsTuneService.cancelExpiryReminders();
    notifyListeners();
  }

  Future<void> _guardAuth(Future<void> Function() action) async {
    try {
      await action();
    } on CustomerApiException catch (e) {
      if (e.statusCode == 401) {
        await AppConfig.setToken(null);
        api.token = null;
        customer = null;
        dashboard = null;
        biometricLocked = false;
        errorMessage = 'Session expired. Please sign in again.';
        notifyListeners();
      }
      rethrow;
    }
  }

  bool? _pendingOnlineTarget;
  int _pendingOnlineStreak = 0;

  bool _resolveStableOnlineState({
    required bool currentOnline,
    required bool incomingOnline,
    ConnectionStateInfo? incomingState,
    bool immediate = false,
  }) {
    if (incomingOnline == currentOnline) {
      _pendingOnlineTarget = null;
      _pendingOnlineStreak = 0;
      return incomingOnline;
    }

    final statusKey = incomingState?.statusKey.toLowerCase() ?? '';
    final explicitFault = statusKey == 'fiber_los' ||
        statusKey == 'power_issue' ||
        statusKey == 'ap_offline' ||
        statusKey == 'rebooting';
    if (immediate || explicitFault) {
      _pendingOnlineTarget = null;
      _pendingOnlineStreak = 0;
      return incomingOnline;
    }

    if (_pendingOnlineTarget == incomingOnline) {
      _pendingOnlineStreak++;
    } else {
      _pendingOnlineTarget = incomingOnline;
      _pendingOnlineStreak = 1;
    }
    if (_pendingOnlineStreak >= 2) {
      _pendingOnlineTarget = null;
      _pendingOnlineStreak = 0;
      return incomingOnline;
    }
    return currentOnline;
  }

  ConnectionStateInfo? _stabilizeConnectionState(
    ConnectionStateInfo? existing,
    ConnectionStateInfo? incoming,
    bool stableOnline,
  ) {
    if (incoming == null) return existing;
    if (incoming.isOnline == stableOnline) return incoming;
    if (existing != null && existing.isOnline == stableOnline) {
      return existing;
    }
    return ConnectionStateInfo(
      isOnline: stableOnline,
      statusKey: stableOnline ? 'online' : 'offline',
      reasonCode: stableOnline ? 'online' : 'router_offline',
      reasonLabel: stableOnline ? 'Online' : 'Offline',
      badgeLabel: stableOnline ? 'ONLINE' : 'OFFLINE',
      reasonDetail: incoming.reasonDetail,
      severity: stableOnline ? 'healthy' : 'danger',
    );
  }

  Future<void> refreshDashboard() async {
    await _guardAuth(() async {
      final d = await api.fetchDashboard();
      _pendingOnlineTarget = null;
      _pendingOnlineStreak = 0;
      dashboard = d;
      customer = d.customer;
      _syncExpiryReminders(d);
      _maybeFireBillingAlert(d);
      notifyListeners();
    });
  }

  void dismissPromoPopup() {
    if (!promoPopupDismissed) {
      promoPopupDismissed = true;
      notifyListeners();
    }
  }

  void dismissAdBanner(int adId) {
    if (dismissedAdIds.add(adId)) {
      notifyListeners();
    }
  }

  Future<void> refreshLiveSpeedSilently() async {
    final cur = dashboard;
    if (cur == null || !isLoggedIn || biometricLocked) return;
    try {
      final live = await api.fetchLiveSpeed();
      final incomingOnline = live.connectionState?.isOnline ?? live.isOnline;
      final stableOnline = _resolveStableOnlineState(
        currentOnline: cur.isOnline,
        incomingOnline: incomingOnline,
        incomingState: live.connectionState,
      );
      final stableState = _stabilizeConnectionState(
        cur.connectionState,
        live.connectionState,
        stableOnline,
      );
      dashboard = DashboardPayload(
        customer: cur.customer,
        isOnline: stableOnline,
        connectionState: stableState,
        router: cur.router,
        assignedOnt: cur.assignedOnt,
        wirelessAp: cur.wirelessAp,
        speed: live,
        usageMonth: cur.usageMonth,
        sparkline7d: cur.sparkline7d,
        billingSummary: cur.billingSummary,
        openTicketsCount: cur.openTicketsCount,
        activeComplaints: cur.activeComplaints,
        advertisements: cur.advertisements,
      );
      notifyListeners();
    } catch (_) {}
  }

  void _applyWifiOverview(WifiOverview w, {bool immediate = false}) {
    wifi = w;
    final cur = dashboard;
    if (cur != null) {
      final effectiveRouter = w.device ?? (w.hasRouter ? cur.router : null);
      final effectiveOnt = w.assignedOnt ?? (w.hasOnt ? cur.assignedOnt : null);
      final effectiveAp = w.wirelessAp ?? cur.wirelessAp;
      final incomingOnline = w.connectionState?.isOnline ??
          effectiveRouter?.isOnline ??
          (effectiveOnt?.isOnline ?? cur.isOnline);
      final stableOnline = _resolveStableOnlineState(
        currentOnline: cur.isOnline,
        incomingOnline: incomingOnline,
        incomingState: w.connectionState,
        immediate: immediate,
      );
      final stableState = _stabilizeConnectionState(
        cur.connectionState,
        w.connectionState,
        stableOnline,
      );
      final keepCurrentRouterForBounce =
          !immediate && stableOnline == cur.isOnline && incomingOnline != cur.isOnline;
      dashboard = DashboardPayload(
        customer: cur.customer,
        isOnline: stableOnline,
        connectionState: stableState,
        router: keepCurrentRouterForBounce ? cur.router : effectiveRouter,
        assignedOnt: keepCurrentRouterForBounce ? cur.assignedOnt : effectiveOnt,
        wirelessAp: effectiveAp,
        speed: cur.speed,
        usageMonth: cur.usageMonth,
        sparkline7d: cur.sparkline7d,
        billingSummary: cur.billingSummary,
        openTicketsCount: cur.openTicketsCount,
        activeComplaints: cur.activeComplaints,
        advertisements: cur.advertisements,
      );
    }
  }

  Future<void> refreshWifiSilently() async {
    if (!isLoggedIn || biometricLocked) return;
    try {
      final w = await api.fetchWifi();
      _applyWifiOverview(w);
      notifyListeners();
    } catch (_) {}
  }

  Future<void> refreshBilling() async {
    await _guardAuth(() async {
      billing = await api.fetchBilling();
      notifyListeners();
    });
  }

  Future<void> refreshPlans() async {
    await _guardAuth(() async {
      plans = await api.fetchPlans();
      notifyListeners();
    });
  }

  Future<void> refreshWifi() async {
    await _guardAuth(() async {
      final w = await api.fetchWifi();
      _applyWifiOverview(w, immediate: true);
      notifyListeners();
    });
  }

  Future<void> refreshTickets() async {
    await _guardAuth(() async {
      tickets = await api.fetchTickets();
      notifyListeners();
    });
  }

  Future<void> refreshAll() async {
    isBusy = true;
    errorMessage = null;
    notifyListeners();
    try {
      await Future.wait([
        refreshDashboard(),
        refreshBilling(),
        refreshPlans(),
        refreshWifi(),
        refreshTickets(),
      ]);
    } catch (e) {
      errorMessage = e.toString();
    } finally {
      isBusy = false;
      notifyListeners();
    }
  }

  Future<void> toggleDarkTheme(bool enabled) async {
    darkMode = enabled;
    await AppConfig.setDarkTheme(enabled);
    notifyListeners();
  }

  Future<bool> setBiometricEnabled(bool enabled) async {
    if (enabled) {
      final avail = await BiometricService.canAuthenticate();
      biometricAvailable = avail;
      if (!avail) {
        notifyListeners();
        return false;
      }
      final ok = await BiometricService.authenticate(
        title: 'Enable Fingerprint Lock',
        subtitle: 'Confirm your fingerprint or device screen lock',
      );
      if (!ok) return false;
    }
    biometricEnabled = enabled;
    await AppConfig.setBiometricEnabled(enabled);
    if (!enabled) biometricLocked = false;
    notifyListeners();
    return true;
  }

  Future<bool> unlockWithBiometrics() async {
    final ok = await BiometricService.authenticate();
    if (ok) {
      biometricLocked = false;
      notifyListeners();
    }
    return ok;
  }

  void lockApp() {
    if (biometricEnabled && isLoggedIn) {
      biometricLocked = true;
      notifyListeners();
    }
  }

  Future<void> setAbsTuneEnabled(bool enabled) async {
    absTuneEnabled = enabled;
    await AppConfig.setAbsTuneEnabled(enabled);
    if (enabled) {
      await AbsTuneService.ensureNotificationPermission();
    }
    if (dashboard != null) {
      _syncExpiryReminders(dashboard!);
    }
    notifyListeners();
  }

  Future<AppUpdateRelease?> checkForUpdates({bool silent = false}) async {
    final rel = await AppUpdateService.checkLatestRelease();
    if (rel != null && await AppUpdateService.isUpdateAvailable(rel)) {
      availableUpdate = rel;
      notifyListeners();
      return rel;
    }
    if (!silent) {
      availableUpdate = null;
      notifyListeners();
    }
    return null;
  }

  void _syncExpiryReminders(DashboardPayload d) {
    AbsTuneService.syncExpiryReminders(
      expiryDate: d.customer.expiryDate,
      planName: d.customer.planName,
      fullName: d.customer.fullName,
      unpaidDue: d.billingSummary.unpaidTotal,
      playTune: absTuneEnabled,
    );
  }

  void _maybeFireBillingAlert(DashboardPayload d) {
    if (_alertNotifiedThisSession || !absTuneEnabled) return;
    final due = d.billingSummary.unpaidTotal;
    final days = d.customer.daysRemaining;
    if (due > 0 || (days != null && days <= 7)) {
      _alertNotifiedThisSession = true;
      final String body;
      if (due > 0) {
        body = 'Unpaid invoice due: Rs ${due.toStringAsFixed(0)}. Tap Billing to pay seamlessly.';
      } else if (days! < 0) {
        body = 'Your ABSNET broadband plan expired. Renew now to restore speed.';
      } else if (days == 0) {
        body = 'Your ABSNET plan expires today! Renew now to stay connected.';
      } else if (days == 1) {
        body = 'Your ABSNET plan expires tomorrow! Renew early to avoid interruption.';
      } else if (days == 7) {
        body = 'Your ABSNET plan expires in 1 week (7 days). Renew early anytime.';
      } else {
        body = 'Your plan expires in $days day(s). Renew early to avoid interruption.';
      }
      AbsTuneService.showAlertNotification(
        title: due > 0 ? 'ABSNET Bill Payment Due' : 'ABSNET Plan Renewal Alert',
        body: body,
        playTune: absTuneEnabled,
      );
    }
  }
}
