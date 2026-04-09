<?php

namespace App\Http\Controllers;

use App\Core\Models\User;
use App\Core\Models\Tenant;
use App\Core\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $superAdminEmail = env('SUPER_ADMIN_EMAIL', 'admin@makeproject.com');
        $superAdminPassword = env('SUPER_ADMIN_PASSWORD', 'superadmin123');

        if ($request->email === $superAdminEmail && $request->password === $superAdminPassword) {
            // Create or update super admin dynamically to avoid seeders
            /** @var \App\Core\Models\User $user */
            $user = User::updateOrCreate(
                ['email' => $superAdminEmail],
                [
                    'name' => 'Super Admin',
                    'password' => Hash::make($superAdminPassword),
                    'role' => 'super_admin'
                ]
            );
        } else {
            /** @var \App\Core\Models\User $user */
            $user = User::where('email', $request->email)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                return response()->json([
                    'message' => 'Invalid credentials',
                ], 401);
            }
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user->load('tenants'), // Load tenants for selection
        ]);
    }

    public function user(Request $request)
    {
        return response()->json($request->user()->load('tenants'));
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'business_name' => 'required|string|max:255',
            'category' => 'required|string|in:retail,budidaya,jasa,manufaktur',
        ]);

        return DB::transaction(function () use ($request) {
            /** @var \App\Core\Models\User $user */
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            // Get default subscription plan
            $plan = SubscriptionPlan::where('name', 'Basic')->first() 
                    ?? SubscriptionPlan::first();
            
            if (!$plan) {
                throw new \Exception('Default subscription plan not found. Please run seeders.');
            }

            $tenant = Tenant::create([
                'owner_id' => $user->id,
                'name' => $request->business_name,
                'category' => $request->category,
                'subscription_plan_id' => $plan->id,
                'started_at' => now(),
                'expired_at' => now()->addDays($plan->duration_days),
                'status' => 'active',
            ]);

            // Link user to tenant
            $user->tenants()->attach($tenant->id, ['role_in_tenant' => 'owner']);

            // Load tenants relationship explicitly before returning
            $user->load('tenants');

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => $user,
            ]);
        });
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            // Assuming photo upload is handled later or as a separate URL field
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user->load('tenants')
        ]);
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'Current password does not match'
            ], 400);
        }

        $user->update([
            'password' => Hash::make($request->password)
        ]);

        return response()->json([
            'message' => 'Password updated successfully'
        ]);
    }
}
