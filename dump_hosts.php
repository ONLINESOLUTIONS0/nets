<?php
$c = file_get_contents('http://103.136.37.130:7557/devices/?query=%7B%22_deviceId._SerialNumber%22%3A%22HWTC93220D2E%22%7D');
$d = json_decode($c, true);
if (!empty($d)) {
    print_r($d[0]['InternetGatewayDevice']['LANDevice']['1']['Hosts']['Host']);
}
