<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book New Broadband Connection</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg: #09090b;
            --card: #111115;
            --card2: #18181b;
            --border: #27272a;
            --text: #fafafa;
            --muted: #a1a1aa;
            --cyan: #06b6d4;
            --indigo: #6366f1;
            --green: #10b981;
            --red: #f43f5e;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: radial-gradient(circle at 20% 0%, rgba(6,182,212,.14), transparent 45%),
                        radial-gradient(circle at 85% 20%, rgba(99,102,241,.14), transparent 45%),
                        var(--bg);
            color: var(--text);
            min-height: 100vh;
            padding: 28px 16px 48px;
        }
        .wrap { max-width: 720px; margin: 0 auto; }
        .hero {
            text-align: center;
            margin-bottom: 24px;
        }
        .badge {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 6px 13px; border-radius: 999px;
            background: rgba(6,182,212,.12); border: 1px solid rgba(6,182,212,.32);
            color: #67e8f9; font-size: 12px; font-weight: 700; margin-bottom: 12px;
        }
        h1 { font-size: 28px; font-weight: 900; letter-spacing: -.03em; margin-bottom: 6px; }
        .sub { font-size: 14px; color: var(--muted); }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 24px;
            box-shadow: 0 20px 50px rgba(0,0,0,.45);
        }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        @media (max-width: 640px) { .grid-2 { grid-template-columns: 1fr; } }
        label { display: block; font-size: 12px; font-weight: 700; color: var(--muted); margin-bottom: 6px; text-transform: uppercase; letter-spacing: .04em; }
        input, select, textarea {
            width: 100%; background: var(--card2); color: var(--text);
            border: 1px solid var(--border); border-radius: 11px;
            padding: 11px 13px; font-size: 14px; font-family: inherit; outline: none;
        }
        input:focus, select:focus, textarea:focus { border-color: var(--cyan); }
        .tech-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .tech-opt {
            cursor: pointer; padding: 12px 14px; border-radius: 12px;
            border: 1px solid var(--border); background: var(--card2);
            display: flex; align-items: center; gap: 10px; transition: .15s;
        }
        .tech-opt.active { border-color: var(--cyan); background: rgba(6,182,212,.11); }
        .btn {
            width: 100%; border: none; border-radius: 12px; cursor: pointer;
            padding: 14px 18px; font-size: 15px; font-weight: 800; color: #fff;
            background: linear-gradient(135deg, var(--cyan), var(--indigo));
            margin-top: 8px;
        }
        .ok-box {
            background: rgba(16,185,129,.1); border: 1px solid rgba(16,185,129,.35);
            border-radius: 16px; padding: 20px; margin-bottom: 20px;
        }
        .err-box {
            background: rgba(244,63,94,.1); border: 1px solid rgba(244,63,94,.35);
            color: #fda4af; border-radius: 12px; padding: 12px 14px; margin-bottom: 14px; font-size: 13px;
        }
    </style>
</head>
<body>
<div class="wrap">
    <div class="hero">
        <div class="badge"><i class="fas fa-bolt"></i> Fast Optical Fiber &amp; Wireless Booking</div>
        <h1>Book a New Broadband Connection</h1>
        <p class="sub">Select your service area &amp; plan — your request goes directly to your local area field engineer.</p>
    </div>

    @if($booking)
        <div class="ok-box">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                <i class="fas fa-check-circle" style="color:#34d399;font-size:22px;"></i>
                <h2 style="font-size:18px;font-weight:800;color:#fff;">Request Submitted: {{ $booking->booking_code }}</h2>
            </div>
            <p style="font-size:13.5px;color:#d1fae5;margin-bottom:10px;">
                Thank you <strong>{{ $booking->full_name }}</strong>! Your {{ $booking->connection_type }} booking has been routed to
                <strong>{{ $booking->zone?->name ?: ($booking->area_text ?: 'Local Area') }}</strong>
                @if($booking->assignedEngineer)
                    (Assigned Engineer: <strong>{{ $booking->assignedEngineer->full_name ?: $booking->assignedEngineer->username }}</strong>).
                @else
                    area field team.
                @endif
            </p>
            <div style="font-size:12.5px;color:var(--muted);">Phone: {{ $booking->phone }} &bull; Address: {{ $booking->address }}</div>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="err-box">{{ $errors->first() }}</div>
    @endif

    <div class="card">
        <form action="{{ route('leads.book.store') }}" method="POST" style="display:flex;flex-direction:column;gap:16px;">
            @csrf
            <div class="grid-2">
                <div>
                    <label>Full Name *</label>
                    <input type="text" name="full_name" value="{{ old('full_name') }}" placeholder="Enter your full name" required>
                </div>
                <div>
                    <label>Mobile Number *</label>
                    <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="10-digit mobile number" required>
                </div>
            </div>

            <div class="grid-2">
                <div>
                    <label>District / Service Area *</label>
                    <select name="zone_id" id="bk-zone">
                        <option value="">-- Select Nearest District / Area --</option>
                        @foreach($zones as $z)
                            <option value="{{ $z->id }}" {{ (string) old('zone_id') === (string) $z->id ? 'selected' : '' }}>{{ $z->district_label !== $z->name ? $z->district_label . ' — ' . $z->name : $z->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Locality / Street / Mohalla</label>
                    <input type="text" name="area_text" value="{{ old('area_text') }}" placeholder="Optional area/village name">
                </div>
            </div>

            <div>
                <label>Connection Type *</label>
                <input type="hidden" name="connection_type" id="bk-type" value="{{ old('connection_type', 'Optical Fiber') }}">
                <div class="tech-row">
                    <div class="tech-opt active" data-t="Optical Fiber" onclick="pickTech(this)">
                        <i class="fas fa-network-wired" style="color:#06b6d4;font-size:18px;"></i>
                        <div>
                            <div style="font-weight:800;font-size:14px;">Optical Fiber (FTTH)</div>
                            <div style="font-size:11.5px;color:var(--muted);">Ultra-low latency GPON fiber</div>
                        </div>
                    </div>
                    <div class="tech-opt" data-t="Wireless" onclick="pickTech(this)">
                        <i class="fas fa-broadcast-tower" style="color:#818cf8;font-size:18px;"></i>
                        <div>
                            <div style="font-weight:800;font-size:14px;">Wireless (AirFiber)</div>
                            <div style="font-size:11.5px;color:var(--muted);">Point-to-multipoint high speed</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid-2">
                <div>
                    <label>Preferred Plan</label>
                    <select name="plan_id">
                        <option value="">-- Suggest best plan during survey --</option>
                        @foreach($plans as $p)
                            <option value="{{ $p->id }}" {{ (string) old('plan_id') === (string) $p->id ? 'selected' : '' }}>
                                {{ $p->plan_name }} ({{ $p->download_mbps }} Mbps • ₹{{ number_format($p->monthly_price, 0) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Email (Optional)</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com">
                </div>
            </div>

            <div class="grid-2">
                <div>
                    <label>Complete Installation Address *</label>
                    <textarea name="address" rows="2" placeholder="House no, landmark, lane..." required>{{ old('address') }}</textarea>
                </div>
                <div style="display:flex;flex-direction:column;gap:12px;">
                    <div>
                        <label>Pin Code</label>
                        <input type="text" name="pin_code" value="{{ old('pin_code') }}" placeholder="e.g. 192301">
                    </div>
                    <div>
                        <label>Notes / Timing</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="e.g. Call after 11 AM">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn"><i class="fas fa-paper-plane" style="margin-right:7px;"></i> Submit Connection Request</button>
        </form>
    </div>

    <div style="text-align:center;margin-top:16px;font-size:12.5px;color:var(--muted);">
        Already a customer? <a href="{{ route('portal.login') }}" style="color:#38bdf8;text-decoration:none;font-weight:700;">Customer Portal Login</a>
        &bull; <a href="{{ route('login') }}" style="color:var(--muted);text-decoration:none;">Staff Login</a>
    </div>
</div>
<script>
function pickTech(el) {
    document.getElementById('bk-type').value = el.dataset.t;
    document.querySelectorAll('.tech-opt').forEach(function (x) { x.classList.toggle('active', x === el); });
}
</script>
</body>
</html>
