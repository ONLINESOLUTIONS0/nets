<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Booking Email Verification Code</title>
</head>
<body style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f1f5f9; margin: 0; padding: 28px 14px; color: #0f172a;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #dbe3ee; border-radius: 16px; padding: 30px; box-shadow: 0 12px 30px rgba(15,23,42,0.08);">
        <div style="text-align: center; margin-bottom: 22px;">
            <div style="display: inline-block; padding: 6px 14px; border-radius: 999px; background: #eef2ff; color: #4338ca; font-size: 12px; font-weight: 700; margin-bottom: 10px;">
                {{ $companyName }} &bull; New Connection Verification
            </div>
            <h2 style="color: #0f172a; font-size: 21px; font-weight: 800; margin: 0;">Verify Your Email Address</h2>
        </div>

        <p style="font-size: 15px; color: #1e293b; margin-bottom: 14px;">
            Hello <strong>{{ $applicantName }}</strong>,
        </p>

        <p style="font-size: 14px; color: #475569; line-height: 1.6; margin-bottom: 22px;">
            Use the 6-digit verification code below to verify your email address for your new broadband connection booking:
        </p>

        <div style="background: #f8fafc; border: 1.5px dashed #0284c7; border-radius: 12px; padding: 18px; text-align: center; margin-bottom: 20px;">
            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 2px; color: #64748b; margin-bottom: 6px; font-weight: 700;">Email OTP Code</div>
            <div style="font-size: 32px; font-weight: 800; color: #0284c7; letter-spacing: 9px; font-family: monospace;">{{ $otpCode }}</div>
        </div>

        <div style="background: #ecfdf5; border-left: 3px solid #059669; padding: 11px 14px; border-radius: 6px; font-size: 13px; color: #065f46; margin-bottom: 22px;">
            This OTP is valid for <strong>10 minutes</strong>. Do not share this code with anyone.
        </div>

        <div style="border-top: 1px solid #e2e8f0; margin-top: 22px; padding-top: 14px; text-align: center; font-size: 12px; color: #64748b;">
            Automated verification email from {{ $companyName }}.
        </div>
    </div>
</body>
</html>
