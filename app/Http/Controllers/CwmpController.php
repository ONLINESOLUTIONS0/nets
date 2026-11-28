<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AcsDevice;
use Illuminate\Support\Facades\DB;

class CwmpController extends Controller
{
    /**
     * Handle incoming CWMP (TR-069) SOAP requests
     */
    public function handle(Request $request)
    {
        if ($request->isMethod('GET')) {
            return response("ACS Server is Running! Please use HTTP POST for TR-069 communication.", 200)
                   ->header('Content-Type', 'text/plain');
        }

        $xmlPayload = $request->getContent();
        $ip = $request->ip();

        // 1. Log the incoming request
        $logId = DB::table('acs_logs')->insertGetId([
            'request' => $xmlPayload,
            'date' => now(),
        ]);

        try {
            if (!$xmlPayload || trim($xmlPayload) === '') {
                // Empty POST -> ACS can send commands now
                return $this->processPendingTasks($ip, $logId);
            }

            $cleanXml = str_ireplace(['soap-env:', 'cwmp:', 'soapenv:'], '', $xmlPayload);
            $xml = @simplexml_load_string($cleanXml);

            if ($xml !== false && isset($xml->Body)) {
                
                // Handle Inform
                if (isset($xml->Body->Inform)) {
                    $deviceId = $xml->Body->Inform->DeviceId;
                    $serialNumber = (string) $deviceId->SerialNumber;
                    
                    if ($serialNumber) {
                        $device = AcsDevice::firstOrCreate(
                            ['serial_number' => $serialNumber],
                            [
                                'manufacturer' => (string) $deviceId->Manufacturer,
                                'model_name' => (string) $deviceId->ProductClass,
                                'status' => 'online',
                                'ip_address' => $ip,
                            ]
                        );
                        
                        $device->update(['last_inform' => now(), 'status' => 'online', 'ip_address' => $ip]);
                        DB::table('acs_logs')->where('id', $logId)->update(['device_id' => $device->id]);

                        $responseXml = '<?xml version="1.0" encoding="UTF-8"?><soap-env:Envelope xmlns:soap-enc="http://schemas.xmlsoap.org/soap/encoding/" xmlns:soap-env="http://schemas.xmlsoap.org/soap/envelope/" xmlns:cwmp="urn:dslforum-org:cwmp-1-0"><soap-env:Header><cwmp:ID soap-env:mustUnderstand="1">1</cwmp:ID></soap-env:Header><soap-env:Body><cwmp:InformResponse><MaxEnvelopes>1</MaxEnvelopes></cwmp:InformResponse></soap-env:Body></soap-env:Envelope>';
                        return response($responseXml, 200)->header('Content-Type', 'text/xml');
                    }
                }
                
                // Handle Responses (SetParameterValuesResponse, etc)
                // Mark active task as completed
                $device = AcsDevice::where('ip_address', $ip)->latest('last_inform')->first();
                if ($device) {
                    DB::table('acs_tasks')
                        ->where('device_id', $device->id)
                        ->where('status', 'processing')
                        ->update(['status' => 'completed', 'updated_at' => now()]);
                        
                    // Check if there are more tasks
                    return $this->processPendingTasks($ip, $logId);
                }
            }
        } catch (\Exception $e) {
            \Log::error("CWMP Parse Error: " . $e->getMessage());
        }

        return response('', 204);
    }

    private function processPendingTasks($ip, $logId)
    {
        $device = AcsDevice::where('ip_address', $ip)->latest('last_inform')->first();
        if (!$device) return response('', 204);

        $task = DB::table('acs_tasks')
            ->where('device_id', $device->id)
            ->where('status', 'pending')
            ->orderBy('id', 'asc')
            ->first();

        if (!$task) {
            // No tasks left, end session
            return response('', 204);
        }

        // Mark as processing
        DB::table('acs_tasks')->where('id', $task->id)->update(['status' => 'processing', 'updated_at' => now()]);

        $xml = '';
        if ($task->command === 'ChangeWiFi') {
            $payload = json_decode($task->value, true);
            $ssid = $payload['ssid'] ?? 'NewWiFi';
            $pass = $payload['password'] ?? 'password123';
            
            // Standard TR-069 WiFi Data Model
            $xml = $this->buildSetParameterValues([
                'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.SSID' => ['type' => 'string', 'value' => $ssid],
                'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.KeyPassphrase' => ['type' => 'string', 'value' => $pass]
            ]);
        } 
        elseif ($task->command === 'UpdatePPPoE') {
            $payload = json_decode($task->value, true);
            $user = $payload['username'] ?? 'user';
            $pass = $payload['password'] ?? 'pass';
            
            $xml = $this->buildSetParameterValues([
                'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.Username' => ['type' => 'string', 'value' => $user],
                'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.Password' => ['type' => 'string', 'value' => $pass]
            ]);
        }
        elseif ($task->command === 'Reboot') {
            $xml = '<?xml version="1.0" encoding="UTF-8"?><soap-env:Envelope xmlns:soap-env="http://schemas.xmlsoap.org/soap/envelope/" xmlns:cwmp="urn:dslforum-org:cwmp-1-0"><soap-env:Header><cwmp:ID soap-env:mustUnderstand="1">2</cwmp:ID></soap-env:Header><soap-env:Body><cwmp:Reboot><CommandKey></CommandKey></cwmp:Reboot></soap-env:Body></soap-env:Envelope>';
        }
        elseif ($task->command === 'FactoryReset') {
            $xml = '<?xml version="1.0" encoding="UTF-8"?><soap-env:Envelope xmlns:soap-env="http://schemas.xmlsoap.org/soap/envelope/" xmlns:cwmp="urn:dslforum-org:cwmp-1-0"><soap-env:Header><cwmp:ID soap-env:mustUnderstand="1">3</cwmp:ID></soap-env:Header><soap-env:Body><cwmp:FactoryReset/></soap-env:Body></soap-env:Envelope>';
        }
        elseif ($task->command === 'FirmwareUpgrade') {
            $payload = json_decode($task->value, true);
            $url = htmlspecialchars($payload['url'] ?? '');
            
            $xml = '<?xml version="1.0" encoding="UTF-8"?>
<soap-env:Envelope xmlns:soap-env="http://schemas.xmlsoap.org/soap/envelope/" xmlns:cwmp="urn:dslforum-org:cwmp-1-0">
  <soap-env:Header><cwmp:ID soap-env:mustUnderstand="1">4</cwmp:ID></soap-env:Header>
  <soap-env:Body>
    <cwmp:Download>
      <CommandKey>upgrade</CommandKey>
      <FileType>1 Firmware Upgrade Image</FileType>
      <URL>' . $url . '</URL>
      <Username></Username>
      <Password></Password>
      <FileSize>0</FileSize>
      <TargetFileName></TargetFileName>
      <DelaySeconds>0</DelaySeconds>
      <SuccessURL></SuccessURL>
      <FailureURL></FailureURL>
    </cwmp:Download>
  </soap-env:Body>
</soap-env:Envelope>';
        }
        elseif ($task->command === 'ChangeWiFi2G' || $task->command === 'ChangeWiFi5G') {
            $payload = json_decode($task->value, true) ?: [];
            $idx = $payload['idx'] ?? ($task->command === 'ChangeWiFi2G' ? '1' : '5');
            $prefix = "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$idx}.";
            $params = [];
            if (isset($payload['enable'])) {
                $params[$prefix . 'Enable'] = ['type' => 'boolean', 'value' => in_array((string)$payload['enable'], ['1', 'true'], true) ? '1' : '0'];
            }
            if (!empty($payload['ssid'])) {
                $params[$prefix . 'SSID'] = ['type' => 'string', 'value' => $payload['ssid']];
            }
            if (!empty($payload['password'])) {
                $params[$prefix . 'KeyPassphrase'] = ['type' => 'string', 'value' => $payload['password']];
            }
            if (isset($payload['channel'])) {
                $params[$prefix . 'Channel'] = ['type' => 'unsignedInt', 'value' => (string)(int)$payload['channel']];
            }
            if (empty($params)) {
                DB::table('acs_tasks')->where('id', $task->id)->update(['status' => 'completed']);
                return response('', 204);
            }
            $xml = $this->buildSetParameterValues($params);
        }
        elseif ($task->command === 'PingDiagnostics') {
            $payload = json_decode($task->value, true) ?: [];
            $host = $payload['Host'] ?? '8.8.8.8';
            $xml = $this->buildSetParameterValues([
                'InternetGatewayDevice.IPPingDiagnostics.Host' => ['type' => 'string', 'value' => $host],
                'InternetGatewayDevice.IPPingDiagnostics.NumberOfRepetitions' => ['type' => 'unsignedInt', 'value' => '4'],
                'InternetGatewayDevice.IPPingDiagnostics.DiagnosticsState' => ['type' => 'string', 'value' => 'Requested'],
            ]);
        }
        else {
            // Generic fallback, mark completed immediately
            DB::table('acs_tasks')->where('id', $task->id)->update(['status' => 'completed']);
            return response('', 204);
        }

        // Log the response
        DB::table('acs_logs')->where('id', $logId)->update(['response' => $xml, 'device_id' => $device->id]);

        return response($xml, 200)->header('Content-Type', 'text/xml');
    }

    private function buildSetParameterValues($params)
    {
        $parameterList = '';
        foreach ($params as $name => $data) {
            $type = $data['type'];
            $value = htmlspecialchars($data['value']);
            $parameterList .= "<ParameterValueStruct><Name>$name</Name><Value xsi:type=\"xsd:$type\">$value</Value></ParameterValueStruct>";
        }

        return '<?xml version="1.0" encoding="UTF-8"?>
<soap-env:Envelope xmlns:soap-env="http://schemas.xmlsoap.org/soap/envelope/" xmlns:cwmp="urn:dslforum-org:cwmp-1-0" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:xsd="http://www.w3.org/2001/XMLSchema">
  <soap-env:Header><cwmp:ID soap-env:mustUnderstand="1">4</cwmp:ID></soap-env:Header>
  <soap-env:Body>
    <cwmp:SetParameterValues>
      <ParameterList soap-enc:arrayType="cwmp:ParameterValueStruct[' . count($params) . ']" xmlns:soap-enc="http://schemas.xmlsoap.org/soap/encoding/">
        ' . $parameterList . '
      </ParameterList>
      <ParameterKey>update</ParameterKey>
    </cwmp:SetParameterValues>
  </soap-env:Body>
</soap-env:Envelope>';
    }
}
