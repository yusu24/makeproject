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
            User::updateOrCreate(
                ['email' => 'needleproject240696@gmail.com'],
                [
                    'name' => 'Super Admin',
                    'password' => Hash::make('Aku242904@'),
                    'role' => 'super_admin',
                    'email_verified_at' => now(),
                ]
            );
        } catch (\Exception $e) {
            echo "Error seeding Admin: " . $e->getMessage() . "\n";
        }
    }
}
