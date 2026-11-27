<?php
$c = file_get_contents('http://103.136.37.130:7557/devices/?query=%7B%22_deviceId._SerialNumber%22%3A%22HWTC93220D2E%22%7D');
$d = json_decode($c, true);

function searchArray($array, $searchStr, $prefix = '') {
    foreach($array as $key => $value) {
        $currentPath = $prefix . $key;
        if(is_array($value)) {
            if (isset($value['_value'])) {
                if (stripos($currentPath, $searchStr) !== false || stripos((string)$value['_value'], $searchStr) !== false) {
                    echo "$currentPath = {$value['_value']}\n";
                }
            } else {
                searchArray($value, $searchStr, $currentPath . '.');
            }
        }
    }
}

if (!empty($d)) {
    echo "Searching for MAC Filter related nodes:\n";
    searchArray($d[0], 'MACAddressControl');
    searchArray($d[0], 'MacFilter');
    searchArray($d[0], 'Filter');
    searchArray($d[0], 'Blacklist');
}
