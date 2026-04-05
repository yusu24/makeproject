<?php

namespace Database\Seeders;

use App\Core\Models\Tenant;
use App\Modules\Jasa\Models\JasaBooking;
use App\Modules\Jasa\Models\JasaBookingItem;
use App\Modules\Jasa\Models\JasaServiceCategory;
use App\Modules\Jasa\Models\JasaCustomer;
use App\Modules\Jasa\Models\JasaEmployee;
use App\Modules\Jasa\Models\JasaExpense;
use App\Modules\Jasa\Models\JasaService as ServiceModel;
use App\Modules\Jasa\Models\JasaTransaction;
use App\Modules\Jasa\Models\JasaTransactionItem;
use App\Modules\Jasa\Models\JasaWorkOrder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class JasaOperationalSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('category', 'jasa')->first();
        if (!$tenant) return;

        // 1. Categories & Services
        $categories = [
            'Perawatan Kendaraan' => ['Ganti Oli', 'Tune Up', 'Cuci Steam', 'Service AC'],
            'Perbaikan Elektronik' => ['Service TV', 'Perbaikan Laptop', 'Install Ulang', 'Ganti Baterai'],
            'Layanan Rumah' => ['Cleaning Service', 'Sedot WC', 'Pembasmi Hama', 'Tukang Cat'],
        ];

        foreach ($categories as $catName => $services) {
            $cat = JasaServiceCategory::create([
                'tenant_id' => $tenant->id,
                'name' => $catName,
                'slug' => Str::slug($catName) . '-' . Str::random(4),
                'description' => "Kategori layanan {$catName}",
                'color' => '#' . str_pad(dechex(mt_rand(0, 0xFFFFFF)), 6, '0', STR_PAD_LEFT),
                'is_active' => true,
            ]);

            foreach ($services as $sName) {
                ServiceModel::create([
                    'tenant_id' => $tenant->id,
                    'category_id' => $cat->id,
                    'name' => $sName,
                    'description' => "Deskripsi layanan {$sName}",
                    'price' => rand(50000, 500000),
                    'duration_minutes' => rand(30, 180),
                    'unit' => 'pekerjaan',
                    'is_active' => true,
                ]);
            }
        }

        // 2. Customers
        $customers = [];
        for ($i = 0; $i < 10; $i++) {
            $customers[] = JasaCustomer::create([
                'tenant_id' => $tenant->id,
                'name' => "Customer Jasa " . ($i + 1),
                'phone' => '0812345678' . $i,
                'email' => "customer{$i}@gmail.com",
                'address' => 'Jl. Demo No. ' . rand(1, 100),
            ]);
        }

        // 3. Employees
        $employees = [];
        for ($i = 0; $i < 5; $i++) {
            $employees[] = JasaEmployee::create([
                'tenant_id' => $tenant->id,
                'name' => "Staf Jasa " . ($i + 1),
                'role' => 'technician',
                'phone' => '0899887766' . $i,
                'base_salary' => 3000000,
                'commission_percent' => 10,
                'is_active' => true,
            ]);
        }

        // 4. Bookings & Transactions (Last 30 days)
        $services = ServiceModel::where('tenant_id', $tenant->id)->get();
        for ($i = 0; $i < 30; $i++) {
            $date = now()->subDays(30 - $i);
            
            for ($j = 0; $j < rand(1, 3); $j++) {
                $service = $services->random();
                $customer = collect($customers)->random();
                $employee = collect($employees)->random();
                $refCode = strtoupper(Str::random(6));

                $booking = JasaBooking::create([
                    'tenant_id' => $tenant->id,
                    'customer_id' => $customer->id,
                    'employee_id' => $employee->id,
                    'booking_number' => 'BOK-' . $date->format('Ymd') . '-' . $refCode . $j,
                    'scheduled_at' => $date->copy()->setHour(rand(8, 17)),
                    'status' => 'completed',
                    'notes' => 'Auto seeded booking',
                ]);

                JasaBookingItem::create([
                    'booking_id' => $booking->id,
                    'service_id' => $service->id,
                    'service_name' => $service->name,
                    'price' => $service->price,
                    'quantity' => 1,
                    'subtotal' => $service->price,
                ]);

                $transaction = JasaTransaction::create([
                    'tenant_id' => $tenant->id,
                    'booking_id' => $booking->id,
                    'customer_id' => $customer->id,
                    'invoice_number' => 'INV-' . $date->format('Ymd') . '-' . $refCode . $j,
                    'transaction_date' => $date,
                    'subtotal' => $service->price,
                    'discount_amount' => 0,
                    'tax_amount' => 0,
                    'total_amount' => $service->price,
                    'paid_amount' => $service->price,
                    'payment_status' => 'paid',
                    'payment_method' => 'cash',
                    'status' => 'completed',
                ]);

                JasaTransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'service_id' => $service->id,
                    'description' => $service->name,
                    'price' => $service->price,
                    'quantity' => 1,
                    'discount' => 0,
                    'subtotal' => $service->price,
                ]);

                if (rand(1, 2) === 1) {
                    JasaWorkOrder::create([
                        'tenant_id' => $tenant->id,
                        'transaction_id' => $transaction->id,
                        'customer_id' => $customer->id,
                        'employee_id' => $employee->id,
                        'wo_number' => 'WO-' . $date->format('Ymd') . '-' . $refCode . $j,
                        'title' => 'Pengerjaan ' . $service->name,
                        'description' => 'Instruksi pengerjaan otomatis',
                        'status' => 'completed',
                        'progress_percent' => 100,
                        'completed_at' => $date->copy()->addMinutes(60),
                    ]);
                }
            }

            // Expenses
            JasaExpense::create([
                'tenant_id' => $tenant->id,
                'category' => 'operasional',
                'description' => 'Biaya Listrik & Air Hari ' . ($i + 1),
                'amount' => rand(100000, 500000),
                'expense_date' => $date,
                'payment_method' => 'cash',
            ]);
        }
    }
}
