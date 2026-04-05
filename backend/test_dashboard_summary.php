<?php

use Illuminate\Support\Facades\Http;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$email = 'needleproject240696@gmail.com';
$password = 'Aku242904@';
$baseUrl = 'http://localhost:8000/api';

$response = Http::post("$baseUrl/login", [
    'email' => $email,
    'password' => $password,
]);

$data = $response->json();
$token = $data['access_token'];
$tenantId = $data['user']['tenants'][0]['id'];

$headers = [
    'Authorization' => "Bearer $token",
    'X-Tenant-ID' => $tenantId,
    'Accept' => 'application/json',
];

$res = Http::withHeaders($headers)->get("$baseUrl/retail/reports/summary?range=today");
$summary = $res->json();

echo "Total Revenue: " . $summary['total_revenue'] . "\n";
echo "Total Orders: " . $summary['total_orders'] . "\n";
