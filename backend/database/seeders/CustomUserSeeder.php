<?php

namespace Database\Seeders;

use App\Core\Models\SubscriptionPlan;
use App\Core\Models\Tenant;
use App\Core\Models\User;
use App\Core\Models\TenantUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CustomUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = 'needleproject240696@gmail.com';
        $password = 'Aku240696@';

        // 1. Create or Update User
        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Needle User',
                'password' => Hash::make($password),
                'role' => 'account_user', // Ensure they are a regular user for app access
                'email_verified_at' => now(),
            ]
        );

        $this->command->info("User {$email} created/updated.");

        // 2. Get Subscription Plan
        $plan = SubscriptionPlan::firstWhere('name', 'Pro');
        if (!$plan) {
            $this->command->error('Pro plan not found. Please seed plans first.');
            return;
        }

        // 3. Create Retail Tenant for this user
        $tenantName = 'Needle Retail Store';
        $tenant = Tenant::firstOrCreate(
            ['owner_id' => $user->id, 'category' => 'retail'],
            [
                'name' => $tenantName,
                'subscription_plan_id' => $plan->id,
                'started_at' => now(),
                'expired_at' => now()->addDays($plan->duration_days),
                'status' => 'active',
            ]
        );

        $this->command->info("Tenant '{$tenant->name}' assigned to user.");

        // 4. Attach User to Tenant as Owner
        TenantUser::firstOrCreate(
            [
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
            ],
            [
                'role_in_tenant' => 'owner',
            ]
        );

        $this->command->info("User successfully linked to tenant as Owner.");
    }
}
