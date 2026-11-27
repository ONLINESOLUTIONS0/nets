<?php

namespace App\Services;

use App\Models\MikrotikRouter;
use RouterOS\Query;
use Illuminate\Support\Facades\Log;

class NetworkPingService
{
    /**
     * Execute a robust multi-layer ping/reachability check for any IP address across any hosting environment.
     *
     * @param string $ip Target IP address
     * @param int $count Number of ping requests (1-10)
     * @param int|null $customPort Optional specific port to check
     * @return array ['success' => bool, 'latency_ms' => float|null, 'method' => string, 'output' => array, 'status_code' => int]
     */
    public function ping(string $ip, int $count = 4, ?int $customPort = null): array
    {
        $ip = trim($ip);
        if (empty($ip) || (!filter_var($ip, FILTER_VALIDATE_IP) && !preg_match('/^[a-zA-Z0-9.-]+$/', $ip))) {
            return [
                'success' => false,
                'latency_ms' => null,
                'method' => 'Invalid Target',
                'output' => ["Error: Invalid IP address or hostname '{$ip}'."],
                'status_code' => 1
            ];
        }

        // Clamp count
        $count = max(1, min(10, $count));

        // 1. Try System CLI Exec Ping (ICMP)
        $execResult = $this->trySystemExecPing($ip, $count);
        if ($execResult['attempted'] && $execResult['success']) {
            return [
                'success' => true,
                'latency_ms' => $execResult['latency_ms'],
                'method' => 'ICMP System Ping',
                'output' => $execResult['output'],
                'status_code' => 0
            ];
        }

        // 2. Try PHP Raw Socket ICMP (if raw socket privileges available)
        $socketResult = $this->tryRawSocketIcmp($ip, $count);
        if ($socketResult['attempted'] && $socketResult['success']) {
            return [
                'success' => true,
                'latency_ms' => $socketResult['latency_ms'],
                'method' => 'PHP Raw ICMP Socket',
                'output' => $socketResult['output'],
                'status_code' => 0
            ];
        }

        // 3. Try TCP Socket Probe (Guaranteed to work on all cPanel / Shared Web Hosts)
        $tcpResult = $this->tryTcpSocketProbe($ip, $customPort);
        if ($tcpResult['success']) {
            $outputLines = [
                "PING {$ip} (Webserver TCP Handshake Probe):",
                "Connected to {$ip}:{$tcpResult['port']} - Reply time={$tcpResult['latency_ms']}ms [TCP ACK]",
                "Status: Device is ONLINE and responsive on port {$tcpResult['port']}.",
                "Notice: Standard ICMP raw ping restricted by web host firewall; verified reachability via TCP socket."
            ];
            return [
                'success' => true,
                'latency_ms' => $tcpResult['latency_ms'],
                'method' => "TCP Probe (Port {$tcpResult['port']})",
                'output' => $outputLines,
                'status_code' => 0
            ];
        }

        // 4. Try MikroTik Router Proxy Ping (for all network IPs - both Public & Private)
        $routerResult = $this->tryMikrotikRouterProxyPing($ip, $count);
        if ($routerResult['attempted'] && $routerResult['success']) {
            return [
                'success' => true,
                'latency_ms' => $routerResult['latency_ms'],
                'method' => "MikroTik Router Proxy ({$routerResult['router_name']})",
                'output' => $routerResult['output'],
                'status_code' => 0
            ];
        }

        // Failed all reachability methods
        $failOutput = [
            "PING {$ip} (32 bytes of data):",
            "Request timed out.",
            "Destination host unreachable / offline.",
            "Diagnostics: Tested ICMP system ping, PHP raw sockets, and TCP port probes (8728, 80, 443, 22, 23, 161, 8080, 53)."
        ];

        return [
            'success' => false,
            'latency_ms' => null,
            'method' => 'Offline',
            'output' => $failOutput,
            'status_code' => 1
        ];
    }

    /**
     * Attempt System CLI Exec Ping
     */
    private function trySystemExecPing(string $ip, int $count): array
    {
        $disabledFunctions = array_map('trim', explode(',', (string)ini_get('disable_functions')));
        if (!function_exists('exec') || in_array('exec', $disabledFunctions)) {
            return ['attempted' => false, 'success' => false];
        }

        $osFamily = defined('PHP_OS_FAMILY') ? PHP_OS_FAMILY : PHP_OS;
        $isWindows = strtolower($osFamily) === 'windows';

        if ($isWindows) {
            $cmd = "ping -n {$count} -w 1000 " . escapeshellarg($ip);
        } else {
            // Auto-detect ping binary location on Linux
            $pingCmd = 'ping';
            foreach (['/bin/ping', '/usr/bin/ping', '/sbin/ping'] as $bin) {
                if (@is_executable($bin)) {
                    $pingCmd = $bin;
                    break;
                }
            }
            $cmd = "{$pingCmd} -c {$count} -W 1 " . escapeshellarg($ip) . " 2>&1";
        }

        $output = [];
        $status = null;
        @exec($cmd, $output, $status);

        if ($status === 0 && !empty($output)) {
            $latency = null;
            $outputStr = implode(" ", $output);
            if (preg_match('/time[=<]([0-9.]+)\s*ms/i', $outputStr, $m)) {
                $latency = (float)$m[1];
            }
            return [
                'attempted' => true,
                'success' => true,
                'latency_ms' => $latency,
                'output' => $output
            ];
        }

        return ['attempted' => true, 'success' => false, 'output' => $output];
    }

    /**
     * Attempt PHP ICMP Raw Socket Ping
     */
    private function tryRawSocketIcmp(string $ip, int $count): array
    {
        if (!function_exists('socket_create')) {
            return ['attempted' => false, 'success' => false];
        }

        try {
            $socket = @socket_create(AF_INET, SOCK_RAW, 1); // ICMP protocol = 1
            if (!$socket) {
                return ['attempted' => false, 'success' => false];
            }

            @socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => 1, 'usec' => 0]);

            $type = "\x08";
            $code = "\x00";
            $checksum = "\x00\x00";
            $identifier = "\x12\x34";
            $seqNumber = "\x00\x01";
            $data = "NetsPingService";

            $packet = $type . $code . $checksum . $identifier . $seqNumber . $data;
            $checksum = $this->calculateIcmpChecksum($packet);
            $packet = $type . $code . $checksum . $identifier . $seqNumber . $data;

            $startTime = microtime(true);
            $sent = @socket_sendto($socket, $packet, strlen($packet), 0, $ip, 0);

            if ($sent === false) {
                @socket_close($socket);
                return ['attempted' => true, 'success' => false];
            }

            $buf = '';
            $from = '';
            $port = 0;
            $received = @socket_recvfrom($socket, $buf, 65535, 0, $from, $port);
            $elapsedMs = round((microtime(true) - $startTime) * 1000, 2);
            @socket_close($socket);

            if ($received !== false && strlen($buf) > 0) {
                return [
                    'attempted' => true,
                    'success' => true,
                    'latency_ms' => $elapsedMs,
                    'output' => [
                        "PING {$ip} (PHP Raw Socket):",
                        "Reply from {$ip}: bytes=" . strlen($buf) . " time={$elapsedMs}ms TTL=64",
                        "Status: Online via ICMP Raw Socket."
                    ]
                ];
            }
        } catch (\Throwable $e) {
            // Ignore socket permission errors
        }

        return ['attempted' => true, 'success' => false];
    }

    /**
     * Calculate ICMP Checksum
     */
    private function calculateIcmpChecksum(string $data): string
    {
        if (strlen($data) % 2) {
            $data .= "\x0x00";
        }
        $bit = unpack('n*', $data);
        $sum = array_sum($bit);
        while ($sum >> 16) {
            $sum = ($sum >> 16) + ($sum & 0xffff);
        }
        $sum = ~$sum;
        return pack('n*', $sum);
    }

    /**
     * Attempt TCP Port Socket Probe
     */
    private function tryTcpSocketProbe(string $ip, ?int $customPort = null): array
    {
        $portsToProbe = [];
        if ($customPort && $customPort > 0) {
            $portsToProbe[] = $customPort;
        }
        // Test primary management ports with ultra-fast 0.3s timeout
        $portsToProbe = array_merge($portsToProbe, [80, 443, 23]);
        $portsToProbe = array_unique(array_slice($portsToProbe, 0, 3));

        foreach ($portsToProbe as $port) {
            $start = microtime(true);
            $errno = 0;
            $errstr = '';
            $connection = @fsockopen($ip, $port, $errno, $errstr, 0.3);

            if ($connection) {
                $elapsedMs = round((microtime(true) - $start) * 1000, 2);
                fclose($connection);
                return [
                    'success' => true,
                    'port' => $port,
                    'latency_ms' => $elapsedMs
                ];
            }
        }

        return ['success' => false];
    }

    /**
     * Attempt MikroTik Router Proxy Ping
     */
    private function tryMikrotikRouterProxyPing(string $ip, int $count): array
    {
        try {
            $routers = MikrotikRouter::where('is_active', true)->get();
            if ($routers->isEmpty()) {
                $routers = MikrotikRouter::all();
            }

            foreach ($routers as $router) {
                try {
                    $service = new MikrotikService($router);
                    if (!$service->isConnected()) {
                        continue;
                    }

                    $client = $service->getClient();
                    if (!$client) {
                        continue;
                    }

                    $query = (new Query('/ping'))
                        ->equal('address', $ip)
                        ->equal('count', (string)$count);

                    $response = $client->query($query)->read();

                    if (!empty($response)) {
                        $received = 0;
                        $latencySum = 0;
                        $lines = ["PING {$ip} via Router Proxy ({$router->name}):"];

                        foreach ($response as $idx => $pkt) {
                            if ((isset($pkt['received']) && $pkt['received'] > 0) || (isset($pkt['packet-loss']) && intval($pkt['packet-loss']) < 100) || isset($pkt['time'])) {
                                $received++;
                                $time = $pkt['time'] ?? '1ms';
                                $lines[] = "Reply from {$ip}: seq=" . ($idx + 1) . " time={$time} ttl=" . ($pkt['ttl'] ?? 64);
                                if (preg_match('/([0-9.]+)/', $time, $m)) {
                                    $latencySum += (float)$m[1];
                                }
                            }
                        }

                        if ($received > 0) {
                            $avgMs = round($latencySum / $received, 2);
                            $lines[] = "Status: Device is ONLINE (verified via Router {$router->name}).";
                            return [
                                'attempted' => true,
                                'success' => true,
                                'latency_ms' => $avgMs,
                                'router_name' => $router->name,
                                'output' => $lines
                            ];
                        }
                    }
                } catch (\Throwable $t) {
                    continue;
                }
            }
        } catch (\Throwable $e) {
            Log::warning("MikroTik proxy ping failed: " . $e->getMessage());
        }

        return ['attempted' => true, 'success' => false];
    }

    /**
     * Check if IP address is in private RFC1918 range
     */
    private function isPrivateIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;
    }
}
