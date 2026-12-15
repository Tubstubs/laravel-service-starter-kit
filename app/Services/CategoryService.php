<?php

namespace App\Services;

use App\Models\Category;

/**
 * Example Service. Controllers, jobs and Artisan commands all call this class,
 * so a rule about categories lives in one place.
 */
class CategoryService
{
    /**
     * @param  array{name: string, description?: string|null, is_active?: bool}  $data
     */
    public function create(array $data): Category
    {
        return Category::create($data);
    }

    /**
     * @param  array{name: string, description?: string|null, is_active?: bool}  $data
     */
    public function update(Category $category, array $data): Category
    {
        $category->update($data);

        return $category;
    }

    public function delete(Category $category): void
    {
        $category->delete();
    }
}
