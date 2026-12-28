@extends('layouts.app')

@section('title', 'Cron Jobs Settings')

@section('content')
<div class="card" style="max-width: 1050px; margin: 0 auto; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 24px;">
    
    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 16px; margin-bottom: 24px; flex-wrap: wrap; gap: 10px;">
        <div>
            <h2 style="margin: 0; font-size: 1.5rem; color: var(--text-primary);"><i class="fas fa-clock" style="margin-right: 8px; color: var(--accent-blue);"></i> Cron Jobs & Task Scheduler</h2>
            <div style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 4px;">Manage background automated tasks, frequencies, and manual execution</div>
        </div>
        <div style="display: flex; gap: 10px; align-items: center;">
            <button type="button" class="btn secondary run-job-btn" data-job="all" style="padding: 8px 16px; background: rgba(56, 189, 248, 0.15); color: var(--accent-blue); border: 1px solid rgba(56, 189, 248, 0.3); font-weight: 600; border-radius: 6px; cursor: pointer;">
                <i class="fas fa-play-circle"></i> Run All Jobs Now
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="toast success" style="margin-bottom: 20px; padding: 14px; border-radius: 8px; background: rgba(34, 197, 94, 0.15); color: var(--accent-green); border: 1px solid rgba(34, 197, 94, 0.3); font-family: monospace; font-size: 0.85rem; white-space: pre-wrap;">
            {!! e(session('success')) !!}
        </div>
    @endif
    
    @if(session('error'))
        <div class="toast error" style="margin-bottom: 20px; padding: 14px; border-radius: 8px; background: rgba(239, 68, 68, 0.15); color: var(--accent-red); border: 1px solid rgba(239, 68, 68, 0.3); font-size: 0.9rem;">
            {{ session('error') }}
        </div>
    @endif

    <form action="{{ route('settings.cron-jobs.update') }}" method="POST">
        @csrf
        
        @php
            $jobsList = [
                ['id' => 'devices:check-status', 'name' => 'Device Status Check', 'desc' => 'Pings devices to update online/offline status.', 'default_freq' => 'everyTwoMinutes'],
                ['id' => 'olts:poll', 'name' => 'SmartOLT Optical & ONU Poller', 'desc' => 'Polls OLTs (read-only) for PON optics, ONU state/signal, pending ONUs, then raises outage alerts.', 'default_freq' => 'everyFiveMinutes'],
                ['id' => 'olts:process-removals', 'name' => 'ONT Removal Queue', 'desc' => 'Removes ONTs of deleted subscribers from the OLT (verified, capped, obeys OLT dry-run mode).', 'default_freq' => 'everyTenMinutes'],
                ['id' => 'subscribers:expire', 'name' => 'Subscriber Expiration', 'desc' => 'Suspends subscribers whose expiry date has passed.', 'default_freq' => 'everyFiveMinutes'],
                ['id' => 'subscribers:expiry-reminders', 'name' => 'Pre-Expiry Renewal Reminders', 'desc' => 'Sends SMS / WhatsApp renewal reminders 48 hours before plan expiry.', 'default_freq' => 'daily'],
                ['id' => 'mikrotik:poll-sessions', 'name' => 'Mikrotik Session Poller', 'desc' => 'Polls routers for active sessions and data usage.', 'default_freq' => 'everyMinute'],
                ['id' => 'infrastructure:backup-daily', 'name' => 'Automated Router Backups', 'desc' => 'Captures daily MikroTik snapshots and retains the latest 14 backups per router.', 'default_freq' => 'daily'],
                ['id' => 'billing:check-overdue', 'name' => 'Overdue Invoice Checker', 'desc' => 'Marks unpaid invoices as overdue and applies late fees.', 'default_freq' => 'daily'],
                ['id' => 'billing:generate-monthly', 'name' => 'Monthly Invoice Generator', 'desc' => 'Generates monthly recurring invoices.', 'default_freq' => 'monthly'],
            ];

            $frequencies = [
                'everyMinute' => 'Every 1 Minute (* * * * *)',
                'everyTwoMinutes' => 'Every 2 Minutes (*/2 * * * *)',
                'everyFiveMinutes' => 'Every 5 Minutes (*/5 * * * *)',
                'everyTenMinutes' => 'Every 10 Minutes (*/10 * * * *)',
                'everyFifteenMinutes' => 'Every 15 Minutes (*/15 * * * *)',
                'everyThirtyMinutes' => 'Every 30 Minutes (*/30 * * * *)',
                'hourly' => 'Every 1 Hour (0 * * * *)',
                'everyTwoHours' => 'Every 2 Hours (0 */2 * * *)',
                'everySixHours' => 'Every 6 Hours (0 */6 * * *)',
                'everyTwelveHours' => 'Every 12 Hours (0 */12 * * *)',
                'daily' => 'Daily (at 00:00 midnight)',
                'weekly' => 'Weekly (every Sunday at 00:00)',
                'monthly' => 'Monthly (1st of month at 00:00)'
            ];
        @endphp

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 24px; font-size: 0.9rem;">
                <thead>
                    <tr style="border-bottom: 2px solid var(--border-color); text-align: left; color: var(--text-secondary);">
                        <th style="padding: 12px; width: 50px;">Enable</th>
                        <th style="padding: 12px;">Job Name & Description</th>
                        <th style="padding: 12px; width: 180px;">Frequency</th>
                        <th style="padding: 12px; width: 160px;">Last Execution</th>
                        <th style="padding: 12px; width: 110px; text-align: center;">Manual Run</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($jobsList as $job)
                        @php
                            $keySafe = str_replace(':', '_', $job['id']);
                            $isEnabled = isset($settings[$keySafe . '_enabled']) ? $settings[$keySafe . '_enabled'] == '1' : true;
                            $currentFreq = $settings[$keySafe . '_frequency'] ?? $job['default_freq'];
                            $lastRun = $settings[$keySafe . '_last_run'] ?? null;
                        @endphp
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 16px 12px;">
                                <label class="switch" style="position: relative; display: inline-block; width: 44px; height: 24px;">
                                    <input type="checkbox" name="{{ $keySafe }}_enabled" value="1" {{ $isEnabled ? 'checked' : '' }} style="opacity: 0; width: 0; height: 0;">
                                    <span class="slider round" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #374151; transition: .4s; border-radius: 24px;">
                                        <span style="position: absolute; content: ''; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; {{ $isEnabled ? 'transform: translateX(20px);' : '' }}"></span>
                                    </span>
                                </label>
                            </td>
                            <td style="padding: 16px 12px;">
                                <div style="font-weight: 600; color: var(--text-primary); font-size: 0.95rem;">{{ $job['name'] }}</div>
                                <div style="font-size: 0.82rem; color: var(--text-secondary); margin-top: 3px;">{{ $job['desc'] }}</div>
                                <div style="font-size: 0.78rem; color: var(--accent-blue); margin-top: 3px; font-family: monospace;">php artisan {{ $job['id'] }}</div>
                            </td>
                            <td style="padding: 16px 12px;">
                                <select name="{{ $keySafe }}_frequency" class="form-control" style="width: 100%; background: var(--card-bg); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
                                    @foreach($frequencies as $key => $label)
                                        <option value="{{ $key }}" {{ $currentFreq == $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td style="padding: 16px 12px; font-size: 0.82rem; color: var(--text-muted);">
                                @if($lastRun)
                                    <span style="color: var(--accent-green);"><i class="fas fa-check-circle"></i> {{ $lastRun }}</span>
                                @else
                                    <span style="color: var(--text-muted);"><i class="fas fa-clock"></i> Never</span>
                                @endif
                            </td>
                            <td style="padding: 16px 12px; text-align: center;">
                                <button type="button" class="btn secondary run-job-btn" data-job="{{ $job['id'] }}" style="padding: 6px 12px; font-size: 0.82rem; background: var(--surface-subtle); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 6px; cursor: pointer;">
                                    <i class="fas fa-play"></i> Run
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>        <div style="display: flex; justify-content: flex-end; margin-bottom: 20px;">
            <button type="submit" class="btn primary" style="padding: 12px 28px; font-weight: 600; background: var(--accent-blue); color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 0.95rem; box-shadow: 0 4px 12px rgba(56, 189, 248, 0.25);">
                <i class="fas fa-save" style="margin-right: 6px;"></i> Save Cron Settings
            </button>
        </div>
    </form>

    <!-- Dynamic Webserver & Hosting Integration Section -->
    @php
        $linuxPath = str_replace('\\', '/', base_path());
        $phpBin = (defined('PHP_BINARY') && PHP_BINARY) ? str_replace('\\', '/', PHP_BINARY) : 'php';
        $cronToken = $settings['web_cron_token'] ?? '';
        $webCronUrl = url('/api/cron') . ($cronToken ? '?token=' . $cronToken : '');
        
        $vpsCronCmd = "* * * * * cd {$linuxPath} && php artisan schedule:run >> /dev/null 2>&1";
        $cpanelCronCmd = "* * * * * {$phpBin} {$linuxPath}/artisan schedule:run >> /dev/null 2>&1";
        $curlCronCmd = "* * * * * curl -s \"{$webCronUrl}\" > /dev/null 2>&1";
    @endphp

    <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 24px; margin-top: 10px;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
            <div>
                <h3 style="margin: 0; font-size: 1.1rem; color: var(--text-primary); display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-server" style="color: var(--accent-blue);"></i> Webserver & Hosting Crontab Entries
                </h3>
                <p style="margin: 4px 0 0 0; font-size: 0.85rem; color: var(--text-secondary);">
                    Paths are auto-detected dynamically for Linux VPS, cPanel, Plesk, Docker & Shared Webservers.
                </p>
            </div>
            <div style="display: flex; gap: 12px; align-items: center; font-size: 0.78rem; color: var(--text-muted); background: var(--surface-subtle); padding: 6px 12px; border-radius: 6px;">
                <span><i class="fas fa-microchip" style="color: var(--accent-blue);"></i> OS: <strong style="color: var(--text-primary);">{{ PHP_OS_FAMILY }}</strong></span>
                <span>•</span>
                <span><i class="fas fa-folder-open" style="color: var(--accent-blue);"></i> Path: <code style="color: var(--accent-blue);">{{ $linuxPath }}</code></span>
            </div>
        </div>

        <!-- Hosting Crontab Entry Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 16px; margin-bottom: 16px;">
            
            <!-- Option 1: Linux VPS / Standard Crontab -->
            <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <span style="font-weight: 600; color: var(--text-primary); font-size: 0.88rem;"><i class="fab fa-linux" style="color: var(--accent-green); margin-right: 6px;"></i> Linux VPS / SSH Crontab</span>
                        <span style="font-size: 0.7rem; background: rgba(74, 222, 128, 0.15); color: var(--accent-green); padding: 2px 8px; border-radius: 10px;">Recommended</span>
                    </div>
                    <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 10px;">For Linux servers with SSH access (<code>crontab -e</code>).</p>
                    <div style="background: var(--surface-subtle); padding: 10px; border-radius: 6px; font-family: monospace; font-size: 0.76rem; color: var(--accent-blue); word-break: break-all; border: 1px solid rgba(56, 189, 248, 0.2);">
                        {{ $vpsCronCmd }}
                    </div>
                </div>
                <button type="button" class="copy-cron-btn" data-clipboard="{{ $vpsCronCmd }}" style="margin-top: 12px; width: 100%; padding: 8px; background: rgba(56, 189, 248, 0.12); color: var(--accent-blue); border: 1px solid rgba(56, 189, 248, 0.3); border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 0.82rem; transition: all 0.2s;">
                    <i class="fas fa-copy" style="margin-right: 6px;"></i> Copy VPS Entry
                </button>
            </div>

            <!-- Option 2: cPanel / Direct Command Cron -->
            <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <span style="font-weight: 600; color: var(--text-primary); font-size: 0.88rem;"><i class="fas fa-cog" style="color: #f97316; margin-right: 6px;"></i> cPanel / Direct Path Cron</span>
                        <span style="font-size: 0.7rem; background: rgba(249, 115, 22, 0.15); color: #f97316; padding: 2px 8px; border-radius: 10px;">cPanel GUI</span>
                    </div>
                    <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 10px;">Direct PHP artisan execution command for cPanel Cron Jobs UI.</p>
                    <div style="background: var(--surface-subtle); padding: 10px; border-radius: 6px; font-family: monospace; font-size: 0.76rem; color: var(--accent-amber); word-break: break-all; border: 1px solid rgba(249, 115, 22, 0.2);">
                        {{ $cpanelCronCmd }}
                    </div>
                </div>
                <button type="button" class="copy-cron-btn" data-clipboard="{{ $cpanelCronCmd }}" style="margin-top: 12px; width: 100%; padding: 8px; background: rgba(249, 115, 22, 0.12); color: var(--accent-amber); border: 1px solid rgba(249, 115, 22, 0.3); border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 0.82rem; transition: all 0.2s;">
                    <i class="fas fa-copy" style="margin-right: 6px;"></i> Copy cPanel Command
                </button>
            </div>

            <!-- Option 3: Web Cron / HTTP Trigger (Curl) -->
            <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <span style="font-weight: 600; color: var(--text-primary); font-size: 0.88rem;"><i class="fas fa-globe" style="color: #a855f7; margin-right: 6px;"></i> Web Cron / Curl Trigger</span>
                        <span style="font-size: 0.7rem; background: rgba(168, 85, 247, 0.15); color: var(--accent-purple); padding: 2px 8px; border-radius: 10px;">URL Cron</span>
                    </div>
                    <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 10px;">Trigger cron securely via web request (EasyCron or Wget).</p>
                    <div style="background: var(--surface-subtle); padding: 10px; border-radius: 6px; font-family: monospace; font-size: 0.76rem; color: var(--accent-purple); word-break: break-all; border: 1px solid rgba(168, 85, 247, 0.2);">
                        {{ $curlCronCmd }}
                    </div>
                </div>
                <button type="button" class="copy-cron-btn" data-clipboard="{{ $curlCronCmd }}" style="margin-top: 12px; width: 100%; padding: 8px; background: rgba(168, 85, 247, 0.12); color: var(--accent-purple); border: 1px solid rgba(168, 85, 247, 0.3); border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 0.82rem; transition: all 0.2s;">
                    <i class="fas fa-copy" style="margin-right: 6px;"></i> Copy Web Cron Entry
                </button>
            </div>

        </div>

        <!-- Web Cron Endpoint Box -->
        <div style="background: var(--surface-subtle); padding: 12px 16px; border-radius: 8px; border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
            <div style="font-size: 0.82rem; color: var(--text-secondary); flex: 1; min-width: 250px;">
                <i class="fas fa-link" style="color: var(--accent-blue); margin-right: 6px;"></i>
                <strong style="color: var(--text-primary);">Web Cron Direct URL:</strong>
                <code style="background: var(--surface-subtle); color: var(--accent-blue); padding: 3px 8px; border-radius: 4px; font-size: 0.78rem; margin-left: 6px; word-break: break-all;">{{ $webCronUrl }}</code>
            </div>
            <button type="button" class="copy-cron-btn" data-clipboard="{{ $webCronUrl }}" style="padding: 6px 14px; background: var(--surface-subtle); color: var(--text-primary); border: 1px solid var(--border-color); border-radius: 6px; cursor: pointer; font-size: 0.8rem;">
                <i class="fas fa-copy" style="margin-right: 4px;"></i> Copy URL
            </button>
        </div>
    </div>
</div>

<!-- Hidden form for running jobs -->
<form id="runJobForm" action="{{ route('settings.cron-jobs.run') }}" method="POST" style="display: none;">
    @csrf
    <input type="hidden" name="job" id="runJobInput">
</form>

<style>
/* Switch styles override */
.switch input:checked + .slider {
    background-color: var(--accent-blue) !important;
}
.switch input:checked + .slider span {
    transform: translateX(20px) !important;
}
</style>

@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggles = document.querySelectorAll('.switch input[type="checkbox"]');
    toggles.forEach(toggle => {
        toggle.addEventListener('change', function() {
            const span = this.nextElementSibling.querySelector('span');
            if(this.checked) {
                span.style.transform = 'translateX(20px)';
                this.nextElementSibling.style.backgroundColor = 'var(--accent-blue)';
            } else {
                span.style.transform = 'translateX(0)';
                this.nextElementSibling.style.backgroundColor = '#374151';
            }
        });
        if(toggle.checked) {
            toggle.nextElementSibling.style.backgroundColor = 'var(--accent-blue)';
        }
    });

    document.querySelectorAll('.run-job-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const job = this.getAttribute('data-job');
            if (confirm("Are you sure you want to run '" + job + "' immediately? This may take a moment.")) {
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Running...';
                this.disabled = true;
                document.getElementById('runJobInput').value = job;
                document.getElementById('runJobForm').submit();
            }
        });
    });

    document.querySelectorAll('.copy-cron-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const textToCopy = this.getAttribute('data-clipboard');
            navigator.clipboard.writeText(textToCopy).then(() => {
                const originalHtml = this.innerHTML;
                this.innerHTML = '<i class="fas fa-check" style="color: var(--accent-green);"></i> Copied!';
                this.style.borderColor = '#4ade80';
                setTimeout(() => {
                    this.innerHTML = originalHtml;
                    this.style.borderColor = '';
                }, 2000);
            }).catch(err => {
                alert("Failed to copy. Content:\n" + textToCopy);
            });
        });
    });
});
</script>
@endsection
