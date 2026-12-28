@extends('layouts.app')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
    <div>
        <h2 style="margin:0; color:var(--text-primary); font-size:1.5rem;"><i class="fas fa-credit-card" style="color:var(--accent-blue); margin-right:8px;"></i>Payment Gateways</h2>
        <div style="color:var(--text-secondary); font-size:0.9rem; margin-top:4px;">Configure Indian Payment Gateways like Cashfree and PayU</div>
    </div>
</div>

@if(session('success'))
<div style="background:rgba(34,197,94,0.1); border-left:4px solid #22c55e; color:#22c55e; padding:12px 16px; border-radius:8px; margin-bottom:20px;">
    {{ session('success') }}
</div>
@endif

<form action="{{ route('settings.payment-gateways.update') }}" method="POST">
    @csrf
    
    <!-- Cashfree Gateway -->
    <div style="background:var(--card-bg); border: 1px solid var(--border-color); border-radius:12px; margin-bottom:24px; overflow:hidden;">
        <div style="padding:16px 20px; background:var(--surface-subtle); border-bottom:1px solid var(--border-color); display:flex; align-items:center; justify-content:space-between;">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:40px; height:40px; background:white; border-radius:8px; display:flex; align-items:center; justify-content:center; padding:4px;">
                    <!-- Placeholder logo for Cashfree -->
                    <span style="color:#f26b3a; font-weight:900; font-size:1.2rem; letter-spacing:-1px;">CF</span>
                </div>
                <div>
                    <h3 style="margin:0; color:var(--text-primary); font-size:1.1rem;">Cashfree Payments</h3>
                    <div style="color:var(--text-muted); font-size:0.85rem;">Accept UPI, Cards, Netbanking in India</div>
                </div>
            </div>
            
            <label style="display:flex; align-items:center; cursor:pointer;">
                <div style="position:relative;">
                    <input type="hidden" name="cashfree_enabled" value="0">
                    <input type="checkbox" name="cashfree_enabled" value="1" {{ isset($settings['cashfree_enabled']) && $settings['cashfree_enabled'] == '1' ? 'checked' : '' }} style="opacity:0; width:0; height:0;" id="cf_toggle" onchange="document.getElementById('cf_track').style.background = this.checked ? 'var(--accent-blue)' : '#cbd5e1'; document.getElementById('cf_thumb').style.transform = this.checked ? 'translateX(20px)' : 'translateX(0)';">
                    <div id="cf_track" style="width:44px; height:24px; background:{{ isset($settings['cashfree_enabled']) && $settings['cashfree_enabled'] == '1' ? 'var(--accent-blue)' : '#cbd5e1' }}; border-radius:24px; transition:0.3s; position:relative;">
                        <div id="cf_thumb" style="width:20px; height:20px; background:#fff; border-radius:50%; position:absolute; top:2px; left:2px; transition:0.3s; transform:{{ isset($settings['cashfree_enabled']) && $settings['cashfree_enabled'] == '1' ? 'translateX(20px)' : 'translateX(0)' }}; box-shadow:0 2px 4px rgba(0,0,0,0.2);"></div>
                    </div>
                </div>
                <span style="margin-left:12px; color:var(--text-secondary); font-size:0.9rem;">Enable</span>
            </label>
        </div>
        
        <div style="padding:24px; display:grid; grid-template-columns:1fr 1fr; gap:20px;">
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:8px;">App ID</label>
                <input type="text" name="cashfree_app_id" value="{{ $settings['cashfree_app_id'] ?? '' }}" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;" placeholder="Enter Cashfree App ID">
            </div>
            
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:8px;">Secret Key</label>
                <input type="password" name="cashfree_secret_key" value="{{ $settings['cashfree_secret_key'] ?? '' }}" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;" placeholder="Enter Cashfree Secret Key">
            </div>
            
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:8px;">Environment</label>
                <select name="cashfree_environment" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;">
                    <option value="test" {{ (isset($settings['cashfree_environment']) && $settings['cashfree_environment'] == 'test') ? 'selected' : '' }}>Test (Sandbox)</option>
                    <option value="production" {{ (isset($settings['cashfree_environment']) && $settings['cashfree_environment'] == 'production') ? 'selected' : '' }}>Production (Live)</option>
                </select>
            </div>

            <div style="grid-column:1/-1;">
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:8px;">Webhook Secret (optional — falls back to Secret Key if blank)</label>
                <input type="password" name="cashfree_webhook_secret" value="{{ $settings['cashfree_webhook_secret'] ?? '' }}" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;" placeholder="Enter Cashfree Webhook Secret">
                <div style="font-size:0.78rem; color:var(--accent-blue); margin-top:6px; font-family:monospace;">Webhook URL: {{ url('/api/webhooks/cashfree') }}</div>
            </div>

            <div style="grid-column:1/-1;">
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:8px;">
                    Callback Base URL
                    <span style="color:var(--text-muted); font-weight:400;"> — must be HTTPS for production (e.g. https://yourdomain.com)</span>
                </label>
                <input type="text" name="cashfree_callback_url" value="{{ $settings['cashfree_callback_url'] ?? '' }}" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;" placeholder="https://yourdomain.com">
                <div style="font-size:0.8rem; color:var(--text-muted); margin-top:6px;">Leave blank to use the app's default URL. Required for Cashfree production mode.</div>
            </div>
        </div>
    </div>
    
    <!-- PayU Gateway -->
    <div style="background:var(--card-bg); border: 1px solid var(--border-color); border-radius:12px; margin-bottom:24px; overflow:hidden;">
        <div style="padding:16px 20px; background:var(--surface-subtle); border-bottom:1px solid var(--border-color); display:flex; align-items:center; justify-content:space-between;">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:40px; height:40px; background:#a3cc39; border-radius:8px; display:flex; align-items:center; justify-content:center; padding:4px;">
                    <span style="color:var(--text-primary); font-weight:900; font-size:0.9rem; letter-spacing:1px;">PayU</span>
                </div>
                <div>
                    <h3 style="margin:0; color:var(--text-primary); font-size:1.1rem;">PayU Money</h3>
                    <div style="color:var(--text-muted); font-size:0.85rem;">Popular payment gateway in India</div>
                </div>
            </div>
            
            <label style="display:flex; align-items:center; cursor:pointer;">
                <div style="position:relative;">
                    <input type="hidden" name="payu_enabled" value="0">
                    <input type="checkbox" name="payu_enabled" value="1" {{ isset($settings['payu_enabled']) && $settings['payu_enabled'] == '1' ? 'checked' : '' }} style="opacity:0; width:0; height:0;" id="payu_toggle" onchange="document.getElementById('payu_track').style.background = this.checked ? 'var(--accent-blue)' : '#cbd5e1'; document.getElementById('payu_thumb').style.transform = this.checked ? 'translateX(20px)' : 'translateX(0)';">
                    <div id="payu_track" style="width:44px; height:24px; background:{{ isset($settings['payu_enabled']) && $settings['payu_enabled'] == '1' ? 'var(--accent-blue)' : '#cbd5e1' }}; border-radius:24px; transition:0.3s; position:relative;">
                        <div id="payu_thumb" style="width:20px; height:20px; background:#fff; border-radius:50%; position:absolute; top:2px; left:2px; transition:0.3s; transform:{{ isset($settings['payu_enabled']) && $settings['payu_enabled'] == '1' ? 'translateX(20px)' : 'translateX(0)' }}; box-shadow:0 2px 4px rgba(0,0,0,0.2);"></div>
                    </div>
                </div>
                <span style="margin-left:12px; color:var(--text-secondary); font-size:0.9rem;">Enable</span>
            </label>
        </div>
        
        <div style="padding:24px; display:grid; grid-template-columns:1fr 1fr; gap:20px;">
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:8px;">Merchant Key</label>
                <input type="text" name="payu_merchant_key" value="{{ $settings['payu_merchant_key'] ?? '' }}" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;" placeholder="Enter PayU Merchant Key">
            </div>
            
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:8px;">Merchant Salt</label>
                <input type="password" name="payu_merchant_salt" value="{{ $settings['payu_merchant_salt'] ?? '' }}" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;" placeholder="Enter PayU Merchant Salt">
            </div>
            
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:8px;">Environment</label>
                <select name="payu_environment" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;">
                    <option value="test" {{ (isset($settings['payu_environment']) && $settings['payu_environment'] == 'test') ? 'selected' : '' }}>Test (Sandbox)</option>
                    <option value="production" {{ (isset($settings['payu_environment']) && $settings['payu_environment'] == 'production') ? 'selected' : '' }}>Production (Live)</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Razorpay Gateway -->
    <div style="background:var(--card-bg); border: 1px solid var(--border-color); border-radius:12px; margin-bottom:24px; overflow:hidden;">
        <div style="padding:16px 20px; background:var(--surface-subtle); border-bottom:1px solid var(--border-color); display:flex; align-items:center; justify-content:space-between;">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:40px; height:40px; background:#fff; border-radius:8px; display:flex; align-items:center; justify-content:center; padding:4px;">
                    <span style="color:#0253cc; font-weight:900; font-size:1.5rem; letter-spacing:-1px;">₹</span>
                </div>
                <div>
                    <h3 style="margin:0; color:var(--text-primary); font-size:1.1rem;">Razorpay</h3>
                    <div style="color:var(--text-muted); font-size:0.85rem;">Leading payment solution in India</div>
                </div>
            </div>
            
            <label style="display:flex; align-items:center; cursor:pointer;">
                <div style="position:relative;">
                    <input type="hidden" name="razorpay_enabled" value="0">
                    <input type="checkbox" name="razorpay_enabled" value="1" {{ isset($settings['razorpay_enabled']) && $settings['razorpay_enabled'] == '1' ? 'checked' : '' }} style="opacity:0; width:0; height:0;" id="rzp_toggle" onchange="document.getElementById('rzp_track').style.background = this.checked ? 'var(--accent-blue)' : '#cbd5e1'; document.getElementById('rzp_thumb').style.transform = this.checked ? 'translateX(20px)' : 'translateX(0)';">
                    <div id="rzp_track" style="width:44px; height:24px; background:{{ isset($settings['razorpay_enabled']) && $settings['razorpay_enabled'] == '1' ? 'var(--accent-blue)' : '#cbd5e1' }}; border-radius:24px; transition:0.3s; position:relative;">
                        <div id="rzp_thumb" style="width:20px; height:20px; background:#fff; border-radius:50%; position:absolute; top:2px; left:2px; transition:0.3s; transform:{{ isset($settings['razorpay_enabled']) && $settings['razorpay_enabled'] == '1' ? 'translateX(20px)' : 'translateX(0)' }}; box-shadow:0 2px 4px rgba(0,0,0,0.2);"></div>
                    </div>
                </div>
                <span style="margin-left:12px; color:var(--text-secondary); font-size:0.9rem;">Enable</span>
            </label>
        </div>
        
        <div style="padding:24px; display:grid; grid-template-columns:1fr 1fr; gap:20px;">
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:8px;">Key ID</label>
                <input type="text" name="razorpay_key_id" value="{{ $settings['razorpay_key_id'] ?? '' }}" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;" placeholder="Enter Razorpay Key ID">
            </div>
            
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:8px;">Key Secret</label>
                <input type="password" name="razorpay_key_secret" value="{{ $settings['razorpay_key_secret'] ?? '' }}" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;" placeholder="Enter Razorpay Key Secret">
            </div>

            <div style="grid-column:1/-1;">
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:8px;">Webhook Secret (Required for Auto Capture &amp; Mobile App Sync)</label>
                <input type="password" name="razorpay_webhook_secret" value="{{ $settings['razorpay_webhook_secret'] ?? '' }}" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); font-size:.9rem; outline:none;" placeholder="Enter Razorpay Webhook Secret">
                <div style="font-size:0.78rem; color:var(--accent-blue); margin-top:6px; font-family:monospace;">Webhook URL (events: payment.captured, order.paid): {{ url('/api/webhooks/razorpay') }}</div>
            </div>
        </div>
    </div>
    
    <div style="display:flex; justify-content:flex-end;">
        <button type="submit" class="btn" style="background:var(--accent-blue); color:#fff; border:none; border-radius:8px; padding:12px 24px; cursor:pointer; font-weight:600; box-shadow:0 4px 12px rgba(56,189,248,0.3);"><i class="fas fa-save" style="margin-right:8px;"></i> Save Configurations</button>
    </div>
</form>
@endsection
