@extends('admin.layout')

@section('content')
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h1 class="text-2xl font-bold text-gray-900">Dashboard Overviews</h1>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                    <i class="fas fa-building fa-lg"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 uppercase font-semibold">Total Tenants</p>
                    <p class="text-2xl font-bold">{{ $stats['total_tenants'] }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                    <i class="fas fa-users fa-lg"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 uppercase font-semibold">Total Users</p>
                    <p class="text-2xl font-bold">{{ $stats['total_users'] }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-indigo-100 text-indigo-600 mr-4">
                    <i class="fas fa-check-circle fa-lg"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 uppercase font-semibold">Active Tenants</p>
                    <p class="text-2xl font-bold">{{ $stats['active_tenants'] }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden mt-8">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900 text-center">Admin Controls</h2>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
            <a href="{{ route('admin.tenants.index') }}" class="flex items-center p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                <div class="mr-4 text-blue-600">
                    <i class="fas fa-list fa-2x"></i>
                </div>
                <div>
                    <h3 class="font-bold">Manage Tenants</h3>
                    <p class="text-sm text-gray-500">View, create, and edit user business accounts</p>
                </div>
            </a>
            <div class="flex items-center p-4 bg-gray-50 rounded-lg cursor-not-allowed opacity-50">
                <div class="mr-4 text-indigo-600">
                    <i class="fas fa-cog fa-2x"></i>
                </div>
                <div>
                    <h3 class="font-bold">System Settings</h3>
                    <p class="text-sm text-gray-500">Global application configurations (Coming Soon)</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
