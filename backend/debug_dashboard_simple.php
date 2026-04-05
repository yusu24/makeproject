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

echo "Testing Low Stock...\n";
$res = Http::withHeaders($headers)->get("$baseUrl/retail/products/low-stock");
if ($res->failed()) {
    file_put_contents('error_low_stock.html', $res->body());
    echo "Low Stock Failed. Saved to error_low_stock.html\n";
} else {
    echo "Low Stock OK.\n";
}

echo "Testing Recent Sales...\n";
$res = Http::withHeaders($headers)->get("$baseUrl/retail/sales/recent");
if ($res->failed()) {
    file_put_contents('error_recent_sales.html', $res->body());
    echo "Recent Sales Failed. Saved to error_recent_sales.html\n";
} else {
    echo "Recent Sales OK.\n";
}
