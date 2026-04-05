<?php

use App\Modules\Retail\Models\Sale;
use Carbon\Carbon;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Current Server Time: " . Carbon::now() . "\n";
echo "Today (Start): " . Carbon::today() . "\n";

$sales = Sale::withoutGlobalScopes()
    ->with('tenant')
    ->latest()
    ->limit(5)
    ->get();

foreach ($sales as $sale) {
    echo "Sale ID: {$sale->id}\n";
    echo "Invoice: {$sale->invoice_number}\n";
    echo "Tenant ID: {$sale->tenant_id}\n";
    echo "Total: {$sale->total}\n";
    echo "Created At: {$sale->created_at}\n";
    echo "Is Today? " . ($sale->created_at->isToday() ? 'Yes' : 'No') . "\n";
    echo "------------------------\n";
}
