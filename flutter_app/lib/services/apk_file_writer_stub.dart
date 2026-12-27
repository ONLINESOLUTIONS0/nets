import 'package:http/http.dart' as http;

Future<String> streamUrlToFileImpl({
  required http.Client client,
  required Uri url,
  required String directoryPath,
  required String fileName,
  required void Function(int received, int total) onProgress,
}) async {
  throw UnsupportedError('Direct APK installation is only supported on Android.');
}
