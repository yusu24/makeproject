<?php

namespace App\Modules\Retail\Services;

use App\Modules\Retail\Repositories\CustomerRepository;

class CustomerService
{
    protected CustomerRepository $repository;

    public function __construct(CustomerRepository $repository)
    {
        $this->repository = $repository;
    }

    public function listCustomers(int $perPage = 15)
    {
        return $this->repository->getAll($perPage);
    }

    public function getCustomer(string $id)
    {
        return $this->repository->findById($id);
    }

    public function createCustomer(array $data)
    {
        return $this->repository->create($data);
    }

    public function updateCustomer(string $id, array $data)
    {
        return $this->repository->update($id, $data);
    }

    public function deleteCustomer(string $id)
    {
        return $this->repository->delete($id);
    }
}
