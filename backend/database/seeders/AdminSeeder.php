<?php

namespace Database\Seeders;

use App\Core\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        try {
            $admins = [
                'needleproject240696@gmail.com',
                'needleproject@gmail.com'
            ];

            foreach ($admins as $email) {
                User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => 'Super Admin',
                        'password' => Hash::make('Password123'),
                        'role' => 'super_admin',
                        'email_verified_at' => now(),
                    ]
                );
            }
        } catch (\Exception $e) {
            echo "Error seeding Admin: " . $e->getMessage() . "\n";
        }
    }
}
