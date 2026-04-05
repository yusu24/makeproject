<?php

namespace App\Modules\Retail\Services;

use App\Modules\Retail\Repositories\ProductRepository;

class ProductService
{
    protected ProductRepository $repository;

    public function __construct(ProductRepository $repository)
    {
        $this->repository = $repository;
    }

    public function listProducts(int $perPage = 15)
    {
        return $this->repository->getAll($perPage);
    }

    public function getProduct(string $id)
    {
        return $this->repository->findById($id);
    }

    public function createProduct(array $data)
    {
        return $this->repository->create($data);
    }

    public function updateProduct(string $id, array $data)
    {
        return $this->repository->update($id, $data);
    }

    public function deleteProduct(string $id)
    {
        return $this->repository->delete($id);
    }

    public function getLowStockProducts(int $limit = 5)
    {
        return $this->repository->getLowStock($limit);
    }
}
