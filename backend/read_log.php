<?php
$logPath = __DIR__.'/storage/logs/laravel.log';
if (file_exists($logPath)) {
    $lines = file($logPath);
    $lastLines = array_slice($lines, -100);
    echo implode("", $lastLines);
} else {
    echo "LOG NOT FOUND";
}
