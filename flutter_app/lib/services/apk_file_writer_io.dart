import 'dart:async';
import 'dart:io';
import 'package:http/http.dart' as http;

Future<String?> findVerifiedCachedApkImpl({
  required String directoryPath,
  required String fileName,
  required String releaseKey,
  int? expectedBytes,
}) async {
  if (directoryPath.trim().isEmpty || releaseKey.trim().isEmpty) return null;
  final dir = Directory('$directoryPath/updates');
  final outFile = File('${dir.path}/$fileName');
  final metaFile = File('${dir.path}/$fileName.meta');
  if (!await outFile.exists() || !await metaFile.exists()) return null;

  final size = await outFile.length();
  if (size < 1000000) return null;
  if (expectedBytes != null && expectedBytes > 0 && size != expectedBytes) {
    return null;
  }

  final metaRaw = (await metaFile.readAsString()).trim();
  if (metaRaw == '$releaseKey|$size') {
    return outFile.path;
  }
  return null;
}

Future<String> streamUrlToFileImpl({
  required http.Client client,
  required Uri url,
  required String directoryPath,
  required String fileName,
  required void Function(int received, int total) onProgress,
  String? releaseKey,
  int? expectedBytes,
}) async {
  final dir = Directory('$directoryPath/updates');
  if (!await dir.exists()) {
    await dir.create(recursive: true);
  }

  if (releaseKey != null && releaseKey.isNotEmpty) {
    final existing = await findVerifiedCachedApkImpl(
      directoryPath: directoryPath,
      fileName: fileName,
      releaseKey: releaseKey,
      expectedBytes: expectedBytes,
    );
    if (existing != null) {
      final sz = await File(existing).length();
      onProgress(sz, sz);
      return existing;
    }
  }

  final outFile = File('${dir.path}/$fileName');
  final partFile = File('${dir.path}/$fileName.part');
  final metaFile = File('${dir.path}/$fileName.meta');
  if (await partFile.exists()) {
    await partFile.delete();
  }

  final req = http.Request('GET', url);
  req.headers['Cache-Control'] = 'no-cache';
  final streamed = await client.send(req).timeout(const Duration(seconds: 45));
  if (streamed.statusCode < 200 || streamed.statusCode >= 300) {
    throw Exception('Download failed (HTTP ${streamed.statusCode}).');
  }
  final headerTotal = streamed.contentLength ?? 0;
  final total = headerTotal > 0 ? headerTotal : (expectedBytes ?? 0);
  var received = 0;
  final sink = partFile.openWrite();
  var failed = false;
  try {
    await for (final chunk
        in streamed.stream.timeout(const Duration(seconds: 45))) {
      sink.add(chunk);
      received += chunk.length;
      onProgress(received, total);
    }
    await sink.flush();
  } catch (_) {
    failed = true;
    rethrow;
  } finally {
    await sink.close();
    if (failed && await partFile.exists()) {
      await partFile.delete();
    }
  }

  if (received <= 0 || (total > 0 && received != total)) {
    if (await partFile.exists()) await partFile.delete();
    throw Exception('Incomplete APK download ($received / $total bytes). Please retry.');
  }

  if (await outFile.exists()) {
    await outFile.delete();
  }
  await partFile.rename(outFile.path);
  if (releaseKey != null && releaseKey.isNotEmpty) {
    await metaFile.writeAsString('$releaseKey|$received', flush: true);
  }
  return outFile.path;
}
