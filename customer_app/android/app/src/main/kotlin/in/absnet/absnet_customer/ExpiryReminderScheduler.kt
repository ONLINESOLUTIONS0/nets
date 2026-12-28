package `in`.absnet.absnet_customer

import android.app.AlarmManager
import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.ContentResolver
import android.content.Context
import android.content.Intent
import android.media.AudioAttributes
import android.net.Uri
import android.os.Build
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Locale

object ExpiryReminderScheduler {
    const val ACTION_EXPIRY_REMINDER = "in.absnet.absnet_customer.ACTION_EXPIRY_REMINDER"
    const val EXTRA_DAYS_LEFT = "days_left"
    const val EXTRA_EXPIRY_DATE = "expiry_date"
    const val EXTRA_PLAN_NAME = "plan_name"
    const val EXTRA_FULL_NAME = "full_name"
    const val EXTRA_UNPAID_DUE = "unpaid_due"

    const val ALERT_CHANNEL_ID = "absnet_priority_alerts_v1"
    const val SILENT_CHANNEL_ID = "absnet_silent_alerts_v1"

    private const val PREFS_NAME = "absnet_expiry_reminders_v1"
    private const val KEY_EXPIRY_DATE = "expiry_date"
    private const val KEY_PLAN_NAME = "plan_name"
    private const val KEY_FULL_NAME = "full_name"
    private const val KEY_UNPAID_DUE = "unpaid_due"
    private const val KEY_PLAY_TUNE = "play_tune"

    private val MILESTONES = intArrayOf(7, 3, 2, 1, 0)

    private fun requestCodeFor(daysLeft: Int): Int = 7000 + daysLeft

    fun alertTuneUri(context: Context): Uri =
        Uri.parse("${ContentResolver.SCHEME_ANDROID_RESOURCE}://${context.packageName}/raw/absnet_tune")

    fun ensureChannels(context: Context) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val mgr = context.getSystemService(Context.NOTIFICATION_SERVICE) as? NotificationManager ?: return

        if (mgr.getNotificationChannel(ALERT_CHANNEL_ID) == null) {
            val attrs = AudioAttributes.Builder()
                .setUsage(AudioAttributes.USAGE_NOTIFICATION)
                .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                .build()
            val alertChannel = NotificationChannel(
                ALERT_CHANNEL_ID,
                "ABSNET Customer Alerts",
                NotificationManager.IMPORTANCE_HIGH
            ).apply {
                description = "Bill due, 7/3/2/1-day plan expiry, and support alerts with ABS Tune"
                setSound(alertTuneUri(context), attrs)
                enableVibration(true)
            }
            mgr.createNotificationChannel(alertChannel)
        }

        if (mgr.getNotificationChannel(SILENT_CHANNEL_ID) == null) {
            val silentChannel = NotificationChannel(
                SILENT_CHANNEL_ID,
                "ABSNET Quiet Reminders",
                NotificationManager.IMPORTANCE_DEFAULT
            ).apply {
                description = "Quiet plan expiry and billing notifications when ABS Tune is muted"
                setSound(null, null)
            }
            mgr.createNotificationChannel(silentChannel)
        }
    }

    fun isPlayTuneEnabled(context: Context): Boolean {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        return prefs.getBoolean(KEY_PLAY_TUNE, true)
    }

    fun postSystemNotification(
        context: Context,
        notificationId: Int,
        title: String,
        body: String,
        playTune: Boolean
    ) {
        ensureChannels(context)
        try {
            val mgr = context.getSystemService(Context.NOTIFICATION_SERVICE) as? NotificationManager ?: return
            val channelId = if (playTune) ALERT_CHANNEL_ID else SILENT_CHANNEL_ID
            val builder = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                Notification.Builder(context, channelId)
            } else {
                @Suppress("DEPRECATION")
                Notification.Builder(context).apply {
                    if (playTune) {
                        setSound(alertTuneUri(context))
                    }
                }
            }

            val launchIntent = context.packageManager.getLaunchIntentForPackage(context.packageName)?.apply {
                flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP
            }
            val tapPi = launchIntent?.let {
                PendingIntent.getActivity(
                    context,
                    notificationId,
                    it,
                    PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
                )
            }

            builder
                .setSmallIcon(R.mipmap.ic_launcher)
                .setContentTitle(title)
                .setContentText(body)
                .setStyle(Notification.BigTextStyle().bigText(body))
                .setAutoCancel(true)
            if (tapPi != null) {
                builder.setContentIntent(tapPi)
            }

            mgr.notify(notificationId, builder.build())
        } catch (_: Exception) {}
    }

    fun scheduleAll(
        context: Context,
        expiryDateRaw: String?,
        planName: String?,
        fullName: String?,
        unpaidDue: Double,
        playTune: Boolean
    ): Int {
        val cleanDate = expiryDateRaw?.trim()?.take(10) ?: ""
        if (cleanDate.isEmpty()) {
            cancelAll(context)
            return 0
        }

        val parsed = try {
            SimpleDateFormat("yyyy-MM-dd", Locale.US).apply { isLenient = false }.parse(cleanDate)
        } catch (_: Exception) {
            null
        }
        if (parsed == null) {
            cancelAll(context)
            return 0
        }

        context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE).edit()
            .putString(KEY_EXPIRY_DATE, cleanDate)
            .putString(KEY_PLAN_NAME, planName ?: "Broadband")
            .putString(KEY_FULL_NAME, fullName ?: "Subscriber")
            .putFloat(KEY_UNPAID_DUE, unpaidDue.toFloat())
            .putBoolean(KEY_PLAY_TUNE, playTune)
            .apply()

        cancelAlarmIntents(context)

        val alarmMgr = context.getSystemService(Context.ALARM_SERVICE) as? AlarmManager ?: return 0
        val nowMs = System.currentTimeMillis()
        var scheduledCount = 0

        for (daysBefore in MILESTONES) {
            val triggerCal = Calendar.getInstance().apply {
                time = parsed
                add(Calendar.DAY_OF_YEAR, -daysBefore)
                set(Calendar.HOUR_OF_DAY, 10)
                set(Calendar.MINUTE, 0)
                set(Calendar.SECOND, 0)
                set(Calendar.MILLISECOND, 0)
            }
            val triggerAtMs = triggerCal.timeInMillis
            if (triggerAtMs <= nowMs) {
                continue
            }

            val intent = Intent(context, ExpiryReminderReceiver::class.java).apply {
                action = ACTION_EXPIRY_REMINDER
                putExtra(EXTRA_DAYS_LEFT, daysBefore)
                putExtra(EXTRA_EXPIRY_DATE, cleanDate)
                putExtra(EXTRA_PLAN_NAME, planName ?: "Broadband")
                putExtra(EXTRA_FULL_NAME, fullName ?: "Subscriber")
                putExtra(EXTRA_UNPAID_DUE, unpaidDue)
            }
            val pi = PendingIntent.getBroadcast(
                context,
                requestCodeFor(daysBefore),
                intent,
                PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
            )

            try {
                val canExact = Build.VERSION.SDK_INT < Build.VERSION_CODES.S || alarmMgr.canScheduleExactAlarms()
                if (canExact) {
                    alarmMgr.setExactAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, triggerAtMs, pi)
                } else {
                    alarmMgr.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, triggerAtMs, pi)
                }
                scheduledCount++
            } catch (_: SecurityException) {
                try {
                    alarmMgr.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, triggerAtMs, pi)
                    scheduledCount++
                } catch (_: Exception) {}
            } catch (_: Exception) {}
        }

        return scheduledCount
    }

    fun rescheduleFromStorage(context: Context): Int {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        val expiryDate = prefs.getString(KEY_EXPIRY_DATE, null) ?: return 0
        val planName = prefs.getString(KEY_PLAN_NAME, "Broadband")
        val fullName = prefs.getString(KEY_FULL_NAME, "Subscriber")
        val unpaidDue = prefs.getFloat(KEY_UNPAID_DUE, 0f).toDouble()
        val playTune = prefs.getBoolean(KEY_PLAY_TUNE, true)
        return scheduleAll(context, expiryDate, planName, fullName, unpaidDue, playTune)
    }

    fun cancelAll(context: Context) {
        cancelAlarmIntents(context)
        context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE).edit().clear().apply()
    }

    private fun cancelAlarmIntents(context: Context) {
        val alarmMgr = context.getSystemService(Context.ALARM_SERVICE) as? AlarmManager ?: return
        for (daysBefore in MILESTONES) {
            val intent = Intent(context, ExpiryReminderReceiver::class.java).apply {
                action = ACTION_EXPIRY_REMINDER
            }
            val pi = PendingIntent.getBroadcast(
                context,
                requestCodeFor(daysBefore),
                intent,
                PendingIntent.FLAG_NO_CREATE or PendingIntent.FLAG_IMMUTABLE
            )
            if (pi != null) {
                alarmMgr.cancel(pi)
                pi.cancel()
            }
        }
    }
}
