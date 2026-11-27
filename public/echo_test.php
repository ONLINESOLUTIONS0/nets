<?php
$output = [];
$status = null;
@exec("echo test", $output, $status);
echo json_encode([
    'success' => $status === 0,
    'output' => $output,
    'status' => $status
]);
