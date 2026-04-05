<?php
$content = file_get_contents('error_recent_sales.html');
$json = json_decode($content, true);
if ($json) {
    echo "Message: " . ($json['message'] ?? 'No message') . "\n";
    echo "Exception: " . ($json['exception'] ?? 'No exception') . "\n";
    echo "File: " . ($json['file'] ?? 'No file') . "\n";
    echo "Line: " . ($json['line'] ?? 'No line') . "\n";
} else {
    echo "Not JSON: " . substr($content, 0, 500) . "\n";
}
