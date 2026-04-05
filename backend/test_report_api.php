<?php

use Illuminate\Support\Facades\Http;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$email = 'needleproject240696@gmail.com';
$password = 'Aku242904@';
$baseUrl = 'http://localhost:8000/api';

echo "Logging in...\n";
$response = Http::post("$baseUrl/login", [
    'email' => $email,
    'password' => $password,
]);

if ($response->failed()) {
    echo "Login Failed: " . $response->body() . "\n";
    exit(1);
}

$data = $response->json();
$token = $data['access_token'];
$user = $data['user'];

if (empty($user['tenants'])) {
    echo "User has no tenants!\n";
    exit(1);
}

$tenantId = $user['tenants'][0]['id'];
echo "Logged in. Token: " . substr($token, 0, 10) . "...\n";
echo "Tenant ID: $tenantId\n";

echo "Fetching Report Summary...\n";
$reportResponse = Http::withHeaders([
    'Authorization' => "Bearer $token",
    'X-Tenant-ID' => $tenantId,
    'Accept' => 'application/json',
])->get("$baseUrl/retail/reports/summary?range=7days");

echo "Status: " . $reportResponse->status() . "\n";
echo "Body: " . $reportResponse->body() . "\n";
