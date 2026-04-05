<?php

namespace Database\Seeders;

use App\Core\Models\SubscriptionPlan;
use App\Core\Models\Tenant;
use App\Core\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        $plan = SubscriptionPlan::where('name', 'Pro')->first();
        if (!$plan) return;

        $categories = ['budidaya', 'jasa', 'retail', 'manufaktur'];

        foreach ($categories as $category) {
            try {
                // Create Owner for this tenant
                $owner = User::create([
                    'name' => ucfirst($category) . ' Owner',
                    'email' => "owner.{$category}@needle.com", // Unique email per category
                    'password' => Hash::make('password'),
                    'role' => 'account_user',
                    'email_verified_at' => now(),
                ]);

                // Create Tenant
                $tenantData = [
                    'owner_id' => $owner->id,
                    'name' => ucfirst($category) . ' Demo Tenant',
                    'category' => $category,
                    'subscription_plan_id' => $plan->id,
                    'started_at' => now(),
                    'expired_at' => now()->addDays($plan->duration_days),
                    'status' => 'active',
                ];

                if ($category === 'retail') {
                    $tenantData['id'] = '9e54a652-944a-4a21-9860-29368d6d6318';
                }

                $tenant = Tenant::create($tenantData);

                // Assign Owner to Tenant as owner role
                \App\Core\Models\TenantUser::create([
                    'tenant_id' => $tenant->id,
                    'user_id' => $owner->id,
                    'role_in_tenant' => 'owner',
                ]);
            } catch (\Exception $e) {
                echo "Error seeding category {$category}: " . $e->getMessage() . "\n";
                // throw $e; // Optional: rethrow to fail migration if critical
            }
        }
    }
}
