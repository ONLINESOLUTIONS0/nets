<?php
$c = file_get_contents('http://103.136.37.130:7557/devices/?query=%7B%22_deviceId._SerialNumber%22%3A%22HWTC93220D2E%22%7D');
$d = json_decode($c, true);

function searchArray($array, $searchStrs, $prefix = '') {
    foreach($array as $key => $value) {
        $currentPath = $prefix . $key;
        if(is_array($value)) {
            if (isset($value['_value'])) {
                foreach ($searchStrs as $searchStr) {
                    if (stripos($currentPath, $searchStr) !== false || stripos((string)$value['_value'], $searchStr) !== false) {
                        if (stripos($currentPath, 'CUST_TONE') === false && stripos($currentPath, 'Stats') === false && stripos($currentPath, 'PortMapping') === false) {
                            echo "$currentPath = {$value['_value']}\n";
                        }
                        break;
                    }
                }
            } else {
                searchArray($value, $searchStrs, $currentPath . '.');
            }
        }
    }
}

if (!empty($d)) {
    echo "Searching for Block/Security related nodes:\n";
    searchArray($d[0], ['Security', 'Filter', 'Block']);
}
