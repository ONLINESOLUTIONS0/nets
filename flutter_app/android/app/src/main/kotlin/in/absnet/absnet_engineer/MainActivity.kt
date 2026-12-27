package `in`.absnet.absnet_engineer

import android.Manifest
import android.annotation.SuppressLint
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.location.Location
import android.location.LocationListener
import android.location.LocationManager
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.os.Looper
import android.provider.Settings
import androidx.core.app.ActivityCompat
import androidx.core.content.ContextCompat
import androidx.core.content.FileProvider
import androidx.core.content.pm.PackageInfoCompat
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.io.File
import kotlin.math.atan2
import kotlin.math.cos
import kotlin.math.max
import kotlin.math.sin
import kotlin.math.sqrt

class MainActivity : FlutterActivity() {
    private val updaterChannel = "in.absnet.absnet_engineer/updater"
    private val locationChannel = "in.absnet.absnet_engineer/location"
    private val locationPermissionReqCode = 4409

    private var pendingLocationPermissionResult: MethodChannel.Result? = null
    private var locationManager: LocationManager? = null
    private var activeLocationListener: LocationListener? = null
    private val gnssSamples = mutableListOf<Location>()
    private var bestFix: Location? = null
    private var latestFix: Location? = null

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, updaterChannel)
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "getAppInfo" -> {
                        try {
                            val pkgInfo = packageManager.getPackageInfo(packageName, 0)
                            val versionCode = PackageInfoCompat.getLongVersionCode(pkgInfo).toInt()
                            val versionName = pkgInfo.versionName ?: "1.0.0"
                            val canInstall = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                                packageManager.canRequestPackageInstalls()
                            } else {
                                true
                            }
                            result.success(
                                mapOf(
                                    "versionCode" to versionCode,
                                    "versionName" to versionName,
                                    "cacheDir" to cacheDir.absolutePath,
                                    "canRequestPackageInstalls" to canInstall,
                                )
                            )
                        } catch (e: Exception) {
                            result.error("APP_INFO_ERROR", e.message, null)
                        }
                    }

                    "installApk" -> {
                        val path = call.argument<String>("path")
                        if (path.isNullOrBlank()) {
                            result.error("INVALID_PATH", "APK file path is empty.", null)
                            return@setMethodCallHandler
                        }
                        val apkFile = File(path)
                        if (!apkFile.exists()) {
                            result.error("FILE_NOT_FOUND", "Downloaded APK not found at $path", null)
                            return@setMethodCallHandler
                        }
                        try {
                            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O &&
                                !packageManager.canRequestPackageInstalls()
                            ) {
                                val permIntent = Intent(
                                    Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES,
                                    Uri.parse("package:$packageName")
                                ).apply {
                                    addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                                }
                                startActivity(permIntent)
                                result.success("permission_needed")
                                return@setMethodCallHandler
                            }

                            val contentUri = FileProvider.getUriForFile(
                                this,
                                "$packageName.fileprovider",
                                apkFile
                            )
                            val installIntent = Intent(Intent.ACTION_VIEW).apply {
                                setDataAndType(contentUri, "application/vnd.android.package-archive")
                                addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                            }
                            startActivity(installIntent)
                            result.success("started")
                        } catch (e: Exception) {
                            result.error("INSTALL_ERROR", e.message, null)
                        }
                    }

                    else -> result.notImplemented()
                }
            }

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, locationChannel)
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "getStatus" -> {
                        result.success(buildStatusMap())
                    }

                    "requestPermission" -> {
                        if (hasFineLocationPermission()) {
                            result.success(true)
                        } else {
                            pendingLocationPermissionResult?.success(false)
                            pendingLocationPermissionResult = result
                            ActivityCompat.requestPermissions(
                                this,
                                arrayOf(
                                    Manifest.permission.ACCESS_FINE_LOCATION,
                                    Manifest.permission.ACCESS_COARSE_LOCATION,
                                ),
                                locationPermissionReqCode
                            )
                        }
                    }

                    "openLocationSettings" -> {
                        try {
                            startActivity(
                                Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS).apply {
                                    addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                                }
                            )
                            result.success(true)
                        } catch (e: Exception) {
                            result.error("SETTINGS_ERROR", e.message, null)
                        }
                    }

                    "startPrecisionTracking" -> {
                        if (!hasFineLocationPermission()) {
                            result.error("PERMISSION_DENIED", "Fine GPS permission not granted.", null)
                            return@setMethodCallHandler
                        }
                        startTrackingInternal()
                        result.success(buildSampleSnapshot())
                    }

                    "getCurrentSample" -> {
                        result.success(buildSampleSnapshot())
                    }

                    "stopPrecisionTracking" -> {
                        stopTrackingInternal()
                        result.success(true)
                    }

                    else -> result.notImplemented()
                }
            }
    }

    override fun onRequestPermissionsResult(
        requestCode: Int,
        permissions: Array<out String>,
        grantResults: IntArray,
    ) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults)
        if (requestCode == locationPermissionReqCode) {
            val granted = hasFineLocationPermission()
            pendingLocationPermissionResult?.success(granted)
            pendingLocationPermissionResult = null
        }
    }

    override fun onDestroy() {
        stopTrackingInternal()
        super.onDestroy()
    }

    private fun hasFineLocationPermission(): Boolean {
        return ContextCompat.checkSelfPermission(
            this,
            Manifest.permission.ACCESS_FINE_LOCATION
        ) == PackageManager.PERMISSION_GRANTED
    }

    private fun getLocManager(): LocationManager {
        if (locationManager == null) {
            locationManager = getSystemService(Context.LOCATION_SERVICE) as LocationManager
        }
        return locationManager!!
    }

    private fun isGpsEnabled(): Boolean {
        val lm = getLocManager()
        val providerEnabled = try {
            lm.isProviderEnabled(LocationManager.GPS_PROVIDER)
        } catch (_: Exception) {
            false
        }
        val overallEnabled = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
            try {
                lm.isLocationEnabled
            } catch (_: Exception) {
                providerEnabled
            }
        } else {
            providerEnabled
        }
        return providerEnabled || overallEnabled
    }

    private fun buildStatusMap(): Map<String, Any> {
        return mapOf(
            "hasFinePermission" to hasFineLocationPermission(),
            "gpsEnabled" to isGpsEnabled(),
        )
    }

    @SuppressLint("MissingPermission")
    private fun startTrackingInternal() {
        stopTrackingInternal()
        gnssSamples.clear()
        bestFix = null
        latestFix = null

        val lm = getLocManager()
        val providers = mutableListOf<String>()
        if (lm.allProviders.contains(LocationManager.GPS_PROVIDER)) {
            providers.add(LocationManager.GPS_PROVIDER)
        }
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S && lm.allProviders.contains(LocationManager.FUSED_PROVIDER)) {
            providers.add(LocationManager.FUSED_PROVIDER)
        }
        if (lm.allProviders.contains(LocationManager.NETWORK_PROVIDER)) {
            providers.add(LocationManager.NETWORK_PROVIDER)
        }

        // Seed only recent fresh GNSS lastKnownLocation if < 30s old and high quality
        val nowMs = System.currentTimeMillis()
        for (p in providers) {
            try {
                val last = lm.getLastKnownLocation(p)
                if (last != null && (nowMs - last.time) <= 30_000L && last.hasAccuracy() && last.accuracy <= 10.0f) {
                    recordLocation(last)
                }
            } catch (_: Exception) {
            }
        }

        val listener = object : LocationListener {
            override fun onLocationChanged(location: Location) {
                recordLocation(location)
            }

            override fun onProviderEnabled(provider: String) {}
            override fun onProviderDisabled(provider: String) {}
            @Deprecated("Deprecated in Android API 29")
            override fun onStatusChanged(provider: String?, status: Int, extras: Bundle?) {}
        }
        activeLocationListener = listener

        for (p in providers) {
            try {
                lm.requestLocationUpdates(p, 450L, 0f, listener, Looper.getMainLooper())
            } catch (_: Exception) {
            }
        }
    }

    private fun stopTrackingInternal() {
        val listener = activeLocationListener
        if (listener != null) {
            try {
                getLocManager().removeUpdates(listener)
            } catch (_: Exception) {
            }
            activeLocationListener = null
        }
    }

    private fun recordLocation(loc: Location) {
        if (!loc.hasAccuracy() || loc.accuracy <= 0f) return
        latestFix = loc

        val isGnss = loc.provider == LocationManager.GPS_PROVIDER ||
            (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S && loc.provider == LocationManager.FUSED_PROVIDER)

        if (isGnss || bestFix == null || loc.accuracy < bestFix!!.accuracy) {
            if (bestFix == null || loc.accuracy < bestFix!!.accuracy) {
                bestFix = loc
            }
        }

        if (isGnss && loc.accuracy <= 6.5f) {
            val cutoffMs = System.currentTimeMillis() - 25_000L
            gnssSamples.removeAll { it.time < cutoffMs }
            // Reset cluster if engineer walked > 6m away from earlier spot
            val anchor = gnssSamples.lastOrNull()
            if (anchor != null && anchor.distanceTo(loc) > 6.0f) {
                gnssSamples.clear()
            }
            gnssSamples.add(loc)
            if (gnssSamples.size > 12) {
                gnssSamples.removeAt(0)
            }
        }
    }

    private fun buildSampleSnapshot(): Map<String, Any?> {
        val status = buildStatusMap()
        val best = bestFix ?: latestFix

        if (best != null && best.accuracy <= 4.0f) {
            return status + mapOf(
                "hasFix" to true,
                "latitude" to best.latitude,
                "longitude" to best.longitude,
                "accuracy" to best.accuracy.toDouble(),
                "rawAccuracy" to best.accuracy.toDouble(),
                "provider" to (best.provider ?: "gps"),
                "sampleCount" to max(1, gnssSamples.size),
            )
        }

        // Stationary weighted GNSS averaging when >= 3 tight fixes cluster within 3.5m
        if (gnssSamples.size >= 3) {
            var sumW = 0.0
            var sumLat = 0.0
            var sumLng = 0.0
            var minRawAcc = Double.MAX_VALUE
            for (s in gnssSamples) {
                val acc = s.accuracy.toDouble().coerceAtLeast(0.5)
                val w = 1.0 / (acc * acc)
                sumW += w
                sumLat += s.latitude * w
                sumLng += s.longitude * w
                if (acc < minRawAcc) minRawAcc = acc
            }
            if (sumW > 0.0) {
                val meanLat = sumLat / sumW
                val meanLng = sumLng / sumW
                var maxSpreadM = 0.0
                for (s in gnssSamples) {
                    val d = haversineMeters(meanLat, meanLng, s.latitude, s.longitude)
                    if (d > maxSpreadM) maxSpreadM = d
                }
                if (maxSpreadM <= 3.5) {
                    val combinedSigma = maxOf(minRawAcc * 0.55, 1.0 / sqrt(sumW))
                    return status + mapOf(
                        "hasFix" to true,
                        "latitude" to meanLat,
                        "longitude" to meanLng,
                        "accuracy" to combinedSigma,
                        "rawAccuracy" to minRawAcc,
                        "provider" to "gnss_averaged",
                        "sampleCount" to gnssSamples.size,
                    )
                }
            }
        }

        if (best == null) {
            return status + mapOf("hasFix" to false, "sampleCount" to 0)
        }

        return status + mapOf(
            "hasFix" to true,
            "latitude" to best.latitude,
            "longitude" to best.longitude,
            "accuracy" to best.accuracy.toDouble(),
            "rawAccuracy" to best.accuracy.toDouble(),
            "provider" to (best.provider ?: "gps"),
            "sampleCount" to gnssSamples.size,
        )
    }

    private fun haversineMeters(lat1: Double, lon1: Double, lat2: Double, lon2: Double): Double {
        val earthRadius = 6371000.0
        val dLat = Math.toRadians(lat2 - lat1)
        val dLon = Math.toRadians(lon2 - lon1)
        val a = sin(dLat / 2) * sin(dLat / 2) +
            cos(Math.toRadians(lat1)) * cos(Math.toRadians(lat2)) *
            sin(dLon / 2) * sin(dLon / 2)
        return earthRadius * 2.0 * atan2(sqrt(a), sqrt(1.0 - a))
    }
}
