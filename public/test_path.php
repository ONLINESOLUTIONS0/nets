<?php
header('Content-Type: text/plain');

$scriptPath = 'F:\\xampp\\htdocs\\nets\\olt_ssh_bridge.py';
$tempFile = tempnam(sys_get_temp_dir(), 'olt_');
file_put_contents($tempFile, json_encode(['commands'=>[]]));

echo "Test 1 (Standard env execution):\n";
$cmd1 = 'python ' . escapeshellarg($scriptPath) . ' ' . escapeshellarg($tempFile) . ' 2>&1';
exec($cmd1, $out1, $status1);
echo "Status: " . $status1 . "\n";
echo "Output: " . implode("\n", $out1) . "\n\n";

echo "Test 2 (Explicit SystemRoot & windir env execution):\n";
putenv('SystemRoot=C:\Windows');
putenv('windir=C:\Windows');
$cmd2 = 'python ' . escapeshellarg($scriptPath) . ' ' . escapeshellarg($tempFile) . ' 2>&1';
exec($cmd2, $out2, $status2);
echo "Status: " . $status2 . "\n";
echo "Output: " . implode("\n", $out2) . "\n\n";

unlink($tempFile);
