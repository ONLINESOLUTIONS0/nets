import 'package:material_ui/material_ui.dart';
import '../models/engineer_models.dart';
import '../services/precision_location_service.dart';
import '../state/app_state.dart';
import 'precision_gps_sheet.dart';

class FatLocationSheet {
  static Future<FatBox?> open(
    BuildContext context, {
    required AppState appState,
    required FatBox fat,
    PrecisionLocationService? locationService,
  }) {
    return PrecisionGpsSheet.open<FatBox>(
      context,
      title: fat.hasCoordinates
          ? 'Update FAT Location • ${fat.code}'
          : 'Add FAT Location • ${fat.code}',
      initialLandmark: fat.location,
      showNotesField: true,
      locationService: locationService,
      onComplete: (res) => appState.api.updateFatLocation(
        odbId: fat.id,
        latitude: res.latitude,
        longitude: res.longitude,
        accuracyM: res.accuracyMeters,
        fatLocation: res.landmark,
        locationNotes: res.notes,
      ),
    );
  }
}
