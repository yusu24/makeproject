@extends('admin.layout')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('admin.tenants.index') }}" class="text-gray-500 hover:text-gray-700">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Edit Tenant: {{ $tenant->name }}</h1>
    </div>

    <div class="bg-white p-8 rounded-lg shadow-sm border border-gray-200">
        <form action="{{ route('admin.tenants.update', $tenant) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2">Business Name</label>
                <input type="text" name="name" value="{{ $tenant->name }}" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-500" required>
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2">Owner (User)</label>
                <select name="owner_id" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-500" required>
                    @foreach($owners as $owner)
                        <option value="{{ $owner->id }}" {{ $tenant->owner_id == $owner->id ? 'selected' : '' }}>
                            {{ $owner->name }} ({{ $owner->email }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2">Business Category</label>
                <select name="category" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-500" required>
                    <option value="retail" {{ $tenant->category == 'retail' ? 'selected' : '' }}>Retail</option>
                    <option value="budidaya" {{ $tenant->category == 'budidaya' ? 'selected' : '' }}>Budidaya</option>
                    <option value="jasa" {{ $tenant->category == 'jasa' ? 'selected' : '' }}>Jasa</option>
                    <option value="manufaktur" {{ $tenant->category == 'manufaktur' ? 'selected' : '' }}>Manufaktur</option>
                </select>
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2">Subscription Plan</label>
                <select name="subscription_plan_id" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-500" required>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}" {{ $tenant->subscription_plan_id == $plan->id ? 'selected' : '' }}>
                            {{ $plan->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-8">
                <label class="block text-gray-700 text-sm font-bold mb-2">Status</label>
                <select name="status" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-500" required>
                    <option value="active" {{ $tenant->status == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="suspended" {{ $tenant->status == 'suspended' ? 'selected' : '' }}>Suspended</option>
                    <option value="expired" {{ $tenant->status == 'expired' ? 'selected' : '' }}>Expired</option>
                </select>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded transition">
                    Update Tenant
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
