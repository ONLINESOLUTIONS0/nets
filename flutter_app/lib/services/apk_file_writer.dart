import 'package:http/http.dart' as http;
import 'apk_file_writer_stub.dart' if (dart.library.io) 'apk_file_writer_io.dart' as impl;

Future<String> streamUrlToFile({
  required http.Client client,
  required Uri url,
  required String directoryPath,
  required String fileName,
  required void Function(int received, int total) onProgress,
}) {
  return impl.streamUrlToFileImpl(
    client: client,
    url: url,
    directoryPath: directoryPath,
    fileName: fileName,
    onProgress: onProgress,
  );
}
