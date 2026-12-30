<?php

namespace App\Http\Controllers;

use App\Enums\ExportFormat;
use App\Enums\Permission;
use App\Http\Requests\Categories\CategoryRequest;
use App\Http\Requests\TableRequest;
use App\Models\Category;
use App\Models\User;
use App\Services\CategoryService;
use App\Services\ListExportService;
use App\Services\TableQueryService;
use App\Support\ListExport;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Example of a thin controller: the Form Request validates, the Service saves,
 * the controller only picks the page or redirect.
 */
class CategoryController extends Controller
{
    private const STATUS_OPTIONS = [
        ['value' => '1', 'label' => 'Active'],
        ['value' => '0', 'label' => 'Inactive'],
    ];

    public function index(TableRequest $request, #[CurrentUser] User $user): Response
    {
        $table = $this->table($request);

        return Inertia::render('categories/Index', [
            // Deferred: the page opens at once with a skeleton, then the list loads.
            'rows' => Inertia::defer(fn () => $table->paginate()->through(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'description' => $category->description,
                'is_active' => $category->is_active,
            ])),
            'facets' => Inertia::defer(fn () => $table->facets()),
            'statusOptions' => self::STATUS_OPTIONS,
            'canManage' => $user->can(Permission::CategoriesManage),
        ]);
    }

    /** The list as a file: every row that matches the search and filters, not only the page on screen. */
    public function export(TableRequest $request, ExportFormat $format, ListExportService $files, #[CurrentUser] User $user): HttpResponse
    {
        $table = $this->table($request);

        $list = ListExport::of(
            $table,
            'Categories',
            ['Name' => ['width' => 30], 'Description' => ['width' => 60], 'Status' => ['width' => 12]],
            $table->describe(['status' => ['label' => 'Status', 'options' => self::STATUS_OPTIONS]]),
            fn (Collection $categories): array => array_values($categories->map(fn (Category $category): array => [
                $category->name,
                $category->description,
                $category->is_active ? 'Active' : 'Inactive',
            ])->all()),
        );

        return $files->download($list, $format, $user);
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

    /**
     * The list with its search, filters and order, for the page and the export.
     *
     * @return TableQueryService<Category>
     */
    private function table(TableRequest $request): TableQueryService
    {
        return TableQueryService::for(Category::query(), $request)
            ->search(['name', 'description'])
            ->filters([TableQueryService::in('status', 'is_active', ['1', '0'])])
            ->sorts(['name' => 'name'], default: 'name');
    }
}
