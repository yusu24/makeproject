<?php

namespace App\Modules\Retail\Repositories;

use App\Modules\Retail\Models\Customer;

class CustomerRepository
{
    public function getAll(int $perPage = 15)
    {
        return Customer::latest()->paginate($perPage);
    }

    public function findById(string $id)
    {
        return Customer::find($id);
    }

    public function create(array $data)
    {
        return Customer::create($data);
    }

    public function update(string $id, array $data)
    {
        $customer = $this->findById($id);
        if ($customer) {
            $customer->update($data);
            return $customer;
        }
        return null;
    }

    public function delete(string $id)
    {
        $customer = $this->findById($id);
        if ($customer) {
            return $customer->delete();
        }
        return false;
    }

    public function incrementStats(string $id, float $amount): void
    {
        $customer = $this->findById($id);
        if ($customer) {
            $customer->increment('total_spent', $amount);
            $customer->increment('visits');
            $customer->update(['last_visit' => now()]);
        }
    }
}
