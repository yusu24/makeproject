<?php

namespace App\Modules\Retail\Services;

use App\Modules\Retail\Repositories\CategoryRepository;
use Illuminate\Support\Str;

class CategoryService
{
    protected CategoryRepository $repository;

    public function __construct(CategoryRepository $repository)
    {
        $this->repository = $repository;
    }

    public function listCategories()
    {
        return $this->repository->getAll();
    }

    public function getCategory(string $id)
    {
        return $this->repository->findById($id);
    }

    public function createCategory(array $data)
    {
        if (!isset($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        return $this->repository->create($data);
    }

    public function updateCategory(string $id, array $data)
    {
        if (isset($data['name']) && !isset($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        return $this->repository->update($id, $data);
    }

    public function deleteCategory(string $id)
    {
        return $this->repository->delete($id);
    }
}
