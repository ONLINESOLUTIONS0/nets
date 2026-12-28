<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Connection Booking Confirmation</title>
</head>
<body style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f1f5f9; margin: 0; padding: 28px 14px; color: #0f172a;">
    <div style="max-width: 580px; margin: 0 auto; background: #ffffff; border: 1px solid #dbe3ee; border-radius: 16px; padding: 30px; box-shadow: 0 12px 30px rgba(15,23,42,0.08);">
        <div style="text-align: center; margin-bottom: 20px;">
            <div style="display: inline-block; padding: 6px 14px; border-radius: 999px; background: #ecfdf5; color: #047857; font-size: 12px; font-weight: 700; margin-bottom: 10px;">
                {{ $companyName }} &bull; Booking Confirmed
            </div>
            <h2 style="color: #064e3b; font-size: 22px; font-weight: 800; margin: 0;">Your Broadband Request is Logged!</h2>
        </div>

        <p style="font-size: 14.5px; color: #1e293b; margin-bottom: 14px;">
            Hello <strong>{{ $lead->full_name }}</strong>, thank you for choosing {{ $companyName }}. Save your Booking Number below to track feasibility &amp; installation:
        </p>

        <div style="background: #ecfdf5; border: 1.5px dashed #10b981; border-radius: 12px; padding: 16px; text-align: center; margin-bottom: 18px;">
            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 1.5px; color: #047857; font-weight: 700; margin-bottom: 4px;">Booking Number</div>
            <div style="font-size: 26px; font-weight: 800; color: #065f46; font-family: monospace;">{{ $lead->booking_code }}</div>
        </div>

        <table style="width:100%; border-collapse:collapse; font-size:13.5px; margin-bottom:20px;">
            <tr>
                <td style="padding:8px 0; color:#64748b; border-bottom:1px solid #e2e8f0;">Category &amp; Type</td>
                <td style="padding:8px 0; color:#0f172a; font-weight:700; text-align:right; border-bottom:1px solid #e2e8f0;">{{ $lead->customer_category ?: 'Domestic' }} &bull; {{ $lead->connection_type }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#64748b; border-bottom:1px solid #e2e8f0;">{{ $lead->connection_type === 'Wireless' ? 'District & Wireless AP' : 'District & Service Area' }}</td>
                <td style="padding:8px 0; color:#0f172a; font-weight:700; text-align:right; border-bottom:1px solid #e2e8f0;">
                    {{ $lead->district ?: ($lead->zone?->district ?: 'J&K') }}
                    &bull;
                    {{ $lead->connection_type === 'Wireless'
                        ? ($lead->wirelessAp?->name ?: ($lead->area_text ?: 'Nearest Wireless Tower'))
                        : ($lead->zone?->name ?: ($lead->area_text ?: 'Local Area')) }}
                </td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#64748b; border-bottom:1px solid #e2e8f0;">Selected Plan</td>
                <td style="padding:8px 0; color:#0f172a; font-weight:700; text-align:right; border-bottom:1px solid #e2e8f0;">{{ $lead->plan?->plan_name ?: 'Best Plan on Survey' }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#64748b;">Assigned Engineer</td>
                <td style="padding:8px 0; color:#0f172a; font-weight:700; text-align:right;">{{ $lead->assignedEngineer?->full_name ?: ($lead->assignedEngineer?->username ?: 'Area Field Team') }}</td>
            </tr>
        </table>

        <div style="text-align: center; margin-bottom: 18px;">
            <a href="{{ $trackUrl }}" style="display:inline-block; background:#0284c7; color:#ffffff; text-decoration:none; padding:12px 24px; border-radius:10px; font-weight:700; font-size:14px;">
                Track Live Booking Status
            </a>
        </div>

        <div style="border-top: 1px solid #e2e8f0; margin-top: 18px; padding-top: 14px; text-align: center; font-size: 12px; color: #64748b;">
            {{ $companyName }} &bull; Fast Optical Fiber &amp; Wireless Broadband
        </div>
    </div>
</body>
</html>
