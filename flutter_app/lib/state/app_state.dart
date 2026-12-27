import 'package:material_ui/material_ui.dart';
import '../core/app_config.dart';
import '../models/engineer_models.dart';
import '../services/api_client.dart';
import '../services/app_update_service.dart';
import '../services/precision_location_service.dart';

class AppState extends ChangeNotifier {
  EngineerApiClient api;
  AppUpdateService updateService;
  PrecisionLocationService? locationService;
  bool enableAutoDutySync;
  DateTime? _lastAutoGpsSyncAt;
  bool initialized = false;
  bool loading = false;
  bool isDark = true;
  EngineerUser? user;
  DashboardData? dashboard;
  InstallContext? installContext;
  AppUpdateInfo? availableUpdate;
  int? selectedZoneId;
  String? errorMessage;
  final Set<String> _announcedAlertKeys = {};
  List<OntAlertItem> pendingAlertBanners = const [];

  AppState({
    EngineerApiClient? apiClient,
    AppUpdateService? updateClient,
    this.locationService,
    this.enableAutoDutySync = false,
  })  : api = apiClient ?? EngineerApiClient(baseUrl: AppConfig.defaultBaseUrl),
        updateService = updateClient ?? AppUpdateService();

  bool get isAuthenticated => user != null && (api.token?.isNotEmpty ?? false);

  List<ZoneModel> get availableZones {
    if (dashboard != null && dashboard!.zones.isNotEmpty) return dashboard!.zones;
    if (user != null && user!.zones.isNotEmpty) return user!.zones;
    return const [];
  }

  int? _pickDefaultZoneId(EngineerUser? u) {
    if (u == null || u.zones.isEmpty) return null;
    if (u.zones.length > 1 || u.assignedOltIds.length > 1) return null;
    return u.zones.first.id;
  }

  Future<void> init() async {
    final baseUrl = await AppConfig.getBaseUrl();
    final savedToken = await AppConfig.getToken();
    isDark = await AppConfig.getDarkTheme();
    api = EngineerApiClient(baseUrl: baseUrl, token: savedToken);

    if (savedToken != null && savedToken.isNotEmpty) {
      try {
        user = await api.me();
        selectedZoneId = _pickDefaultZoneId(user);
        await refreshHome();
      } catch (_) {
        await AppConfig.setToken(null);
        api.token = null;
        user = null;
      }
    }
    initialized = true;
    notifyListeners();
  }

  Future<void> toggleTheme() async {
    isDark = !isDark;
    await AppConfig.setDarkTheme(isDark);
    notifyListeners();
  }

  Future<void> setServerUrl(String url) async {
    await AppConfig.setBaseUrl(url);
    api.baseUrl = await AppConfig.getBaseUrl();
    notifyListeners();
  }

  Future<void> login(String username, String password, {String? serverUrl}) async {
    loading = true;
    errorMessage = null;
    notifyListeners();
    try {
      if (serverUrl != null && serverUrl.trim().isNotEmpty) {
        await setServerUrl(serverUrl);
      }
      final body = await api.login(username, password);
      await AppConfig.setToken(api.token);
      user = EngineerUser.fromJson(Map<String, dynamic>.from(body['user'] as Map));
      selectedZoneId = _pickDefaultZoneId(user);
      await refreshHome();
    } catch (e) {
      errorMessage = e.toString();
      rethrow;
    } finally {
      loading = false;
      notifyListeners();
    }
  }

  Future<void> selectZone(int? zoneId) async {
    selectedZoneId = zoneId;
    notifyListeners();
    await refreshHome();
  }

  Future<void> refreshHome() async {
    if (!isAuthenticated) return;
    try {
      dashboard = await api.dashboard(zoneId: selectedZoneId);
      if (selectedZoneId == null && dashboard!.zones.length == 1 && (user?.assignedOltIds.length ?? 0) <= 1) {
        selectedZoneId = dashboard!.zones.first.id;
      }
      final unseen = <OntAlertItem>[];
      for (final a in dashboard!.urgentAlerts) {
        final key = '${a.id}:${a.alertType}:${a.statusCode}:${a.rxPower ?? ''}';
        if (_announcedAlertKeys.add(key)) {
          unseen.add(a);
        }
      }
      if (unseen.isNotEmpty) {
        pendingAlertBanners = unseen;
      }
      notifyListeners();
    } catch (e) {
      errorMessage = e.toString();
      notifyListeners();
    }
    if (availableUpdate == null) {
      checkAppUpdate(silent: true);
    }
    if (enableAutoDutySync && (user?.isOnDuty ?? false)) {
      await syncLiveDutyLocationIfDue();
    }
  }

  Future<void> syncLiveDutyLocationIfDue({bool force = false}) async {
    if (!isAuthenticated || !(user?.isOnDuty ?? false)) return;
    final now = DateTime.now();
    if (!force &&
        _lastAutoGpsSyncAt != null &&
        now.difference(_lastAutoGpsSyncAt!) < const Duration(minutes: 4)) {
      return;
    }
    _lastAutoGpsSyncAt = now;
    try {
      final svc = locationService ?? PrecisionLocationService();
      final reading = await svc.getCurrentSample();
      if (reading.hasFix &&
          reading.latitude != null &&
          reading.longitude != null &&
          (reading.accuracyMeters ?? 999) <= 25.0) {
        await api.hrPingLocation(
          latitude: reading.latitude!,
          longitude: reading.longitude!,
          accuracyM: reading.accuracyMeters,
          eventType: 'ping',
          note: 'Auto Duty Sync',
        );
      }
    } catch (_) {}
  }

  List<OntAlertItem> takePendingAlertBanners() {
    if (pendingAlertBanners.isEmpty) return const [];
    final items = List<OntAlertItem>.from(pendingAlertBanners);
    pendingAlertBanners = const [];
    return items;
  }

  Future<InstallContext> loadInstallContext({
    int? zoneId,
    bool includeAllOlts = false,
    bool forceRefresh = false,
  }) async {
    final targetZone = zoneId ?? selectedZoneId;
    if (!forceRefresh &&
        !includeAllOlts &&
        installContext != null &&
        installContext!.selectedZoneId == targetZone) {
      return installContext!;
    }
    installContext = await api.installContext(zoneId: targetZone, includeAllOlts: includeAllOlts);
    notifyListeners();
    return installContext!;
  }

  Future<AppUpdateInfo?> checkAppUpdate({bool silent = false}) async {
    try {
      final info = await updateService.checkForUpdate();
      availableUpdate = info;
      notifyListeners();
      return info;
    } catch (_) {
      if (!silent) rethrow;
      return null;
    }
  }

  Future<EngineerUser> updateProfile({
    String? fullName,
    String? phone,
    String? currentPassword,
    String? newPassword,
    String? confirmPassword,
    String? photoBase64,
    bool removePhoto = false,
  }) async {
    final updated = await api.updateProfile(
      fullName: fullName,
      phone: phone,
      currentPassword: currentPassword,
      newPassword: newPassword,
      confirmPassword: confirmPassword,
      photoBase64: photoBase64,
      removePhoto: removePhoto,
    );
    user = updated;
    notifyListeners();
    return updated;
  }

  Future<void> logout() async {
    await api.logout();
    await AppConfig.setToken(null);
    user = null;
    dashboard = null;
    installContext = null;
    selectedZoneId = null;
    _announcedAlertKeys.clear();
    pendingAlertBanners = const [];
    notifyListeners();
  }
}
