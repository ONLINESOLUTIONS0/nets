package `in`.absnet.absnet_engineer

import android.Manifest
import android.annotation.SuppressLint
import android.app.Activity
import android.app.KeyguardManager
import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.ContentResolver
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.hardware.biometrics.BiometricManager
import android.hardware.biometrics.BiometricPrompt
import android.location.Location
import android.location.LocationListener
import android.location.LocationManager
import android.media.AudioAttributes
import android.media.MediaPlayer
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.os.CancellationSignal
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
    private val biometricChannel = "in.absnet.absnet_engineer/biometric"
    private val deviceChannel = "in.absnet.absnet_engineer/device"
    private val absAlertChannelId = "absnet_priority_alerts"
    private val locationPermissionReqCode = 4409
    private val cameraPermissionReqCode = 4410
    private val notificationPermissionReqCode = 4411
    private val deviceCredentialReqCode = 4412

    private var pendingLocationPermissionResult: MethodChannel.Result? = null
    private var pendingCameraPermissionResult: MethodChannel.Result? = null
    private var pendingNotificationPermissionResult: MethodChannel.Result? = null
    private var pendingBiometricResult: MethodChannel.Result? = null
    private var biometricCancelSignal: CancellationSignal? = null
    private var activeTunePlayer: MediaPlayer? = null
    private var locationManager: LocationManager? = null
    private var activeLocationListener: LocationListener? = null
    private val gnssSamples = mutableListOf<Location>()
    private var bestFix: Location? = null
    private var latestFix: Location? = null

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        createAbsAlertChannel()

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

                    "canRequestPackageInstalls" -> {
                        val canInstall = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                            packageManager.canRequestPackageInstalls()
                        } else {
                            true
                        }
                        result.success(canInstall)
                    }

                    "openInstallPermissionSettings" -> {
                        try {
                            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                                val permIntent = Intent(
                                    Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES,
                                    Uri.parse("package:$packageName")
                                ).apply {
                                    addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                                }
                                startActivity(permIntent)
                            }
                            result.success(true)
                        } catch (e: Exception) {
                            result.error("SETTINGS_ERROR", e.message, null)
                        }
                    }

                    "installApk" -> {
                        val path = call.argument<String>("path")
                        if (path.isNullOrBlank()) {
                            result.error("INVALID_PATH", "APK file path is empty.", null)
                            return@setMethodCallHandler
                        }
                        val apkFile = File(path).canonicalFile
                        if (!apkFile.exists() || apkFile.length() < 100000) {
                            result.error("FILE_NOT_FOUND", "Downloaded APK missing or incomplete at $path", null)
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

                            val archiveInfo = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
                                packageManager.getPackageArchiveInfo(
                                    apkFile.absolutePath,
                                    PackageManager.PackageInfoFlags.of(0)
                                )
                            } else {
                                @Suppress("DEPRECATION")
                                packageManager.getPackageArchiveInfo(apkFile.absolutePath, 0)
                            }
                            if (archiveInfo == null) {
                                apkFile.delete()
                                File("${apkFile.absolutePath}.meta").delete()
                                result.error(
                                    "CORRUPT_APK",
                                    "Downloaded APK archive is incomplete or corrupted. Tap Install Update to re-download.",
                                    null
                                )
                                return@setMethodCallHandler
                            }
                            if (archiveInfo.packageName != packageName) {
                                result.error(
                                    "PACKAGE_MISMATCH",
                                    "APK package (${archiveInfo.packageName}) does not match $packageName.",
                                    null
                                )
                                return@setMethodCallHandler
                            }

                            val contentUri = FileProvider.getUriForFile(
                                this,
                                "$packageName.fileprovider",
                                apkFile
                            )
                            val installIntent = Intent(Intent.ACTION_VIEW).apply {
                                setDataAndType(contentUri, "application/vnd.android.package-archive")
                                addFlags(
                                    Intent.FLAG_GRANT_READ_URI_PERMISSION or
                                        Intent.FLAG_ACTIVITY_NEW_TASK or
                                        Intent.FLAG_ACTIVITY_CLEAR_TOP
                                )
                            }
                            val handlers = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
                                packageManager.queryIntentActivities(
                                    installIntent,
                                    PackageManager.ResolveInfoFlags.of(PackageManager.MATCH_DEFAULT_ONLY.toLong())
                                )
                            } else {
                                @Suppress("DEPRECATION")
                                packageManager.queryIntentActivities(installIntent, PackageManager.MATCH_DEFAULT_ONLY)
                            }
                            for (ri in handlers) {
                                grantUriPermission(
                                    ri.activityInfo.packageName,
                                    contentUri,
                                    Intent.FLAG_GRANT_READ_URI_PERMISSION
                                )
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

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, biometricChannel)
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "canAuthenticate" -> result.success(canAuthenticateDevice())
                    "authenticate" -> {
                        val title = call.argument<String>("title") ?: "ABSNET Engineer Unlock"
                        val subtitle = call.argument<String>("subtitle") ?: "Verify fingerprint or device lock"
                        startBiometricPrompt(title, subtitle, result)
                    }
                    else -> result.notImplemented()
                }
            }

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, deviceChannel)
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "ensureCameraPermission" -> ensureCameraPermission(result)
                    "openAppSettings" -> {
                        try {
                            val intent = Intent(
                                Settings.ACTION_APPLICATION_DETAILS_SETTINGS,
                                Uri.parse("package:$packageName")
                            )
                            startActivity(intent)
                            result.success(true)
                        } catch (e: Exception) {
                            result.error("SETTINGS_ERROR", e.message, null)
                        }
                    }
                    "ensureNotificationPermission" -> ensureNotificationPermission(result)
                    "playAbsTune" -> result.success(playAbsTuneInternal())
                    "showAlertNotification" -> {
                        val title = call.argument<String>("title") ?: "ABSNET Network Alert"
                        val body = call.argument<String>("body") ?: ""
                        val playTune = call.argument<Boolean>("playTune") ?: true
                        result.success(postAbsAlertNotification(title, body, playTune))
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
        when (requestCode) {
            locationPermissionReqCode -> {
                val granted = hasFineLocationPermission()
                pendingLocationPermissionResult?.success(granted)
                pendingLocationPermissionResult = null
            }
            cameraPermissionReqCode -> {
                val granted = ContextCompat.checkSelfPermission(
                    this,
                    Manifest.permission.CAMERA
                ) == PackageManager.PERMISSION_GRANTED
                pendingCameraPermissionResult?.success(granted)
                pendingCameraPermissionResult = null
            }
            notificationPermissionReqCode -> {
                val granted = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
                    ContextCompat.checkSelfPermission(
                        this,
                        Manifest.permission.POST_NOTIFICATIONS
                    ) == PackageManager.PERMISSION_GRANTED
                } else {
                    true
                }
                pendingNotificationPermissionResult?.success(granted)
                pendingNotificationPermissionResult = null
            }
        }
    }

    @Suppress("DEPRECATION")
    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)
        if (requestCode == deviceCredentialReqCode) {
            finishBiometricResult(resultCode == Activity.RESULT_OK)
        }
    }

    override fun onDestroy() {
        stopTrackingInternal()
        try {
            biometricCancelSignal?.cancel()
            activeTunePlayer?.release()
            activeTunePlayer = null
        } catch (_: Exception) {}
        super.onDestroy()
    }

    private fun ensureCameraPermission(result: MethodChannel.Result) {
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED) {
            result.success(true)
            return
        }
        pendingCameraPermissionResult?.success(false)
        pendingCameraPermissionResult = result
        ActivityCompat.requestPermissions(this, arrayOf(Manifest.permission.CAMERA), cameraPermissionReqCode)
    }

    private fun ensureNotificationPermission(result: MethodChannel.Result) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.TIRAMISU) {
            result.success(true)
            return
        }
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.POST_NOTIFICATIONS) == PackageManager.PERMISSION_GRANTED) {
            result.success(true)
            return
        }
        pendingNotificationPermissionResult?.success(false)
        pendingNotificationPermissionResult = result
        ActivityCompat.requestPermissions(
            this,
            arrayOf(Manifest.permission.POST_NOTIFICATIONS),
            notificationPermissionReqCode
        )
    }

    private fun canAuthenticateDevice(): Boolean {
        val kg = getSystemService(Context.KEYGUARD_SERVICE) as? KeyguardManager
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
            val bm = getSystemService(Context.BIOMETRIC_SERVICE) as? BiometricManager
            if (bm != null) {
                val res = bm.canAuthenticate(
                    BiometricManager.Authenticators.BIOMETRIC_WEAK or
                        BiometricManager.Authenticators.DEVICE_CREDENTIAL
                )
                if (res == BiometricManager.BIOMETRIC_SUCCESS) {
                    return true
                }
            }
        } else if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            val bm = getSystemService(Context.BIOMETRIC_SERVICE) as? BiometricManager
            @Suppress("DEPRECATION")
            if (bm != null && bm.canAuthenticate() == BiometricManager.BIOMETRIC_SUCCESS) {
                return true
            }
        } else if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
            if (packageManager.hasSystemFeature(PackageManager.FEATURE_FINGERPRINT)) {
                return true
            }
        }
        return kg?.isDeviceSecure == true
    }

    private fun finishBiometricResult(authenticated: Boolean) {
        runOnUiThread {
            val pending = pendingBiometricResult
            pendingBiometricResult = null
            biometricCancelSignal = null
            pending?.success(authenticated)
        }
    }

    private fun startBiometricPrompt(title: String, subtitle: String, result: MethodChannel.Result) {
        pendingBiometricResult?.success(false)
        pendingBiometricResult = result

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
            try {
                val signal = CancellationSignal()
                biometricCancelSignal = signal
                val builder = BiometricPrompt.Builder(this)
                    .setTitle(title)
                    .setSubtitle(subtitle)

                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
                    builder.setAllowedAuthenticators(
                        BiometricManager.Authenticators.BIOMETRIC_WEAK or
                            BiometricManager.Authenticators.DEVICE_CREDENTIAL
                    )
                } else if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
                    @Suppress("DEPRECATION")
                    builder.setDeviceCredentialAllowed(true)
                } else {
                    builder.setNegativeButton(
                        "Cancel",
                        ContextCompat.getMainExecutor(this)
                    ) { _, _ -> finishBiometricResult(false) }
                }

                builder.build().authenticate(
                    signal,
                    ContextCompat.getMainExecutor(this),
                    object : BiometricPrompt.AuthenticationCallback() {
                        override fun onAuthenticationSucceeded(res: BiometricPrompt.AuthenticationResult?) {
                            finishBiometricResult(true)
                        }

                        override fun onAuthenticationFailed() {
                            // Prompt stays open for retry
                        }

                        override fun onAuthenticationError(errorCode: Int, errString: CharSequence?) {
                            finishBiometricResult(false)
                        }
                    }
                )
                return
            } catch (_: Exception) {
                // Fall back to Keyguard confirm credential if OEM BiometricPrompt fails
            }
        }

        val kg = getSystemService(Context.KEYGUARD_SERVICE) as? KeyguardManager
        if (kg != null && kg.isDeviceSecure) {
            @Suppress("DEPRECATION")
            val intent = kg.createConfirmDeviceCredentialIntent(title, subtitle)
            if (intent != null) {
                @Suppress("DEPRECATION")
                startActivityForResult(intent, deviceCredentialReqCode)
                return
            }
        }
        finishBiometricResult(false)
    }

    private fun absTuneUri(): Uri {
        return Uri.parse("${ContentResolver.SCHEME_ANDROID_RESOURCE}://$packageName/${R.raw.absnet_tune}")
    }

    private fun createAbsAlertChannel() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val nm = getSystemService(Context.NOTIFICATION_SERVICE) as? NotificationManager ?: return
        val existing = nm.getNotificationChannel(absAlertChannelId)
        if (existing != null) return
        val attrs = AudioAttributes.Builder()
            .setUsage(AudioAttributes.USAGE_NOTIFICATION)
            .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
            .build()
        val channel = NotificationChannel(
            absAlertChannelId,
            "ABSNET Priority Alerts",
            NotificationManager.IMPORTANCE_HIGH
        ).apply {
            description = "Critical ONT LOS, signal power, lead dispatch, and NOC alerts with ABS tune."
            enableVibration(true)
            setSound(absTuneUri(), attrs)
        }
        nm.createNotificationChannel(channel)
    }

    private fun playAbsTuneInternal(): Boolean {
        return try {
            activeTunePlayer?.let {
                try {
                    if (it.isPlaying) it.stop()
                    it.release()
                } catch (_: Exception) {}
            }
            val player = MediaPlayer.create(this, R.raw.absnet_tune) ?: return false
            activeTunePlayer = player
            player.setOnCompletionListener { mp ->
                try {
                    mp.release()
                } catch (_: Exception) {}
                if (activeTunePlayer === mp) {
                    activeTunePlayer = null
                }
            }
            player.start()
            true
        } catch (_: Exception) {
            false
        }
    }

    private fun postAbsAlertNotification(title: String, body: String, playTune: Boolean): Boolean {
        createAbsAlertChannel()
        if (playTune) {
            playAbsTuneInternal()
        }
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            val granted = ContextCompat.checkSelfPermission(
                this,
                Manifest.permission.POST_NOTIFICATIONS
            ) == PackageManager.PERMISSION_GRANTED
            if (!granted) {
                return playTune
            }
        }
        return try {
            val nm = getSystemService(Context.NOTIFICATION_SERVICE) as? NotificationManager ?: return false
            val launchIntent = Intent(this, MainActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_SINGLE_TOP or Intent.FLAG_ACTIVITY_CLEAR_TOP
            }
            val pendingFlags = PendingIntent.FLAG_UPDATE_CURRENT or
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) PendingIntent.FLAG_IMMUTABLE else 0
            val pendingIntent = PendingIntent.getActivity(this, 0, launchIntent, pendingFlags)

            val builder = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                Notification.Builder(this, absAlertChannelId)
            } else {
                @Suppress("DEPRECATION")
                Notification.Builder(this).setSound(absTuneUri())
            }
            val notif = builder
                .setSmallIcon(applicationInfo.icon)
                .setContentTitle(title)
                .setContentText(body)
                .setStyle(Notification.BigTextStyle().bigText(body))
                .setAutoCancel(true)
                .setContentIntent(pendingIntent)
                .build()
            nm.notify((System.currentTimeMillis() % 100000).toInt(), notif)
            true
        } catch (_: Exception) {
            false
        }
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
