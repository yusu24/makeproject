<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Core\Models\User;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Services\SaleService;
use App\Core\Services\TenantService;
use Illuminate\Support\Facades\Auth;

try {
    $user = User::where('email', 'dummy.retail@example.com')->first();
    if (!$user) {
        die("User not found\n");
    }
    Auth::login($user);
    
    $tenant = $user->tenants->first();
    if (!$tenant) {
        die("Tenant not found\n");
    }
    $tenantService = app(TenantService::class);
    $tenantService->setTenant($tenant);
    
    $product = Product::where('tenant_id', $tenant->id)->first();
    if (!$product) {
        // Automatically create a product if none exists
        $category = \App\Modules\Retail\Models\Category::create([
            'tenant_id' => $tenant->id,
            'name' => 'General',
            'slug' => 'general',
            'status' => 'ACTIVE'
        ]);
        $product = Product::create([
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'price' => 15000,
            'cost' => 10000,
            'stock' => 100,
            'status' => 'ACTIVE'
        ]);
        echo "Created test product.\n";
    } else {
        // Ensure stock is sufficient
        if ($product->stock < 1) {
            $product->stock = 100;
            $product->save();
        }
    }
    
    $saleService = app(SaleService::class);
    $saleData = [
        'items' => [
            [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'qty' => 1,
                'price' => $product->price,
            ]
        ],
        'subtotal' => $product->price,
        'tax' => 0,
        'discount' => 0,
        'total' => $product->price,
        'payment_method' => 'Cash',
        'amount_paid' => $product->price,
        'status' => 'COMPLETED'
    ];
    
    $sale = $saleService->processSale($saleData);
    echo "SUCCESS! Sale processed.\nInvoice: " . $sale->invoice_number . "\nStatus: " . $sale->status . "\n";
} catch (Exception $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
}
