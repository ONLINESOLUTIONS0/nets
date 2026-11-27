<?php
$c = file_get_contents('http://103.136.37.130:7557/tasks/?query=%7B%22device%22%3A%22HWTC93220D2E%22%7D');
$tasks = json_decode($c, true);

if (!empty($tasks)) {
    // get latest task
    $latest = array_slice($tasks, -1);
    print_r($latest);
} else {
    echo "No tasks found.\n";
}
