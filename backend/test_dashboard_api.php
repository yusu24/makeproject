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
echo "Logged in. Tenant ID: $tenantId\n";

$headers = [
    'Authorization' => "Bearer $token",
    'X-Tenant-ID' => $tenantId,
    'Accept' => 'application/json',
];

echo "\n--- Summary (Today) ---\n";
$res = Http::withHeaders($headers)->get("$baseUrl/retail/reports/summary?range=today");
echo "Status: " . $res->status() . "\n";
echo "Body: " . $res->body() . "\n";

echo "\n--- Low Stock ---\n";
$res = Http::withHeaders($headers)->get("$baseUrl/retail/products/low-stock");
echo "Status: " . $res->status() . "\n";
echo "Body: " . $res->body() . "\n";

echo "\n--- Recent Sales ---\n";
$res = Http::withHeaders($headers)->get("$baseUrl/retail/sales/recent");
echo "Status: " . $res->status() . "\n";
echo "Body: " . $res->body() . "\n";
