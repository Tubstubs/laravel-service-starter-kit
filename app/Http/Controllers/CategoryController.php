<?php

namespace App\Http\Controllers;

use App\Http\Requests\Categories\CategoryRequest;
use App\Http\Requests\TableRequest;
use App\Models\Category;
use App\Models\User;
use App\Services\CategoryService;
use App\Services\TableQueryService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Example of a thin controller: the Form Request validates, the Service saves,
 * the controller only picks the page or redirect.
 */
class CategoryController extends Controller
{
    public function index(TableRequest $request, #[CurrentUser] User $user): Response
    {
        $statusOptions = [
            ['value' => '1', 'label' => 'Active'],
            ['value' => '0', 'label' => 'Inactive'],
        ];

        $table = TableQueryService::for(Category::query(), $request)
            ->search(['name', 'description'])
            ->filters([TableQueryService::in('status', 'is_active', ['1', '0'])])
            ->sorts(['name' => 'name'], default: 'name');

        return Inertia::render('categories/Index', [
            // Deferred: the page opens at once with a skeleton, then the list loads.
            'rows' => Inertia::defer(fn () => $table->paginate()->through(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'description' => $category->description,
                'is_active' => $category->is_active,
            ])),
            'facets' => Inertia::defer(fn () => $table->facets()),
            'statusOptions' => $statusOptions,
            'canManage' => $user->can('categories.manage'),
        ]);
    }

    public function store(CategoryRequest $request, CategoryService $categories): RedirectResponse
    {
        $category = $categories->create($request->categoryData());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Added {$category->name}."]);

        return back();
    }

    public function update(CategoryRequest $request, Category $category, CategoryService $categories): RedirectResponse
    {
        $categories->update($category, $request->categoryData());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Saved {$category->name}."]);

        return back();
    }

    public function destroy(Category $category, CategoryService $categories): RedirectResponse
    {
        $categories->delete($category);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Deleted {$category->name}."]);

        return back();
    }
}
