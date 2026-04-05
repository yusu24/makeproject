@extends('admin.layout')

@section('content')
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h1 class="text-2xl font-bold text-gray-900">Manage Tenants</h1>
        <a href="{{ route('admin.tenants.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded font-bold transition">
            Add New Tenant
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-center">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-sm font-medium text-gray-500 uppercase tracking-wider">Tenant Name</th>
                    <th class="px-6 py-3 text-sm font-medium text-gray-500 uppercase tracking-wider">Category</th>
                    <th class="px-6 py-3 text-sm font-medium text-gray-500 uppercase tracking-wider">Owner</th>
                    <th class="px-6 py-3 text-sm font-medium text-gray-500 uppercase tracking-wider">Plan</th>
                    <th class="px-6 py-3 text-sm font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-sm font-medium text-gray-500 uppercase tracking-wider text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($tenants as $tenant)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-bold text-gray-900">{{ $tenant->name }}</div>
                        <div class="text-xs text-gray-400">ID: {{ $tenant->id }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 py-1 text-xs font-semibold rounded bg-gray-100 text-gray-800 capitalize">
                            {{ $tenant->category }}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ $tenant->owner->name }}</div>
                        <div class="text-xs text-gray-400">{{ $tenant->owner->email }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900 font-semibold">{{ $tenant->subscriptionPlan->name }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if($tenant->status === 'active')
                            <span class="px-2 py-1 text-xs font-semibold rounded bg-green-100 text-green-800">Active</span>
                        @elseif($tenant->status === 'suspended')
                            <span class="px-2 py-1 text-xs font-semibold rounded bg-red-100 text-red-800">Suspended</span>
                        @else
                            <span class="px-2 py-1 text-xs font-semibold rounded bg-gray-100 text-gray-800 capitalize">{{ $tenant->status }}</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('admin.tenants.edit', $tenant) }}" class="text-blue-600 hover:text-blue-900">Edit</a>
                            <form action="{{ route('admin.tenants.destroy', $tenant) }}" method="POST" onsubmit="return confirm('Delete this tenant?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
