<?php

namespace Database\Seeders;

use App\Core\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Basic',
                'duration_days' => 30,
                'price' => 100000,
                'max_staff' => 5,
                'features_json' => ['basic_report', 'limited_storage'],
            ],
            [
                'name' => 'Pro',
                'duration_days' => 30,
                'price' => 250000,
                'max_staff' => 20,
                'features_json' => ['advanced_report', 'unlimited_storage', 'api_access'],
            ],
            [
                'name' => 'Enterprise',
                'duration_days' => 365,
                'price' => 2500000,
                'max_staff' => 100,
                'features_json' => ['all_features', 'dedicated_support'],
            ],
        ];

        try {
            echo "Starting Seeder Loop...\n";
            foreach ($plans as $plan) {
                echo "Creating plan: " . $plan['name'] . "\n";
                $p = SubscriptionPlan::create($plan);
                echo "Created Plan ID: " . $p->id . "\n";
            }
        } catch (\Exception $e) {
            echo "Error seeding Plans: " . $e->getMessage() . "\n";
        }
    }
}
