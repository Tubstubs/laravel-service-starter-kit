<?php

namespace App\Http\Controllers;

use App\Http\Requests\Categories\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Example of a thin controller: the Form Request validates, the Service saves,
 * the controller only picks the page or redirect.
 */
class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value();

        // Deferred: the page opens at once with a skeleton, then the list loads.
        $categories = Inertia::defer(fn () => Category::query()
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->get(['id', 'name', 'description', 'is_active']));

        return Inertia::render('categories/Index', [
            'categories' => $categories,
            'filters' => ['search' => $search],
            'canManage' => $request->user()?->can('categories.manage') ?? false,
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
