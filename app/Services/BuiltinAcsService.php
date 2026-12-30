<?php

namespace App\Services;

use App\Models\AcsDevice;
use App\Models\Setting;
use App\Models\Subscriber;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Built-in TR-069 (CWMP) Auto Configuration Server.
 *
 * Handles CPE sessions natively on /api/cwmp using Laravel & MySQL without any external ACS:
 *  - Inform / TransferComplete / GetRPCMethods from the CPE
 *  - GetParameterValues, SetParameterValues, Reboot, FactoryReset, Download, AddObject, DeleteObject to the CPE
 *  - TR-098 (InternetGatewayDevice.*) and TR-181 (Device.*) data models
 *  - Parameters persisted in acs_parameters, tasks in acs_tasks, raw traffic in acs_logs
 *  - Connection Request trigger (digest/basic) so queued tasks run immediately when the CPE is reachable
 */
class BuiltinAcsService
{
    public const SESSION_COOKIE = 'CWMPSID';
    public const TASK_TTL_HOURS = 24;
    public const MAX_RPCS_PER_SESSION = 30;
    public const DEFAULT_INFORM_INTERVAL = 300;

    private const LOG_MAX_BYTES = 60000;
    private const VALUE_MAX_BYTES = 60000;
    private const DEFAULT_CWMP_NS = 'urn:dslforum-org:cwmp-1-0';

    /** Legacy acs_tasks commands that a newer generic task replaces when both are queued in the same action. */
    private const LEGACY_SET_COMMANDS = ['ChangeWiFi', 'ChangeWiFi2G', 'ChangeWiFi5G', 'UpdatePPPoE', 'RunPing', 'RunTraceRoute', 'RunSpeedTest', 'RunWifiScan', 'UpdateLAN', 'UpdateWAN', 'UpdateDHCP', 'UpdateVOIP'];
    private const LEGACY_REFRESH_COMMANDS = ['RefreshParams', 'RefreshWiFi2G', 'RefreshWiFi5G', 'RefreshPing', 'RefreshTraceRoute', 'RefreshSpeedTest'];

    private ?array $settingsCache = null;

    // ---------------------------------------------------------------------
    // Settings
    // ---------------------------------------------------------------------

    public function settings(): array
    {
        if ($this->settingsCache === null) {
            try {
                $this->settingsCache = Setting::where('group', 'acs_server')->pluck('value', 'key')->toArray();
            } catch (\Throwable $e) {
                $this->settingsCache = [];
            }
        }
        return $this->settingsCache;
    }

    public function crUsername(): string
    {
        $u = trim((string) ($this->settings()['acs_cr_username'] ?? ''));
        return $u !== '' ? $u : 'absnetacs';
    }

    public function crPassword(): string
    {
        $p = (string) ($this->settings()['acs_cr_password'] ?? '');
        if ($p === '') {
            $p = Str::random(20);
            Setting::updateOrCreate(['key' => 'acs_cr_password'], ['value' => $p, 'group' => 'acs_server']);
            $this->settingsCache = null;
        }
        return $p;
    }

    public function informInterval(): int
    {
        $v = (int) ($this->settings()['acs_inform_interval'] ?? self::DEFAULT_INFORM_INTERVAL);
        return max(60, min(86400, $v ?: self::DEFAULT_INFORM_INTERVAL));
    }

    public function crProxy(): string
    {
        $raw = trim((string) ($this->settings()['acs_cr_proxy'] ?? ''));
        if ($raw === '' || !preg_match('#^(socks4a?|socks5h?|https?)://[A-Za-z0-9.\-:]+(:\d+)?$#i', $raw)) {
            return '';
        }
        return $raw;
    }

    // ---------------------------------------------------------------------
    // CWMP HTTP entry point
    // ---------------------------------------------------------------------

    public function handle(Request $request)
    {
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            return response('ACS Server is Running! Please use HTTP POST for TR-069 communication.', 200)
                ->header('Content-Type', 'text/plain');
        }

        if ($denied = $this->checkCpeAuth($request)) {
            return $denied;
        }

        $raw = (string) $request->getContent();
        $ip = (string) $request->ip();
        $sid = $this->readSessionId($request);
        $session = $sid ? Cache::get("cwmp_sess:{$sid}") : null;

        if (trim($raw) === '') {
            $device = $this->resolveSessionDevice($session, $ip);
            return $device ? $this->nextRpc($device, $sid) : $this->endSession();
        }

        $msg = $this->parseEnvelope($raw);
        if ($msg === null) {
            $this->log(null, $raw, 'REJECTED: malformed or unsafe SOAP envelope');
            return response('', 400);
        }

        if ($msg['method'] === null) {
            $device = $this->resolveSessionDevice($session, $ip);
            return $device ? $this->nextRpc($device, $sid) : $this->endSession();
        }

        if ($msg['method'] === 'Inform') {
            return $this->handleInform($msg, $raw, $ip);
        }

        $device = $this->resolveSessionDevice($session, $ip);

        if ($msg['method'] === 'GetRPCMethods') {
            $methods = ['Inform', 'GetRPCMethods', 'TransferComplete', 'AutonomousTransferComplete'];
            $items = implode('', array_map(fn ($m) => '<string>' . $m . '</string>', $methods));
            $xml = $this->envelope($msg['id'], '<cwmp:GetRPCMethodsResponse><MethodList soap-enc:arrayType="xsd:string[' . count($methods) . ']">' . $items . '</MethodList></cwmp:GetRPCMethodsResponse>', $device);
            $this->log($device?->id, $raw, $xml);
            return $this->xmlResponse($xml);
        }

        if (in_array($msg['method'], ['TransferComplete', 'AutonomousTransferComplete'], true)) {
            if ($device) {
                DB::table('acs_tasks')->where('device_id', $device->id)->where('status', 'processing')
                    ->whereIn('command', ['Download', 'download', 'FirmwareUpgrade'])
                    ->update(['status' => 'completed', 'updated_at' => now()]);
            }
            $xml = $this->envelope($msg['id'], '<cwmp:' . $msg['method'] . 'Response/>', $device);
            $this->log($device?->id, $raw, $xml);
            return $this->xmlResponse($xml);
        }

        if (!$device) {
            $this->log(null, $raw, 'IGNORED: no active CWMP session');
            return $this->endSession();
        }

        if ($msg['method'] === 'Fault') {
            $this->handleFault($device, $msg);
        } else {
            $this->handleRpcResponse($device, $msg);
        }
        $this->log($device->id, $raw, null);

        return $this->nextRpc($device, $sid);
    }

    // ---------------------------------------------------------------------
    // Inform
    // ---------------------------------------------------------------------

    private function handleInform(array $msg, string $raw, string $ip)
    {
        $xp = $msg['xp'];
        $node = $msg['node'];
        $devIdNode = $xp->query(".//*[local-name()='DeviceId']", $node)->item(0);
        $serial = $devIdNode ? $this->childText($xp, $devIdNode, 'SerialNumber') : '';
        if ($serial === '' || !preg_match('/^[A-Za-z0-9._:\-]{1,64}$/', $serial)) {
            $this->log(null, $raw, 'REJECTED: Inform without a valid SerialNumber');
            return response('', 400);
        }
        $manufacturer = $devIdNode ? $this->childText($xp, $devIdNode, 'Manufacturer') : '';
        $oui = $devIdNode ? $this->childText($xp, $devIdNode, 'OUI') : '';
        $productClass = $devIdNode ? $this->childText($xp, $devIdNode, 'ProductClass') : '';

        $events = [];
        foreach ($xp->query(".//*[local-name()='EventStruct']/*[local-name()='EventCode']", $node) as $ev) {
            $events[] = strtoupper(trim($ev->textContent));
        }

        $params = $this->parseParameterList($xp, $node);
        $root = $this->detectRoot(array_keys($params));
        $crUrl = (string) ($params["{$root}.ManagementServer.ConnectionRequestURL"] ?? '');
        $crHost = $crUrl !== '' ? (string) parse_url($crUrl, PHP_URL_HOST) : '';
        $deviceIp = filter_var($crHost, FILTER_VALIDATE_IP) && $crHost !== '0.0.0.0' ? $crHost : $ip;

        $device = AcsDevice::firstOrNew(['serial_number' => $serial]);
        $device->fill([
            'manufacturer' => $manufacturer !== '' ? $manufacturer : $device->manufacturer,
            'model_name' => $productClass !== '' ? $productClass : $device->model_name,
            'software_version' => $params["{$root}.DeviceInfo.SoftwareVersion"] ?? $device->software_version,
            'ip_address' => $deviceIp,
            'status' => 'online',
            'last_inform' => now(),
        ]);
        $device->save();

        $this->storeParameters($device->id, $params + [
            '_acs.oui' => $oui,
            '_acs.root' => $root,
            '_acs.cwmp_ns' => $msg['ns'] ?: self::DEFAULT_CWMP_NS,
            '_acs.last_events' => implode(',', $events),
            '_acs.remote_ip' => $ip,
            '_acs.via' => 'builtin',
        ]);

        $this->reconcileInFlightTasks($device, $events);
        $flat = $this->flatParameters($device->id);
        $this->maybeQueueProvisioning($device, $events, $root, $flat);
        $this->maybeQueueRefresh($device, $events, $root, $flat);
        $this->maybeQueueDiagnosticsRefresh($device, $events, $root);
        $this->syncDeviceColumns($device, $flat);
        $this->autoLinkSubscriber($device, $flat);
        app(SubscriberRouterProvisioningService::class)->provisionSubscriberWanIfLinked($device->fresh(), $flat);

        $sid = Str::random(40);
        Cache::put("cwmp_sess:{$sid}", ['device_id' => $device->id, 'rpcs' => 0], now()->addMinutes(10));
        Cache::put('cwmp_ip:' . $ip, $device->id, now()->addMinutes(2));

        $xml = $this->envelope($msg['id'], '<cwmp:InformResponse><MaxEnvelopes>1</MaxEnvelopes></cwmp:InformResponse>', $device, $msg['ns']);
        $this->log($device->id, $raw, $xml);

        return $this->xmlResponse($xml)->withCookie(
            Cookie::create(self::SESSION_COOKIE, $sid, 0, '/', null, false, true, false, null)
        );
    }

    /**
     * Tasks left in "processing" belong to a session the CPE never finished (e.g. it rebooted mid-session).
     */
    private function reconcileInFlightTasks(AcsDevice $device, array $events): void
    {
        $rebooted = (bool) array_intersect($events, ['1 BOOT', 'M REBOOT', '0 BOOTSTRAP']);
        $inFlight = DB::table('acs_tasks')->where('device_id', $device->id)->where('status', 'processing')->get();
        foreach ($inFlight as $t) {
            $cmd = strtolower((string) $t->command);
            if (in_array($cmd, ['reboot', 'factoryreset'], true)) {
                $this->markTask($t->id, $rebooted ? 'completed' : 'failed', $rebooted ? null : 'CPE did not confirm the command');
                continue;
            }
            $retried = str_contains((string) $t->parameter, 'requeued');
            $this->markTask($t->id, $retried ? 'failed' : 'pending', $retried ? 'CPE dropped the session twice' : 'requeued after dropped session');
        }
    }

    private function maybeQueueProvisioning(AcsDevice $device, array $events, string $root, array $flat): void
    {
        $bootstrap = in_array('0 BOOTSTRAP', $events, true);
        $wantHash = md5($this->crUsername() . '|' . $this->crPassword() . '|' . $this->informInterval());
        if (!$bootstrap && ($flat['_acs.provision_hash'] ?? '') === $wantHash) {
            return;
        }
        $lastAttempt = (int) ($flat['_acs.provision_at'] ?? 0);
        if (!$bootstrap && $lastAttempt > 0 && $lastAttempt > time() - 6 * 3600) {
            return;
        }
        if ($this->hasOpenTaggedTask($device->id, 'provision')) {
            return;
        }
        $this->storeParameters($device->id, ['_acs.provision_at' => (string) time()]);
        $this->queueTask($device, 'SetParameterValues', [
            'tag' => 'provision',
            'hash' => $wantHash,
            'params' => [
                ["{$root}.ManagementServer.ConnectionRequestUsername", $this->crUsername(), 'xsd:string'],
                ["{$root}.ManagementServer.ConnectionRequestPassword", $this->crPassword(), 'xsd:string'],
                ["{$root}.ManagementServer.PeriodicInformEnable", 'true', 'xsd:boolean'],
                ["{$root}.ManagementServer.PeriodicInformInterval", (string) $this->informInterval(), 'xsd:unsignedInt'],
            ],
        ], [], false);
    }

    private function maybeQueueRefresh(AcsDevice $device, array $events, string $root, array $flat): void
    {
        $booted = (bool) array_intersect($events, ['0 BOOTSTRAP', '1 BOOT']);
        $last = (int) ($flat['_acs.last_refresh'] ?? 0);
        if (!$booted && $last > time() - 6 * 3600) {
            // Keep connected Wi-Fi & LAN hosts fresh every 3 minutes without running a full parameter dump
            $lastHosts = (int) ($flat['_acs.last_hosts_refresh'] ?? 0);
            if ($lastHosts <= time() - 180 && !$this->hasOpenTaggedTask($device->id, 'hosts_refresh')) {
                $this->storeParameters($device->id, ['_acs.last_hosts_refresh' => (string) time()]);
                foreach ([
                    'InternetGatewayDevice.LANDevice.1.WLANConfiguration.',
                    'InternetGatewayDevice.LANDevice.1.Hosts.',
                ] as $hName) {
                    $this->queueTask($device, 'GetParameterValues', ['tag' => 'hosts_refresh', 'names' => [$hName]], [], false);
                }
            }
            return;
        }
        if ($this->hasOpenTaggedTask($device->id, 'auto_refresh')) {
            return;
        }
        $nowStr = (string) time();
        $this->storeParameters($device->id, [
            '_acs.last_refresh' => $nowStr,
            '_acs.last_hosts_refresh' => $nowStr,
        ]);
        foreach ($this->fullRefreshNames($root) as $name) {
            $this->queueTask($device, 'GetParameterValues', ['tag' => 'auto_refresh', 'names' => [$name]], [], false);
        }
    }

    private function hasOpenTaggedTask(int $deviceId, string $tag): bool
    {
        return DB::table('acs_tasks')->where('device_id', $deviceId)->whereIn('status', ['pending', 'processing'])
            ->where('value', 'like', '%"tag":"' . $tag . '"%')->exists();
    }

    private function maybeQueueDiagnosticsRefresh(AcsDevice $device, array $events, string $root): void
    {
        if (!in_array('8 DIAGNOSTICS COMPLETE', $events, true)) {
            return;
        }
        if ($root === 'Device') {
            $targets = ['Device.IP.Diagnostics.'];
        } else {
            $recentTasks = DB::table('acs_tasks')
                ->where('device_id', $device->id)
                ->where('created_at', '>=', now()->subMinutes(10))
                ->orderByDesc('id')
                ->limit(8)
                ->get(['command', 'value', 'status']);

            $targets = [];
            foreach ($recentTasks as $t) {
                $cmd = strtolower((string) $t->command);
                if (!in_array($cmd, ['runping', 'pingdiagnostics', 'runtraceroute', 'setparametervalues'], true)) {
                    continue;
                }
                $val = (string) $t->value;
                if ($cmd === 'runping' || $cmd === 'pingdiagnostics' || str_contains($val, 'IPPingDiagnostics')) {
                    $targets[] = 'InternetGatewayDevice.IPPingDiagnostics.';
                    break;
                }
                if ($cmd === 'runtraceroute' || str_contains($val, 'TraceRouteDiagnostics')) {
                    $targets[] = 'InternetGatewayDevice.TraceRouteDiagnostics.';
                    break;
                }
                if (str_contains($val, 'DownloadDiagnostics')) {
                    $targets[] = 'InternetGatewayDevice.DownloadDiagnostics.';
                    break;
                }
                if (str_contains($val, 'X_ALU-COM_NeighboringWiFiDiagnostic')) {
                    $targets[] = 'InternetGatewayDevice.X_ALU-COM_NeighboringWiFiDiagnostic.';
                    break;
                }
                if (str_contains($val, 'NeighboringWiFiDiagnostic')) {
                    $targets[] = 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.NeighboringWiFiDiagnostic.';
                    break;
                }
            }

            if (!$targets) {
                $isNokia = str_starts_with(strtoupper((string) $device->serial_number), 'ALCL')
                    || str_contains(strtoupper((string) $device->manufacturer), 'ALCATEL')
                    || str_contains(strtoupper((string) $device->manufacturer), 'NOKIA');
                $targets = [
                    'InternetGatewayDevice.IPPingDiagnostics.',
                    'InternetGatewayDevice.TraceRouteDiagnostics.',
                    'InternetGatewayDevice.DownloadDiagnostics.',
                    $isNokia
                        ? 'InternetGatewayDevice.X_ALU-COM_NeighboringWiFiDiagnostic.'
                        : 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.NeighboringWiFiDiagnostic.',
                ];
            }
        }

        if (!$this->hasOpenTaggedTask($device->id, 'diag_refresh')) {
            foreach ($targets as $name) {
                $alreadyFresh = DB::table('acs_tasks')
                    ->where('device_id', $device->id)
                    ->whereIn('command', ['GetParameterValues', 'getParameterValues'])
                    ->whereIn('status', ['pending', 'processing'])
                    ->where('created_at', '>=', now()->subSeconds(10))
                    ->where('value', 'like', '%' . $name . '%')
                    ->exists();
                if (!$alreadyFresh) {
                    $this->queueTask($device, 'GetParameterValues', ['tag' => 'diag_refresh', 'names' => [$name]], [], false);
                }
            }
        }
    }

    // ---------------------------------------------------------------------
    // Task execution
    // ---------------------------------------------------------------------

    private function nextRpc(AcsDevice $device, ?string $sid)
    {
        $session = $sid ? Cache::get("cwmp_sess:{$sid}") : null;
        if (is_array($session) && ($session['rpcs'] ?? 0) >= self::MAX_RPCS_PER_SESSION) {
            return $this->endSession();
        }

        DB::table('acs_tasks')->where('device_id', $device->id)->where('status', 'pending')
            ->where('created_at', '<', now()->subHours(self::TASK_TTL_HOURS))
            ->update(['status' => 'expired', 'updated_at' => now()]);

        for ($guard = 0; $guard < 20; $guard++) {
            $task = DB::table('acs_tasks')->where('device_id', $device->id)->where('status', 'pending')->orderBy('id')->first();
            if (!$task) {
                return $this->endSession();
            }
            $body = $this->buildTaskBody($device, $task);
            if ($body === null) {
                $this->markTask($task->id, 'completed', 'no-op for this CPE');
                continue;
            }
            $this->markTask($task->id, 'processing');
            if (is_array($session)) {
                $session['rpcs'] = ($session['rpcs'] ?? 0) + 1;
                Cache::put("cwmp_sess:{$sid}", $session, now()->addMinutes(10));
            }
            $xml = $this->envelope('absnet-' . $task->id, $body, $device);
            $this->log($device->id, '', $xml);
            return $this->xmlResponse($xml);
        }

        return $this->endSession();
    }

    private function buildTaskBody(AcsDevice $device, object $task): ?string
    {
        $value = json_decode((string) $task->value, true) ?: [];
        $cmd = (string) $task->command;
        $ref = 'absnet-' . $task->id;

        switch (strtolower($cmd)) {
            case 'reboot':
                return '<cwmp:Reboot><CommandKey>' . $ref . '</CommandKey></cwmp:Reboot>';
            case 'factoryreset':
                return '<cwmp:FactoryReset/>';
            case 'download':
            case 'firmwareupgrade':
                $url = trim((string) ($value['url'] ?? ''));
                if ($url === '') {
                    return null;
                }
                return '<cwmp:Download><CommandKey>' . $ref . '</CommandKey>'
                    . '<FileType>' . $this->x((string) ($value['fileType'] ?? '1 Firmware Upgrade Image')) . '</FileType>'
                    . '<URL>' . $this->x($url) . '</URL><Username></Username><Password></Password>'
                    . '<FileSize>0</FileSize><TargetFileName></TargetFileName><DelaySeconds>0</DelaySeconds>'
                    . '<SuccessURL></SuccessURL><FailureURL></FailureURL></cwmp:Download>';
            case 'addobject':
            case 'deleteobject':
                $obj = trim((string) ($value['objectName'] ?? ''));
                if ($obj === '') {
                    return null;
                }
                $rpc = strtolower($cmd) === 'addobject' ? 'AddObject' : 'DeleteObject';
                return '<cwmp:' . $rpc . '><ObjectName>' . $this->x(rtrim($obj, '.') . '.') . '</ObjectName>'
                    . '<ParameterKey>' . $ref . '</ParameterKey></cwmp:' . $rpc . '>';
            case 'getparameternames':
                $path = (string) ($value['parameterPath'] ?? ($this->rootFor($device) . '.'));
                $nextLevel = !empty($value['nextLevel']) ? '1' : '0';
                return '<cwmp:GetParameterNames><ParameterPath>' . $this->x($path) . '</ParameterPath>'
                    . '<NextLevel>' . $nextLevel . '</NextLevel></cwmp:GetParameterNames>';
        }

        $names = $this->resolveTaskNames($device, $task);
        if ($names !== null) {
            if (empty($names)) {
                return null;
            }
            $items = implode('', array_map(fn ($n) => '<string>' . $this->x($n) . '</string>', $names));
            return '<cwmp:GetParameterValues><ParameterNames soap-enc:arrayType="xsd:string[' . count($names) . ']">'
                . $items . '</ParameterNames></cwmp:GetParameterValues>';
        }

        $params = $this->resolveTaskParams($device, $task);
        if ($params !== null) {
            if (empty($params)) {
                return null;
            }
            $structs = '';
            foreach ($params as [$name, $val, $type]) {
                $t = $this->xsdType($type);
                $structs .= '<ParameterValueStruct><Name>' . $this->x($name) . '</Name>'
                    . '<Value xsi:type="xsd:' . $t . '">' . $this->x($this->formatValue($val, $t)) . '</Value></ParameterValueStruct>';
            }
            return '<cwmp:SetParameterValues><ParameterList soap-enc:arrayType="cwmp:ParameterValueStruct[' . count($params) . ']">'
                . $structs . '</ParameterList><ParameterKey>' . $ref . '</ParameterKey></cwmp:SetParameterValues>';
        }

        return null;
    }

    /** Parameter names for read tasks (generic GetParameterValues + legacy Refresh* commands), translated for the CPE data model. */
    private function resolveTaskNames(AcsDevice $device, object $task): ?array
    {
        $value = json_decode((string) $task->value, true) ?: [];
        $root = $this->rootFor($device);
        $cmd = (string) $task->command;

        $names = match ($cmd) {
            'GetParameterValues', 'getParameterValues' => (array) ($value['names'] ?? []),
            'refreshObject' => $this->objectNamesFor((string) ($value['objectName'] ?? ''), $root),
            'RefreshParams' => $this->fullRefreshNames($root),
            'RefreshWiFi2G', 'RefreshWiFi5G' => [
                'InternetGatewayDevice.LANDevice.1.WLANConfiguration.',
                'InternetGatewayDevice.LANDevice.1.Hosts.',
            ],
            'RefreshPing' => ['InternetGatewayDevice.IPPingDiagnostics.'],
            'RefreshTraceRoute' => ['InternetGatewayDevice.TraceRouteDiagnostics.'],
            'RefreshSpeedTest' => ['InternetGatewayDevice.DownloadDiagnostics.'],
            default => null,
        };
        if ($names === null) {
            return null;
        }
        return $this->translateNames($names, $root, $this->flatParameters($device->id));
    }

    /** Parameter value triples for write tasks (generic SetParameterValues + legacy Wi-Fi/PPPoE/diagnostic commands). */
    private function resolveTaskParams(AcsDevice $device, object $task): ?array
    {
        $value = json_decode((string) $task->value, true) ?: [];
        $cmd = (string) $task->command;

        if (in_array($cmd, ['SetParameterValues', 'setParameterValues'], true)) {
            $params = $this->normalizeParams((array) ($value['params'] ?? $value));
        } else {
            $params = $this->legacyParams($cmd, $value);
            if ($params === null) {
                return null;
            }
        }
        return $this->translateParams($params, $this->rootFor($device), $this->flatParameters($device->id));
    }

    private function legacyParams(string $cmd, array $p): ?array
    {
        $igd = 'InternetGatewayDevice.';
        switch ($cmd) {
            case 'ChangeWiFi':
            case 'ChangeWiFi2G':
            case 'ChangeWiFi5G':
                $idx = (int) ($p['idx'] ?? ($cmd === 'ChangeWiFi5G' ? 5 : 1)) ?: 1;
                $pre = "{$igd}LANDevice.1.WLANConfiguration.{$idx}.";
                $out = [];
                if (isset($p['enable'])) {
                    $out[] = [$pre . 'Enable', in_array((string) $p['enable'], ['1', 'true'], true) ? 'true' : 'false', 'xsd:boolean'];
                }
                if (trim((string) ($p['ssid'] ?? '')) !== '') {
                    $out[] = [$pre . 'SSID', trim((string) $p['ssid']), 'xsd:string'];
                }
                if (isset($p['hidden'])) {
                    $out[] = [$pre . 'SSIDAdvertisementEnabled', in_array((string) $p['hidden'], ['1', 'true'], true) ? 'false' : 'true', 'xsd:boolean'];
                }
                if (isset($p['channel']) && is_numeric($p['channel'])) {
                    $out[] = [$pre . 'Channel', (string) (int) $p['channel'], 'xsd:unsignedInt'];
                }
                if (trim((string) ($p['password'] ?? '')) !== '') {
                    $pass = trim((string) $p['password']);
                    $out[] = [$pre . 'KeyPassphrase', $pass, 'xsd:string'];
                    $out[] = [$pre . 'PreSharedKey.1.PreSharedKey', $pass, 'xsd:string'];
                }
                return $out;
            case 'UpdatePPPoE':
                if (!isset($p['username'], $p['password'])) {
                    return [];
                }
                $pre = "{$igd}WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.";
                return [[$pre . 'Username', (string) $p['username'], 'xsd:string'], [$pre . 'Password', (string) $p['password'], 'xsd:string']];
            case 'PingDiagnostics':
            case 'RunPing':
                $host = trim((string) ($p['Host'] ?? $p['host'] ?? '8.8.8.8'));
                $count = max(1, min(10, (int) ($p['NumberOfRepetitions'] ?? $p['count'] ?? 4)));
                $out = [
                    ["{$igd}IPPingDiagnostics.Host", $host, 'xsd:string'],
                    ["{$igd}IPPingDiagnostics.NumberOfRepetitions", (string) $count, 'xsd:unsignedInt'],
                    ["{$igd}IPPingDiagnostics.DataBlockSize", '56', 'xsd:unsignedInt'],
                ];
                if (!empty($p['interface'])) {
                    $out[] = ["{$igd}IPPingDiagnostics.Interface", (string) $p['interface'], 'xsd:string'];
                }
                $out[] = ["{$igd}IPPingDiagnostics.DiagnosticsState", 'Requested', 'xsd:string'];
                return $out;
            case 'RunTraceRoute':
                $host = trim((string) ($p['host'] ?? $p['Host'] ?? '8.8.8.8'));
                $maxHops = max(5, min(30, (int) ($p['max_hops'] ?? 20)));
                $tries = max(1, min(3, (int) ($p['tries'] ?? 1)));
                $timeout = max(1000, min(5000, (int) ($p['timeout'] ?? 2000)));
                $out = [
                    ["{$igd}TraceRouteDiagnostics.Host", $host, 'xsd:string'],
                    ["{$igd}TraceRouteDiagnostics.NumberOfTries", (string) $tries, 'xsd:unsignedInt'],
                    ["{$igd}TraceRouteDiagnostics.MaxHopCount", (string) $maxHops, 'xsd:unsignedInt'],
                    ["{$igd}TraceRouteDiagnostics.Timeout", (string) $timeout, 'xsd:unsignedInt'],
                ];
                if (!empty($p['interface'])) {
                    $out[] = ["{$igd}TraceRouteDiagnostics.Interface", (string) $p['interface'], 'xsd:string'];
                }
                $out[] = ["{$igd}TraceRouteDiagnostics.DiagnosticsState", 'Requested', 'xsd:string'];
                return $out;
        }
        return null;
    }

    private function handleRpcResponse(AcsDevice $device, array $msg): void
    {
        $task = $this->taskFromMessage($device, $msg['id']);
        $method = $msg['method'];

        if ($method === 'GetParameterValuesResponse') {
            $received = $this->parseParameterList($msg['xp'], $msg['node']);
            $this->storeParameters($device->id, $received, true);
            if ($task) {
                foreach ((array) $this->resolveTaskNames($device, $task) as $requested) {
                    if (str_ends_with($requested, '.')) {
                        $this->pruneSubtree($device->id, $requested, array_keys($received));
                    }
                }
                $this->markTask($task->id, 'completed', count($received) . ' parameters');
            }
            $flat = $this->flatParameters($device->id);
            $this->syncDeviceColumns($device, $flat);
            $this->autoLinkSubscriber($device, $flat);
            app(SubscriberRouterProvisioningService::class)->provisionSubscriberWanIfLinked($device->fresh(), $flat);
            return;
        }

        if ($method === 'SetParameterValuesResponse' && $task) {
            $applied = [];
            foreach ((array) $this->resolveTaskParams($device, $task) as [$name, $val, $type]) {
                $applied[$name] = $this->storageValue($val, $this->xsdType($type));
            }
            $this->storeParameters($device->id, $applied);
            $value = json_decode((string) $task->value, true) ?: [];
            if (($value['tag'] ?? '') === 'provision' && !empty($value['hash'])) {
                $this->storeParameters($device->id, ['_acs.provision_hash' => (string) $value['hash']]);
            } elseif (($value['tag'] ?? '') === 'wan_auto_provision' && !empty($value['hash'])) {
                $this->storeParameters($device->id, [
                    '_acs.wan_provision_hash'        => (string) $value['hash'],
                    '_acs.wan_provisioned_sub_id'    => (string) ($value['subscriber_id'] ?? $device->subscriber_id ?? ''),
                    '_acs.wan_provision_failed_hash' => '',
                ]);
            }
            $this->markTask($task->id, 'completed');
            return;
        }

        if ($method === 'AddObjectResponse' && $task) {
            $value = json_decode((string) $task->value, true) ?: [];
            $inst  = (int) $this->firstText($msg['xp'], $msg['node'], 'InstanceNumber');
            $this->markTask($task->id, 'completed', $inst > 0 ? "Instance {$inst}" : null);

            if (($value['tag'] ?? '') === 'wan_add_ppp' && $inst > 0 && !empty($value['conn_dev_prefix'])) {
                $connPre    = (string) $value['conn_dev_prefix'];
                $fullParams = [];
                foreach ((array) ($value['ppp_params'] ?? []) as $p) {
                    if (is_array($p) && count($p) >= 2) {
                        $fullParams[] = [
                            "{$connPre}WANPPPConnection.{$inst}." . ltrim((string) $p[0], '.'),
                            (string) $p[1],
                            (string) ($p[2] ?? 'xsd:string'),
                        ];
                    }
                }
                foreach (array_keys((array) ($value['disable_ip_conns'] ?? [])) as $ipIdx) {
                    $fullParams[] = ["{$connPre}WANIPConnection.{$ipIdx}.Enable", 'false', 'xsd:boolean'];
                }
                if ($fullParams) {
                    $this->queueTask($device, 'SetParameterValues', [
                        'tag'           => 'wan_auto_provision',
                        'hash'          => (string) ($value['hash'] ?? ''),
                        'subscriber_id' => (int) ($value['subscriber_id'] ?? $device->subscriber_id ?? 0),
                        'params'        => $fullParams,
                    ], [], false);
                }
            }
            return;
        }

        if ($method === 'GetParameterNamesResponse') {
            $names = [];
            foreach ($msg['xp']->query(".//*[local-name()='ParameterInfoStruct']", $msg['node']) as $pis) {
                $n = $this->firstText($msg['xp'], $pis, 'Name');
                if ($n !== '') {
                    $names[] = $n;
                }
            }
            if ($names) {
                $value = $task ? (json_decode((string) $task->value, true) ?: []) : [];
                $storeKey = !empty($value['storeKey']) ? (string) $value['storeKey'] : '_acs.param_names_root';
                $this->storeParameters($device->id, [$storeKey => json_encode($names, JSON_UNESCAPED_SLASHES)]);
            }
            if ($task) {
                $this->markTask($task->id, 'completed', count($names) . ' names');
            }
            return;
        }

        if ($task) {
            $this->markTask($task->id, 'completed');
            if ($method === 'RebootResponse') {
                $device->update(['status' => 'rebooting']);
            } elseif ($method === 'FactoryResetResponse') {
                $device->update(['status' => 'offline']);
            }
        }
    }

    private function handleFault(AcsDevice $device, array $msg): void
    {
        $xp = $msg['xp'];
        $node = $msg['node'];
        $detail = $xp->query(".//*[local-name()='detail']/*[local-name()='Fault']", $node)->item(0) ?: $node;
        $code = $this->firstText($xp, $detail, 'FaultCode');
        $text = $this->firstText($xp, $detail, 'FaultString');
        $badNames = [];
        foreach ($xp->query(".//*[local-name()='SetParameterValuesFault']/*[local-name()='ParameterName']", $detail) as $n) {
            $badNames[] = trim($n->textContent);
        }

        $task = $this->taskFromMessage($device, $msg['id']);
        if (!$task) {
            return;
        }
        $this->markTask($task->id, 'failed', trim("{$code}|{$text}", '|'));

        $value = json_decode((string) $task->value, true) ?: [];

        // Atomic SetParameterValues failed only because some names do not exist on this firmware: retry once without them.
        if ($badNames && empty($value['retry'])) {
            $params = (array) $this->resolveTaskParams($device, $task);
            $remaining = array_values(array_filter($params, fn ($p) => !in_array($p[0], $badNames, true)));
            if ($remaining && count($remaining) < count($params)) {
                $value['params'] = $remaining;
                $value['retry'] = 1;
                $this->queueTask($device, 'SetParameterValues', $value, [], false);
                return;
            }
        }

        if (in_array($value['tag'] ?? '', ['wan_auto_provision', 'wan_add_ppp'], true) && !empty($value['hash'])) {
            $this->storeParameters($device->id, ['_acs.wan_provision_failed_hash' => (string) $value['hash']]);
        }
    }

    private function taskFromMessage(AcsDevice $device, string $id): ?object
    {
        if (preg_match('/^absnet-(\d+)$/', $id, $m)) {
            $t = DB::table('acs_tasks')->where('id', (int) $m[1])->where('device_id', $device->id)->first();
            if ($t) {
                return $t;
            }
        }
        return DB::table('acs_tasks')->where('device_id', $device->id)->where('status', 'processing')->orderByDesc('id')->first();
    }

    private function markTask(int $id, string $status, ?string $note = null): void
    {
        $upd = ['status' => $status, 'updated_at' => now()];
        if ($note !== null) {
            $upd['parameter'] = mb_substr($note, 0, 490);
        }
        DB::table('acs_tasks')->where('id', $id)->update($upd);
    }

    // ---------------------------------------------------------------------
    // Queueing API (used by Portal, Engineer, Customer, and Admin flows)
    // ---------------------------------------------------------------------

    public function queueTask(AcsDevice $device, string $command, array $value = [], array $supersede = [], bool $triggerCr = true): int
    {
        if ($supersede) {
            DB::table('acs_tasks')->where('device_id', $device->id)->where('status', 'pending')
                ->whereIn('command', $supersede)->where('created_at', '>=', now()->subSeconds(90))
                ->update(['status' => 'superseded', 'updated_at' => now()]);
        }
        $id = (int) DB::table('acs_tasks')->insertGetId([
            'device_id' => $device->id,
            'command' => $command,
            'value' => $value ? json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if ($triggerCr) {
            $this->scheduleConnectionRequest($device);
        }
        return $id;
    }

    /** Queue a TR-069 CPE task by serial number and schedule a connection request. */
    public function queueAcsTask(string $serial, string $taskName, array $options = []): array
    {
        $device = AcsDevice::where('serial_number', $serial)->first();
        if (!$device) {
            throw new \Exception("Device {$serial} has not connected to the built-in ACS yet.");
        }
        $root = $this->rootFor($device);

        switch (strtolower($taskName)) {
            case 'reboot':
                $id = $this->queueTask($device, 'Reboot', [], ['Reboot']);
                break;
            case 'factoryreset':
                $id = $this->queueTask($device, 'FactoryReset', [], ['FactoryReset']);
                break;
            case 'refreshobject':
            case 'getparametervalues':
                $names = !empty($options['parameterNames'])
                    ? (array) $options['parameterNames']
                    : $this->objectNamesFor((string) ($options['objectName'] ?? ''), $root);
                $id = $this->queueTask($device, 'GetParameterValues', ['names' => array_values($names)], self::LEGACY_REFRESH_COMMANDS);
                break;
            case 'setparametervalues':
                $params = $this->normalizeParams((array) ($options['parameterValues'] ?? []));
                if (!$params) {
                    throw new \Exception('No parameter values supplied.');
                }
                $id = $this->queueTask($device, 'SetParameterValues', ['params' => $params], self::LEGACY_SET_COMMANDS);
                break;
            case 'addobject':
                $id = $this->queueTask($device, 'AddObject', ['objectName' => (string) ($options['objectName'] ?? '')]);
                break;
            case 'deleteobject':
                $id = $this->queueTask($device, 'DeleteObject', ['objectName' => (string) ($options['objectName'] ?? '')]);
                break;
            case 'download':
                $id = $this->queueTask($device, 'Download', [
                    'url' => (string) ($options['url'] ?? ''),
                    'fileType' => (string) ($options['fileType'] ?? '1 Firmware Upgrade Image'),
                ], ['FirmwareUpgrade']);
                break;
            case 'ztp':
                $wantHash = md5($this->crUsername() . '|' . $this->crPassword() . '|' . $this->informInterval());
                $id = $this->queueTask($device, 'SetParameterValues', [
                    'tag' => 'provision',
                    'hash' => $wantHash,
                    'params' => [
                        ["{$root}.ManagementServer.ConnectionRequestUsername", $this->crUsername(), 'xsd:string'],
                        ["{$root}.ManagementServer.ConnectionRequestPassword", $this->crPassword(), 'xsd:string'],
                        ["{$root}.ManagementServer.PeriodicInformEnable", 'true', 'xsd:boolean'],
                        ["{$root}.ManagementServer.PeriodicInformInterval", (string) $this->informInterval(), 'xsd:unsignedInt'],
                    ],
                ], [], false);
                foreach ($this->fullRefreshNames($root) as $name) {
                    $this->queueTask($device, 'GetParameterValues', ['tag' => 'ztp_refresh', 'names' => [$name]], [], false);
                }
                $this->scheduleConnectionRequest($device);
                break;
            default:
                $id = $this->queueTask($device, $taskName, $options);
        }

        return ['queued' => true, 'builtin' => true, 'deferred' => true, 'task_id' => $id];
    }

    // ---------------------------------------------------------------------
    // Connection Request
    // ---------------------------------------------------------------------

    public function scheduleConnectionRequest(AcsDevice $device): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        $id = $device->id;
        app()->terminating(function () use ($id) {
            $d = AcsDevice::find($id);
            if ($d) {
                try {
                    $this->triggerConnectionRequest($d);
                } catch (\Throwable $e) {
                }
            }
        });
    }

    public function triggerConnectionRequest(AcsDevice $device): array
    {
        if (!Cache::add("acs_cr_lock:{$device->id}", 1, 3)) {
            return ['sent' => false, 'reason' => 'throttled'];
        }
        $flat = $this->flatParameters($device->id);
        $root = $flat['_acs.root'] ?? 'InternetGatewayDevice';
        $url = trim((string) ($flat["{$root}.ManagementServer.ConnectionRequestURL"] ?? ''));
        $parts = $url !== '' ? parse_url($url) : false;
        $host = is_array($parts) ? trim((string) ($parts['host'] ?? ''), '[]') : '';

        // Only device-reported literal IPs outside loopback / link-local / reserved ranges (blocks SSRF via forged Informs).
        if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_RES_RANGE) || str_starts_with($host, '127.')) {
            return ['sent' => false, 'reason' => 'no_valid_connection_request_url'];
        }

        $user = $this->crUsername();
        $pass = $this->crPassword();
        $proxy = $this->crProxy();
        $useProxyFirst = $proxy !== '' && str_starts_with($host, '10.100.');

        $result = $useProxyFirst
            ? $this->sendCrHttpRequest($url, $user, $pass, $proxy)
            : $this->sendCrHttpRequest($url, $user, $pass, null);

        if (!$result['sent'] && !$useProxyFirst && $proxy !== '') {
            $result = $this->sendCrHttpRequest($url, $user, $pass, $proxy);
        }

        Cache::put("acs_last_cr:{$device->id}", $result + ['at' => now()->toIso8601String()], 180);
        return $result;
    }

    private function sendCrHttpRequest(string $url, string $user, string $pass, ?string $proxy): array
    {
        try {
            $options = $proxy ? ['proxy' => $proxy] : [];
            $res = Http::withOptions($options)->withDigestAuth($user, $pass)->connectTimeout(2)->timeout(4)->get($url);
            if ($res->status() === 401) {
                $res = Http::withOptions($options)->withBasicAuth($user, $pass)->connectTimeout(2)->timeout(4)->get($url);
            }
            return ['sent' => in_array($res->status(), [200, 204], true), 'status' => $res->status(), 'url' => $url, 'via_proxy' => $proxy !== null];
        } catch (\Throwable $e) {
            return ['sent' => false, 'reason' => $e->getMessage(), 'url' => $url, 'via_proxy' => $proxy !== null];
        }
    }

    // ---------------------------------------------------------------------
    // Device documents (normalized TR-069 tree for UI / API code)
    // ---------------------------------------------------------------------

    public function flatParameters(int $deviceId): array
    {
        return DB::table('acs_parameters')->where('device_id', $deviceId)->pluck('value', 'parameter')->all();
    }

    public function documentForSerial(string $serial): ?array
    {
        $device = AcsDevice::where('serial_number', $serial)->first();
        return $device ? $this->documentForDevice($device) : null;
    }

    public function documentForDevice(AcsDevice $device, ?array $flat = null): array
    {
        $flat ??= $this->flatParameters($device->id);
        $root = $flat['_acs.root'] ?? $this->detectRoot(array_keys($flat));
        $oui = (string) ($flat['_acs.oui'] ?? '');

        $leaves = [];
        foreach ($flat as $k => $v) {
            if (!str_starts_with((string) $k, '_acs.')) {
                $leaves[(string) $k] = $v;
            }
        }
        if ($root === 'Device') {
            $leaves += $this->synthesizeIgdAliases($leaves);
        }

        $doc = [
            '_id' => rawurlencode($oui) . '-' . rawurlencode((string) $device->model_name) . '-' . rawurlencode((string) $device->serial_number),
            '_deviceId' => [
                '_Manufacturer' => (string) $device->manufacturer,
                '_OUI' => $oui,
                '_ProductClass' => (string) $device->model_name,
                '_SerialNumber' => (string) $device->serial_number,
            ],
            '_lastInform' => $device->last_inform ? $device->last_inform->toIso8601String() : null,
            '_tags' => [],
            '_builtin' => true,
        ];

        foreach ($leaves as $name => $value) {
            $ref = &$doc;
            foreach (explode('.', rtrim($name, '.')) as $seg) {
                if ($seg === '') {
                    continue;
                }
                if (!isset($ref[$seg]) || !is_array($ref[$seg])) {
                    $ref[$seg] = [];
                }
                $ref = &$ref[$seg];
            }
            $ref['_value'] = $value;
            unset($ref);
        }

        return $doc;
    }

    /** Lightweight documents for list/overview pages (only telemetry-relevant parameters are loaded). */
    public function listDeviceDocuments(int $limit = 500): array
    {
        $devices = AcsDevice::orderByDesc('last_inform')->orderByDesc('id')->limit($limit)->get();
        if ($devices->isEmpty()) {
            return [];
        }
        $patterns = ['_acs.%', '%DeviceInfo.SoftwareVersion', '%DeviceInfo.HardwareVersion', '%DeviceInfo.UpTime',
            '%ConnectionRequestURL', '%RXPower', '%RxPower', '%ConnectionStatus', '%ExternalIPAddress', '%.Username',
            '%MACAddress', '%WLANConfiguration.1.SSID', 'Device.WiFi.SSID.1.SSID', '%.Hosts.Host.%.Active', '%IPCP.LocalIPAddress',
            '%X_ALU_OntOpticalParam.%'];
        $rows = DB::table('acs_parameters')->whereIn('device_id', $devices->pluck('id'))
            ->where(function ($q) use ($patterns) {
                foreach ($patterns as $p) {
                    $q->orWhere('parameter', 'like', $p);
                }
            })->get(['device_id', 'parameter', 'value']);
        $byDevice = [];
        foreach ($rows as $r) {
            $byDevice[$r->device_id][$r->parameter] = $r->value;
        }
        return $devices->map(fn ($d) => $this->documentForDevice($d, $byDevice[$d->id] ?? []))->all();
    }

    public function stats(): array
    {
        return [
            'devices_total' => AcsDevice::count(),
            'informed_15m' => AcsDevice::where('last_inform', '>=', now()->subMinutes(15))->count(),
            'informed_24h' => AcsDevice::where('last_inform', '>=', now()->subDay())->count(),
            'tasks_pending' => DB::table('acs_tasks')->whereIn('status', ['pending', 'processing'])->count(),
            'tasks_failed_24h' => DB::table('acs_tasks')->where('status', 'failed')->where('updated_at', '>=', now()->subDay())->count(),
            'last_inform' => AcsDevice::max('last_inform'),
        ];
    }

    public function overviewTasks(): array
    {
        return DB::table('acs_tasks as t')->leftJoin('acs_devices as d', 'd.id', '=', 't.device_id')
            ->whereIn('t.status', ['pending', 'processing'])->orderByDesc('t.id')->limit(200)
            ->get(['t.id', 't.command', 't.status', 't.created_at', 'd.serial_number'])
            ->map(fn ($t) => ['_id' => (string) $t->id, 'device' => $t->serial_number, 'name' => $t->command . ($t->status === 'processing' ? ' (running)' : ''), 'timestamp' => $t->created_at])
            ->all();
    }

    public function overviewFaults(): array
    {
        return DB::table('acs_tasks as t')->leftJoin('acs_devices as d', 'd.id', '=', 't.device_id')
            ->where('t.status', 'failed')->where('t.updated_at', '>=', now()->subDays(7))->orderByDesc('t.id')->limit(200)
            ->get(['t.id', 't.command', 't.parameter', 'd.serial_number'])
            ->map(function ($t) {
                [$code, $text] = array_pad(explode('|', (string) $t->parameter, 2), 2, '');
                return ['_id' => (string) $t->id, 'device' => $t->serial_number, 'code' => $code !== '' ? $code : $t->command, 'message' => $text !== '' ? "{$t->command}: {$text}" : (string) $t->command, 'retries' => 0];
            })->all();
    }

    // ---------------------------------------------------------------------
    // Data-model helpers (TR-098 / TR-181)
    // ---------------------------------------------------------------------

    public function rootFor(AcsDevice $device): string
    {
        $root = DB::table('acs_parameters')->where('device_id', $device->id)->where('parameter', '_acs.root')->value('value');
        return $root === 'Device' ? 'Device' : 'InternetGatewayDevice';
    }

    public function detectRoot(array $names): string
    {
        foreach ($names as $n) {
            if (str_starts_with((string) $n, 'Device.')) {
                return 'Device';
            }
            if (str_starts_with((string) $n, 'InternetGatewayDevice.')) {
                return 'InternetGatewayDevice';
            }
        }
        return 'InternetGatewayDevice';
    }

    public function fullRefreshNames(string $root): array
    {
        if ($root === 'Device') {
            return ['Device.DeviceInfo.', 'Device.ManagementServer.', 'Device.WiFi.', 'Device.Hosts.', 'Device.PPP.', 'Device.IP.Interface.', 'Device.Optical.', 'Device.IP.Diagnostics.'];
        }
        return [
            'InternetGatewayDevice.DeviceInfo.HardwareVersion',
            'InternetGatewayDevice.DeviceInfo.SoftwareVersion',
            'InternetGatewayDevice.DeviceInfo.UpTime',
            'InternetGatewayDevice.DeviceInfo.ProcessStatus.CPUUsage',
            'InternetGatewayDevice.DeviceInfo.MemoryStatus.',
            'InternetGatewayDevice.ManagementServer.',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.',
            'InternetGatewayDevice.LANDevice.1.Hosts.',
            'InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.',
            'InternetGatewayDevice.WANDevice.1.',
            'InternetGatewayDevice.X_ALU_OntOpticalParam.',
            'InternetGatewayDevice.IPPingDiagnostics.',
            'InternetGatewayDevice.TraceRouteDiagnostics.',
        ];
    }

    public function objectNamesFor(string $objectName, string $root): array
    {
        $o = trim($objectName);
        if ($o === '') {
            return $this->fullRefreshNames($root);
        }
        $o = rtrim($o, '.') . '.';
        if ($root !== 'Device' || str_starts_with($o, 'Device.')) {
            return [$o];
        }
        return $this->translateObjectForTr181($o) ?? $this->fullRefreshNames('Device');
    }

    private function translateObjectForTr181(string $o): ?array
    {
        $map = [
            '/^InternetGatewayDevice\.LANDevice\.\d+\.WLANConfiguration/' => ['Device.WiFi.'],
            '/^InternetGatewayDevice\.X_ALU-COM_NeighboringWiFiDiagnostic/' => ['Device.WiFi.'],
            '/^InternetGatewayDevice\.LANDevice\.\d+\.Hosts/' => ['Device.Hosts.'],
            '/^InternetGatewayDevice\.WANDevice/' => ['Device.PPP.', 'Device.IP.Interface.', 'Device.Optical.'],
            '/^InternetGatewayDevice\.X_ALU_OntOpticalParam/' => ['Device.Optical.'],
            '/^InternetGatewayDevice\.IPPingDiagnostics/' => ['Device.IP.Diagnostics.IPPing.'],
            '/^InternetGatewayDevice\.TraceRouteDiagnostics/' => ['Device.IP.Diagnostics.TraceRoute.'],
            '/^InternetGatewayDevice\.DownloadDiagnostics/' => ['Device.IP.Diagnostics.DownloadDiagnostics.'],
            '/^InternetGatewayDevice\.DeviceInfo/' => ['Device.DeviceInfo.'],
            '/^InternetGatewayDevice\.ManagementServer/' => ['Device.ManagementServer.'],
        ];
        foreach ($map as $re => $names) {
            if (preg_match($re, $o)) {
                return $names;
            }
        }
        return null;
    }

    private function translateNames(array $names, string $root, array $flat): array
    {
        if ($root !== 'Device') {
            return array_values(array_unique(array_filter(array_map('strval', $names))));
        }
        $out = [];
        foreach ($names as $n) {
            $n = (string) $n;
            if (!str_starts_with($n, 'InternetGatewayDevice')) {
                $out[] = $n;
            } elseif (str_ends_with($n, '.')) {
                foreach ($this->translateObjectForTr181($n) ?? [] as $t) {
                    $out[] = $t;
                }
            } elseif ($t = $this->translateParamName($n, $flat)) {
                $out[] = $t;
            }
        }
        return array_values(array_unique($out));
    }

    private function translateParams(array $params, string $root, array $flat): array
    {
        if ($root !== 'Device') {
            return $params;
        }
        $out = [];
        $seen = [];
        foreach ($params as [$name, $val, $type]) {
            $t = str_starts_with($name, 'InternetGatewayDevice') ? $this->translateParamName($name, $flat) : $name;
            if ($t && !isset($seen[$t])) {
                $seen[$t] = true;
                $out[] = [$t, $val, $type];
            }
        }
        return $out;
    }

    public function translateParamName(string $name, array $flat): ?string
    {
        if (preg_match('/^InternetGatewayDevice\.LANDevice\.\d+\.WLANConfiguration\.(\d+)\.(.+)$/', $name, $m)) {
            $i = (int) $m[1];
            $ap = $this->apIndexForSsid($i, $flat);
            return match ($m[2]) {
                'SSID', 'Enable' => "Device.WiFi.SSID.{$i}.{$m[2]}",
                'KeyPassphrase' => "Device.WiFi.AccessPoint.{$ap}.Security.KeyPassphrase",
                'SSIDAdvertisementEnabled' => "Device.WiFi.AccessPoint.{$ap}.SSIDAdvertisementEnabled",
                'Channel' => ($r = $this->radioIndexForSsid($i, $flat)) ? "Device.WiFi.Radio.{$r}.Channel" : null,
                default => null,
            };
        }
        if (preg_match('/^InternetGatewayDevice\.(DeviceInfo|ManagementServer)\.(.+)$/', $name, $m)) {
            return "Device.{$m[1]}.{$m[2]}";
        }
        if (preg_match('/^InternetGatewayDevice\.WANDevice\.\d+\.WANConnectionDevice\.\d+\.WANPPPConnection\.(\d+)\.(Username|Password|Enable)$/', $name, $m)) {
            return "Device.PPP.Interface.{$m[1]}.{$m[2]}";
        }
        $diag = ['IPPingDiagnostics' => 'IPPing', 'TraceRouteDiagnostics' => 'TraceRoute', 'DownloadDiagnostics' => 'DownloadDiagnostics'];
        if (preg_match('/^InternetGatewayDevice\.(IPPingDiagnostics|TraceRouteDiagnostics|DownloadDiagnostics)\.(.+)$/', $name, $m)) {
            return "Device.IP.Diagnostics.{$diag[$m[1]]}.{$m[2]}";
        }
        return null;
    }

    private function apIndexForSsid(int $ssidIdx, array $flat): int
    {
        foreach ($flat as $n => $v) {
            if (preg_match('/^Device\.WiFi\.AccessPoint\.(\d+)\.SSIDReference$/', (string) $n, $m)
                && preg_match('/SSID\.(\d+)\.?$/', (string) $v, $s) && (int) $s[1] === $ssidIdx) {
                return (int) $m[1];
            }
        }
        return $ssidIdx;
    }

    private function radioIndexForSsid(int $ssidIdx, array $flat): ?int
    {
        $ll = (string) ($flat["Device.WiFi.SSID.{$ssidIdx}.LowerLayers"] ?? '');
        return preg_match('/Radio\.(\d+)/', $ll, $m) ? (int) $m[1] : null;
    }

    /** Expose TR-181 values under the TR-098 paths the existing portal/app code reads. */
    private function synthesizeIgdAliases(array $flat): array
    {
        $igd = 'InternetGatewayDevice.';
        $wlan = "{$igd}LANDevice.1.WLANConfiguration.";
        $alias = [];
        foreach ($flat as $n => $v) {
            $n = (string) $n;
            if (preg_match('/^Device\.(DeviceInfo|ManagementServer)\.(.+)$/', $n, $m)) {
                $alias["{$igd}{$m[1]}.{$m[2]}"] = $v;
            } elseif (preg_match('/^Device\.WiFi\.SSID\.(\d+)\.(SSID|Enable)$/', $n, $m)) {
                $alias["{$wlan}{$m[1]}.{$m[2]}"] = $v;
                if ($r = $this->radioIndexForSsid((int) $m[1], $flat)) {
                    foreach (['Channel' => 'Channel', 'OperatingFrequencyBand' => 'OperatingFrequencyBand', 'OperatingStandards' => 'Standard', 'PossibleChannels' => 'PossibleChannels'] as $src => $dst) {
                        if (isset($flat["Device.WiFi.Radio.{$r}.{$src}"])) {
                            $alias["{$wlan}{$m[1]}.{$dst}"] = $flat["Device.WiFi.Radio.{$r}.{$src}"];
                        }
                    }
                }
            } elseif (preg_match('/^Device\.WiFi\.AccessPoint\.(\d+)\.(SSIDAdvertisementEnabled|Security\.KeyPassphrase)$/', $n, $m)) {
                $ref = (string) ($flat["Device.WiFi.AccessPoint.{$m[1]}.SSIDReference"] ?? '');
                $ssidIdx = preg_match('/SSID\.(\d+)/', $ref, $s) ? $s[1] : $m[1];
                $alias["{$wlan}{$ssidIdx}." . ($m[2] === 'SSIDAdvertisementEnabled' ? 'SSIDAdvertisementEnabled' : 'KeyPassphrase')] = $v;
            } elseif (preg_match('/^Device\.Hosts\.Host\.(\d+)\.(PhysAddress|IPAddress|HostName|Active)$/', $n, $m)) {
                $alias["{$igd}LANDevice.1.Hosts.Host.{$m[1]}." . ($m[2] === 'PhysAddress' ? 'MACAddress' : $m[2])] = $v;
            } elseif (preg_match('/^Device\.PPP\.Interface\.(\d+)\.(Username|ConnectionStatus)$/', $n, $m)) {
                $alias["{$igd}WANDevice.1.WANConnectionDevice.1.WANPPPConnection.{$m[1]}.{$m[2]}"] = $v;
            } elseif (preg_match('/^Device\.PPP\.Interface\.(\d+)\.IPCP\.LocalIPAddress$/', $n, $m)) {
                $alias["{$igd}WANDevice.1.WANConnectionDevice.1.WANPPPConnection.{$m[1]}.ExternalIPAddress"] = $v;
            } elseif (preg_match('/^Device\.IP\.Diagnostics\.IPPing\.(.+)$/', $n, $m)) {
                $alias["{$igd}IPPingDiagnostics.{$m[1]}"] = $v;
            } elseif (preg_match('/^Device\.IP\.Diagnostics\.TraceRoute\.(.+)$/', $n, $m)) {
                $alias["{$igd}TraceRouteDiagnostics.{$m[1]}"] = $v;
            } elseif (preg_match('/^Device\.IP\.Diagnostics\.DownloadDiagnostics\.(.+)$/', $n, $m)) {
                $alias["{$igd}DownloadDiagnostics.{$m[1]}"] = $v;
            } elseif (preg_match('/^Device\.Optical\.Interface\.1\.(OpticalSignalLevel|RxPower)$/', $n)) {
                $alias["{$igd}WANDevice.1.WANPONInterfaceConfig.RXPower"] = $v;
            }
        }
        return array_diff_key($alias, $flat);
    }

    // ---------------------------------------------------------------------
    // Parameter storage
    // ---------------------------------------------------------------------

    public function storeParameters(int $deviceId, array $params, bool $preserveMaskedSecrets = false): void
    {
        $clean = [];
        foreach ($params as $name => $value) {
            $name = (string) $name;
            if ($name === '' || strlen($name) > 500) {
                continue;
            }
            $value = (string) $value;
            $clean[$name] = strlen($value) > self::VALUE_MAX_BYTES ? substr($value, 0, self::VALUE_MAX_BYTES) : $value;
        }
        if (!$clean) {
            return;
        }
        $now = now();
        foreach (array_chunk(array_keys($clean), 300) as $chunk) {
            $existing = [];
            foreach (DB::table('acs_parameters')->where('device_id', $deviceId)->whereIn('parameter', $chunk)->get(['id', 'parameter', 'value']) as $row) {
                if (isset($existing[$row->parameter])) {
                    DB::table('acs_parameters')->where('id', $row->id)->delete();
                    continue;
                }
                $existing[$row->parameter] = $row;
            }
            $inserts = [];
            foreach ($chunk as $name) {
                if (isset($existing[$name])) {
                    if ($preserveMaskedSecrets && $clean[$name] === '' && (string) $existing[$name]->value !== '' && $this->isSecretParam($name)) {
                        continue;
                    }
                    if ((string) $existing[$name]->value !== $clean[$name]) {
                        DB::table('acs_parameters')->where('id', $existing[$name]->id)->update(['value' => $clean[$name], 'updated_at' => $now]);
                    }
                } else {
                    $inserts[] = ['device_id' => $deviceId, 'parameter' => $name, 'value' => $clean[$name], 'created_at' => $now, 'updated_at' => $now];
                }
            }
            if ($inserts) {
                DB::table('acs_parameters')->insert($inserts);
            }
        }
    }

    private function isSecretParam(string $name): bool
    {
        return (bool) preg_match('/\.(?:KeyPassphrase|PreSharedKey|WEPKey|ConnectionRequestPassword|Password)$/i', $name);
    }

    private function pruneSubtree(int $deviceId, string $prefix, array $keep): void
    {
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $prefix) . '%';
        $q = DB::table('acs_parameters')->where('device_id', $deviceId)->where('parameter', 'like', $like);
        if ($keep) {
            $q->whereNotIn('parameter', $keep);
        }
        $q->delete();
    }

    public static function normalizeMac(?string $mac): ?string
    {
        $clean = strtoupper(str_replace(['-', '.'], ':', trim((string) $mac)));
        if (!preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', $clean) || $clean === '00:00:00:00:00:00') {
            return null;
        }
        return $clean;
    }

    /** Extract candidate WAN MACs & customer IPs from TR-069 flat parameters, preferring non-management VLAN 4002/customer interfaces over VLAN 100. */
    public function extractNetworkIdentity(array $flat): array
    {
        $customerWanMac = null;
        $fallbackWanMac = null;
        $allMacs = [];
        $customerIps = [];
        $pppoeUsers = [];
        $conns = [];

        foreach ($flat as $n => $v) {
            $n = (string) $n;
            $val = trim((string) $v);
            if ($val === '') {
                continue;
            }
            if (preg_match('/^(.+\.WAN(?:PPP|IP)Connection\.\d+)\.(MACAddress|ExternalIPAddress|Username)$/', $n, $m)) {
                $conns[$m[1]][$m[2]] = $val;
            } elseif (preg_match('/^Device\.PPP\.Interface\.\d+\.Username$/', $n)) {
                $pppoeUsers[$val] = true;
            } elseif (preg_match('/^Device\.IP\.Interface\.\d+\.IPv4Address\.\d+\.IPAddress$/', $n)
                && filter_var($val, FILTER_VALIDATE_IP) && !in_array($val, ['0.0.0.0', '127.0.0.1'], true)) {
                $customerIps[$val] = !str_starts_with($val, '10.100.');
            } elseif (preg_match('/WANEthernetInterfaceConfig\.MACAddress$/', $n)) {
                if ($mac = self::normalizeMac($val)) {
                    $allMacs[$mac] = true;
                }
            }
        }

        foreach ($conns as $c) {
            if (!empty($c['Username'])) {
                $pppoeUsers[$c['Username']] = true;
            }
            $ip = $c['ExternalIPAddress'] ?? '';
            $hasRealIp = filter_var($ip, FILTER_VALIDATE_IP) && !in_array($ip, ['0.0.0.0', '127.0.0.1'], true);
            $isCustomerIp = $hasRealIp && !str_starts_with($ip, '10.100.');
            if ($hasRealIp) {
                $customerIps[$ip] = $isCustomerIp;
            }
            if ($mac = self::normalizeMac($c['MACAddress'] ?? null)) {
                $allMacs[$mac] = true;
                if ($isCustomerIp && !$customerWanMac) {
                    $customerWanMac = $mac;
                } elseif (!$fallbackWanMac) {
                    $fallbackWanMac = $mac;
                }
            }
        }

        // Order customer IPs ahead of 10.100.x management IPs.
        arsort($customerIps);

        return [
            'best_mac'     => $customerWanMac ?? $fallbackWanMac,
            'macs'         => array_keys($allMacs),
            'ips'          => array_keys($customerIps),
            'pppoe_users'  => array_keys($pppoeUsers),
        ];
    }

    public function syncAndAutoLinkDevice(AcsDevice $device): ?int
    {
        $flat = $this->flatParameters($device->id);
        $this->syncDeviceColumns($device, $flat);
        return $this->autoLinkSubscriber($device, $flat);
    }

    private function syncDeviceColumns(AcsDevice $device, ?array $flat = null): void
    {
        $flat = $flat ?? $this->flatParameters($device->id);
        $root = $flat['_acs.root'] ?? 'InternetGatewayDevice';
        $upd = [];
        if (!empty($flat["{$root}.DeviceInfo.SoftwareVersion"]) && $flat["{$root}.DeviceInfo.SoftwareVersion"] !== $device->software_version) {
            $upd['software_version'] = $flat["{$root}.DeviceInfo.SoftwareVersion"];
        }
        $idInfo = $this->extractNetworkIdentity($flat);
        $currentMac = self::normalizeMac($device->mac_address);
        if (!$currentMac || ($idInfo['best_mac'] && $currentMac !== $idInfo['best_mac'])) {
            $targetMac = $idInfo['best_mac'] ?? ($idInfo['macs'][0] ?? null);
            if ($targetMac && $targetMac !== $device->mac_address) {
                $upd['mac_address'] = $targetMac;
            }
        }
        if ($upd) {
            $device->update($upd);
        }
    }

    private function autoLinkSubscriber(AcsDevice $device, array $flat): ?int
    {
        try {
            $idInfo         = $this->extractNetworkIdentity($flat);
            $subId          = $device->subscriber_id ? (int) $device->subscriber_id : null;
            $matchedFromOlt = false;

            // Priority 1: Explicit OLT ONU serial link takes precedence over stale WAN/MAC heuristics.
            if (!$subId && !empty($device->serial_number)) {
                $onuSub = DB::table('olt_discovered_onus')
                    ->whereRaw('UPPER(serial_number) = ?', [strtoupper(trim((string) $device->serial_number))])
                    ->whereNotNull('subscriber_id')
                    ->where('removal_pending', false)
                    ->orderByRaw("CASE WHEN oper_status = 'online' THEN 0 ELSE 1 END")
                    ->orderByDesc('id')
                    ->value('subscriber_id');
                if ($onuSub && Subscriber::where('id', $onuSub)->exists()) {
                    $subId          = (int) $onuSub;
                    $matchedFromOlt = true;
                }
            }

            if (!$subId) {
                foreach ($idInfo['pppoe_users'] as $pppoe) {
                    $subId = Subscriber::where('pppoe_username', $pppoe)->orWhere('username', $pppoe)->value('id');
                    if ($subId) {
                        break;
                    }
                }
            }

            if (!$subId) {
                $macCandidates = $idInfo['macs'];
                if ($normDevMac = self::normalizeMac($device->mac_address)) {
                    $macCandidates[] = $normDevMac;
                }
                $macCandidates = array_values(array_unique($macCandidates));
                if ($macCandidates) {
                    $subId = Subscriber::whereNotNull('mac_address')
                        ->where('mac_address', '!=', '')
                        ->get(['id', 'mac_address'])
                        ->first(fn ($s) => in_array(self::normalizeMac($s->mac_address), $macCandidates, true))?->id;
                }
            }

            if (!$subId) {
                $ipCandidates = $idInfo['ips'];
                if ($device->ip_address && filter_var($device->ip_address, FILTER_VALIDATE_IP)) {
                    $ipCandidates[] = $device->ip_address;
                }
                foreach (array_values(array_unique($ipCandidates)) as $candIp) {
                    $subId = Subscriber::where('static_ip', $candIp)->orWhere('public_ip', $candIp)->value('id');
                    if ($subId) {
                        break;
                    }
                }
            }

            if (!$subId) {
                return null;
            }

            $sub = Subscriber::find($subId);
            if (!$sub) {
                return null;
            }

            $wasUnassigned = empty($device->subscriber_id);
            $provSvc       = app(SubscriberRouterProvisioningService::class);
            if ($wasUnassigned && !$matchedFromOlt && $provSvc->shouldPreventStaleMacTakeover($sub, (string) $device->serial_number)) {
                return null;
            }

            if ($wasUnassigned) {
                $device->update(['subscriber_id' => (int) $subId]);
            }

            if ($matchedFromOlt) {
                AcsDevice::where('subscriber_id', $sub->id)
                    ->where('id', '!=', $device->id)
                    ->update(['subscriber_id' => null]);
            }

            $subUpd = [];
            if ($matchedFromOlt || empty($sub->acs_device_id)) {
                if ((int) ($sub->acs_device_id ?: 0) !== (int) $device->id) {
                    $subUpd['acs_device_id'] = $device->id;
                }
            }
            $oltSvc      = app(OltService::class);
            $synthAcsMac = !empty($device->serial_number)
                ? $oltSvc->generateMacFromSerial((string) $device->serial_number, $device->manufacturer)
                : null;
            $realBestMac = ($idInfo['best_mac'] && (!$synthAcsMac || strcasecmp($idInfo['best_mac'], $synthAcsMac) !== 0))
                ? $idInfo['best_mac']
                : null;

            if ($realBestMac && (empty($sub->mac_address) || ($matchedFromOlt && strcasecmp((string) $sub->mac_address, $realBestMac) !== 0))) {
                $subUpd['mac_address'] = $realBestMac;
            }

            $macUpdated = array_key_exists('mac_address', $subUpd)
                && strcasecmp((string) ($sub->mac_address ?? ''), (string) $subUpd['mac_address']) !== 0;

            if ($subUpd) {
                $sub->update($subUpd);
            }
            if ($macUpdated && !app()->runningUnitTests() && (!empty($sub->mikrotik_id) || !empty($sub->router_id) || !empty($sub->static_ip) || !empty($sub->public_ip))) {
                try {
                    app(MikrotikService::class)->syncArpBinding($sub->fresh());
                } catch (\Throwable $e) {
                    Log::warning('Built-in ACS auto-link MikroTik ARP sync failed: ' . $e->getMessage());
                }
            }

            if (!empty($device->serial_number)) {
                $targetOnu = DB::table('olt_discovered_onus')
                    ->where('serial_number', $device->serial_number)
                    ->where('removal_pending', false)
                    ->orderByRaw("CASE WHEN oper_status = 'online' THEN 0 ELSE 1 END")
                    ->orderByDesc('id')
                    ->first(['id', 'subscriber_id', 'mac_address']);
                if ($targetOnu) {
                    $onuUpd = [];
                    if (empty($targetOnu->subscriber_id)) {
                        $onuUpd['subscriber_id'] = (int) $subId;
                    }
                    if ($realBestMac && $targetOnu->mac_address !== $realBestMac) {
                        $onuUpd['mac_address'] = $realBestMac;
                    }
                    if ($onuUpd) {
                        DB::table('olt_discovered_onus')->where('id', $targetOnu->id)->update($onuUpd);
                    }
                }
            }

            return $wasUnassigned ? (int) $subId : null;
        } catch (\Throwable $e) {
            Log::warning('Built-in ACS auto-link failed: ' . $e->getMessage());
            return null;
        }
    }

    // ---------------------------------------------------------------------
    // SOAP helpers
    // ---------------------------------------------------------------------

    public function parseEnvelope(string $raw): ?array
    {
        // Reject DTDs / entities outright (XXE, billion-laughs).
        if (stripos($raw, '<!DOCTYPE') !== false || stripos($raw, '<!ENTITY') !== false) {
            return null;
        }
        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $ok = $dom->loadXML($raw, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok) {
            return null;
        }
        $xp = new DOMXPath($dom);
        $body = $xp->query("/*[local-name()='Envelope']/*[local-name()='Body']")->item(0);
        if (!$body) {
            return null;
        }
        $node = null;
        foreach ($body->childNodes as $c) {
            if ($c instanceof DOMElement) {
                $node = $c;
                break;
            }
        }
        $idNode = $xp->query("/*[local-name()='Envelope']/*[local-name()='Header']/*[local-name()='ID']")->item(0);

        return [
            'xp' => $xp,
            'node' => $node,
            'method' => $node?->localName,
            'id' => $idNode ? trim($idNode->textContent) : '',
            'ns' => ($node && str_starts_with((string) $node->namespaceURI, 'urn:dslforum-org:cwmp')) ? $node->namespaceURI : null,
        ];
    }

    private function parseParameterList(DOMXPath $xp, DOMElement $ctx): array
    {
        $out = [];
        foreach ($xp->query(".//*[local-name()='ParameterValueStruct']", $ctx) as $pvs) {
            $name = '';
            $value = '';
            $type = '';
            foreach ($pvs->childNodes as $c) {
                if (!$c instanceof DOMElement) {
                    continue;
                }
                if ($c->localName === 'Name') {
                    $name = trim($c->textContent);
                } elseif ($c->localName === 'Value') {
                    $value = trim($c->textContent);
                    foreach ($c->attributes as $attr) {
                        if ($attr->localName === 'type') {
                            $type = strtolower($attr->value);
                        }
                    }
                }
            }
            if ($name === '') {
                continue;
            }
            if (str_contains($type, 'boolean')) {
                $value = in_array(strtolower($value), ['1', 'true'], true) ? '1' : '0';
            }
            $out[$name] = $value;
        }
        return $out;
    }

    private function envelope(string $id, string $body, ?AcsDevice $device = null, ?string $ns = null): string
    {
        if (!$ns && $device) {
            $ns = DB::table('acs_parameters')->where('device_id', $device->id)->where('parameter', '_acs.cwmp_ns')->value('value');
        }
        $ns = $ns ?: self::DEFAULT_CWMP_NS;
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<soap-env:Envelope xmlns:soap-env="http://schemas.xmlsoap.org/soap/envelope/" xmlns:soap-enc="http://schemas.xmlsoap.org/soap/encoding/"'
            . ' xmlns:xsd="http://www.w3.org/2001/XMLSchema" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:cwmp="' . $this->x($ns) . '">'
            . '<soap-env:Header><cwmp:ID soap-env:mustUnderstand="1">' . $this->x($id) . '</cwmp:ID></soap-env:Header>'
            . '<soap-env:Body>' . $body . '</soap-env:Body></soap-env:Envelope>';
    }

    private function normalizeParams(array $items): array
    {
        $out = [];
        foreach ($items as $p) {
            if (!is_array($p) || !isset($p[0]) || trim((string) $p[0]) === '') {
                continue;
            }
            $val = $p[1] ?? '';
            $type = (string) ($p[2] ?? (is_bool($val) ? 'xsd:boolean' : 'xsd:string'));
            if (is_bool($val)) {
                $val = $val ? 'true' : 'false';
            }
            $out[] = [trim((string) $p[0]), (string) $val, $type];
        }
        return $out;
    }

    private function xsdType(?string $type): string
    {
        $t = strtolower(preg_replace('/^xsd:/i', '', (string) $type));
        $allowed = ['string' => 'string', 'boolean' => 'boolean', 'unsignedint' => 'unsignedInt', 'int' => 'int', 'long' => 'long', 'unsignedlong' => 'unsignedLong', 'datetime' => 'dateTime', 'base64' => 'base64'];
        return $allowed[$t] ?? 'string';
    }

    private function formatValue($value, string $type): string
    {
        if ($type === 'boolean') {
            return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true) ? 'true' : 'false';
        }
        return (string) $value;
    }

    private function storageValue($value, string $type): string
    {
        if ($type === 'boolean') {
            return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true) ? '1' : '0';
        }
        return (string) $value;
    }

    private function x(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function childText(DOMXPath $xp, DOMElement $ctx, string $local): string
    {
        $n = $xp->query("./*[local-name()='{$local}']", $ctx)->item(0);
        return $n ? trim($n->textContent) : '';
    }

    private function firstText(DOMXPath $xp, DOMElement $ctx, string $local): string
    {
        $n = $xp->query(".//*[local-name()='{$local}']", $ctx)->item(0);
        return $n ? trim($n->textContent) : '';
    }

    // ---------------------------------------------------------------------
    // Session / transport helpers
    // ---------------------------------------------------------------------

    private function checkCpeAuth(Request $request)
    {
        $s = $this->settings();
        $user = trim((string) ($s['acs_cwmp_username'] ?? ''));
        $pass = (string) ($s['acs_cwmp_password'] ?? '');
        if ($user === '' || $pass === '') {
            return null;
        }
        if (hash_equals($user, (string) $request->getUser()) && hash_equals($pass, (string) $request->getPassword())) {
            return null;
        }
        return response('', 401)->header('WWW-Authenticate', 'Basic realm="ABSNET ACS"');
    }

    private function readSessionId(Request $request): ?string
    {
        $sid = $request->cookies->get(self::SESSION_COOKIE);
        if (!$sid) {
            $rawCookie = (string) $request->headers->get('cookie', '');
            if (preg_match('/(?:^|;\s*)' . self::SESSION_COOKIE . '=([A-Za-z0-9]+)/', $rawCookie, $m)) {
                $sid = $m[1];
            }
        }
        return ($sid && preg_match('/^[A-Za-z0-9]{20,64}$/', (string) $sid)) ? (string) $sid : null;
    }

    private function resolveSessionDevice($session, string $ip): ?AcsDevice
    {
        $id = is_array($session) ? ($session['device_id'] ?? null) : null;
        $id ??= Cache::get('cwmp_ip:' . $ip);
        return $id ? AcsDevice::find($id) : null;
    }

    private function xmlResponse(string $xml)
    {
        return response($xml, 200)->header('Content-Type', 'text/xml; charset="utf-8"');
    }

    private function endSession()
    {
        return response('', 204);
    }

    private function log(?int $deviceId, string $request, ?string $response): void
    {
        try {
            if ($request === '' && $response === null) {
                return;
            }
            DB::table('acs_logs')->insert([
                'device_id' => $deviceId,
                'request' => strlen($request) > self::LOG_MAX_BYTES ? substr($request, 0, self::LOG_MAX_BYTES) : $request,
                'response' => $response !== null && strlen($response) > self::LOG_MAX_BYTES ? substr($response, 0, self::LOG_MAX_BYTES) : $response,
                'date' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if (random_int(1, 200) === 1) {
                DB::table('acs_logs')->where('date', '<', now()->subDays(7))->delete();
            }
        } catch (\Throwable $e) {
            Log::warning('ACS log write failed: ' . $e->getMessage());
        }
    }
}
