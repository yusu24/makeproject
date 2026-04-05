<?php

namespace App\Modules\Retail\Services;

use App\Modules\Retail\Repositories\SupplierRepository;

class SupplierService
{
    protected SupplierRepository $repository;

    public function __construct(SupplierRepository $repository)
    {
        $this->repository = $repository;
    }

    public function listSuppliers(int $perPage = 15)
    {
        return $this->repository->getAll($perPage);
    }

    public function getSupplier(string $id)
    {
        return $this->repository->findById($id);
    }

    public function createSupplier(array $data)
    {
        return $this->repository->create($data);
    }

    public function updateSupplier(string $id, array $data)
    {
        return $this->repository->update($id, $data);
    }

    public function deleteSupplier(string $id)
    {
        return $this->repository->delete($id);
    }
}
