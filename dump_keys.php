<?php
$c = file_get_contents('http://103.136.37.130:7557/devices/?query=%7B%22_deviceId._SerialNumber%22%3A%22HWTC93220D2E%22%7D');
$d = json_decode($c, true);

$f = fopen('keys.txt', 'w');
function fa($a, $p='') {
    global $f;
    foreach($a as $k => $v) {
        if(is_array($v)) {
            if(isset($v['_value'])) {
                fwrite($f, "$p$k\n");
            } else {
                fa($v, "$p$k.");
            }
        }
    }
}
fa($d[0]);
fclose($f);
