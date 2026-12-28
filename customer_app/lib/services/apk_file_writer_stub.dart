import 'package:http/http.dart' as http;

Future<String?> findVerifiedCachedApkImpl({
  required String directoryPath,
  required String fileName,
  required String releaseKey,
  int? expectedBytes,
}) async =>
    null;

Future<String> streamUrlToFileImpl({
  required http.Client client,
  required Uri url,
  required String directoryPath,
  required String fileName,
  required void Function(int received, int total) onProgress,
  String? releaseKey,
  int? expectedBytes,
}) async {
  throw UnsupportedError('Direct APK installation is only supported on Android.');
}
