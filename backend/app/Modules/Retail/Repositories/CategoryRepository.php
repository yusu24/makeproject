<?php

namespace App\Modules\Retail\Repositories;

use App\Modules\Retail\Models\Category;
use Illuminate\Database\Eloquent\Collection;

class CategoryRepository
{
    public function getAll(): Collection
    {
        return Category::orderBy('name')->get();
    }

    public function findById(string $id): ?Category
    {
        return Category::find($id);
    }

    public function create(array $data): Category
    {
        return Category::create($data);
    }

    public function update(string $id, array $data): bool
    {
        $category = Category::find($id);
        if (!$category) return false;
        return $category->update($data);
    }

    public function delete(string $id): bool
    {
        $category = Category::find($id);
        if (!$category) return false;
        return $category->delete();
    }
}
