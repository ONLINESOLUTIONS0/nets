package `in`.absnet.absnet_customer

import android.Manifest
import android.app.Activity
import android.app.KeyguardManager
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.hardware.biometrics.BiometricManager
import android.hardware.biometrics.BiometricPrompt
import android.media.MediaPlayer
import android.net.Uri
import android.os.Build
import android.os.CancellationSignal
import android.provider.Settings
import androidx.core.app.ActivityCompat
import androidx.core.content.ContextCompat
import androidx.core.content.FileProvider
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.io.File

class MainActivity : FlutterActivity() {
    companion object {
        private const val UPDATER_CHANNEL = "in.absnet.absnet_customer/updater"
        private const val BIOMETRIC_CHANNEL = "in.absnet.absnet_customer/biometric"
        private const val DEVICE_CHANNEL = "in.absnet.absnet_customer/device"

        private const val REQ_KEYGUARD = 9201
        private const val REQ_POST_NOTIF = 9202
    }

    private var pendingBiometricResult: MethodChannel.Result? = null
    private var pendingNotifPermResult: MethodChannel.Result? = null
    private var activePlayer: MediaPlayer? = null

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        ensureAlertChannel()

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, UPDATER_CHANNEL)
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "getAppInfo" -> {
                        try {
                            val pkgInfo = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
                                packageManager.getPackageInfo(
                                    packageName,
                                    PackageManager.PackageInfoFlags.of(0)
                                )
                            } else {
                                @Suppress("DEPRECATION")
                                packageManager.getPackageInfo(packageName, 0)
                            }
                            val versionCode = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
                                pkgInfo.longVersionCode.toInt()
                            } else {
                                @Suppress("DEPRECATION")
                                pkgInfo.versionCode
                            }
                            val canInstall = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                                packageManager.canRequestPackageInstalls()
                            } else {
                                true
                            }
                            result.success(
                                mapOf(
                                    "versionName" to (pkgInfo.versionName ?: "1.0.0"),
                                    "versionCode" to versionCode,
                                    "packageName" to packageName,
                                    "cacheDir" to cacheDir.absolutePath,
                                    "canRequestPackageInstalls" to canInstall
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
                                ).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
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
                            result.error("INVALID_PATH", "APK file path missing", null)
                            return@setMethodCallHandler
                        }
                        try {
                            val file = File(path).canonicalFile
                            if (!file.exists() || file.length() < 100000) {
                                result.error("MISSING_APK", "Downloaded APK file is missing or incomplete", null)
                                return@setMethodCallHandler
                            }
                            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O &&
                                !packageManager.canRequestPackageInstalls()
                            ) {
                                val permIntent = Intent(
                                    Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES,
                                    Uri.parse("package:$packageName")
                                ).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                                startActivity(permIntent)
                                result.success("permission_needed")
                                return@setMethodCallHandler
                            }

                            val archiveInfo = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
                                packageManager.getPackageArchiveInfo(
                                    file.absolutePath,
                                    PackageManager.PackageInfoFlags.of(0)
                                )
                            } else {
                                @Suppress("DEPRECATION")
                                packageManager.getPackageArchiveInfo(file.absolutePath, 0)
                            }
                            if (archiveInfo == null) {
                                file.delete()
                                File("${file.absolutePath}.meta").delete()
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

                            val apkUri = FileProvider.getUriForFile(
                                this,
                                "$packageName.fileprovider",
                                file
                            )
                            val installIntent = Intent(Intent.ACTION_VIEW).apply {
                                setDataAndType(apkUri, "application/vnd.android.package-archive")
                                addFlags(
                                    Intent.FLAG_ACTIVITY_NEW_TASK or
                                        Intent.FLAG_GRANT_READ_URI_PERMISSION or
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
                                    apkUri,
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

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, BIOMETRIC_CHANNEL)
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "canAuthenticate" -> result.success(canAuthenticateDevice())
                    "authenticate" -> {
                        val title = call.argument<String>("title") ?: "Unlock ABSNET Customer App"
                        val subtitle = call.argument<String>("subtitle")
                            ?: "Use fingerprint or screen lock to continue"
                        startBiometricPrompt(title, subtitle, result)
                    }
                    else -> result.notImplemented()
                }
            }

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, DEVICE_CHANNEL)
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "openAppSettings" -> {
                        try {
                            val intent = Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS).apply {
                                data = Uri.fromParts("package", packageName, null)
                                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                            }
                            startActivity(intent)
                            result.success(true)
                        } catch (_: Exception) {
                            result.success(false)
                        }
                    }

                    "ensureNotificationPermission" -> ensureNotificationPermission(result)

                    "playAbsTune" -> {
                        playRawAbsTune()
                        result.success(true)
                    }

                    "showAlertNotification" -> {
                        val title = call.argument<String>("title") ?: "ABSNET Customer Alert"
                        val body = call.argument<String>("body") ?: ""
                        val playTune = call.argument<Boolean>("playTune") ?: true
                        postAlertNotification(title, body, playTune)
                        result.success(true)
                    }

                    "syncExpiryReminders" -> {
                        val expiryDate = call.argument<String>("expiryDate")
                        val planName = call.argument<String>("planName")
                        val fullName = call.argument<String>("fullName")
                        val unpaidDue = (call.argument<Number>("unpaidDue"))?.toDouble() ?: 0.0
                        val playTune = call.argument<Boolean>("playTune") ?: true
                        val scheduled = ExpiryReminderScheduler.scheduleAll(
                            context = applicationContext,
                            expiryDateRaw = expiryDate,
                            planName = planName,
                            fullName = fullName,
                            unpaidDue = unpaidDue,
                            playTune = playTune
                        )
                        result.success(scheduled)
                    }

                    "cancelExpiryReminders" -> {
                        ExpiryReminderScheduler.cancelAll(applicationContext)
                        result.success(true)
                    }

                    else -> result.notImplemented()
                }
            }
    }

    private fun canAuthenticateDevice(): Boolean {
        val kg = getSystemService(Context.KEYGUARD_SERVICE) as? KeyguardManager
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
            val bm = getSystemService(Context.BIOMETRIC_SERVICE) as? BiometricManager
            if (bm != null) {
                val status = bm.canAuthenticate(
                    BiometricManager.Authenticators.BIOMETRIC_WEAK or
                        BiometricManager.Authenticators.DEVICE_CREDENTIAL
                )
                if (status == BiometricManager.BIOMETRIC_SUCCESS) {
                    return true
                }
            }
        } else if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
            if (kg?.isDeviceSecure == true) return true
        }
        return kg?.isDeviceSecure == true
    }

    private fun startBiometricPrompt(
        title: String,
        subtitle: String,
        result: MethodChannel.Result
    ) {
        pendingBiometricResult?.let {
            try {
                it.success(false)
            } catch (_: Exception) {}
        }
        pendingBiometricResult = result

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
            try {
                val builder = BiometricPrompt.Builder(this)
                    .setTitle(title)
                    .setSubtitle(subtitle)

                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
                    builder.setAllowedAuthenticators(
                        BiometricManager.Authenticators.BIOMETRIC_STRONG or
                            BiometricManager.Authenticators.BIOMETRIC_WEAK or
                            BiometricManager.Authenticators.DEVICE_CREDENTIAL
                    )
                } else {
                    @Suppress("DEPRECATION")
                    builder.setDeviceCredentialAllowed(true)
                }

                val prompt = builder.build()
                prompt.authenticate(
                    CancellationSignal(),
                    mainExecutor,
                    object : BiometricPrompt.AuthenticationCallback() {
                        override fun onAuthenticationSucceeded(res: BiometricPrompt.AuthenticationResult?) {
                            finishBiometric(true)
                        }

                        override fun onAuthenticationFailed() {
                            // Keep listening until user cancels or succeeds
                        }

                        override fun onAuthenticationError(errorCode: Int, errString: CharSequence?) {
                            finishBiometric(false)
                        }
                    }
                )
                return
            } catch (_: Exception) {
                // Fall back to Keyguard confirm intent below
            }
        }

        val kg = getSystemService(Context.KEYGUARD_SERVICE) as? KeyguardManager
        @Suppress("DEPRECATION")
        val confirmIntent = kg?.createConfirmDeviceCredentialIntent(title, subtitle)
        if (confirmIntent != null) {
            @Suppress("DEPRECATION")
            startActivityForResult(confirmIntent, REQ_KEYGUARD)
        } else {
            finishBiometric(false)
        }
    }

    private fun finishBiometric(success: Boolean) {
        val cb = pendingBiometricResult
        pendingBiometricResult = null
        runOnUiThread {
            try {
                cb?.success(success)
            } catch (_: Exception) {}
        }
    }

    @Suppress("DEPRECATION")
    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)
        if (requestCode == REQ_KEYGUARD) {
            finishBiometric(resultCode == Activity.RESULT_OK)
        }
    }

    private fun ensureNotificationPermission(result: MethodChannel.Result) {
        ensureAlertChannel()
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            val granted = ContextCompat.checkSelfPermission(
                this,
                Manifest.permission.POST_NOTIFICATIONS
            ) == PackageManager.PERMISSION_GRANTED
            if (!granted) {
                pendingNotifPermResult = result
                ActivityCompat.requestPermissions(
                    this,
                    arrayOf(Manifest.permission.POST_NOTIFICATIONS),
                    REQ_POST_NOTIF
                )
                return
            }
        }
        result.success(true)
    }

    override fun onRequestPermissionsResult(
        requestCode: Int,
        permissions: Array<out String>,
        grantResults: IntArray
    ) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults)
        if (requestCode == REQ_POST_NOTIF) {
            val granted = grantResults.isNotEmpty() && grantResults[0] == PackageManager.PERMISSION_GRANTED
            val cb = pendingNotifPermResult
            pendingNotifPermResult = null
            cb?.success(granted)
        }
    }

    private fun ensureAlertChannel() {
        ExpiryReminderScheduler.ensureChannels(applicationContext)
    }

    private fun playRawAbsTune() {
        runOnUiThread {
            try {
                activePlayer?.release()
                activePlayer = MediaPlayer.create(this, R.raw.absnet_tune)?.apply {
                    setOnCompletionListener {
                        it.release()
                        if (activePlayer === it) activePlayer = null
                    }
                    start()
                }
            } catch (_: Exception) {}
        }
    }

    private fun postAlertNotification(title: String, body: String, playTune: Boolean) {
        if (playTune) {
            playRawAbsTune()
        }
        ExpiryReminderScheduler.postSystemNotification(
            context = applicationContext,
            notificationId = (System.currentTimeMillis() % 100000).toInt(),
            title = title,
            body = body,
            playTune = playTune
        )
    }

    override fun onDestroy() {
        activePlayer?.release()
        activePlayer = null
        super.onDestroy()
    }
}
