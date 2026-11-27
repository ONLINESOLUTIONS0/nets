<?php
$ip = '14.102.73.98';
$escapedIp = escapeshellarg($ip);
$osFamily = defined('PHP_OS_FAMILY') ? PHP_OS_FAMILY : PHP_OS;

if (strtolower($osFamily) === 'windows') {
    $countFlag = '-n';
    $timeoutFlag = '-w 1000';
} else {
    $countFlag = '-c';
    $timeoutFlag = '-W 1';
}

$cmd = "ping {$countFlag} 1 {$timeoutFlag} {$escapedIp} 2>&1";
$output = [];
$status = null;
@exec($cmd, $output, $status);

echo json_encode([
    'success' => $status === 0,
    'output' => $output,
    'status' => $status,
    'cmd' => $cmd
]);
