<!DOCTYPE html>
<html>
<head>
    <title>Device Status Alert</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <h2 style="color: #0f172a; margin-top: 0; border-bottom: 2px solid #38bdf8; padding-bottom: 10px;">
            {!! str_contains($statusMessage, 'Online') ? '✅' : '❌' !!} Device Status Alert
        </h2>
        
        <div style="background: #f8fafc; padding: 15px; border-radius: 6px; margin: 20px 0; white-space: pre-wrap; font-size: 15px;">
{{ $statusMessage }}
        </div>
        
        <p style="font-size: 12px; color: #94a3b8; border-top: 1px solid #eee; padding-top: 15px; margin-bottom: 0;">
            This is an automated alert from Network Monitor Pro. Please do not reply to this email.
        </p>
    </div>
</body>
</html>
