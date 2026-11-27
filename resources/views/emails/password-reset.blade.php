<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Password Reset Verification Code</title>
</head>
<body style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #0f172a; margin: 0; padding: 30px 15px; color: #f8fafc;">
    <div style="max-width: 560px; margin: 0 auto; background: #1e293b; border: 1px solid rgba(255,255,255,0.1); border-radius: 16px; padding: 32px; box-shadow: 0 20px 40px rgba(0,0,0,0.5);">
        
        <!-- Header -->
        <div style="text-align: center; margin-bottom: 28px;">
            <div style="width: 56px; height: 56px; border-radius: 14px; background: rgba(56, 189, 248, 0.15); color: #38bdf8; display: inline-flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 12px;">
                🔐
            </div>
            <h2 style="color: #ffffff; font-size: 22px; font-weight: 700; margin: 0 0 6px 0;">Password Reset Code</h2>
            <div style="color: #94a3b8; font-size: 14px;">ABS NET Customer Portal</div>
        </div>

        <!-- Greeting -->
        <p style="font-size: 15px; color: #e2e8f0; margin-bottom: 16px;">
            Hello <strong>{{ $subscriberName }}</strong>,
        </p>

        <p style="font-size: 14px; color: #94a3b8; line-height: 1.6; margin-bottom: 24px;">
            We received a request to reset your Customer Portal password. Use the 6-digit verification code below to complete your password reset:
        </p>

        <!-- OTP Code Badge Box -->
        <div style="background: linear-gradient(135deg, rgba(15, 23, 42, 0.9), rgba(30, 41, 59, 0.9)); border: 1px solid #38bdf8; border-radius: 12px; padding: 20px; text-align: center; margin-bottom: 24px; box-shadow: 0 0 20px rgba(56, 189, 248, 0.15);">
            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 2px; color: #94a3b8; margin-bottom: 8px;">Verification Code</div>
            <div style="font-size: 34px; font-weight: 800; color: #38bdf8; letter-spacing: 10px; font-family: monospace;">{{ $otpCode }}</div>
        </div>

        <!-- Instructions -->
        <div style="background: rgba(15, 23, 42, 0.4); border-left: 3px solid #38bdf8; padding: 12px 16px; border-radius: 6px; font-size: 13px; color: #cbd5e1; margin-bottom: 28px;">
            ⏱️ <strong>Note:</strong> This verification code is valid for <strong>10 minutes</strong>. Do not share this code with anyone.
        </div>

        <p style="font-size: 13px; color: #64748b; margin-bottom: 0;">
            If you did not request a password reset, you can safely ignore this email. Your password will remain unchanged.
        </p>

        <!-- Footer -->
        <div style="border-top: 1px solid rgba(255,255,255,0.08); margin-top: 28px; padding-top: 16px; text-align: center; font-size: 12px; color: #64748b;">
            This is an automated notification from ABS NET. Please do not reply to this email.
        </div>
    </div>
</body>
</html>
