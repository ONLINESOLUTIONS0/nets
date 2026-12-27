<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salary Slip - {{ $payroll->user?->full_name ?: $payroll->user?->username }} ({{ $monthLabel }})</title>
    <link rel="icon" href="{{ asset('branding/absnet-icon.png') }}">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; background: #0f172a; margin: 0; padding: 24px; color: #0f172a; }
        .slip { max-width: 820px; margin: 0 auto; background: #ffffff; border-radius: 16px; padding: 32px; box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35); }
        .slip-head { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e2e8f0; padding-bottom: 18px; margin-bottom: 20px; gap: 16px; flex-wrap: wrap; }
        .slip-logo { height: 52px; object-fit: contain; }
        .meta-grid { display: grid; grid-template-columns: repeat(2, minmax(220px, 1fr)); gap: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin-bottom: 20px; font-size: 13px; }
        .meta-row { display: flex; justify-content: space-between; gap: 10px; border-bottom: 1px dashed #e2e8f0; padding: 5px 0; }
        .meta-row:last-child { border-bottom: none; }
        .meta-lbl { color: #64748b; font-weight: 600; }
        .meta-val { color: #0f172a; font-weight: 700; text-align: right; }
        .tbl-wrap { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
        @media (max-width: 680px) { .meta-grid, .tbl-wrap { grid-template-columns: 1fr; } }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; }
        th { background: #0f172a; color: #fff; text-align: left; padding: 10px 12px; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
        td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; }
        .amt { text-align: right; font-weight: 700; font-family: ui-monospace, monospace; }
        .net-box { background: linear-gradient(135deg, #064e3b, #047857); color: #fff; border-radius: 12px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .actions { max-width: 820px; margin: 0 auto 14px; display: flex; justify-content: space-between; align-items: center; }
        .btn { padding: 9px 16px; border-radius: 8px; border: none; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; font-size: 13px; }
        .btn-print { background: #0ea5e9; color: #fff; }
        .btn-back { background: #1e293b; color: #e2e8f0; }
        @media print {
            body { background: #fff; padding: 0; }
            .actions { display: none; }
            .slip { box-shadow: none; padding: 12px; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <a href="{{ route('hrms.index', ['tab' => 'payroll', 'month' => $payroll->pay_month]) }}" class="btn btn-back">&larr; Back to HRMS Payroll</a>
        <button type="button" onclick="window.print()" class="btn btn-print">Print / Save PDF</button>
    </div>

    <div class="slip">
        <div class="slip-head">
            <div style="display:flex;align-items:center;gap:14px;">
                <img src="{{ asset('branding/absnet-logo.png') }}" alt="{{ $companyName }}" class="slip-logo">
                <div>
                    <div style="font-size:12px;color:#64748b;font-weight:700;text-transform:uppercase;">{{ $companyName }}</div>
                    <div style="font-size:19px;font-weight:900;color:#0f172a;">Monthly Salary Slip</div>
                </div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:15px;font-weight:800;color:#0ea5e9;">{{ $monthLabel }}</div>
                <div style="font-size:12px;font-weight:700;color:{{ $payroll->status === 'paid' ? '#059669' : '#d97706' }};">
                    STATUS: {{ strtoupper($payroll->status) }}
                    @if($payroll->payment_reference) &bull; {{ $payroll->payment_reference }} @endif
                </div>
            </div>
        </div>

        @php
            $emp = $payroll->user;
            $gross = (float) $payroll->base_salary + (float) ($payroll->allowances ?? 0) + (float) $payroll->overtime_bonus;
            $totalDed = (float) $payroll->deductions + (float) ($payroll->advance_deduction ?? 0);
        @endphp

        <div class="meta-grid">
            <div>
                <div class="meta-row"><span class="meta-lbl">Employee Name</span><span class="meta-val">{{ $emp?->full_name ?: $emp?->username }}</span></div>
                <div class="meta-row"><span class="meta-lbl">Employee Code</span><span class="meta-val">{{ $emp?->employee_code ?: '—' }}</span></div>
                <div class="meta-row"><span class="meta-lbl">Department / Designation</span><span class="meta-val">{{ $emp?->department ?: 'Field Ops' }} / {{ $emp?->designation ?: $emp?->role }}</span></div>
                <div class="meta-row"><span class="meta-lbl">Assigned Areas</span><span class="meta-val">{{ $emp?->zones->pluck('name')->implode(', ') ?: '—' }}</span></div>
            </div>
            <div>
                <div class="meta-row"><span class="meta-lbl">Working / Present / Leave</span><span class="meta-val">{{ $payroll->working_days }}d / {{ $payroll->present_days }}P / {{ $payroll->leave_days }}L</span></div>
                <div class="meta-row"><span class="meta-lbl">Payment Mode</span><span class="meta-val">{{ strtoupper(str_replace('_', ' ', $payroll->payment_mode ?: 'Pending')) }}</span></div>
                <div class="meta-row"><span class="meta-lbl">Bank / IFSC</span><span class="meta-val">{{ $emp?->bank_name ? ($emp->bank_name . ' (' . ($emp->ifsc_code ?: '') . ')') : '—' }}</span></div>
                <div class="meta-row"><span class="meta-lbl">Account / UPI</span><span class="meta-val">{{ $emp?->bank_account ?: ($emp?->upi_id ?: '—') }}</span></div>
            </div>
        </div>

        <div class="tbl-wrap">
            <table>
                <thead><tr><th>Earnings</th><th class="amt">Amount (&#8377;)</th></tr></thead>
                <tbody>
                    <tr><td>Basic Salary</td><td class="amt">{{ number_format((float) $payroll->base_salary, 2) }}</td></tr>
                    <tr><td>TA / DA / Field Allowances</td><td class="amt">{{ number_format((float) ($payroll->allowances ?? 0), 2) }}</td></tr>
                    <tr><td>Overtime &amp; Incentives</td><td class="amt">{{ number_format((float) $payroll->overtime_bonus, 2) }}</td></tr>
                    <tr style="background:#f8fafc;"><td><strong>Gross Earnings</strong></td><td class="amt"><strong>{{ number_format($gross, 2) }}</strong></td></tr>
                </tbody>
            </table>

            <table>
                <thead><tr><th>Deductions</th><th class="amt">Amount (&#8377;)</th></tr></thead>
                <tbody>
                    <tr><td>Attendance / Absence Deductions</td><td class="amt">{{ number_format((float) $payroll->deductions, 2) }}</td></tr>
                    <tr><td>Salary Advance Recovery</td><td class="amt">{{ number_format((float) ($payroll->advance_deduction ?? 0), 2) }}</td></tr>
                    <tr><td>Tax / Other Deductions</td><td class="amt">0.00</td></tr>
                    <tr style="background:#f8fafc;"><td><strong>Total Deductions</strong></td><td class="amt"><strong>{{ number_format($totalDed, 2) }}</strong></td></tr>
                </tbody>
            </table>
        </div>

        <div class="net-box">
            <div>
                <div style="font-size:12px;opacity:.85;text-transform:uppercase;font-weight:700;">Net Payable Salary</div>
                <div style="font-size:12px;opacity:.85;margin-top:2px;">
                    @if($payroll->paid_at) Paid on {{ $payroll->paid_at->format('d M Y, H:i') }} @else Pending Disbursement @endif
                    @if($payroll->notes) &bull; {{ $payroll->notes }} @endif
                </div>
            </div>
            <div style="font-size:28px;font-weight:900;">&#8377;{{ number_format((float) $payroll->net_salary, 2) }}</div>
        </div>
    </div>
</body>
</html>
