<?php

namespace Database\Seeders;

use App\Core\Models\SubscriptionPlan;
use App\Core\Models\Tenant;
use App\Core\Models\User;
use App\Core\Models\TenantUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RetailDummySeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure 'Pro' Plan exists
        $plan = SubscriptionPlan::updateOrCreate(
            ['name' => 'Pro'],
            [
                'price' => 500000,
                'duration_days' => 30,
                'max_staff' => 50,
                'features_json' => ['all_modules', 'support'],
            ]

        );

        // 2. Create Retail Dummy User
        $email = 'dummy.retail@example.com';
        $password = 'password123';
        
        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Budi Retail',
                'password' => Hash::make($password),
                'role' => 'account_user',
                'email_verified_at' => now(),
            ]
        );

        // 3. Create Retail Tenant
        $tenant = Tenant::updateOrCreate(
            ['owner_id' => $user->id, 'category' => 'retail'],
            [
                'name' => 'Toko Budi Sejahtera',
                'subscription_plan_id' => $plan->id,
                'started_at' => now(),
                'expired_at' => now()->addDays(30),
                'status' => 'active',
            ]
        );

        // 4. Link User to Tenant
        TenantUser::updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
            ],
            [
                'role_in_tenant' => 'owner',
            ]
        );

        echo "--------------------------------------------------\n";
        echo "RITEL DUMMY ACCOUNT CREATED SUCCESSFULLY!\n";
        echo "Email: {$email}\n";
        echo "Password: {$password}\n";
        echo "--------------------------------------------------\n";
    }
}
