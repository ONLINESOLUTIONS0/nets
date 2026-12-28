package `in`.absnet.absnet_customer

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent

class ExpiryReminderReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        when (intent.action) {
            Intent.ACTION_BOOT_COMPLETED,
            Intent.ACTION_MY_PACKAGE_REPLACED,
            Intent.ACTION_TIMEZONE_CHANGED -> {
                ExpiryReminderScheduler.rescheduleFromStorage(context)
            }

            ExpiryReminderScheduler.ACTION_EXPIRY_REMINDER -> {
                val daysLeft = intent.getIntExtra(ExpiryReminderScheduler.EXTRA_DAYS_LEFT, -1)
                if (daysLeft < 0) return

                val expiryDate = intent.getStringExtra(ExpiryReminderScheduler.EXTRA_EXPIRY_DATE) ?: ""
                val planName = intent.getStringExtra(ExpiryReminderScheduler.EXTRA_PLAN_NAME) ?: "Broadband"
                val unpaidDue = intent.getDoubleExtra(ExpiryReminderScheduler.EXTRA_UNPAID_DUE, 0.0)
                val playTune = ExpiryReminderScheduler.isPlayTuneEnabled(context)

                val (title, body) = when (daysLeft) {
                    7 -> "ABSNET Plan Expiring in 1 Week" to
                        "Your $planName plan expires in 7 days ($expiryDate). Renew early anytime in one tap."
                    3 -> "3 Days Left on Your ABSNET Plan" to
                        "Your $planName plan expires in 3 days ($expiryDate). Pay via UPI or Card to keep uninterrupted speed."
                    2 -> "2 Days Left — Renew ABSNET Plan" to
                        "Your $planName plan expires in 2 days ($expiryDate). Avoid sudden disconnection by renewing soon."
                    1 -> "ABSNET Plan Expires Tomorrow!" to
                        "Final reminder: Your $planName plan expires tomorrow ($expiryDate). Tap to renew now."
                    else -> {
                        val dueSuffix = if (unpaidDue > 0) " Pending due: Rs ${unpaidDue.toInt()}." else ""
                        "ABSNET Plan Expires Today!" to
                            "Your $planName plan expires today ($expiryDate).$dueSuffix Renew now to stay connected."
                    }
                }

                ExpiryReminderScheduler.postSystemNotification(
                    context = context,
                    notificationId = 7100 + daysLeft,
                    title = title,
                    body = body,
                    playTune = playTune
                )
            }
        }
    }
}
