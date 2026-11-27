<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Device;
use Illuminate\Support\Facades\Log;

class CheckDeviceStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'devices:check-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check device status by pinging all devices and update their status';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting device status check across all hosting layers...');
        
        $devices = Device::all();
        $checked = 0;
        $online = 0;
        $offline = 0;
        $pingService = app(\App\Services\NetworkPingService::class);
        
        foreach ($devices as $device) {
            $pingResult = $pingService->ping($device->ip_address, 1, $device->monitoring_port);
            $isOnline = $pingResult['success'];
            
            $oldStatus = $device->status;
            $device->status = $isOnline ? 'Online' : 'Offline';
            $device->save();
            
            $checked++;
            if ($isOnline) {
                $online++;
                $methodInfo = $pingResult['method'] ?? 'Ping';
                $this->line("✓ {$device->name} ({$device->ip_address}) - Online [{$methodInfo}]");
            } else {
                $offline++;
                $this->line("✗ {$device->name} ({$device->ip_address}) - Offline");
            }
            
            // Log status changes and send notification
            if ($oldStatus !== $device->status && $oldStatus !== 'Unknown' && $oldStatus !== '') {
                Log::info("Device status changed: {$device->name} from {$oldStatus} to {$device->status}");
                
                try {
                    $notificationService = app(\App\Services\NotificationService::class);
                    $icon = $device->status === 'Online' ? '✅' : '❌';
                    $message = "{$icon} *Device Status Alert*\n\n*Device:* {$device->name}\n*IP:* {$device->ip_address}\n*New Status:* {$device->status}\n*Time:* " . now()->format('Y-m-d H:i:s');
                    $notificationService->sendEvent('device_alert', $message);
                } catch (\Exception $e) {
                    Log::error("Failed to send notification: " . $e->getMessage());
                }
            }
        }
        
        $this->info("\nStatus check completed:");
        $this->line("Total devices checked: {$checked}");
        $this->line("Online: {$online}");
        $this->line("Offline: {$offline}");
        
        return Command::SUCCESS;
    }
    
    /**
     * Ping a device to check if it's online
     */
    private function pingDevice($ip, ?int $port = null)
    {
        $pingService = app(\App\Services\NetworkPingService::class);
        $res = $pingService->ping($ip, 1, $port);
        return $res['success'];
    }
}
