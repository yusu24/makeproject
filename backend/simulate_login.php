<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;

try {
    $email = 'needleproject240696@gmail.com';
    $password = 'Aku242904@';

    $request = Request::create('/api/login', 'POST', [
        'email' => $email,
        'password' => $password
    ]);

    $controller = new AuthController();
    $response = $controller->login($request);

    echo "HTTP STATUS: " . $response->getStatusCode() . "\n";
    echo "CONTENT: " . $response->getContent() . "\n";

} catch (\Exception $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
