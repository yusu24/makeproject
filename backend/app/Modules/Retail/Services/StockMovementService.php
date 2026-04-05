<?php

namespace App\Modules\Retail\Services;

use App\Modules\Retail\Repositories\StockMovementRepository;
use App\Modules\Retail\Repositories\ProductRepository;
use Illuminate\Support\Facades\DB;

class StockMovementService
{
    protected StockMovementRepository $repository;
    protected ProductRepository $productRepository;

    public function __construct(StockMovementRepository $repository, ProductRepository $productRepository)
    {
        $this->repository = $repository;
        $this->productRepository = $productRepository;
    }

    public function listMovements()
    {
        return $this->repository->getAll();
    }

    public function recordMovement(array $data)
    {
        return DB::transaction(function () use ($data) {
            $movement = $this->repository->create($data);
            
            // Update product stock
            $this->productRepository->updateStock($data['product_id'], (int)$data['quantity']);
            
            return $movement;
        });
    }
}
