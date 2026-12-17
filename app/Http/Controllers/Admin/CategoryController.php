<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Models\Category;
use App\Support\TableCsvExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in([Category::STATUS_ACTIVE, Category::STATUS_INACTIVE])],
            'sort' => ['nullable', Rule::in(['name', 'description', 'status', 'updated'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'export' => ['nullable', Rule::in(['csv'])],
        ]);

        $summary = Category::query()
            ->selectRaw(
                'COUNT(*) as total_count, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as active_count, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as inactive_count',
                [Category::STATUS_ACTIVE, Category::STATUS_INACTIVE],
            )
            ->first();

        $search = trim((string) ($filters['search'] ?? ''));
        $status = $filters['status'] ?? null;

        $query = Category::query()
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '\\%_').'%';

                $query->where(function ($categoryQuery) use ($term): void {
                    $categoryQuery->where('name', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderBy(match ($filters['sort'] ?? 'name') {
                'description' => 'description',
                'status' => 'status',
                'updated' => 'updated_at',
                default => 'name',
            }, $filters['direction'] ?? 'asc')
            ->orderBy('id');
        if (($filters['export'] ?? null) === 'csv') {
            return TableCsvExporter::download($query, 'categories.csv', ['Name', 'Description', 'Status', 'Updated At'],
                fn (Category $category) => [$category->name, $category->description, $category->status, $category->updated_at?->toDateTimeString()]);
        }
        $categories = $query->paginate(15)->withQueryString();

        return view('admin.categories.index', [
            'categories' => $categories,
            'filters' => $filters,
            'summary' => $summary,
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.create', [
            'category' => new Category(['status' => Category::STATUS_ACTIVE]),
        ]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        Category::query()->create($request->validated());

        return redirect()->route('admin.categories.index')->with('status', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', [
            'category' => $category,
        ]);
    }

    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('status', 'Category updated.');
    }
}
