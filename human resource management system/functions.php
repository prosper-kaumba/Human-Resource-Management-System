<?php
// functions.php

// Log actions to a file (or DB) - simple example
function logAction($userId, $action, $details = '') {
    $logFile = __DIR__ . '/app.log';  // logs in the project folder
    $date = date('Y-m-d H:i:s');
    $entry = "[$date] UserID:$userId Action:$action Details:$details" . PHP_EOL;
    file_put_contents($logFile, $entry, FILE_APPEND);
}