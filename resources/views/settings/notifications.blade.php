@extends('layouts.app')
@section('content')
<div class="header" style="margin-bottom: 24px;">
    <div>
        <h1 style="margin: 0; font-size: 2rem; font-weight: 700; color: var(--text-primary);">Notification Settings</h1>
        <p style="color: var(--text-secondary); margin-top: 5px;">Configure alerts for WhatsApp, SMS, Telegram, and Email.</p>
    </div>
</div>

@if(session('success'))
<div style="background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34,197,94,0.3); color: var(--accent-green); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
    <i class="fas fa-check-circle" style="margin-right: 8px;"></i> {{ session('success') }}
</div>
@endif

@if(session('error'))
<div style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3); color: var(--accent-red); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
    <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> {{ session('error') }}
</div>
@endif

<div style="display: grid; grid-template-columns: 1fr; gap: 24px; margin-bottom: 24px;">
    <!-- Forgot Password Recovery Options -->
    <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 24px;">
        <h3 style="margin: 0 0 12px 0; font-size: 1.2rem; color: var(--text-primary); display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-key" style="color: var(--accent-blue); font-size: 1.4rem;"></i> Customer Portal "Forgot Password?" Recovery Options
        </h3>
        <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 20px;">Enable or disable individual password recovery methods. Only enabled options will be displayed to subscribers on the portal login screen.</p>

        @php
            $forgotOpts = \App\Models\Setting::where('group', 'forgot_password')->pluck('value', 'key')->toArray();
            $optSms = $forgotOpts['forgot_password_sms'] ?? '1';
            $optEmail = $forgotOpts['forgot_password_email'] ?? '1';
            $optWhatsapp = $forgotOpts['forgot_password_whatsapp'] ?? '1';
            $optAccount = $forgotOpts['forgot_password_account_id'] ?? '1';
        @endphp

        <form action="{{ route('settings.notifications.forgot-options.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 20px;">
                <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 14px;">
                    <label style="display: flex; align-items: center; cursor: pointer; color: var(--text-primary); font-weight: 600; font-size: 0.95rem;">
                        <input type="checkbox" name="forgot_options[sms]" value="1" {{ $optSms == '1' ? 'checked' : '' }} style="margin-right: 10px; width: 18px; height: 18px; cursor: pointer; accent-color: #38bdf8;">
                        <i class="fas fa-comment-alt" style="color: var(--accent-blue); margin-right: 8px;"></i> SMS OTP
                    </label>
                    <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 6px; margin-left: 28px;">Send OTP code via SMS</div>
                </div>

                <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 14px;">
                    <label style="display: flex; align-items: center; cursor: pointer; color: var(--text-primary); font-weight: 600; font-size: 0.95rem;">
                        <input type="checkbox" name="forgot_options[email]" value="1" {{ $optEmail == '1' ? 'checked' : '' }} style="margin-right: 10px; width: 18px; height: 18px; cursor: pointer; accent-color: #818cf8;">
                        <i class="fas fa-envelope" style="color: #818cf8; margin-right: 8px;"></i> Email OTP
                    </label>
                    <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 6px; margin-left: 28px;">Send OTP code via Email</div>
                </div>

                <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 14px;">
                    <label style="display: flex; align-items: center; cursor: pointer; color: var(--text-primary); font-weight: 600; font-size: 0.95rem;">
                        <input type="checkbox" name="forgot_options[whatsapp]" value="1" {{ $optWhatsapp == '1' ? 'checked' : '' }} style="margin-right: 10px; width: 18px; height: 18px; cursor: pointer; accent-color: #25d366;">
                        <i class="fab fa-whatsapp" style="color: #25d366; margin-right: 8px;"></i> WhatsApp OTP
                    </label>
                    <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 6px; margin-left: 28px;">Send OTP code via WhatsApp</div>
                </div>

                <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 14px;">
                    <label style="display: flex; align-items: center; cursor: pointer; color: var(--text-primary); font-weight: 600; font-size: 0.95rem;">
                        <input type="checkbox" name="forgot_options[account_id]" value="1" {{ $optAccount == '1' ? 'checked' : '' }} style="margin-right: 10px; width: 18px; height: 18px; cursor: pointer; accent-color: #f59e0b;">
                        <i class="fas fa-id-card" style="color: #f59e0b; margin-right: 8px;"></i> Account ID
                    </label>
                    <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 6px; margin-left: 28px;">Username + Registered Phone check</div>
                </div>
            </div>

            <button type="submit" style="background: var(--accent-blue); color: #fff; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                <i class="fas fa-save"></i> Save Forgot Password Settings
            </button>
        </form>
    </div>

    <!-- Event Routing Settings -->
    <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 24px;">
        <h3 style="margin: 0 0 16px 0; font-size: 1.2rem; color: var(--text-primary); display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-route" style="color: #a855f7; font-size: 1.5rem;"></i> Event Routing Rules
        </h3>
        <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 24px;">Configure which notification platforms to use for specific events, and optionally override the destination (e.g. send tickets to a specific email instead of the default admin email).</p>
        
        @php
            $routingSettings = \App\Models\Setting::where('group', 'notification_routing')->pluck('value', 'key')->toArray();
            $events = [
                'device_alert' => ['name' => 'Device Status Alerts', 'icon' => 'fa-server'],
                'olt_alert' => ['name' => 'OLT & ONU Alerts (outage, new ONU, billing automation)', 'icon' => 'fa-network-wired'],
                'new_ticket' => ['name' => 'New Support Tickets', 'icon' => 'fa-ticket-alt'],
                'subscriber_expired' => ['name' => 'Subscriber Expirations', 'icon' => 'fa-user-times'],
                'invoice_overdue' => ['name' => 'Overdue Invoices', 'icon' => 'fa-file-invoice-dollar'],
                'invoice_generated' => ['name' => 'New Invoices Generated', 'icon' => 'fa-receipt'],
            ];
            $channels = ['telegram' => 'Telegram', 'whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'];
        @endphp

        <form action="{{ route('settings.notifications.routing.store') }}" method="POST">
            @csrf
            
            <div style="display: grid; grid-template-columns: 1fr; gap: 20px;">
                @foreach($events as $eventKey => $event)
                    <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 16px;">
                        <h4 style="margin: 0 0 16px 0; color: var(--text-primary); display: flex; align-items: center; gap: 8px;"><i class="fas {{ $event['icon'] }}" style="color: var(--accent-blue);"></i> {{ $event['name'] }}</h4>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
                            @foreach($channels as $channelKey => $channelName)
                                @php
                                    $enabledKey = "notification_route_{$eventKey}_{$channelKey}_enabled";
                                    $targetKey = "notification_route_{$eventKey}_{$channelKey}_target";
                                    $isEnabled = isset($routingSettings[$enabledKey]) && $routingSettings[$enabledKey] == '1';
                                @endphp
                                <div style="background: var(--surface-subtle); padding: 12px; border-radius: 6px; border: 1px solid var(--border-color);">
                                    <label style="display: flex; align-items: center; cursor: pointer; margin-bottom: 8px;">
                                        <input type="checkbox" name="routing[{{ $eventKey }}][{{ $channelKey }}][enabled]" value="1" {{ $isEnabled ? 'checked' : '' }} style="margin-right: 8px; width: 16px; height: 16px; cursor: pointer;">
                                        <span style="color: var(--text-primary); font-weight: 500; font-size: 0.9rem;">{{ $channelName }}</span>
                                    </label>
                                    <input type="text" name="routing[{{ $eventKey }}][{{ $channelKey }}][target]" value="{{ $routingSettings[$targetKey] ?? '' }}" placeholder="Override Target (Optional)" style="width: 100%; padding: 6px 10px; font-size: 0.8rem; border-radius: 4px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary);">
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div style="margin-top: 20px;">
                <button type="submit" style="background: #a855f7; color: #fff; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-save"></i> Save Routing Rules
                </button>
            </div>
        </form>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr; gap: 24px;">

    <!-- Telegram Settings -->
    <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 24px;">
        <h3 style="margin: 0 0 16px 0; font-size: 1.2rem; color: var(--text-primary); display: flex; align-items: center; gap: 10px;">
            <i class="fab fa-telegram" style="color: var(--accent-blue); font-size: 1.5rem;"></i> Telegram Configuration
        </h3>
        @php $telegram = $settings->get('telegram'); @endphp
        <form action="{{ route('settings.notifications.store') }}" method="POST">
            @csrf
            <input type="hidden" name="provider" value="telegram">
            
            <div style="margin-bottom: 16px;">
                <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">Enable Telegram Alerts</label>
                <label style="display: flex; align-items: center; cursor: pointer;">
                    <input type="checkbox" name="is_active" value="1" {{ optional($telegram)->is_active ? 'checked' : '' }} style="margin-right: 8px; width: 18px; height: 18px; cursor: pointer;">
                    <span style="color: var(--text-primary); font-size: 0.95rem;">Active</span>
                </label>
            </div>

            <div style="margin-bottom: 16px;">
                <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">Bot Token</label>
                <input type="text" name="bot_token" value="{{ optional($telegram)->config['bot_token'] ?? '' }}" placeholder="123456789:ABCdefGHIjklmNOPqrsTUVwxyz..." style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;" required>
            </div>

            <div style="margin-bottom: 24px;">
                <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">Chat ID</label>
                <input type="text" name="chat_id" value="{{ optional($telegram)->config['chat_id'] ?? '' }}" placeholder="-100123456789" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;" required>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" style="background: #38bdf8; color: #0f172a; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-save"></i> Save Telegram Settings
                </button>
                <a href="{{ route('settings.notifications.test', ['provider' => 'telegram']) }}" style="background: rgba(56, 189, 248, 0.2); color: var(--accent-blue); border: 1px solid #38bdf8; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s;">
                    <i class="fas fa-paper-plane"></i> Test
                </a>
            </div>
        </form>
    </div>

    <!-- WhatsApp Settings -->
    <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 24px;">
        <h3 style="margin: 0 0 16px 0; font-size: 1.2rem; color: var(--text-primary); display: flex; align-items: center; gap: 10px;">
            <i class="fab fa-whatsapp" style="color: #22c55e; font-size: 1.5rem;"></i> WhatsApp Configuration
        </h3>
        @php $whatsapp = $settings->get('whatsapp'); @endphp
        <form action="{{ route('settings.notifications.store') }}" method="POST">
            @csrf
            <input type="hidden" name="provider" value="whatsapp">
            
            <div style="margin-bottom: 16px;">
                <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">Enable WhatsApp Alerts</label>
                <label style="display: flex; align-items: center; cursor: pointer;">
                    <input type="checkbox" name="is_active" value="1" {{ optional($whatsapp)->is_active ? 'checked' : '' }} style="margin-right: 8px; width: 18px; height: 18px; cursor: pointer;">
                    <span style="color: var(--text-primary); font-size: 0.95rem;">Active</span>
                </label>
            </div>

            <div style="margin-bottom: 16px;">
                <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">API Token / Instance ID</label>
                <input type="text" name="api_token" value="{{ optional($whatsapp)->config['api_token'] ?? '' }}" placeholder="e.g. token_xyz123 or Instance ID" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;">
            </div>

            <div style="margin-bottom: 16px;">
                <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">Gateway API URL (Optional for HTTP Gateway)</label>
                <input type="text" name="gateway_url" value="{{ optional($whatsapp)->config['gateway_url'] ?? '' }}" placeholder="https://api.provider.com/send?phone={phone}&text={message}&token={token}" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;">
                <small style="color: var(--text-secondary); font-size: 0.75rem; margin-top: 4px; display: block;">Placeholders available: <code>{phone}</code>, <code>{message}</code>, <code>{token}</code>. Leave blank to log simulated messages.</small>
            </div>

            <div style="margin-bottom: 24px;">
                <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">Destination / Test Number</label>
                <input type="text" name="phone_number" value="{{ optional($whatsapp)->config['phone_number'] ?? '' }}" placeholder="+919876543210" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;">
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" style="background: #22c55e; color: #fff; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-save"></i> Save WhatsApp Settings
                </button>
                <a href="{{ route('settings.notifications.test', ['provider' => 'whatsapp']) }}" style="background: rgba(34, 197, 94, 0.2); color: #22c55e; border: 1px solid #22c55e; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s;">
                    <i class="fas fa-paper-plane"></i> Test
                </a>
            </div>
        </form>
    </div>

    <!-- SMS Settings -->
    <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 24px;">
        <h3 style="margin: 0 0 16px 0; font-size: 1.2rem; color: var(--text-primary); display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-sms" style="color: var(--accent-amber); font-size: 1.5rem;"></i> SMS Configuration
        </h3>
        @php $sms = $settings->get('sms'); @endphp
        <form action="{{ route('settings.notifications.store') }}" method="POST">
            @csrf
            <input type="hidden" name="provider" value="sms">
            
            <div style="margin-bottom: 16px;">
                <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">Enable SMS Alerts</label>
                <label style="display: flex; align-items: center; cursor: pointer;">
                    <input type="checkbox" name="is_active" value="1" {{ optional($sms)->is_active ? 'checked' : '' }} style="margin-right: 8px; width: 18px; height: 18px; cursor: pointer;">
                    <span style="color: var(--text-primary); font-size: 0.95rem;">Active</span>
                </label>
            </div>

            <div style="margin-bottom: 16px;">
                <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">Gateway URL / API Key</label>
                <input type="text" name="api_key" value="{{ optional($sms)->config['api_key'] ?? '' }}" placeholder="Enter SMS Gateway API Key or URL" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;" required>
            </div>

            <div style="margin-bottom: 24px;">
                <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">Destination Number</label>
                <input type="text" name="phone_number" value="{{ optional($sms)->config['phone_number'] ?? '' }}" placeholder="+1234567890" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;" required>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" style="background: #b45309; color: #fff; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-save"></i> Save SMS Settings
                </button>
                <a href="{{ route('settings.notifications.test', ['provider' => 'sms']) }}" style="background: rgba(245, 158, 11, 0.14); color: var(--accent-amber); border: 1px solid rgba(245, 158, 11, 0.45); text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s;">
                    <i class="fas fa-paper-plane"></i> Test
                </a>
            </div>
        </form>
    </div>

    <!-- Email Settings -->
    <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 24px;">
        <h3 style="margin: 0 0 16px 0; font-size: 1.2rem; color: var(--text-primary); display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-envelope" style="color: #ef4444; font-size: 1.5rem;"></i> Email Configuration
        </h3>
        @php $email = $settings->get('email'); @endphp
        <form action="{{ route('settings.notifications.store') }}" method="POST">
            @csrf
            <input type="hidden" name="provider" value="email">
            
            <div style="margin-bottom: 16px;">
                <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">Enable Email Alerts</label>
                <label style="display: flex; align-items: center; cursor: pointer;">
                    <input type="checkbox" name="is_active" value="1" {{ optional($email)->is_active ? 'checked' : '' }} style="margin-right: 8px; width: 18px; height: 18px; cursor: pointer;">
                    <span style="color: var(--text-primary); font-size: 0.95rem;">Active</span>
                </label>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">SMTP Host</label>
                    <input type="text" name="smtp_host" value="{{ optional($email)->config['smtp_host'] ?? '' }}" placeholder="smtp.mailtrap.io" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;">
                </div>
                <div>
                    <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">SMTP Port</label>
                    <input type="number" name="smtp_port" value="{{ optional($email)->config['smtp_port'] ?? '587' }}" placeholder="587" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">SMTP Username</label>
                    <input type="text" name="smtp_username" value="{{ optional($email)->config['smtp_username'] ?? '' }}" placeholder="username" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;">
                </div>
                <div>
                    <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">SMTP Password</label>
                    <input type="password" name="smtp_password" value="{{ optional($email)->config['smtp_password'] ?? '' }}" placeholder="••••••••" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">Encryption</label>
                    <select name="smtp_encryption" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;">
                        <option value="" {{ (optional($email)->config['smtp_encryption'] ?? '') == '' ? 'selected' : '' }}>None</option>
                        <option value="tls" {{ (optional($email)->config['smtp_encryption'] ?? '') == 'tls' ? 'selected' : '' }}>TLS</option>
                        <option value="ssl" {{ (optional($email)->config['smtp_encryption'] ?? '') == 'ssl' ? 'selected' : '' }}>SSL</option>
                    </select>
                </div>
                <div>
                    <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">From Address</label>
                    <input type="email" name="from_address" value="{{ optional($email)->config['from_address'] ?? 'noreply@absnet.in' }}" placeholder="noreply@absnet.in" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;">
                </div>
            </div>

            <div style="margin-bottom: 24px;">
                <label style="display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500;">Destination Email Address (For Alerts)</label>
                <input type="email" name="to_email" value="{{ optional($email)->config['to_email'] ?? '' }}" placeholder="admin@example.com" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-primary); font-family: monospace;" required>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" style="background: #ef4444; color: #fff; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-save"></i> Save Email Settings
                </button>
                <a href="{{ route('settings.notifications.test', ['provider' => 'email']) }}" style="background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid #ef4444; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s;">
                    <i class="fas fa-paper-plane"></i> Test
                </a>
            </div>
        </form>
    </div>

</div>
@endsection
