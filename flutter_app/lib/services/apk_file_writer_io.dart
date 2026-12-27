import 'dart:io';
import 'package:http/http.dart' as http;

Future<String> streamUrlToFileImpl({
  required http.Client client,
  required Uri url,
  required String directoryPath,
  required String fileName,
  required void Function(int received, int total) onProgress,
}) async {
  final dir = Directory('$directoryPath/updates');
  if (!await dir.exists()) {
    await dir.create(recursive: true);
  }
  final outFile = File('${dir.path}/$fileName');
  final req = http.Request('GET', url);
  final streamed = await client.send(req).timeout(const Duration(minutes: 4));
  if (streamed.statusCode < 200 || streamed.statusCode >= 300) {
    throw Exception('Download failed (HTTP ${streamed.statusCode}).');
  }
  final total = streamed.contentLength ?? 0;
  var received = 0;
  final sink = outFile.openWrite();
  try {
    await for (final chunk in streamed.stream) {
      sink.add(chunk);
      received += chunk.length;
      onProgress(received, total);
    }
  } finally {
    await sink.close();
  }
  return outFile.path;
}
