@extends('admin.layout')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('admin.tenants.index') }}" class="text-gray-500 hover:text-gray-700">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Add New Tenant</h1>
    </div>

    <div class="bg-white p-8 rounded-lg shadow-sm border border-gray-200">
        <form action="{{ route('admin.tenants.store') }}" method="POST">
            @csrf
            
            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2">Business Name</label>
                <input type="text" name="name" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-500" required>
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2">Owner (User)</label>
                <select name="owner_id" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-500" required>
                    <option value="">Select an owner</option>
                    @foreach($owners as $owner)
                        <option value="{{ $owner->id }}">{{ $owner->name }} ({{ $owner->email }})</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2">Business Category</label>
                <select name="category" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-500" required>
                    <option value="retail">Retail</option>
                    <option value="budidaya">Budidaya</option>
                    <option value="jasa">Jasa</option>
                    <option value="manufaktur">Manufaktur</option>
                </select>
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2">Subscription Plan</label>
                <select name="subscription_plan_id" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-500" required>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-8">
                <label class="block text-gray-700 text-sm font-bold mb-2">Initial Status</label>
                <select name="status" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-500" required>
                    <option value="active">Active</option>
                    <option value="suspended">Suspended</option>
                    <option value="expired">Expired</option>
                </select>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded transition">
                    Save Tenant
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
