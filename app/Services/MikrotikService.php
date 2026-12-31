<?php

namespace App\Services;

use App\Models\Subscriber;
use App\Models\MikrotikRouter;
use RouterOS\Client;
use RouterOS\Query;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class MikrotikService
{
    protected ?Client $client = null;
    protected ?MikrotikRouter $router = null;
    protected ?string $lastError = null;
    protected bool $isCacheLoaded = false;

    public function getLastError(): ?string
    {
        return $this->lastError;
    }
    protected array $cachedSecrets = [];
    protected array $cachedQueues = [];
    protected array $cachedNat = [];

    public function __construct(?MikrotikRouter $router = null)
    {
        if ($router) {
            $this->connect($router);
        }
    }

    public function connect(MikrotikRouter $router): bool
    {
        $this->router = $router;
        try {
            $this->client = new Client([
                'host' => $router->ip_address,
                'user' => $router->username,
                'pass' => $router->password,
                'port' => (int) $router->port,
                'timeout' => 3, // Fail fast if unreachable
            ]);
        } catch (\Exception $e) {
            Log::error("MikroTik Connection Failed to {$router->name} ({$router->ip_address}): " . $e->getMessage());
            $this->client = null;
        }
        return $this->isConnected();
    }

    public function isConnected(): bool
    {
        return $this->client !== null;
    }

    /**
     * Preload all router secrets, queues, and NAT rules into memory for ultra fast batch syncing
     */
    public function preloadRouterCache()
    {
        if (!$this->isConnected()) return;

        try {
            // Preload Secrets
            $secrets = $this->client->query(new Query('/ppp/secret/print'))->read();
            $this->cachedSecrets = [];
            foreach ($secrets as $s) {
                if (isset($s['name'])) {
                    $this->cachedSecrets[$s['name']] = $s;
                }
            }

            // Preload Simple Queues
            $queues = $this->client->query(new Query('/queue/simple/print'))->read();
            $this->cachedQueues = [];
            foreach ($queues as $q) {
                if (isset($q['name'])) {
                    $this->cachedQueues[$q['name']] = $q;
                }
            }

            // Preload NAT
            $natRules = $this->client->query(new Query('/ip/firewall/nat/print'))->read();
            $this->cachedNat = [];
            foreach ($natRules as $n) {
                if (isset($n['comment'])) {
                    $this->cachedNat[$n['comment']] = $n;
                }
            }

            $this->isCacheLoaded = true;
        } catch (\Exception $e) {
            Log::warning("Could not preload MikroTik router cache: " . $e->getMessage());
        }
    }

    /**
     * Unified entry point to sync subscriber to router based on connection type
     */
    public function syncSubscriberToRouter(Subscriber $subscriber): bool
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return false;
        }

        $connType = strtolower(trim($subscriber->connection_type ?? 'pppoe'));
        $isExpiredDate = !empty($subscriber->expiry_date)
            && \Carbon\Carbon::parse($subscriber->expiry_date)->startOfDay()->lt(\Carbon\Carbon::today());
        $isDisabled = in_array($subscriber->status, ['Suspended', 'Expired', 'Terminated', 'Deactivated']) || $isExpiredDate;

        if ($isDisabled) {
            return $this->suspendSubscriber($subscriber);
        }

        $success = true;

        // If subscriber has PPPoE username OR connection type is PPPoE/L2TP/VPN OR static IP is unassigned:
        if (!empty($subscriber->pppoe_username) || in_array($connType, ['pppoe', 'l2tp', 'l2tp / vpn', 'vpn']) || empty($subscriber->static_ip)) {
            $success = $this->syncPppoeSecret($subscriber, $connType);
        }

        if (in_array($connType, ['hotspot'])) {
            $this->syncHotspotUser($subscriber);
            $this->syncHotspotIpBinding($subscriber);
        } elseif (in_array($connType, ['dhcp', 'ipoe'])) {
            $this->syncDhcpLease($subscriber);
        } elseif (in_array($connType, ['wireguard'])) {
            $this->syncWireGuardPeer($subscriber);
        } elseif ((in_array($connType, ['static', 'static ip', 'bridge']) || (in_array($connType, ['optical fiber', 'ftth', 'wireless']) && empty($subscriber->pppoe_username))) && !empty($subscriber->static_ip)) {
            $success = $this->syncStaticIpBinding($subscriber) ?: $success;
        }

        $this->syncNatRule($subscriber);
        $this->syncSimpleQueue($subscriber);
        $this->syncArpBinding($subscriber);
        $this->removeFirewallDropRule($subscriber);

        return $success;
    }

    /**
     * Helper to resolve Plan model by plan_id or plan_name
     */
    protected function resolvePlanForSubscriber(Subscriber $subscriber): ?\App\Models\Plan
    {
        if ($subscriber->plan_id && ($plan = \App\Models\Plan::find($subscriber->plan_id))) {
            return $plan;
        }
        if (!empty($subscriber->plan_name) && ($plan = \App\Models\Plan::where('plan_name', $subscriber->plan_name)->first())) {
            return $plan;
        }
        return null;
    }

    /**
     * Create or update a PPPoE / L2TP secret for a subscriber
     */
    public function syncPppoeSecret(Subscriber $subscriber, string $serviceType = 'pppoe')
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return false;
        }

        try {
            // Ensure valid non-empty PPPoE username
            if (empty($subscriber->pppoe_username)) {
                $subscriber->pppoe_username = !empty($subscriber->username) ? $subscriber->username : ('pppoe_' . $subscriber->id);
                try { $subscriber->saveQuietly(); } catch (\Exception $e) {}
            }

            // Ensure valid plaintext PPPoE password
            if (empty($subscriber->pppoe_password) || str_starts_with($subscriber->pppoe_password, '$2y$')) {
                $subscriber->pppoe_password = substr(md5($subscriber->id . 'pppoe_secret_key'), 0, 10);
                try { $subscriber->saveQuietly(); } catch (\Exception $e) {}
            }

            $username = $subscriber->pppoe_username;
            $password = $subscriber->pppoe_password;
            $service = str_contains($serviceType, 'l2tp') ? 'l2tp' : 'pppoe';

            // Resolve profile and plan
            $plan = $this->resolvePlanForSubscriber($subscriber);
            $profile = 'default';
            if (!empty($subscriber->mikrotik_profile)) {
                $profile = $subscriber->mikrotik_profile;
            } elseif ($plan && !empty($plan->plan_name)) {
                $profile = $plan->plan_name;
            } elseif (!empty($subscriber->package)) {
                $profile = $subscriber->package;
            }

            $cleanProfile = preg_replace('/[^a-zA-Z0-9_\-]/', '_', trim($profile));
            if (empty($cleanProfile)) $cleanProfile = 'default';

            $rateLimit = null;
            if ($plan) {
                $ul = $plan->upload_mbps ?? 5;
                $dl = $plan->download_mbps ?? 10;
                $rateLimit = "{$ul}M/{$dl}M";
            }

            if ($cleanProfile !== 'default') {
                try {
                    $allProfs = $this->client->query(new Query('/ppp/profile/print'))->read();
                    $profExist = false;
                    foreach ($allProfs as $p) {
                        if (isset($p['name']) && $p['name'] === $cleanProfile) {
                            $profExist = true;
                            break;
                        }
                    }
                    if (!$profExist) {
                        $addProf = (new Query('/ppp/profile/add'))
                            ->equal('name', $cleanProfile)
                            ->equal('comment', "Auto-created by Nets ERP");
                        if ($rateLimit) {
                            $addProf->equal('rate-limit', $rateLimit);
                        }
                        if ($plan && !empty($plan->address_pool)) {
                            $addProf->equal('remote-address', $plan->address_pool);
                        }
                        $this->client->query($addProf)->read();
                        Log::info("Auto-created PPP profile '{$cleanProfile}' on MikroTik for subscriber {$subscriber->username}");
                    }
                } catch (\Exception $pe) {
                    Log::warning("Could not create profile '{$cleanProfile}' on MikroTik, using default: " . $pe->getMessage());
                    $cleanProfile = 'default';
                }
            }

            $isDisabled = in_array($subscriber->status, ['Suspended', 'Terminated', 'Deactivated', 'Expired', 'Not Activated']) ? 'yes' : 'no';

            if ($this->isCacheLoaded && !empty($this->cachedSecrets)) {
                $existing = isset($this->cachedSecrets[$username]) ? [$this->cachedSecrets[$username]] : [];
            } else {
                $allSecrets = $this->client->query(new Query('/ppp/secret/print'))->read();
                $existing = [];
                if (!empty($allSecrets)) {
                    foreach ($allSecrets as $s) {
                        if (isset($s['name']) && $s['name'] === $username) {
                            $existing = [$s];
                            break;
                        }
                    }
                }
            }

            $subDisplayName = !empty($subscriber->full_name) ? trim($subscriber->full_name) : ($subscriber->pppoe_username ?? $subscriber->username);
            $comment = "Subscriber: {$subDisplayName} (ID {$subscriber->id})";

            if (empty($existing)) {
                $addQuery = (new Query('/ppp/secret/add'))
                    ->equal('name', $username)
                    ->equal('password', $password)
                    ->equal('profile', $cleanProfile)
                    ->equal('service', $service)
                    ->equal('disabled', $isDisabled)
                    ->equal('comment', $comment);
                
                $secretIp = !empty($subscriber->static_ip) ? $subscriber->static_ip : (!empty($subscriber->public_ip) ? $subscriber->public_ip : '');
                if (!empty($secretIp)) {
                    $addQuery->equal('remote-address', $secretIp);
                }
                if (!empty($subscriber->mac_address)) {
                    $addQuery->equal('caller-id', strtoupper(trim($subscriber->mac_address)));
                }

                $res = $this->client->query($addQuery)->read();
                if (isset($res['after']['message']) && str_contains($res['after']['message'], 'profile')) {
                    // Retry with default profile if profile failed
                    $addQuery->equal('profile', 'default');
                    $this->client->query($addQuery)->read();
                }
                Log::info("{$service} secret created on MikroTik for {$username} (profile: {$cleanProfile})");
            } else {
                $id = $existing[0]['.id'];
                $setQuery = (new Query('/ppp/secret/set'))
                    ->equal('.id', $id)
                    ->equal('name', $username)
                    ->equal('password', $password)
                    ->equal('profile', $cleanProfile)
                    ->equal('service', $service)
                    ->equal('disabled', $isDisabled)
                    ->equal('comment', $comment);
                
                $secretIp = !empty($subscriber->static_ip) ? $subscriber->static_ip : (!empty($subscriber->public_ip) ? $subscriber->public_ip : '');
                if (!empty($secretIp)) {
                    $setQuery->equal('remote-address', $secretIp);
                } else {
                    $setQuery->equal('remote-address', '');
                }
                if (!empty($subscriber->mac_address)) {
                    $setQuery->equal('caller-id', strtoupper(trim($subscriber->mac_address)));
                } else {
                    $setQuery->equal('caller-id', '');
                }

                $res = $this->client->query($setQuery)->read();
                if (isset($res['after']['message']) && str_contains($res['after']['message'], 'profile')) {
                    $setQuery->equal('profile', 'default');
                    $this->client->query($setQuery)->read();
                }
                // Kick active session so new MAC bind or released MAC takes effect immediately
                $this->kickActiveSession($username);
                Log::info("{$service} secret updated on MikroTik for {$username} (profile: {$cleanProfile})");
            }

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to sync PPPoE secret for {$subscriber->username}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create or update static DHCP lease & ARP entry for DHCP/IPoE subscriber
     */
    public function syncDhcpLease(Subscriber $subscriber)
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return false;
        }

        try {
            $ip = $subscriber->static_ip;
            $mac = strtoupper(trim($subscriber->mac_address ?? ''));
            if (empty($ip) && empty($mac)) {
                return true;
            }

            $username = $subscriber->pppoe_username ?? $subscriber->username;
            $subDisplayName = !empty($subscriber->full_name) ? trim($subscriber->full_name) : $username;
            $comment = "Subscriber DHCP: {$subDisplayName} (ID {$subscriber->id})";
            $isDisabled = in_array($subscriber->status, ['Suspended', 'Terminated', 'Deactivated']) ? 'yes' : 'no';

            $rateLimit = null;
            if ($plan = $this->resolvePlanForSubscriber($subscriber)) {
                $ul = $plan->upload_mbps ?? 5;
                $dl = $plan->download_mbps ?? 10;
                $rateLimit = "{$ul}M/{$dl}M";
            }

            $existing = [];
            if (!empty($mac)) {
                $query = (new Query('/ip/dhcp-server/lease/print'))->where('mac-address', $mac);
                $existing = $this->client->query($query)->read();
            }
            if (empty($existing) && !empty($ip)) {
                $query = (new Query('/ip/dhcp-server/lease/print'))->where('address', $ip);
                $existing = $this->client->query($query)->read();
            }

            if (empty($existing)) {
                $addQuery = (new Query('/ip/dhcp-server/lease/add'))
                    ->equal('comment', $comment)
                    ->equal('disabled', $isDisabled);
                if (!empty($ip)) $addQuery->equal('address', $ip);
                if (!empty($mac)) $addQuery->equal('mac-address', $mac);
                if ($rateLimit) $addQuery->equal('rate-limit', $rateLimit);

                $this->client->query($addQuery)->read();
                Log::info("DHCP static lease created on MikroTik for {$username}");
            } else {
                $id = $existing[0]['.id'];
                $setQuery = (new Query('/ip/dhcp-server/lease/set'))
                    ->equal('.id', $id)
                    ->equal('comment', $comment)
                    ->equal('disabled', $isDisabled);
                if (!empty($ip)) $setQuery->equal('address', $ip);
                if (!empty($mac)) {
                    $setQuery->equal('mac-address', $mac);
                } else {
                    $setQuery->equal('mac-address', '00:00:00:00:00:00');
                }
                if ($rateLimit) $setQuery->equal('rate-limit', $rateLimit);

                $this->client->query($setQuery)->read();
                Log::info("DHCP static lease updated on MikroTik for {$username}");
            }

            $this->syncArpBinding($subscriber);
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to sync DHCP lease for {$subscriber->username}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create or update ARP Binding for Static IP or Bridge subscriber
     */
    public function syncStaticIpBinding(Subscriber $subscriber)
    {
        return $this->syncArpBinding($subscriber);
    }

    /**
     * Sync ARP Entry (/ip/arp) - Creates static ARP when MAC bind is active, removes ARP when MAC bind is released
     */
    public function syncArpBinding(Subscriber $subscriber)
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return false;
        }

        try {
            $ip = !empty($subscriber->static_ip) ? $subscriber->static_ip : (!empty($subscriber->public_ip) ? $subscriber->public_ip : '');
            $mac = strtoupper(trim($subscriber->mac_address ?? ''));
            $username = $subscriber->pppoe_username ?? $subscriber->username;
            $subDisplayName = !empty($subscriber->full_name) ? trim($subscriber->full_name) : $username;
            $commentPattern = "ID {$subscriber->id}";
            $comment = "Subscriber ARP: {$subDisplayName} (ID {$subscriber->id})";
            $isDisabled = in_array($subscriber->status, ['Suspended', 'Terminated', 'Deactivated']) ? 'yes' : 'no';

            // Resolve dynamic PPPoE IP if not in DB
            if (empty($ip) && !empty($username)) {
                try {
                    $activeSession = $this->client->query((new Query('/ppp/active/print'))->where('name', $username))->read();
                    if (!empty($activeSession) && !empty($activeSession[0]['address'])) {
                        $ip = trim($activeSession[0]['address']);
                    } else {
                        $secret = $this->client->query((new Query('/ppp/secret/print'))->where('name', $username))->read();
                        if (!empty($secret) && !empty($secret[0]['remote-address'])) {
                            $ip = trim($secret[0]['remote-address']);
                        }
                    }
                } catch (\Exception $e) {}
            }

            // Query only matching ARP entries (avoids full-table timeout on large ARP tables)
            $arpById = [];
            $arpQueries = [];
            if (!empty($ip)) {
                $arpQueries[] = (new Query('/ip/arp/print'))->where('address', $ip);
            }
            if (!empty($mac)) {
                $arpQueries[] = (new Query('/ip/arp/print'))->where('mac-address', $mac);
            }
            $arpQueries[] = (new Query('/ip/arp/print'))->where('comment', $comment);

            foreach ($arpQueries as $aq) {
                $rows = $this->client->query($aq)->read();
                foreach ($rows as $row) {
                    if (isset($row['.id'])) {
                        $arpById[$row['.id']] = $row;
                    }
                }
            }

            $matchingArp = array_values($arpById);
            $detectedInterface = null;
            foreach ($matchingArp as $a) {
                if (!empty($a['interface'])) {
                    $detectedInterface = $a['interface'];
                    break;
                }
            }

            // Case 1: MAC is empty (Release MAC / MAC Bind NO) -> Remove static ARP entries from router!
            if (empty($mac)) {
                foreach ($matchingArp as $a) {
                    if (isset($a['.id'])) {
                        $isDynamic = isset($a['dynamic']) && ($a['dynamic'] === 'true' || $a['dynamic'] === true);
                        if (!$isDynamic) {
                            try {
                                $remArp = (new Query('/ip/arp/remove'))->equal('.id', $a['.id']);
                                $this->client->query($remArp)->read();
                                Log::info("Removed static ARP entry on MikroTik for subscriber {$username} (IP: {$a['address']})");
                            } catch (\Exception $re) {
                                Log::warning("Could not remove static ARP entry {$a['.id']}: " . $re->getMessage());
                            }
                        } else {
                            if (isset($a['comment']) && !empty($a['comment'])) {
                                try {
                                    $setArp = (new Query('/ip/arp/set'))->equal('.id', $a['.id'])->equal('comment', '');
                                    $this->client->query($setArp)->read();
                                } catch (\Exception $e) {}
                            }
                        }
                    }
                }
                return true;
            }

            // Case 2: MAC is provided (MAC Bind YES) -> Make/Add static ARP entry on router!
            $staticFound = false;
            foreach ($matchingArp as $a) {
                if (!isset($a['.id'])) continue;
                $isDynamic = isset($a['dynamic']) && ($a['dynamic'] === 'true' || $a['dynamic'] === true);
                if (!$isDynamic) {
                    try {
                        $setArp = (new Query('/ip/arp/set'))
                            ->equal('.id', $a['.id'])
                            ->equal('mac-address', $mac)
                            ->equal('disabled', $isDisabled)
                            ->equal('comment', $comment);
                        if (!empty($ip)) {
                            $setArp->equal('address', $ip);
                        }
                        $this->client->query($setArp)->read();
                        $staticFound = true;
                        Log::info("Updated static ARP entry on MikroTik for {$username} ({$ip} -> {$mac})");
                    } catch (\Exception $se) {
                        Log::error("Failed to set static ARP for {$username}: " . $se->getMessage());
                    }
                }
            }

            // If no static ARP entry exists yet, create one using /ip/arp/add with interface!
            if (!$staticFound && !empty($ip)) {
                $addArp = (new Query('/ip/arp/add'))
                    ->equal('address', $ip)
                    ->equal('mac-address', $mac)
                    ->equal('disabled', $isDisabled)
                    ->equal('comment', $comment);
                
                if (!empty($detectedInterface)) {
                    $addArp->equal('interface', $detectedInterface);
                }

                try {
                    $res = $this->client->query($addArp)->read();
                    if (isset($res['after']['message']) && str_contains($res['after']['message'], 'interface')) {
                        $retryAdd = (new Query('/ip/arp/add'))
                            ->equal('address', $ip)
                            ->equal('mac-address', $mac)
                            ->equal('disabled', $isDisabled)
                            ->equal('comment', $comment);
                        $this->client->query($retryAdd)->read();
                    }
                    Log::info("Added new static ARP entry on MikroTik for {$username} ({$ip} -> {$mac})");
                } catch (\Exception $ae) {
                    Log::error("Failed adding new static ARP for {$username}: " . $ae->getMessage());
                }
            }

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to sync ARP entry for {$subscriber->username}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create or update Hotspot User for subscriber
     */
    public function syncHotspotUser(Subscriber $subscriber)
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return false;
        }

        try {
            $username = $subscriber->pppoe_username ?? $subscriber->username;
            $password = $subscriber->pppoe_password ?? $subscriber->password ?? '123456';
            $comment = "Synced from Nets ERP - Subscriber: {$username} (ID {$subscriber->id})";
            $isDisabled = in_array($subscriber->status, ['Suspended', 'Terminated', 'Deactivated']) ? 'yes' : 'no';

            $profile = 'default';
            if (!empty($subscriber->mikrotik_profile)) {
                $profile = $subscriber->mikrotik_profile;
            }

            $query = (new Query('/ip/hotspot/user/print'))->where('name', $username);
            $existing = $this->client->query($query)->read();

            if (empty($existing)) {
                $addQuery = (new Query('/ip/hotspot/user/add'))
                    ->equal('name', $username)
                    ->equal('password', $password)
                    ->equal('profile', $profile)
                    ->equal('disabled', $isDisabled)
                    ->equal('comment', $comment);
                if (!empty($subscriber->static_ip)) $addQuery->equal('address', $subscriber->static_ip);
                if (!empty($subscriber->mac_address)) $addQuery->equal('mac-address', strtoupper(trim($subscriber->mac_address)));

                $this->client->query($addQuery)->read();
                Log::info("Hotspot user created on MikroTik for {$username}");
            } else {
                $id = $existing[0]['.id'];
                $setQuery = (new Query('/ip/hotspot/user/set'))
                    ->equal('.id', $id)
                    ->equal('name', $username)
                    ->equal('password', $password)
                    ->equal('profile', $profile)
                    ->equal('disabled', $isDisabled)
                    ->equal('comment', $comment);
                if (!empty($subscriber->static_ip)) $setQuery->equal('address', $subscriber->static_ip);
                if (!empty($subscriber->mac_address)) {
                    $setQuery->equal('mac-address', strtoupper(trim($subscriber->mac_address)));
                } else {
                    $setQuery->equal('mac-address', '00:00:00:00:00:00');
                }

                $this->client->query($setQuery)->read();
                Log::info("Hotspot user updated on MikroTik for {$username}");
            }

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to sync Hotspot user for {$subscriber->username}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create or update Hotspot IP Binding for subscriber
     */
    public function syncHotspotIpBinding(Subscriber $subscriber)
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return false;
        }

        try {
            $mac = strtoupper(trim($subscriber->mac_address ?? ''));
            $ip = $subscriber->static_ip;
            if (empty($mac) && empty($ip)) {
                return true;
            }

            $username = $subscriber->pppoe_username ?? $subscriber->username;
            $comment = "Hotspot Binding: {$username}";
            $isDisabled = in_array($subscriber->status, ['Suspended', 'Terminated', 'Deactivated']) ? 'yes' : 'no';

            $existing = [];
            if (!empty($mac)) {
                $query = (new Query('/ip/hotspot/ip-binding/print'))->where('mac-address', $mac);
                $existing = $this->client->query($query)->read();
            }

            if (empty($existing)) {
                $addQuery = (new Query('/ip/hotspot/ip-binding/add'))
                    ->equal('type', 'bypassed')
                    ->equal('comment', $comment)
                    ->equal('disabled', $isDisabled);
                if (!empty($mac)) $addQuery->equal('mac-address', $mac);
                if (!empty($ip)) $addQuery->equal('address', $ip);

                $this->client->query($addQuery)->read();
            } else {
                $id = $existing[0]['.id'];
                $setQuery = (new Query('/ip/hotspot/ip-binding/set'))
                    ->equal('.id', $id)
                    ->equal('type', 'bypassed')
                    ->equal('comment', $comment)
                    ->equal('disabled', $isDisabled);
                if (!empty($mac)) {
                    $setQuery->equal('mac-address', $mac);
                } else {
                    $setQuery->equal('mac-address', '00:00:00:00:00:00');
                }
                if (!empty($ip)) $setQuery->equal('address', $ip);

                $this->client->query($setQuery)->read();
            }

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to sync Hotspot IP binding for {$subscriber->username}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create or update WireGuard Peer for subscriber
     */
    public function syncWireGuardPeer(Subscriber $subscriber)
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return false;
        }

        try {
            $ip = $subscriber->static_ip;
            if (empty($ip)) return true;

            $username = $subscriber->pppoe_username ?? $subscriber->username;
            $comment = "WireGuard Peer: {$username}";
            $isDisabled = in_array($subscriber->status, ['Suspended', 'Terminated', 'Deactivated']) ? 'yes' : 'no';

            $query = (new Query('/interface/wireguard/peers/print'))->where('comment', $comment);
            $existing = $this->client->query($query)->read();

            if (empty($existing)) {
                $addQuery = (new Query('/interface/wireguard/peers/add'))
                    ->equal('allowed-address', $ip . '/32')
                    ->equal('comment', $comment)
                    ->equal('disabled', $isDisabled);
                $this->client->query($addQuery)->read();
            } else {
                $id = $existing[0]['.id'];
                $setQuery = (new Query('/interface/wireguard/peers/set'))
                    ->equal('.id', $id)
                    ->equal('allowed-address', $ip . '/32')
                    ->equal('comment', $comment)
                    ->equal('disabled', $isDisabled);
                $this->client->query($setQuery)->read();
            }

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to sync WireGuard peer for {$subscriber->username}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create, update, or remove NAT rule for subscriber (Private Masquerade or Public 1:1 NAT)
     */
    public function syncNatRule(Subscriber $subscriber)
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return false;
        }

        try {
            $username = $subscriber->pppoe_username ?? $subscriber->username;
            $subName = !empty($subscriber->full_name) ? trim($subscriber->full_name) : $username;
            $commentMasq = "Subscriber NAT: {$subName} (ID {$subscriber->id})";
            $commentDst = "1:1 NAT Dst: {$subName} (ID {$subscriber->id})";
            $commentSrc = "1:1 NAT Src: {$subName} (ID {$subscriber->id})";

            $hasPrivateIp = !empty($subscriber->static_ip);
            $hasPublicIp = !empty($subscriber->public_ip);
            $isActive = ($subscriber->status === 'Active');

            if ($isActive && $hasPublicIp && $hasPrivateIp) {
                // Provision 1:1 NAT (Public IP <-> Private IP)
                // Remove any masquerade rule
                $this->removeNatRulesByComment([$commentMasq]);

                // 1:1 Dst-NAT (Incoming Public -> Private)
                $dstQuery = (new Query('/ip/firewall/nat/print'))->where('comment', $commentDst);
                $existingDst = $this->client->query($dstQuery)->read();

                if (empty($existingDst)) {
                    $addDst = (new Query('/ip/firewall/nat/add'))
                        ->equal('chain', 'dstnat')
                        ->equal('action', 'dst-nat')
                        ->equal('dst-address', $subscriber->public_ip)
                        ->equal('to-addresses', $subscriber->static_ip)
                        ->equal('comment', $commentDst);
                    $this->client->query($addDst)->read();
                } else {
                    $dstId = $existingDst[0]['.id'];
                    $setDst = (new Query('/ip/firewall/nat/set'))
                        ->equal('.id', $dstId)
                        ->equal('dst-address', $subscriber->public_ip)
                        ->equal('to-addresses', $subscriber->static_ip);
                    $this->client->query($setDst)->read();
                }

                // 1:1 Src-NAT (Outgoing Private -> Public)
                $srcQuery = (new Query('/ip/firewall/nat/print'))->where('comment', $commentSrc);
                $existingSrc = $this->client->query($srcQuery)->read();

                if (empty($existingSrc)) {
                    $addSrc = (new Query('/ip/firewall/nat/add'))
                        ->equal('chain', 'srcnat')
                        ->equal('action', 'src-nat')
                        ->equal('src-address', $subscriber->static_ip)
                        ->equal('to-addresses', $subscriber->public_ip)
                        ->equal('comment', $commentSrc);
                    $this->client->query($addSrc)->read();
                } else {
                    $srcId = $existingSrc[0]['.id'];
                    $setSrc = (new Query('/ip/firewall/nat/set'))
                        ->equal('.id', $srcId)
                        ->equal('src-address', $subscriber->static_ip)
                        ->equal('to-addresses', $subscriber->public_ip);
                    $this->client->query($setSrc)->read();
                }

            } elseif ($isActive && $hasPrivateIp && !$hasPublicIp) {
                // Provision Masquerade NAT for Private IP
                $this->removeNatRulesByComment([$commentDst, $commentSrc]);

                $query = (new Query('/ip/firewall/nat/print'))->where('comment', $commentMasq);
                $existing = $this->client->query($query)->read();

                if (empty($existing)) {
                    $addQuery = (new Query('/ip/firewall/nat/add'))
                        ->equal('chain', 'srcnat')
                        ->equal('action', 'masquerade')
                        ->equal('src-address', $subscriber->static_ip)
                        ->equal('comment', $commentMasq);

                    if (!empty($subscriber->nat_out_interface) && $subscriber->nat_out_interface !== 'Auto') {
                        $addQuery->equal('out-interface', $subscriber->nat_out_interface);
                    }

                    $this->client->query($addQuery)->read();
                } else {
                    $id = $existing[0]['.id'];
                    $setQuery = (new Query('/ip/firewall/nat/set'))
                        ->equal('.id', $id)
                        ->equal('src-address', $subscriber->static_ip);

                    if (!empty($subscriber->nat_out_interface) && $subscriber->nat_out_interface !== 'Auto') {
                        $setQuery->equal('out-interface', $subscriber->nat_out_interface);
                    }

                    $this->client->query($setQuery)->read();
                }
            } else {
                // Remove all NAT rules if not active or no IPs
                $this->removeNatRulesByComment([$commentMasq, $commentDst, $commentSrc]);
            }

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to sync NAT rule for {$subscriber->username}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Helper to remove NAT rules by comments
     */
    protected function removeNatRulesByComment(array $comments)
    {
        foreach ($comments as $cmt) {
            try {
                $query = (new Query('/ip/firewall/nat/print'))->where('comment', $cmt);
                $rules = $this->client->query($query)->read();
                if (!empty($rules)) {
                    foreach ($rules as $rule) {
                        $this->client->query((new Query('/ip/firewall/nat/remove'))->equal('.id', $rule['.id']))->read();
                    }
                }
            } catch (\Exception $e) {}
        }
    }

    /**
     * Create, update, or remove Simple Queue for subscriber
     */
    public function syncSimpleQueue(Subscriber $subscriber)
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return false;
        }

        try {
            $username = $subscriber->pppoe_username ?? $subscriber->username;
            $queueName = !empty($subscriber->mikrotik_queue) ? $subscriber->mikrotik_queue : $username;
            $connType = strtolower($subscriber->connection_type ?? 'pppoe');
            
            // For PPPoE subscribers without static IP, rate-limit on /ppp/secret handles queue dynamically on connect.
            // RouterOS rejects static /queue/simple with target=<pppoe-username> when interface is offline.
            $ipTarget = !empty($subscriber->static_ip) ? $subscriber->static_ip : (!empty($subscriber->public_ip) ? $subscriber->public_ip : null);

            if ($this->isCacheLoaded) {
                $existing = isset($this->cachedQueues[$queueName]) ? [$this->cachedQueues[$queueName]] : [];
            } else {
                $query = (new Query('/queue/simple/print'))->where('name', $queueName);
                $existing = $this->client->query($query)->read();
                
                if (empty($existing) && !empty($ipTarget)) {
                    $query = (new Query('/queue/simple/print'))->where('target', $ipTarget . '/32');
                    $existing = $this->client->query($query)->read();
                }
            }

            $isActive = ($subscriber->status === 'Active');
            $plan = $this->resolvePlanForSubscriber($subscriber);
            
            if ($isActive && !empty($ipTarget)) {
                $upload = $plan ? ($plan->upload_mbps ?? 5) : 5;
                $download = $plan ? ($plan->download_mbps ?? 10) : 10;
                $maxLimit = "{$upload}M/{$download}M";
                $target = $ipTarget . '/32';

                $subName = !empty($subscriber->full_name) ? trim($subscriber->full_name) : $username;
                $queueComment = "Subscriber Queue: {$subName} (ID {$subscriber->id})";

                if (empty($existing)) {
                    // Create new queue
                    $addQuery = (new Query('/queue/simple/add'))
                        ->equal('name', $queueName)
                        ->equal('target', $target)
                        ->equal('max-limit', $maxLimit)
                        ->equal('comment', $queueComment);
                    $this->client->query($addQuery)->read();
                } else {
                    // Update existing queue
                    $id = $existing[0]['.id'];
                    $setQuery = (new Query('/queue/simple/set'))
                        ->equal('.id', $id)
                        ->equal('target', $target)
                        ->equal('max-limit', $maxLimit)
                        ->equal('comment', $queueComment);
                    $this->client->query($setQuery)->read();
                }
            } else {
                // If not active or no plan or no static IP, remove static queue if it exists
                if (!empty($existing)) {
                    foreach ($existing as $queue) {
                        $this->client->query((new Query('/queue/simple/remove'))->equal('.id', $queue['.id']))->read();
                    }
                }
            }

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to sync Simple Queue for {$subscriber->username}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Suspend a PPPoE user (disable secret and kick active session)
     */
    /**
     * Suspend subscriber across all connection types (PPPoE, DHCP, Hotspot, Static IP, WireGuard)
     */
    public function suspendSubscriber(Subscriber $subscriber)
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return false;
        }

        try {
            $username = $subscriber->pppoe_username ?? $subscriber->username;
            
            // 1. Sync & Disable PPPoE / L2TP Secret
            $this->syncPppoeSecret($subscriber);

            // 2. Disable DHCP Lease
            $mac = strtoupper(trim($subscriber->mac_address ?? ''));
            if (!empty($mac)) {
                $leaseQuery = (new Query('/ip/dhcp-server/lease/print'))->where('mac-address', $mac);
                $existingLease = $this->client->query($leaseQuery)->read();
                if (!empty($existingLease)) {
                    $this->client->query((new Query('/ip/dhcp-server/lease/set'))->equal('.id', $existingLease[0]['.id'])->equal('disabled', 'yes'))->read();
                }
            }

            // 3. Disable Hotspot User & Binding
            $hsQuery = (new Query('/ip/hotspot/user/print'))->where('name', $username);
            $existingHs = $this->client->query($hsQuery)->read();
            if (!empty($existingHs)) {
                $this->client->query((new Query('/ip/hotspot/user/set'))->equal('.id', $existingHs[0]['.id'])->equal('disabled', 'yes'))->read();
            }

            // 4. Remove NAT rule & Simple Queue
            $this->syncNatRule($subscriber);
            $this->syncSimpleQueue($subscriber);

            // 5. Add Firewall Filter Drop Rule for Static/Public IP
            $ipsToBlock = array_filter([$subscriber->static_ip, $subscriber->public_ip]);
            foreach ($ipsToBlock as $ip) {
                $filterQuery = (new Query('/ip/firewall/filter/print'))
                    ->where('src-address', $ip)
                    ->where('action', 'drop');
                $existingFilter = $this->client->query($filterQuery)->read();
                
                if (empty($existingFilter)) {
                    $addFilter = (new Query('/ip/firewall/filter/add'))
                        ->equal('chain', 'forward')
                        ->equal('src-address', $ip)
                        ->equal('action', 'drop')
                        ->equal('comment', "Drop Expired/Suspended User: {$username}");
                    $this->client->query($addFilter)->read();
                }
            }

            // 6. Kick active PPPoE & Hotspot sessions
            $this->kickActiveSession($username);

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to suspend subscriber {$subscriber->username}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Alias for backward compatibility
     */
    public function suspendPppoeUser(Subscriber $subscriber)
    {
        return $this->suspendSubscriber($subscriber);
    }

    /**
     * Completely remove a subscriber's records from MikroTik
     */
    public function removeSubscriber(Subscriber $subscriber)
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return false;
        }

        try {
            $username = $subscriber->pppoe_username ?? $subscriber->username;

            // Remove Secret
            $query = (new Query('/ppp/secret/print'))->where('name', $username);
            $existing = $this->client->query($query)->read();
            if (!empty($existing)) {
                $this->client->query((new Query('/ppp/secret/remove'))->equal('.id', $existing[0]['.id']))->read();
            }

            // Temporarily set status to Suspended to trick sync methods into removing rules
            $originalStatus = $subscriber->status;
            $subscriber->status = 'Suspended';
            
            $this->syncNatRule($subscriber);
            $this->syncSimpleQueue($subscriber);
            
            $subscriber->status = $originalStatus;

            // Remove Firewall Filter Drop Rules
            $this->removeFirewallDropRule($subscriber);

            // Kick active session
            $this->kickActiveSession($username);

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to remove subscriber {$subscriber->username} from MikroTik: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove any MikroTik firewall filter drop rules created when this subscriber was suspended/expired.
     */
    public function removeFirewallDropRule(Subscriber $subscriber): void
    {
        if (!$this->isConnected()) {
            return;
        }

        try {
            $ruleIds = [];

            $usernames = array_unique(array_filter([
                $subscriber->pppoe_username,
                $subscriber->username,
            ]));
            foreach ($usernames as $uname) {
                $byComment = $this->client->query(
                    (new Query('/ip/firewall/filter/print'))
                        ->where('comment', "Drop Expired/Suspended User: {$uname}")
                )->read();
                foreach ($byComment as $rule) {
                    if (isset($rule['.id'])) {
                        $ruleIds[$rule['.id']] = true;
                    }
                }
            }

            $ips = array_unique(array_filter([
                $subscriber->static_ip,
                $subscriber->public_ip,
            ]));
            foreach ($ips as $ip) {
                $candidates = str_contains($ip, '/') ? [$ip] : [$ip, "{$ip}/32"];
                foreach ($candidates as $addr) {
                    $byIp = $this->client->query(
                        (new Query('/ip/firewall/filter/print'))
                            ->where('src-address', $addr)
                            ->where('action', 'drop')
                    )->read();
                    foreach ($byIp as $rule) {
                        if (isset($rule['.id'])) {
                            $ruleIds[$rule['.id']] = true;
                        }
                    }
                }
            }

            foreach (array_keys($ruleIds) as $id) {
                $this->client->query(
                    (new Query('/ip/firewall/filter/remove'))->equal('.id', $id)
                )->read();
            }

            if (!empty($ruleIds)) {
                Log::info("Removed " . count($ruleIds) . " firewall filter drop rule(s) on MikroTik for subscriber {$subscriber->id}");
            }
        } catch (\Exception $e) {
            Log::error("Failed to remove firewall drop rules for subscriber {$subscriber->id}: " . $e->getMessage());
        }
    }

    /**
     * Activate / sync subscriber across all connection types
     */
    public function activatePppoeUser(Subscriber $subscriber)
    {
        return $this->syncSubscriberToRouter($subscriber);
    }
    public function kickActiveSession(string $username)
    {
        if (!$this->isConnected()) return;

        try {
            $query = (new Query('/ppp/active/print'))->where('name', $username);
            $active = $this->client->query($query)->read();

            if (!empty($active)) {
                foreach ($active as $session) {
                    $removeQuery = (new Query('/ppp/active/remove'))->equal('.id', $session['.id']);
                    $this->client->query($removeQuery)->read();
                }
            }
        } catch (\Exception $e) {
            Log::error("Failed to kick session for {$username}: " . $e->getMessage());
        }
    }

    /**
     * Check whether a static/public IP host is genuinely reachable via RouterOS ARP + 1-packet ping fallback.
     */
    private function isStaticIpOnline(?string $ip): bool
    {
        $ip = trim((string) $ip);
        if ($ip === '') {
            return false;
        }

        $arps = $this->client->query(
            (new Query('/ip/arp/print'))
                ->where('address', $ip)
                ->equal('.proplist', 'address,status,complete,dynamic,invalid,disabled')
        )->read();

        if (empty($arps)) {
            return false;
        }

        $arp = $arps[0];
        $status = strtolower((string) ($arp['status'] ?? ''));
        $complete = strtolower((string) ($arp['complete'] ?? ''));
        $disabled = strtolower((string) ($arp['disabled'] ?? 'false'));
        $invalid = strtolower((string) ($arp['invalid'] ?? 'false'));

        if ($disabled === 'true' || $invalid === 'true' || $status === 'failed' || $complete === 'false') {
            return false;
        }

        if (in_array($status, ['reachable', 'delay'], true)) {
            return true;
        }

        // For static ("permanent") or "stale" ARP entries, confirm live reachability with 1-packet ping
        $ping = $this->client->query(
            (new Query('/ping'))
                ->equal('address', $ip)
                ->equal('count', '1')
        )->read();

        return !empty($ping) && (int) ($ping[0]['received'] ?? 0) > 0;
    }

    /**
     * Check if a subscriber is currently online
     */
    public function isSubscriberOnline(Subscriber $subscriber): bool
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return false;
        }

        try {
            $username = $subscriber->pppoe_username ?? $subscriber->username;
            $connType = strtolower($subscriber->connection_type ?? 'pppoe');

            if ($connType === 'pppoe') {
                $query = (new Query('/ppp/active/print'))->where('name', $username);
                $active = $this->client->query($query)->read();
                return !empty($active);
            }

            if ($connType === 'hotspot' && !empty($username)) {
                $hs = $this->client->query((new Query('/ip/hotspot/active/print'))->where('user', $username))->read();
                if (!empty($hs)) {
                    return true;
                }
            }

            $ip = $subscriber->static_ip ?: $subscriber->public_ip;
            return $this->isStaticIpOnline($ip);
        } catch (\Exception $e) {
            Log::error("Failed to check online status for {$subscriber->username}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Fetch real-time live speed for a subscriber.
     *
     * Returns:
     *  - line_download / line_upload  : provisioned speed from Mikrotik queue max-limit (or plan)
     *  - current_download / current_upload : actual instantaneous traffic rate from Mikrotik queue rate
     *  - max_download / max_upload    : plan speed caps from DB
     */
    public function getSubscriberLiveSpeed(Subscriber $subscriber): array
    {
        $plan   = $subscriber->plan;
        $maxDl  = (float) ($plan->download_mbps ?? 100);
        $maxUl  = (float) ($plan->upload_mbps  ?? 100);

        // Defaults — will be overwritten by real Mikrotik data
        $lineDl    = $maxDl;   // provisioned line speed
        $lineUl    = $maxUl;
        $currentDl = 0.0;      // current traffic rate (Mbps)
        $currentUl = 0.0;
        $currentDlBps = 0;     // current traffic rate (bps)
        $currentUlBps = 0;
        $sessionDlBytes = 0;
        $sessionUlBytes = 0;
        $pingMs    = 0;
        $isOnline  = false;
        $arpL2Dead = false;
        $foundQueue = false;
        $resolvedIp = '';
        $mkConnected = false;

        if ($this->setupConnectionForSubscriber($subscriber)) {
            $mkConnected = true;
            try {
                $username  = strtolower(trim((string) ($subscriber->pppoe_username ?: $subscriber->username)));
                $rawLogin  = strtolower(trim((string) ($subscriber->username ?? '')));
                $staticIp  = trim((string) ($subscriber->static_ip ?? ''));
                $publicIp  = trim((string) ($subscriber->public_ip ?? ''));
                $resolvedIp = $staticIp !== '' ? $staticIp : $publicIp;

                $candidateNames = array_values(array_unique(array_filter([
                    strtolower(trim((string) ($subscriber->mikrotik_queue ?? ''))),
                    $username,
                    $rawLogin,
                    $username !== '' ? 'queue_' . $username : '',
                    $username !== '' ? '<pppoe-' . $username . '>' : '',
                ])));
                $candidateIps = array_values(array_unique(array_filter([$staticIp, $publicIp])));

                // --- 1. Fetch enabled Simple Queues and pick the best active match (avoids stale 0/0 shadows & IP prefix false matches) ---
                $queues = $this->client->query(
                    (new Query('/queue/simple/print'))
                        ->equal('.proplist', 'name,target,max-limit,rate,bytes,disabled,invalid')
                )->read();

                $bestScore = -1;
                $sessionCounterSource = null;
                foreach ($queues as $q) {
                    if (($q['disabled'] ?? 'false') === 'true' || ($q['invalid'] ?? 'false') === 'true') {
                        continue;
                    }
                    $qName = strtolower(trim((string) ($q['name'] ?? '')));
                    $nameMatch = in_array($qName, $candidateNames, true)
                        || ($username !== '' && str_starts_with($qName, '<pppoe-' . $username));

                    $ipMatch = false;
                    $targetIpFound = '';
                    if (!empty($candidateIps) && !empty($q['target'])) {
                        foreach (explode(',', (string) $q['target']) as $tip) {
                            $cleanTip = trim(explode('/', trim($tip))[0]);
                            if ($cleanTip !== '' && in_array($cleanTip, $candidateIps, true)) {
                                $ipMatch = true;
                                $targetIpFound = $cleanTip;
                                break;
                            }
                        }
                    }

                    if (!$nameMatch && !$ipMatch) {
                        continue;
                    }

                    $qUlBps = 0;
                    $qDlBps = 0;
                    if (!empty($q['rate'])) {
                        $rate = explode('/', (string) $q['rate']);
                        if (count($rate) === 2) {
                            $qUlBps = max(0, (int) $rate[0]);
                            $qDlBps = max(0, (int) $rate[1]);
                        }
                    }

                    $qUlBytes = 0;
                    $qDlBytes = 0;
                    if (!empty($q['bytes'])) {
                        $bp = explode('/', (string) $q['bytes']);
                        if (count($bp) === 2) {
                            $qUlBytes = max(0, (int) $bp[0]);
                            $qDlBytes = max(0, (int) $bp[1]);
                        }
                    }

                    // Score prefers live non-zero throughput, then active byte counters, then exact name match
                    $score = (($qDlBps + $qUlBps) > 0 ? 1000000000000 : 0)
                        + ($qDlBps + $qUlBps) * 10
                        + ($qDlBytes + $qUlBytes > 0 ? 100000 : 0)
                        + ($nameMatch ? 10 : 1);

                    if (!$foundQueue || $score > $bestScore) {
                        $foundQueue = true;
                        $bestScore = $score;

                        if (!empty($q['max-limit'])) {
                            $lim = explode('/', (string) $q['max-limit']);
                            if (count($lim) === 2) {
                                $limUl = round(((float) $lim[0]) / 1000000, 1);
                                $limDl = round(((float) $lim[1]) / 1000000, 1);
                                if ($limDl > 0) $lineDl = $limDl;
                                if ($limUl > 0) $lineUl = $limUl;
                            }
                        }

                        $currentUlBps = $qUlBps;
                        $currentDlBps = $qDlBps;
                        $currentUl = round($currentUlBps / 1000000, 3);
                        $currentDl = round($currentDlBps / 1000000, 3);
                        $sessionUlBytes = $qUlBytes;
                        $sessionDlBytes = $qDlBytes;
                        $sessionCounterSource = 'queue:' . (string) ($q['name'] ?? '');
                        if ($targetIpFound !== '') {
                            $resolvedIp = $targetIpFound;
                        }
                    }
                }

                // --- 2. Monitor PPPoE interface traffic directly when queue rate is 0 or PPPoE has no Simple Queue ---
                $connType = strtolower((string) ($subscriber->connection_type ?? 'pppoe'));
                $pppUserRaw = trim((string) ($subscriber->pppoe_username ?: $subscriber->username));
                $arpReachable = false;
                $pingOk = false;
                $nwStatusStr = null;
                $nwSinceTs = null;
                $hookState = \Illuminate\Support\Facades\Cache::get("mk_hook_state:{$subscriber->id}");
                $hookOffline = is_array($hookState)
                    && array_key_exists('online', $hookState)
                    && $hookState['online'] === false;

                if ($pppUserRaw !== '' && ($connType === 'pppoe' || !$foundQueue || ($currentDlBps === 0 && $currentUlBps === 0))) {
                    $active = $this->client->query((new Query('/ppp/active/print'))->where('name', $pppUserRaw))->read();
                    if (empty($active) && $resolvedIp !== '') {
                        $active = $this->client->query((new Query('/ppp/active/print'))->where('address', $resolvedIp))->read();
                    }
                    if (!empty($active)) {
                        $isOnline = true;
                        if (!empty($active[0]['address'])) {
                            $resolvedIp = (string) $active[0]['address'];
                        }
                        if (!$foundQueue) {
                            $sessionUlBytes = max($sessionUlBytes, (int) ($active[0]['bytes-in'] ?? 0));
                            $sessionDlBytes = max($sessionDlBytes, (int) ($active[0]['bytes-out'] ?? 0));
                            $sessionCounterSource = 'ppp_active:' . (string) ($active[0]['name'] ?? $pppUserRaw);
                        }
                        if ($currentDlBps === 0 && $currentUlBps === 0) {
                            $pppName = (string) ($active[0]['name'] ?? $pppUserRaw);
                            foreach (["<pppoe-{$pppName}>", $pppName] as $ifaceCandidate) {
                                try {
                                    $mon = $this->client->query(
                                        (new Query('/interface/monitor-traffic'))
                                            ->equal('interface', $ifaceCandidate)
                                            ->equal('once', '')
                                    )->read();
                                    if (!empty($mon)) {
                                        // Router RX = Client Upload, Router TX = Client Download
                                        $currentUlBps = max(0, (int) ($mon[0]['rx-bits-per-second'] ?? 0));
                                        $currentDlBps = max(0, (int) ($mon[0]['tx-bits-per-second'] ?? 0));
                                        $currentUl = round($currentUlBps / 1000000, 3);
                                        $currentDl = round($currentDlBps / 1000000, 3);
                                        break;
                                    }
                                } catch (\Throwable $e) {}
                            }
                        }
                    }
                }

                // --- 3. Hotspot / ARP / Netwatch reachability verification ---
                $needsPingVerify = false;
                $hasStaticArpOnly = false;
                if ($resolvedIp !== '' && $connType !== 'pppoe') {
                    // Check Netwatch state (non-fatal if omitted) so lingering dynamic ARP after disconnect does not cause false-online flaps
                    try {
                        $nwRows = $this->client->query(
                            (new Query('/tool/netwatch/print'))
                                ->where('host', $resolvedIp)
                        )->read();
                        if (!empty($nwRows)) {
                            $nwRaw = strtolower(trim((string) ($nwRows[0]['status'] ?? '')));
                            if ($nwRaw === 'up' || $nwRaw === 'down') {
                                $nwStatusStr = $nwRaw;
                            }
                            if (!empty($nwRows[0]['since'])) {
                                $parsedSince = @strtotime((string) $nwRows[0]['since']);
                                if ($parsedSince !== false) {
                                    $nwSinceTs = $parsedSince;
                                }
                            }
                        }
                    } catch (\Throwable $e) {
                        // Non-fatal if user lacks /tool/netwatch permissions
                    }

                    if ($hookOffline && $nwStatusStr === 'up' && $nwSinceTs !== null && $nwSinceTs > ((float) ($hookState['ts'] ?? 0) + 1)) {
                        $hookOffline = false;
                    }

                    $arps = $this->client->query((new Query('/ip/arp/print'))->where('address', $resolvedIp))->read();
                    foreach ($arps as $arp) {
                        $arpStatus = strtolower((string) ($arp['status'] ?? ''));
                        $isDynamic = ($arp['dynamic'] ?? 'true') === 'true' || ($arp['dynamic'] ?? true) === true;
                        $isComplete = ($arp['complete'] ?? 'false') === 'true' || ($arp['complete'] ?? false) === true;
                        $disabled = ($arp['disabled'] ?? 'false') === 'true';
                        $invalid = ($arp['invalid'] ?? 'false') === 'true';
                        if (!$disabled && !$invalid && $isDynamic && (!$isComplete || in_array($arpStatus, ['failed', 'incomplete'], true))) {
                            $arpL2Dead = true;
                        }
                        if (!$disabled && !$invalid && $isComplete) {
                            if ($isDynamic && $arpStatus !== 'failed' && $arpStatus !== 'incomplete' && $arpStatus !== 'stale' && $arpStatus !== 'probe') {
                                $arpReachable = true;
                            } elseif (!$isDynamic) {
                                // Permanent/Static ARP entries NEVER expire when router powers off: verify via fast ICMP ping
                                $needsPingVerify = true;
                                $hasStaticArpOnly = true;
                            }
                        }
                    }
                    if (!$arpReachable && empty($arps) && $currentUlBps < 2048) {
                        $needsPingVerify = true;
                    }
                } elseif (!$isOnline && $connType === 'hotspot' && $pppUserRaw !== '') {
                    $hs = $this->client->query((new Query('/ip/hotspot/active/print'))->where('user', $pppUserRaw))->read();
                    if (!empty($hs)) {
                        $isOnline = true;
                        $resolvedIp = (string) ($hs[0]['address'] ?? $resolvedIp);
                    }
                }

                // --- 4. Real Router-to-CPE ICMP RTT (probes permanent-ARP / idle routers and measures latency) ---
                if ($resolvedIp !== '' && (($arpReachable || $isOnline || $connType === 'pppoe') || $needsPingVerify)) {
                    $pingCacheKey = "mk_sub_ping:{$subscriber->id}";
                    $cachedPing = \Illuminate\Support\Facades\Cache::get($pingCacheKey);
                    $ignoreStaleOkCache = is_array($cachedPing) && !empty($cachedPing['ok']) && ($hookOffline || $nwStatusStr === 'down' || $arpL2Dead);
                    if (is_array($cachedPing) && !$ignoreStaleOkCache) {
                        $pingMs = (int) ($cachedPing['ms'] ?? 0);
                        $pingOk = !empty($cachedPing['ok']);
                        if ($needsPingVerify && $pingOk) {
                            $arpReachable = true;
                        }
                    } else {
                        try {
                            $pingRes = $this->client->query(
                                (new Query('/ping'))
                                    ->equal('address', $resolvedIp)
                                    ->equal('count', '1')
                                    ->equal('interval', '200ms')
                            )->read();
                            $loss = (int) ($pingRes[0]['packet-loss'] ?? 100);
                            if ($loss === 0) {
                                $pingOk = true;
                                $rttRaw = (string) ($pingRes[0]['avg-rtt'] ?? $pingRes[0]['time'] ?? '');
                                if (preg_match('/(\d+)\s*ms/i', $rttRaw, $m)) {
                                    $pingMs = max(1, (int) $m[1]);
                                } elseif (preg_match('/(\d+)\s*us/i', $rttRaw, $m)) {
                                    $pingMs = 1;
                                } else {
                                    $pingMs = 1;
                                }
                                if ($needsPingVerify) {
                                    $arpReachable = true;
                                }
                            } else {
                                $pingMs = 0;
                                $pingOk = false;
                            }
                            \Illuminate\Support\Facades\Cache::put(
                                $pingCacheKey,
                                ['ok' => $pingOk, 'ms' => $pingMs],
                                now()->addSeconds(5)
                            );
                        } catch (\Throwable $e) {
                            $pingMs = 0;
                        }
                    }
                }

                // --- 5. Final anti-flap online determination for non-PPPoE (Static / DHCP / Wireless CPE) ---
                if (!$isOnline && $connType !== 'pppoe') {
                    $nowTs = microtime(true);
                    $liveUlCacheKey = "mk_live_ul:{$subscriber->id}";
                    $prevTr = \Illuminate\Support\Facades\Cache::get($liveUlCacheKey);
                    $prevUlBytes = (is_array($prevTr) && isset($prevTr['bytes'])) ? (int) $prevTr['bytes'] : null;
                    $prevUlTs = (is_array($prevTr) && isset($prevTr['ts'])) ? (float) $prevTr['ts'] : 0.0;
                    \Illuminate\Support\Facades\Cache::put(
                        $liveUlCacheKey,
                        ['bytes' => $sessionUlBytes, 'ts' => $nowTs],
                        now()->addSeconds(120)
                    );

                    $arpForNoise = [
                        'dynamic' => !$hasStaticArpOnly,
                        'complete' => !$arpL2Dead && $arpReachable,
                        'status' => $arpL2Dead ? 'failed' : ($arpReachable ? 'reachable' : ''),
                    ];
                    $downBoundaryTs = $hookOffline ? (float) ($hookState['ts'] ?? 0) : 0.0;
                    $cpeUploadActive = self::hasGenuineStaticCpeUpload(
                        $arpForNoise,
                        $nwStatusStr,
                        $currentUlBps,
                        $prevUlBytes,
                        $sessionUlBytes,
                        $prevUlTs,
                        $downBoundaryTs,
                        $nowTs
                    );

                    $isOnline = self::evaluateStaticLiveSpeedOnline(
                        $arpReachable,
                        $arpL2Dead,
                        $pingOk,
                        $nwStatusStr,
                        $hookOffline,
                        $currentDlBps,
                        $currentUlBps,
                        $cpeUploadActive
                    );
                }

            } catch (\Exception $e) {
                Log::warning("Mikrotik live speed query error for {$subscriber->username}: " . $e->getMessage());
            }
        }

        return [
            'status'          => $isOnline ? 'online' : 'offline',
            // Provisioned line speed (what the subscriber's connection can do)
            'download_mbps'   => $lineDl,
            'upload_mbps'     => $lineUl,
            // Current real-time traffic
            'current_download' => $currentDl,
            'current_upload'   => $currentUl,
            'current_download_bps' => $currentDlBps,
            'current_upload_bps'   => $currentUlBps,
            'session_download_bytes' => $sessionDlBytes,
            'session_upload_bytes'   => $sessionUlBytes,
            'per_session_counter'    => (!$foundQueue && ($connType === 'pppoe' || $connType === 'hotspot')),
            'counter_source'         => $sessionCounterSource,
            'arp_l2_dead'            => $arpL2Dead,
            'mikrotik_connected'     => $mkConnected,
            'found_queue'            => $foundQueue,
            'connection_type'        => (string) ($subscriber->connection_type ?: 'static'),
            'ping_ms'         => $pingMs,
            'max_download'    => $maxDl,
            'max_upload'      => $maxUl,
            'subscriber_name' => $subscriber->full_name ?? $subscriber->username,
            'static_ip'       => $resolvedIp ?: ($subscriber->static_ip ?: 'Dynamic'),
            'mikrotik_queue'  => $subscriber->mikrotik_queue ?: 'Auto',
            'utilization_percent' => min(100, round(($currentDlBps / max(1, $lineDl * 1000000)) * 100, 1)),
        ];
    }

    /**
     * Fetch real PPPoE session bytes-in (upload) and bytes-out (download) for a subscriber.
     * Returns ['download_bytes' => int, 'upload_bytes' => int] or null if not connected/found.
     */
    public function getSubscriberSessionBytes(Subscriber $subscriber): ?array
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return null;
        }

        try {
            $username = $subscriber->pppoe_username ?? $subscriber->username;
            $query = (new Query('/ppp/active/print'))->where('name', $username);
            $sessions = $this->client->query($query)->read();

            if (!empty($sessions)) {
                $session = $sessions[0];
                // bytes-in  = bytes the client sent TO the router   = client's upload
                // bytes-out = bytes the router sent TO the client   = client's download
                return [
                    'download_bytes' => (int)($session['bytes-out'] ?? 0),
                    'upload_bytes'   => (int)($session['bytes-in']  ?? 0),
                ];
            }
        } catch (\Exception $e) {
            Log::warning("PPPoE session byte fetch failed for {$subscriber->username}: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Helper to auto-connect to the subscriber's assigned router if not already connected
     */
    public function setupConnectionForSubscriber(Subscriber $subscriber): bool
    {
        $targetRouterId = $subscriber->mikrotik_id;

        if ($this->isConnected() && $this->router) {
            if (!empty($targetRouterId) && (string)$this->router->id === (string)$targetRouterId) {
                return true; // Already connected to correct router
            }
            if (empty($targetRouterId) && $this->router->is_active) {
                return true; // Connected to default active router
            }
        }

        $router = MikrotikRouter::getActiveOnlineRouter($targetRouterId);
        if (!$router) {
            Log::warning("Subscriber {$subscriber->username} (ID {$subscriber->id}) has no active online Mikrotik Router available.");
            return false;
        }

        if ((string)$subscriber->mikrotik_id !== (string)$router->id) {
            $subscriber->mikrotik_id = $router->id;
            try { $subscriber->saveQuietly(); } catch (\Exception $e) {}
        }

        return $this->connect($router);
    }

    /**
     * Get traffic bulk for the UI
     */
    public function getTrafficBulk($ip, $user, $pass, int $port = 8728, int $timeout = 5)
    {
        $downKey = 'mk_router_down:' . md5($ip . ':' . $port);
        if (!app()->runningUnitTests() && Cache::has($downKey)) {
            return ['success' => false, 'circuit_open' => true, 'message' => "Router {$ip}:{$port} temporarily backed off after recent timeout."];
        }

        try {
            $client = new Client([
                'host' => $ip,
                'user' => $user,
                'pass' => $pass,
                'port' => $port,
                'timeout' => min(max(2, $timeout), 4),
            ]);

            $query = (new Query('/interface/print'))
                ->equal('.proplist', 'name,type,running,rx-byte,tx-byte');
            $interfaces = $client->query($query)->read();

            $traffic = [];
            $ifaceBytes = [];
            $runningPppoe = [];
            foreach ($interfaces as $iface) {
                if (isset($iface['name'])) {
                    $name = $iface['name'];
                    $rxByte = (int)($iface['rx-byte'] ?? 0);
                    $txByte = (int)($iface['tx-byte'] ?? 0);
                    $ifaceBytes[$name] = ['rx' => $rxByte, 'tx' => $txByte];
                    $isPppoeIface = (($iface['type'] ?? '') === 'pppoe-in');
                    if ($isPppoeIface) {
                        $traffic[$name] = [
                            'rx' => 0,
                            'tx' => 0,
                            'total_upload_bytes' => $rxByte,
                            'total_download_bytes' => $txByte,
                            'per_session_counter' => true,
                            'is_dynamic' => true,
                            'counter_source' => 'iface:' . $name,
                        ];
                        if (($iface['running'] ?? 'false') === 'true') {
                            $runningPppoe[] = $name;
                        }
                    }
                }
            }

            // Batch monitor-traffic in a single call for active PPPoE interfaces only (avoids N sequential timeouts)
            if (!empty($runningPppoe)) {
                try {
                    $monList = $client->query(
                        (new Query('/interface/monitor-traffic'))
                            ->equal('interface', implode(',', $runningPppoe))
                            ->equal('once', '')
                    )->read();
                    foreach ($monList as $mon) {
                        $name = $mon['name'] ?? null;
                        if ($name && isset($traffic[$name])) {
                            $traffic[$name]['rx'] = (int)($mon['rx-bits-per-second'] ?? 0);
                            $traffic[$name]['tx'] = (int)($mon['tx-bits-per-second'] ?? 0);
                        }
                    }
                } catch (\Exception $e) {
                    // Non-fatal: simple queue and byte totals still populate below
                }
            }
            
            // Fetch Simple Queue traffic
            $queueQuery = (new Query('/queue/simple/print'))
                ->equal('.proplist', 'name,rate,bytes,target,dynamic,disabled,invalid');
            $queues = $client->query($queueQuery)->read();
            $traffic = self::indexSimpleQueuesIntoTraffic($queues, $traffic, true);
            
            $online = [];
            $pppSessions = [];
            $activePppoeQuery = (new Query('/ppp/active/print'))
                ->equal('.proplist', 'name,address,caller-id,uptime');
            $activePppoe = $client->query($activePppoeQuery)->read();
            foreach ($activePppoe as $session) {
                if (isset($session['name'])) {
                    $name = (string) $session['name'];
                    $online[$name] = true;
                    $addr = (string) ($session['address'] ?? '');
                    if ($addr !== '') {
                        $online[$addr] = true;
                    }
                    $uptimeStr = (string) ($session['uptime'] ?? '');
                    $pppSessions[$name] = [
                        'address' => $addr,
                        'caller_id' => (string) ($session['caller-id'] ?? ''),
                        'uptime' => $uptimeStr,
                        'uptime_sec' => self::parseRouterOsUptimeSec($uptimeStr),
                    ];
                }
            }

            $hotspotSessions = [];
            try {
                $hsQuery = (new Query('/ip/hotspot/active/print'))
                    ->equal('.proplist', 'user,address,mac-address,uptime');
                foreach ($client->query($hsQuery)->read() as $hs) {
                    $u = (string) ($hs['user'] ?? '');
                    if ($u !== '') {
                        $online[$u] = true;
                        $addr = (string) ($hs['address'] ?? '');
                        if ($addr !== '') {
                            $online[$addr] = true;
                        }
                        $uptimeStr = (string) ($hs['uptime'] ?? '');
                        $hotspotSessions[$u] = [
                            'address' => $addr,
                            'mac' => (string) ($hs['mac-address'] ?? ''),
                            'uptime' => $uptimeStr,
                            'uptime_sec' => self::parseRouterOsUptimeSec($uptimeStr),
                        ];
                    }
                }
            } catch (\Throwable $e) {
                // Hotspot server may not be configured
            }

            $arpMeta = [];
            $arpOnline = [];
            try {
                $arpQuery = (new Query('/ip/arp/print'))
                    ->equal('.proplist', 'address,mac-address,complete,status,dynamic,invalid,disabled');
                $arps = $client->query($arpQuery)->read();
                foreach ($arps as $arp) {
                    $addr = trim((string) ($arp['address'] ?? ''));
                    if ($addr === '') {
                        continue;
                    }
                    $arpStatus = strtolower((string) ($arp['status'] ?? ''));
                    $isDynamic = ($arp['dynamic'] ?? 'true') === 'true' || ($arp['dynamic'] ?? true) === true;
                    $isComplete = ($arp['complete'] ?? 'false') === 'true' || ($arp['complete'] ?? false) === true;
                    $isDisabled = ($arp['disabled'] ?? 'false') === 'true';
                    $isInvalid = ($arp['invalid'] ?? 'false') === 'true';

                    $arpMeta[$addr] = [
                        'dynamic' => $isDynamic,
                        'complete' => $isComplete,
                        'status' => $arpStatus,
                        'disabled' => $isDisabled,
                        'invalid' => $isInvalid,
                        'mac' => strtoupper(trim((string) ($arp['mac-address'] ?? ''))),
                    ];

                    // Only dynamic reachable/delay (or v6 untyped) ARPs prove recent L2 activity; exclude stale/probe/failed/incomplete
                    if (!$isDisabled && !$isInvalid && $isComplete && $isDynamic && !in_array($arpStatus, ['failed', 'incomplete', 'stale', 'probe'], true)) {
                        $online[$addr] = true;
                        $arpOnline[$addr] = true;
                    }
                }
            } catch (\Exception $e) {
                // Non-fatal: large ARP tables can time out; PPPoE active & queue traffic still succeed
            }

            $routerClockOffsetSec = 0;
            try {
                $clk = $client->query((new Query('/system/clock/print'))->equal('.proplist', 'date,time'))->read();
                if (!empty($clk[0]['date']) && !empty($clk[0]['time'])) {
                    $rTs = self::parseRouterOsSince(trim($clk[0]['date'] . ' ' . $clk[0]['time']));
                    if ($rTs !== null) {
                        $routerClockOffsetSec = time() - $rTs;
                    }
                }
            } catch (\Throwable $e) {
                // Assume 0 offset if clock unavailable
            }

            $netwatch = [];
            try {
                $nwRows = $client->query(
                    (new Query('/tool/netwatch/print'))
                        ->equal('.proplist', 'host,status,since,comment,disabled')
                )->read();
                foreach ($nwRows as $nw) {
                    if (($nw['disabled'] ?? 'false') === 'true') {
                        continue;
                    }
                    $host = trim((string) ($nw['host'] ?? ''));
                    if ($host === '') {
                        continue;
                    }
                    $nwStatus = strtolower(trim((string) ($nw['status'] ?? 'unknown')));
                    $sinceRaw = (string) ($nw['since'] ?? '');
                    $rawTs = self::parseRouterOsSince($sinceRaw);
                    $adjustedTs = $rawTs !== null ? ($rawTs + $routerClockOffsetSec) : null;
                    $netwatch[$host] = [
                        'status' => $nwStatus,
                        'since' => $sinceRaw,
                        'since_ts' => $adjustedTs,
                        'comment' => (string) ($nw['comment'] ?? ''),
                    ];
                    if ($nwStatus === 'up') {
                        $online[$host] = true;
                    } elseif ($nwStatus === 'down' && isset($arpOnline[$host])) {
                        // RouterOS dynamic ARP lingers 30-120s after unplug; Netwatch ICMP 'down' invalidates stale ARP presence
                        unset($online[$host]);
                    }
                }
            } catch (\Throwable $e) {
                // Non-fatal if user permissions omit /tool/netwatch read
            }

            $payload = [
                'success' => true,
                'traffic' => $traffic,
                'online' => $online,
                'ppp_sessions' => $pppSessions,
                'hotspot_sessions' => $hotspotSessions,
                'arp_meta' => $arpMeta,
                'netwatch' => $netwatch,
                'fetched_at' => microtime(true),
            ];

            if (!app()->runningUnitTests()) {
                Cache::put(self::bulkSnapshotCacheKey((string) $ip, $port), $payload, now()->addSeconds(120));
                Cache::put(self::bulkLiveCacheKey((string) $ip, $port), $payload, now()->addSeconds(3));
            }

            return $payload;
        } catch (\Exception $e) {
            if (!app()->runningUnitTests()) {
                Cache::put($downKey, 1, now()->addSeconds(55));
            }
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public static function bulkSnapshotCacheKey(string $ip, int $port = 8728): string
    {
        return 'mk_bulk_snapshot:' . md5($ip . ':' . $port);
    }

    public static function bulkLiveCacheKey(string $ip, int $port = 8728): string
    {
        return 'mk_bulk_live:' . md5($ip . ':' . $port);
    }

    public static function getCachedBulkSnapshot(MikrotikRouter $router): ?array
    {
        $key = self::bulkSnapshotCacheKey((string) $router->ip_address, (int) ($router->port ?: 8728));
        $snap = Cache::get($key);
        return is_array($snap) && !empty($snap['success']) ? $snap : null;
    }

    /**
     * Index enabled Simple Queues by queue name and target IP without 0 Mbps oscillation.
     */
    public static function indexSimpleQueuesIntoTraffic(array $queues, array $traffic = [], bool $preserveIface = false): array
    {
        foreach ($queues as $q) {
            $queueData = self::parseSimpleQueueTrafficEntry($q);
            if ($queueData === null) {
                continue;
            }
            $qName = (string) $q['name'];

            if (!isset($traffic[$qName])) {
                $traffic[$qName] = $queueData;
            } elseif (!$preserveIface || !str_starts_with((string) ($traffic[$qName]['counter_source'] ?? ''), 'iface:')) {
                if (self::shouldPreferIpQueueEntry($traffic[$qName], $queueData)) {
                    $traffic[$qName] = $queueData;
                }
            }

            if (isset($q['target'])) {
                foreach (explode(',', (string) $q['target']) as $tip) {
                    $ip = trim(explode('/', trim($tip))[0]);
                    if ($ip === '') {
                        continue;
                    }
                    if (self::shouldPreferIpQueueEntry($traffic[$ip] ?? null, $queueData)) {
                        $traffic[$ip] = $queueData;
                    }
                }
            }
        }

        return $traffic;
    }

    /**
     * Normalize an enabled/valid RouterOS Simple Queue row into a traffic entry.
     */
    public static function parseSimpleQueueTrafficEntry(array $q): ?array
    {
        if (($q['disabled'] ?? 'false') === 'true' || ($q['invalid'] ?? 'false') === 'true') {
            return null;
        }
        if (!isset($q['name'], $q['rate'], $q['bytes'])) {
            return null;
        }
        $rateParts = explode('/', (string) $q['rate']);
        $byteParts = explode('/', (string) $q['bytes']);
        if (count($rateParts) !== 2 || count($byteParts) !== 2) {
            return null;
        }

        $qName = (string) $q['name'];
        $qLower = strtolower($qName);
        $isDynamic = ($q['dynamic'] ?? 'false') === 'true';
        $isPerSessionDynamic = $isDynamic && (
            str_starts_with($qLower, '<pppoe-')
            || str_starts_with($qLower, '<hs-')
            || str_starts_with($qLower, '<hotspot-')
        );

        return [
            'rx' => max(0, (int) $rateParts[0]),
            'tx' => max(0, (int) $rateParts[1]),
            'total_upload_bytes' => max(0, (int) $byteParts[0]),
            'total_download_bytes' => max(0, (int) $byteParts[1]),
            'per_session_counter' => $isPerSessionDynamic,
            'is_dynamic' => $isDynamic,
            'counter_source' => 'queue:' . $qName,
        ];
    }

    /**
     * Deterministic IP-keyed Simple Queue preference so idle 0 Mbps transitions never flip queues.
     */
    public static function shouldPreferIpQueueEntry(?array $existing, array $candidate): bool
    {
        if ($existing === null) {
            return true;
        }

        $existingDynamic = !empty($existing['is_dynamic']);
        $candidateDynamic = !empty($candidate['is_dynamic']);
        $existingActive = (($existing['total_upload_bytes'] ?? 0) + ($existing['total_download_bytes'] ?? 0) + ($existing['rx'] ?? 0) + ($existing['tx'] ?? 0)) > 0;
        $candidateActive = (($candidate['total_upload_bytes'] ?? 0) + ($candidate['total_download_bytes'] ?? 0) + ($candidate['rx'] ?? 0) + ($candidate['tx'] ?? 0)) > 0;

        // Replace an unused 0/0 placeholder queue with an active queue
        if (!$existingActive && $candidateActive) {
            return true;
        }
        if ($existingActive && !$candidateActive) {
            return false;
        }

        // Prefer static queue over dynamic PPPoE queue for IP-keyed fallback (PPPoE matches <pppoe-user> by name first)
        if ($existingDynamic && !$candidateDynamic) {
            return true;
        }
        if (!$existingDynamic && $candidateDynamic) {
            return false;
        }

        // Keep the first matching queue in RouterOS order to prevent 0 Mbps <-> active oscillation
        return false;
    }

    public static function resolveSubscriberTrafficEntry(Subscriber $sub, array $trafficData): ?array
    {
        if (empty($trafficData)) {
            return null;
        }

        $connType = strtolower(trim((string) ($sub->connection_type ?? '')));
        $queueName = trim((string) ($sub->mikrotik_queue ?? ''));
        $username = trim((string) ($sub->pppoe_username ?: $sub->username));
        $rawLogin = trim((string) ($sub->username ?? ''));
        $staticIp = trim((string) ($sub->static_ip ?? ''));
        $publicIp = trim((string) ($sub->public_ip ?? ''));

        $candidates = [];
        // For PPPoE subscribers, prefer the per-session <pppoe-*> counter first so cron & live UI never clash with static queues
        if ($connType === 'pppoe' && $username !== '') {
            $candidates[] = '<pppoe-' . $username . '>';
            if ($rawLogin !== '' && $rawLogin !== $username) {
                $candidates[] = '<pppoe-' . $rawLogin . '>';
            }
            $candidates[] = '<' . $username . '>';
        }
        if ($queueName !== '') {
            $candidates[] = $queueName;
        }
        if ($username !== '') {
            $candidates[] = $username;
            $candidates[] = 'queue_' . $username;
            $candidates[] = '<' . $username . '>';
            $candidates[] = '<pppoe-' . $username . '>';
        }
        if ($staticIp !== '') {
            $candidates[] = $staticIp;
        }
        if ($publicIp !== '') {
            $candidates[] = $publicIp;
        }

        foreach (array_values(array_unique($candidates)) as $key) {
            if (isset($trafficData[$key]) && is_array($trafficData[$key])) {
                return $trafficData[$key];
            }
        }

        return null;
    }

    /**
     * Determine whether upstream simple-queue counters represent real CPE traffic rather than
     * router-side ICMP-unreachable / ARP-failed noise (~234-936 B) on disconnected Static IPs.
     */
    public static function hasGenuineStaticCpeUpload(
        ?array $arp,
        ?string $nwStatus,
        int $uploadBps,
        ?int $prevUploadBytes,
        int $curUploadBytes,
        float $prevSnapshotTs = 0.0,
        float $downBoundaryTs = 0.0,
        float $nowTs = 0.0
    ): bool {
        $arpL2Dead = is_array($arp)
            && !empty($arp['dynamic'])
            && (empty($arp['complete']) || in_array(strtolower((string) ($arp['status'] ?? '')), ['failed', 'incomplete'], true));

        if ($arpL2Dead && $nwStatus !== 'up') {
            return false;
        }

        if ($downBoundaryTs > 0.0) {
            $evalNow = $nowTs > 0.0 ? $nowTs : microtime(true);
            // RouterOS rolling queue rate & dynamic ARP linger briefly after disconnect; do not treat
            // decaying rate or pre-disconnect upload deltas as new online activity right after a down event.
            if (($evalNow - $downBoundaryTs) < 30.0) {
                return false;
            }
            if ($prevSnapshotTs <= ($downBoundaryTs + 15.0)) {
                $prevUploadBytes = null;
            }
        }

        $ulDelta = ($prevUploadBytes !== null && $curUploadBytes > $prevUploadBytes)
            ? ($curUploadBytes - $prevUploadBytes)
            : 0;

        if ($nwStatus === 'down' || $nwStatus === null) {
            return $uploadBps >= 2048 || $ulDelta >= 1536;
        }

        return $uploadBps > 0 || $ulDelta > 64;
    }

    /**
     * Decide whether a non-PPPoE (Static/DHCP/Wireless CPE) subscriber is online during
     * live-speed polling without letting RouterOS ARP/probe noise flip offline routers online.
     */
    public static function evaluateStaticLiveSpeedOnline(
        bool $arpReachable,
        bool $arpL2Dead,
        bool $pingOk,
        ?string $nwStatus,
        bool $hookOffline,
        int $downloadBps,
        int $uploadBps,
        bool $cpeUploadActive = false
    ): bool {
        if ($pingOk) {
            return true;
        }
        if ($arpL2Dead && $nwStatus !== 'up') {
            return false;
        }

        $genuineTraffic = $cpeUploadActive
            || $uploadBps >= 8192
            || ($downloadBps >= 12000 && $uploadBps >= 2048);

        if ($hookOffline || $nwStatus === 'down') {
            return $genuineTraffic && !$arpL2Dead;
        }

        if ($arpReachable) {
            return true;
        }

        return $genuineTraffic;
    }

    public static function isSubscriberOnlineFromBulk(Subscriber $sub, ?array $bulk, $openSession = null, bool $trackUploadBytes = false): bool
    {
        if (strtolower((string) $sub->status) !== 'active') {
            return false;
        }

        $fetchedAt = (float) ($bulk['fetched_at'] ?? 0);
        $hookState = Cache::get("mk_hook_state:{$sub->id}");
        if (is_array($hookState) && isset($hookState['ts'], $hookState['online']) && (float) $hookState['ts'] > $fetchedAt) {
            return (bool) $hookState['online'];
        }

        if (!$bulk || empty($bulk['success'])) {
            return $openSession !== null;
        }

        $pppoeUser = trim((string) ($sub->pppoe_username ?: $sub->username));
        $staticIp = trim((string) ($sub->static_ip ?? ''));
        $publicIp = trim((string) ($sub->public_ip ?? ''));
        $targetIp = $staticIp !== '' ? $staticIp : $publicIp;
        $onlineMap = $bulk['online'] ?? [];

        if (
            !empty($bulk['ppp_sessions'][$pppoeUser])
            || !empty($bulk['hotspot_sessions'][$pppoeUser])
            || ($pppoeUser !== '' && !empty($onlineMap[$pppoeUser]))
        ) {
            return true;
        }

        $tr = self::resolveSubscriberTrafficEntry($sub, $bulk['traffic'] ?? []);
        $arp = $targetIp !== '' ? ($bulk['arp_meta'][$targetIp] ?? null) : null;
        $nw = $targetIp !== '' ? ($bulk['netwatch'][$targetIp] ?? null) : null;
        $nwStatus = $nw['status'] ?? null;
        $nwSinceTs = isset($nw['since_ts']) ? (int) $nw['since_ts'] : null;

        $hookOffline = is_array($hookState)
            && array_key_exists('online', $hookState)
            && $hookState['online'] === false
            && !($nwStatus === 'up' && $nwSinceTs !== null && $nwSinceTs > ((float) ($hookState['ts'] ?? 0) + 1));

        $sessStartTs = ($openSession !== null && !empty($openSession->start_time))
            ? strtotime((string) $openSession->start_time)
            : null;
        $nwClosedOrPostSessionDown = ($nwStatus === 'down')
            && ($openSession === null || ($nwSinceTs !== null && $sessStartTs !== null && $nwSinceTs > $sessStartTs));

        $downBoundaryTs = max(
            $hookOffline ? (float) ($hookState['ts'] ?? 0) : 0.0,
            ($nwClosedOrPostSessionDown && $nwSinceTs !== null) ? (float) $nwSinceTs : 0.0
        );
        $evalNowTs = $fetchedAt > 0.0 ? $fetchedAt : (float) now()->format('U.u');

        $uploadBps = $tr ? (int) ($tr['rx'] ?? 0) : 0;
        $curUlBytes = ($tr && isset($tr['total_upload_bytes'])) ? (int) $tr['total_upload_bytes'] : 0;
        $prevUlBytes = null;
        $prevUlTs = 0.0;
        if ($trackUploadBytes && $tr && isset($tr['total_upload_bytes'])) {
            $liveUlKey = "mk_live_ul_bytes:{$sub->id}";
            $cachedPrev = Cache::get($liveUlKey);
            if (is_array($cachedPrev)) {
                $prevUlBytes = isset($cachedPrev['bytes']) ? (int) $cachedPrev['bytes'] : null;
                $prevUlTs = (float) ($cachedPrev['ts'] ?? 0);
            } elseif (is_numeric($cachedPrev)) {
                $prevUlBytes = (int) $cachedPrev;
            }
            Cache::put($liveUlKey, ['bytes' => $curUlBytes, 'ts' => $evalNowTs], now()->addMinutes(15));
        }

        if ($tr && self::hasGenuineStaticCpeUpload($arp, $nwStatus, $uploadBps, $prevUlBytes, $curUlBytes, $prevUlTs, $downBoundaryTs, $evalNowTs)) {
            if ($trackUploadBytes) {
                Cache::put("mk_ul_active:{$sub->id}", 1, now()->addSeconds(90));
            }
            return true;
        }

        // When zero CPE upload is observed, explicit offline webhook or post-session/closed-session Netwatch 'down'
        // must override aging RouterOS dynamic ARP entries left in $onlineMap.
        if ($hookOffline || $nwClosedOrPostSessionDown) {
            return false;
        }

        if ($nwStatus === 'down' && $openSession === null) {
            return false;
        }

        if (
            ($staticIp !== '' && !empty($onlineMap[$staticIp]))
            || ($publicIp !== '' && !empty($onlineMap[$publicIp]))
        ) {
            return true;
        }

        if ($openSession !== null) {
            return true;
        }

        if (Cache::has("mk_ul_active:{$sub->id}")) {
            if ($nwStatus !== 'down' || ($nwSinceTs !== null && $nwSinceTs < (time() - 120))) {
                return true;
            }
        }

        return false;
    }

    public static function parseRouterOsUptimeSec(?string $uptime): int
    {
        $raw = strtolower(trim((string) $uptime));
        if ($raw === '') {
            return 0;
        }
        $secs = 0;
        if (preg_match('/(\d+)w/', $raw, $m)) {
            $secs += (int) $m[1] * 7 * 86400;
        }
        if (preg_match('/(\d+)d/', $raw, $m)) {
            $secs += (int) $m[1] * 86400;
        }
        if (preg_match('/(\d+)h/', $raw, $m)) {
            $secs += (int) $m[1] * 3600;
        }
        if (preg_match('/(\d+)m/', $raw, $m)) {
            $secs += (int) $m[1] * 60;
        }
        if (preg_match('/(\d+)s/', $raw, $m)) {
            $secs += (int) $m[1];
        }
        if (preg_match('/(\d{1,2}):(\d{2}):(\d{2})/', $raw, $m)) {
            $secs += ((int) $m[1] * 3600) + ((int) $m[2] * 60) + (int) $m[3];
        }
        return max(0, $secs);
    }

    public static function parseRouterOsSince(?string $since): ?int
    {
        $raw = trim((string) $since);
        if ($raw === '') {
            return null;
        }
        try {
            if (preg_match('/^([a-z]{3})\/(\d{1,2})\/(\d{4})\s+(\d{2}:\d{2}:\d{2})$/i', $raw, $m)) {
                return \Carbon\Carbon::createFromFormat('M/d/Y H:i:s', ucfirst(strtolower($m[1])) . "/{$m[2]}/{$m[3]} {$m[4]}")->timestamp;
            }
            if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $raw)) {
                return \Carbon\Carbon::parse(today()->toDateString() . ' ' . $raw)->timestamp;
            }
            return \Carbon\Carbon::parse($raw)->timestamp;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function probeBatchHostReachability(string $ip, string $user, string $pass, int $port, array $targetIps): array
    {
        $results = [];
        $uniqueIps = array_values(array_unique(array_filter(array_map('trim', $targetIps))));
        if (empty($uniqueIps)) {
            return $results;
        }

        try {
            $client = new Client([
                'host' => $ip,
                'user' => $user,
                'pass' => $pass,
                'port' => $port,
                'timeout' => 4,
            ]);
            foreach ($uniqueIps as $targetIp) {
                try {
                    $pingRes = $client->query(
                        (new Query('/ping'))
                            ->equal('address', $targetIp)
                            ->equal('count', '1')
                            ->equal('interval', '150ms')
                    )->read();
                    $loss = (int) ($pingRes[0]['packet-loss'] ?? 100);
                    $results[$targetIp] = ($loss === 0);
                } catch (\Throwable $e) {
                    $results[$targetIp] = false;
                }
            }
        } catch (\Throwable $e) {
            // Leave unprobed
        }

        return $results;
    }

    public function syncSubscriberNetwatch($router, iterable $activeStaticSubs, string $hookBaseUrl, string $hookSecret): int
    {
        if (!$router || empty($router->ip_address) || empty($hookBaseUrl) || empty($hookSecret)) {
            return 0;
        }

        $wantedBySub = [];
        foreach ($activeStaticSubs as $sub) {
            $hostIp = trim((string) ($sub->static_ip ?: ($sub->public_ip ?: '')));
            if ($hostIp === '' || !filter_var($hostIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                continue;
            }
            $wantedBySub[(int) $sub->id] = $hostIp;
        }

        $changes = 0;
        try {
            $client = new Client([
                'host' => $router->ip_address,
                'user' => $router->username,
                'pass' => $router->password,
                'port' => (int) ($router->port ?: 8728),
                'timeout' => 4,
            ]);
            $existingRows = $client->query(
                (new Query('/tool/netwatch/print'))
                    ->equal('.proplist', '.id,host,comment,up-script,down-script,interval,timeout')
            )->read();

            $bySub = [];
            foreach ($existingRows as $row) {
                $cmt = (string) ($row['comment'] ?? '');
                if (preg_match('/^ABSNET_SUB:(\d+)$/', $cmt, $m)) {
                    $sid = (int) $m[1];
                    $bySub[$sid] = $row;
                }
            }

            foreach ($bySub as $sid => $row) {
                if (!isset($wantedBySub[$sid]) && !empty($row['.id'])) {
                    $client->query((new Query('/tool/netwatch/remove'))->equal('.id', $row['.id']))->read();
                    $changes++;
                }
            }

            $base = rtrim($hookBaseUrl, '/');
            foreach ($wantedBySub as $sid => $hostIp) {
                $comment = "ABSNET_SUB:{$sid}";
                $upUrl = "{$base}/api/mikrotik/session-hook?token={$hookSecret}&sub={$sid}&state=up&ip={$hostIp}";
                $downUrl = "{$base}/api/mikrotik/session-hook?token={$hookSecret}&sub={$sid}&state=down&ip={$hostIp}";
                $upScript = '/tool/fetch check-certificate=no http-method=get url="' . $upUrl . '" keep-result=no';
                $downScript = '/tool/fetch check-certificate=no http-method=get url="' . $downUrl . '" keep-result=no';

                $cur = $bySub[$sid] ?? null;
                if (!$cur) {
                    $client->query(
                        (new Query('/tool/netwatch/add'))
                            ->equal('host', $hostIp)
                            ->equal('interval', '00:00:15')
                            ->equal('timeout', '00:00:01')
                            ->equal('comment', $comment)
                            ->equal('up-script', $upScript)
                            ->equal('down-script', $downScript)
                    )->read();
                    $changes++;
                } elseif (
                    trim((string) ($cur['host'] ?? '')) !== $hostIp
                    || trim((string) ($cur['up-script'] ?? '')) !== $upScript
                    || trim((string) ($cur['down-script'] ?? '')) !== $downScript
                ) {
                    $client->query(
                        (new Query('/tool/netwatch/set'))
                            ->equal('.id', $cur['.id'])
                            ->equal('host', $hostIp)
                            ->equal('interval', '00:00:15')
                            ->equal('timeout', '00:00:01')
                            ->equal('up-script', $upScript)
                            ->equal('down-script', $downScript)
                    )->read();
                    $changes++;
                }
            }
        } catch (\Throwable $e) {
            // Non-fatal: poll fallback still handles all routers cleanly
        }

        return $changes;
    }

    /**
     * Get real-time traffic for a specific subscriber based on connection type
     */
    public function getSubscriberTraffic(Subscriber $subscriber)
    {
        if (!$this->setupConnectionForSubscriber($subscriber)) {
            return ['success' => false, 'rx' => 0, 'tx' => 0];
        }

        try {
            $username = $subscriber->pppoe_username ?? $subscriber->username;
            $connType = strtolower($subscriber->connection_type ?? 'pppoe');
            $clientDownload = 0;
            $clientUpload = 0;

            if ($connType === 'pppoe') {
                // For PPPoE, interface name is typically the dynamic interface name, usually <pppoe-username>
                $query = (new Query('/interface/print'))->where('type', 'pppoe-in')->where('name', '<pppoe-'.$username.'>');
                $interfaces = $this->client->query($query)->read();
                
                // If not found, try exact username match in case it's named without prefix
                if (empty($interfaces)) {
                    $query = (new Query('/interface/print'))->where('type', 'pppoe-in')->where('name', $username);
                    $interfaces = $this->client->query($query)->read();
                }
                
                if (!empty($interfaces)) {
                    $ifaceName = $interfaces[0]['name'];
                    $monitorQuery = (new Query('/interface/monitor-traffic'))
                        ->equal('interface', $ifaceName)
                        ->equal('once', '');
                    $mon = $this->client->query($monitorQuery)->read();
                    if (!empty($mon)) {
                        // Router RX = Client TX (Upload)
                        // Router TX = Client RX (Download)
                        $clientUpload = (int)($mon[0]['rx-bits-per-second'] ?? 0);
                        $clientDownload = (int)($mon[0]['tx-bits-per-second'] ?? 0);
                        // Fetch session details
                        $sessionUptime = null;
                        $sessionCallerId = null;
                        $activeQuery = (new Query('/ppp/active/print'))->where('name', $username);
                        $activeSession = $this->client->query($activeQuery)->read();
                        if (!empty($activeSession)) {
                            $sessionUptime = $activeSession[0]['uptime'] ?? null;
                            $sessionCallerId = $activeSession[0]['caller-id'] ?? null;
                        }

                        return [
                            'success' => true, 
                            'rx' => $clientDownload, 
                            'tx' => $clientUpload,
                            'total_download_bytes' => (int) ($interfaces[0]['tx-byte'] ?? 0),
                            'total_upload_bytes' => (int) ($interfaces[0]['rx-byte'] ?? 0),
                            'per_session_counter' => true,
                            'counter_source' => 'iface:' . $ifaceName,
                            'uptime' => $sessionUptime,
                            'caller_id' => $sessionCallerId
                        ];
                    }
                }
                return ['success' => false, 'message' => 'Not online'];
            } else {
                // Use the exact same enabled/valid queue selection & target IP scoring as getTrafficBulk()
                $allQueues = $this->client->query(
                    (new Query('/queue/simple/print'))
                        ->equal('.proplist', 'name,rate,bytes,target,dynamic,disabled,invalid')
                )->read();

                $queueTraffic = self::indexSimpleQueuesIntoTraffic($allQueues);
                $matched = self::resolveSubscriberTrafficEntry($subscriber, $queueTraffic);
                if ($matched !== null) {
                    $clientUpload = (int) ($matched['rx'] ?? 0);
                    $clientDownload = (int) ($matched['tx'] ?? 0);
                    $totalUploadBytes = (int) ($matched['total_upload_bytes'] ?? 0);
                    $totalDownloadBytes = (int) ($matched['total_download_bytes'] ?? 0);
                    $isPerSessionQueue = !empty($matched['per_session_counter']);
                    $counterSource = (string) ($matched['counter_source'] ?? '');

                    $sessionUptime = null;
                    $sessionCallerId = null;
                    if ($connType === 'hotspot') {
                        $activeQuery = (new Query('/ip/hotspot/active/print'))->where('user', $username);
                        $activeSession = $this->client->query($activeQuery)->read();
                        if (!empty($activeSession)) {
                            $sessionUptime = $activeSession[0]['uptime'] ?? null;
                            $sessionCallerId = $activeSession[0]['mac-address'] ?? null;
                        }
                    }

                    $netwatchUp = null;
                    $netwatchSinceTs = null;
                    $arpSingle = null;
                    $cpeUploadActive = false;
                    if ($connType !== 'hotspot') {
                                $nowTs = (float) now()->format('U.u');
                                $trUlKey = "mk_tr_ul:{$subscriber->id}";
                                $prevTrRaw = Cache::get($trUlKey);
                                $prevTrUl = is_array($prevTrRaw) ? (isset($prevTrRaw['bytes']) ? (int) $prevTrRaw['bytes'] : null) : (is_numeric($prevTrRaw) ? (int) $prevTrRaw : null);
                                $prevTrTs = is_array($prevTrRaw) ? (float) ($prevTrRaw['ts'] ?? 0) : 0.0;
                                Cache::put($trUlKey, ['bytes' => $totalUploadBytes, 'ts' => $nowTs], now()->addMinutes(15));

                                $ipTarget = trim((string) (!empty($subscriber->static_ip) ? $subscriber->static_ip : ($subscriber->public_ip ?? '')));
                                if ($ipTarget !== '') {
                                    try {
                                        $nwRows = $this->client->query(
                                            (new Query('/tool/netwatch/print'))
                                                ->where('host', $ipTarget)
                                                ->equal('.proplist', 'host,status,since,disabled')
                                        )->read();
                                        foreach ($nwRows as $nw) {
                                            if (($nw['disabled'] ?? 'false') === 'true') {
                                                continue;
                                            }
                                            $nwSt = strtolower(trim((string) ($nw['status'] ?? '')));
                                            if ($nwSt === 'up') {
                                                $netwatchUp = true;
                                                $rawTs = self::parseRouterOsSince((string) ($nw['since'] ?? ''));
                                                if ($rawTs !== null) {
                                                    try {
                                                        $clk = $this->client->query((new Query('/system/clock/print')))->read();
                                                        if (!empty($clk[0]['date']) && !empty($clk[0]['time'])) {
                                                            $rTs = self::parseRouterOsSince(trim($clk[0]['date'] . ' ' . $clk[0]['time']));
                                                            if ($rTs !== null) {
                                                                $netwatchSinceTs = $rawTs + (time() - $rTs);
                                                            }
                                                        }
                                                    } catch (\Throwable $e) {
                                                        $netwatchSinceTs = $rawTs;
                                                    }
                                                }
                                            } elseif ($nwSt === 'down') {
                                                $netwatchUp = false;
                                            }
                                        }
                                    } catch (\Throwable $e) {
                                        // Ignore if netwatch unavailable
                                    }

                                    try {
                                        $arpRows = $this->client->query(
                                            (new Query('/ip/arp/print'))
                                                ->where('address', $ipTarget)
                                                ->equal('.proplist', 'address,complete,status,dynamic,invalid,disabled')
                                        )->read();
                                        if (!empty($arpRows[0])) {
                                            $ar = $arpRows[0];
                                            $arpSingle = [
                                                'dynamic' => ($ar['dynamic'] ?? 'true') === 'true' || ($ar['dynamic'] ?? true) === true,
                                                'complete' => ($ar['complete'] ?? 'false') === 'true' || ($ar['complete'] ?? false) === true,
                                                'status' => strtolower((string) ($ar['status'] ?? '')),
                                            ];
                                        }
                                    } catch (\Throwable $e) {
                                        // Non-fatal if ARP lookup fails
                                    }
                                }

                                $hookState = Cache::get("mk_hook_state:{$subscriber->id}");
                                $hookOffline = is_array($hookState)
                                    && array_key_exists('online', $hookState)
                                    && $hookState['online'] === false
                                    && !($netwatchUp === true && $netwatchSinceTs !== null && $netwatchSinceTs > ((float) ($hookState['ts'] ?? 0) + 1));

                                $nwStatusStr = $netwatchUp === true ? 'up' : ($netwatchUp === false ? 'down' : null);
                                $downBoundaryTs = $hookOffline ? (float) ($hookState['ts'] ?? 0) : 0.0;
                                $cpeUploadActive = self::hasGenuineStaticCpeUpload(
                                    $arpSingle,
                                    $nwStatusStr,
                                    $clientUpload,
                                    $prevTrUl,
                                    $totalUploadBytes,
                                    $prevTrTs,
                                    $downBoundaryTs,
                                    $nowTs
                                );

                                if (!$cpeUploadActive && ($netwatchUp === false || $hookOffline)) {
                                    return [
                                        'success' => false,
                                        'message' => 'Not online',
                                        'rx' => 0,
                                        'tx' => 0,
                                    ];
                                }
                            }

                            return [
                                'success' => true, 
                                'rx' => $clientDownload, 
                                'tx' => $clientUpload,
                                'total_download_bytes' => $totalDownloadBytes,
                                'total_upload_bytes' => $totalUploadBytes,
                                'per_session_counter' => $isPerSessionQueue,
                                'counter_source' => $counterSource,
                                'uptime' => $sessionUptime,
                                'caller_id' => $sessionCallerId,
                                'cpe_upload_active' => $cpeUploadActive,
                                'netwatch_up' => $netwatchUp,
                                'netwatch_since_ts' => $netwatchSinceTs,
                            ];
                }
                return ['success' => false, 'message' => 'Queue not found'];
            }
        } catch (\Exception $e) {
            Log::error("Failed to get traffic for {$subscriber->username}: " . $e->getMessage());
            return ['success' => false, 'rx' => 0, 'tx' => 0];
        }
    }

    /**
     * Backup Router Configuration to an .rsc text file.
     * Supports RouterOS v6 & v7, polling for export completion and falling back to cURL FTP
     * when the export exceeds RouterOS API's 4KB /file/get limit.
     */
    public function backupConfiguration(MikrotikRouter $router): ?string
    {
        $this->lastError = null;

        if (!$this->isConnected() && !$this->connect($router)) {
            $this->lastError = "Unable to connect to {$router->name} ({$router->ip_address}:{$router->port}). Ensure router is online and API is enabled.";
            return null;
        }

        $filename = 'nets_backup_' . date('Ymd_His');
        $rscFilename = $filename . '.rsc';
        $scriptName = 'nets_bak_' . date('His');
        $scriptId = null;
        $fileId = null;

        try {
            // 1. Remove any leftover script with the same name by .id
            $existingScripts = (array) $this->client->query(
                (new Query('/system/script/print'))->where('name', $scriptName)
            )->read();
            foreach ($existingScripts as $s) {
                if (isset($s['.id'])) {
                    $this->client->query((new Query('/system/script/remove'))->equal('.id', $s['.id']))->read();
                }
            }

            // 2. Add script to generate the .rsc export file
            $this->client->query(
                (new Query('/system/script/add'))
                    ->equal('name', $scriptName)
                    ->equal('source', "/export file={$filename}")
            )->read();

            $addedScripts = (array) $this->client->query(
                (new Query('/system/script/print'))->where('name', $scriptName)
            )->read();
            $scriptId = $addedScripts[0]['.id'] ?? null;

            if (!$scriptId) {
                $this->lastError = "Failed to create export script on {$router->name}.";
                return null;
            }

            // 3. Run the script by .id
            $this->client->query(
                (new Query('/system/script/run'))->equal('.id', $scriptId)
            )->read();

            // 4. Poll /file/print up to 10s until the .rsc file exists and size stabilizes
            $reportedSize = 0;
            $prevSize = -1;
            for ($attempt = 0; $attempt < 10; $attempt++) {
                sleep(1);
                $files = (array) $this->client->query(
                    (new Query('/file/print'))->where('name', $rscFilename)
                )->read();
                if (!empty($files[0]['.id'])) {
                    $fileId = $files[0]['.id'];
                    $reportedSize = (int) ($files[0]['size'] ?? 0);
                    if ($reportedSize > 0 && $reportedSize === $prevSize) {
                        break;
                    }
                    $prevSize = $reportedSize;
                }
            }

            if (!$fileId) {
                $this->lastError = "Router {$router->name} did not generate {$rscFilename}. Check router user permissions (needs write/sensitive/read).";
                Log::error($this->lastError);
                return null;
            }

            $contents = '';

            // 5a. Try RouterOS API /file/get (works for exports <= 4095 bytes)
            if ($reportedSize <= 4095) {
                $contentsQuery = (new Query('/file/get'))
                    ->equal('.id', $fileId)
                    ->equal('value-name', 'contents');
                $rawResponse = $this->client->query($contentsQuery)->read(false);
                foreach ((array) $rawResponse as $raw) {
                    if (is_string($raw) && strpos($raw, '=ret=') === 0) {
                        $contents .= substr($raw, 5);
                    }
                }
                if ($contents === '') {
                    $detail = (array) $this->client->query(
                        (new Query('/file/print'))->where('.id', $fileId)
                    )->read();
                    $contents = (string) ($detail[0]['contents'] ?? '');
                }
            }

            // 5b. Fallback to cURL FTP for exports > 4KB (or if API /file/get returned empty)
            if (($contents === '' || ($reportedSize > 0 && strlen($contents) < $reportedSize)) && function_exists('curl_init')) {
                $ftpUrl = "ftp://{$router->ip_address}/{$rscFilename}";
                $ch = curl_init($ftpUrl);
                curl_setopt_array($ch, [
                    CURLOPT_USERPWD => "{$router->username}:{$router->password}",
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT => 20,
                    CURLOPT_FTP_USE_EPSV => false,
                ]);
                $ftpData = curl_exec($ch);
                $curlErr = curl_error($ch);
                curl_close($ch);

                if ($ftpData !== false && strlen($ftpData) > 0) {
                    $contents = $ftpData;
                } elseif ($contents === '') {
                    $this->lastError = "Export is {$reportedSize} bytes (exceeds RouterOS 4KB API limit) and FTP download failed: {$curlErr}. Enable IP -> Services -> FTP on {$router->name}.";
                    Log::error($this->lastError);
                    return null;
                }
            }

            if ($contents === '') {
                $this->lastError = "Backup file {$rscFilename} was created on {$router->name} ({$reportedSize} bytes) but contents could not be retrieved.";
                Log::error($this->lastError);
                return null;
            }

            $dir = public_path('uploads/backups');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $localPath = "uploads/backups/{$rscFilename}";
            file_put_contents(public_path($localPath), $contents);

            return $localPath;
        } catch (\Exception $e) {
            $this->lastError = "Backup failed for {$router->name}: " . $e->getMessage();
            Log::error($this->lastError);
            return null;
        } finally {
            // Always clean up temporary script and .rsc file on the router
            try {
                if ($scriptId) {
                    $this->client->query((new Query('/system/script/remove'))->equal('.id', $scriptId))->read();
                }
                if ($fileId) {
                    $this->client->query((new Query('/file/remove'))->equal('.id', $fileId))->read();
                }
            } catch (\Throwable $cleanupEx) {
                // ignore cleanup errors
            }
        }
    }

    /**
     * Discover live subscriber MAC address via active sessions, DHCP leases, ARP table, Hotspot, and PPP secrets
     */
    public function discoverSubscriberMac(?string $ip = null, ?string $pppoeUsername = null): ?string
    {
        if (!$this->isConnected()) {
            return null;
        }

        try {
            $extractMac = function($raw) {
                if (!empty($raw) && preg_match('/([0-9A-Fa-f]{2}[:-]){5}([0-9A-Fa-f]{2})/', $raw, $matches)) {
                    return strtoupper(str_replace('-', ':', $matches[0]));
                }
                return null;
            };

            // 1. Check PPP Active Sessions (/ppp/active/print)
            if (!empty($pppoeUsername)) {
                $query = (new Query('/ppp/active/print'))->where('name', $pppoeUsername);
                $active = $this->client->query($query)->read();
                if (!empty($active)) {
                    foreach ($active as $act) {
                        $found = $extractMac($act['caller-id'] ?? '');
                        if ($found) return $found;
                    }
                }
            }

            if (!empty($ip)) {
                $query = (new Query('/ppp/active/print'))->where('address', $ip);
                $active = $this->client->query($query)->read();
                if (!empty($active)) {
                    foreach ($active as $act) {
                        $found = $extractMac($act['caller-id'] ?? '');
                        if ($found) return $found;
                    }
                }
            }

            // 2. Check DHCP Leases (/ip/dhcp-server/lease/print)
            if (!empty($ip)) {
                $allLeases = $this->client->query(new Query('/ip/dhcp-server/lease/print'))->read();
                if (!empty($allLeases)) {
                    foreach ($allLeases as $l) {
                        $lIp = $l['address'] ?? ($l['active-address'] ?? '');
                        if ($lIp === $ip) {
                            $found = $extractMac($l['mac-address'] ?? ($l['active-mac-address'] ?? ''));
                            if ($found) return $found;
                        }
                    }
                }
            }

            // 3. Check ARP Table (/ip/arp/print)
            if (!empty($ip)) {
                $allArp = $this->client->query(new Query('/ip/arp/print'))->read();
                if (!empty($allArp)) {
                    foreach ($allArp as $a) {
                        if (isset($a['address']) && $a['address'] === $ip) {
                            $found = $extractMac($a['mac-address'] ?? '');
                            if ($found) return $found;
                        }
                    }
                }
            }

            // 4. Check Hotspot Active Hosts (/ip/hotspot/active/print)
            if (!empty($pppoeUsername)) {
                $allHs = $this->client->query(new Query('/ip/hotspot/active/print'))->read();
                if (!empty($allHs)) {
                    foreach ($allHs as $h) {
                        if (isset($h['user']) && $h['user'] === $pppoeUsername) {
                            $found = $extractMac($h['mac-address'] ?? '');
                            if ($found) return $found;
                        }
                    }
                }
            }

            // 5. Check PPP Secrets (/ppp/secret/print)
            if (!empty($pppoeUsername)) {
                $allSecrets = $this->client->query(new Query('/ppp/secret/print'))->read();
                if (!empty($allSecrets)) {
                    foreach ($allSecrets as $s) {
                        if (isset($s['name']) && $s['name'] === $pppoeUsername) {
                            $found = $extractMac($s['caller-id'] ?? '');
                            if ($found) return $found;
                        }
                    }
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error("Failed to discover MAC: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch a valid MikroTik MRTG queue graph GIF for a subscriber, rejecting
     * RouterOS error pixel GIFs (e.g. "ERROR: - Invalid id" which is ~118x17).
     */
    public function fetchQueueGraphImage(MikrotikRouter $router, Subscriber $sub, string $type): ?string
    {
        if (!in_array($type, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
            $type = 'daily';
        }

        $candidates = array_values(array_unique(array_filter([
            $sub->mikrotik_queue,
            $sub->pppoe_username ? '<pppoe-' . $sub->pppoe_username . '>' : null,
            $sub->pppoe_username ? 'queue_' . $sub->pppoe_username : null,
            $sub->pppoe_username,
            $sub->username,
        ])));

        foreach ($candidates as $queueName) {
            $url = "http://{$router->ip_address}/graphs/queue/" . rawurlencode($queueName) . "/{$type}.gif";
            try {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 2,
                    CURLOPT_TIMEOUT => 3,
                ]);
                $img = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($httpCode !== 200 || empty($img)) {
                    continue;
                }
                if (stripos($img, 'ERROR:') !== false || stripos($img, 'Invalid') !== false) {
                    continue;
                }
                // Real MikroTik MRTG graphs are ~500x170; "ERROR: - Invalid id" is a 118x17 GIF
                $info = @getimagesizefromstring($img);
                if (!$info || ($info[1] ?? 0) < 60) {
                    continue;
                }

                return $img;
            } catch (\Throwable $e) {
                continue;
            }
        }

        return null;
    }
}
