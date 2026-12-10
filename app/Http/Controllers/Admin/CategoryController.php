<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PortalController;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.categories.index', [
            'portal' => PortalController::dataFor($request->user()),
            'categories' => Category::query()->orderBy('name')->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.categories.create', [
            'portal' => PortalController::dataFor($request->user()),
            'category' => new Category(['status' => Category::STATUS_ACTIVE]),
        ]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        Category::query()->create($request->validated());

        return redirect()->route('admin.categories.index')->with('status', 'Category created.');
    }

    public function edit(Request $request, Category $category): View
    {
        return view('admin.categories.edit', [
            'portal' => PortalController::dataFor($request->user()),
            'category' => $category,
        ]);
    }

    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('status', 'Category updated.');
    }
}
