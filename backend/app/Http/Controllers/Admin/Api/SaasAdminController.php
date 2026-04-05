<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Core\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SaasAdminController extends Controller
{
    /**
     * Display a listing of super admin users.
     */
    public function index()
    {
        $admins = User::where('role', 'super_admin')->get();
        return response()->json($admins);
    }

    /**
     * Store a newly created super admin user.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        $admin = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'super_admin'
        ]);

        return response()->json(['message' => 'Admin created successfully', 'admin' => $admin], 201);
    }

    /**
     * Update the specified super admin user.
     */
    public function update(Request $request, $id)
    {
        $admin = User::where('role', 'super_admin')->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($admin->id)],
            'password' => 'nullable|string|min:8',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $admin->update($data);

        return response()->json(['message' => 'Admin updated successfully', 'admin' => $admin]);
    }

    /**
     * Remove the specified super admin user.
     */
    public function destroy(Request $request, $id)
    {
        $admin = User::where('role', 'super_admin')->findOrFail($id);
        
        // Prevent deleting the currently authenticated user
        if ($admin->id === $request->user()->id) {
             return response()->json(['message' => 'You cannot delete your own account.'], 403);
        }

        $admin->delete();

        return response()->json(['message' => 'Admin deleted successfully']);
    }
}
