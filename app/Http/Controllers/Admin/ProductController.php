<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\TableCsvExporter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'farmer' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_FARMER)],
            'status' => ['nullable', Rule::in(['ACTIVE', 'INACTIVE'])],
            'sort' => ['nullable', Rule::in(['name', 'farmer', 'category', 'price', 'stock', 'rating', 'status', 'updated'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in([15, 30, 50])],
            'export' => ['nullable', Rule::in(['csv'])],
        ]);

        $columns = ['name' => 'name', 'farmer' => 'farmer_name', 'category' => 'category_name', 'price' => 'price_mmk_per_kg', 'stock' => 'stock_kg', 'rating' => 'rating', 'status' => 'status', 'updated' => 'updated_at'];
        $sort = $filters['sort'] ?? 'updated';
        $direction = $filters['direction'] ?? 'desc';
        $perPage = (int) ($filters['per_page'] ?? 15);
        $hasFilters = filled($filters['search'] ?? null) || filled($filters['category'] ?? null)
            || filled($filters['farmer'] ?? null) || filled($filters['status'] ?? null);

        $query = Product::query()
            ->join('users as farmers', 'farmers.id', '=', 'products.farmer_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->select('products.*', 'farmers.first_name as farmer_first_name', 'farmers.last_name as farmer_last_name',
                'farmers.email as farmer_email', 'categories.name as category_name')
            ->with(['farmer', 'category', 'images'])
            ->withVisibleRating()
            ->where('farmers.role', User::ROLE_FARMER)
            ->when($filters['search'] ?? null, function ($products, string $term): void {
                $like = '%'.addcslashes(trim($term), '\\%_').'%';
                $products->where(function ($query) use ($like): void {
                    $query->where('products.name', 'like', $like)
                        ->orWhere('products.description', 'like', $like)
                        ->orWhere('categories.name', 'like', $like)
                        ->orWhereRaw("CONCAT(farmers.first_name, ' ', COALESCE(farmers.last_name, '')) LIKE ?", [$like])
                        ->orWhere('farmers.first_name', 'like', $like)
                        ->orWhere('farmers.last_name', 'like', $like)
                        ->orWhere('farmers.email', 'like', $like);
                });
            })
            ->when($filters['category'] ?? null, fn ($products, $category) => $products->where('products.category_id', $category))
            ->when($filters['farmer'] ?? null, fn ($products, $farmer) => $products->where('products.farmer_id', $farmer))
            ->when($filters['status'] ?? null, fn ($products, $status) => $products->where('products.status', $status));

        $column = $columns[$sort];
        if ($column === 'farmer_name') {
            $query->orderBy('farmers.first_name', $direction)->orderBy('farmers.last_name', $direction);
        } elseif ($column === 'category_name') {
            $query->orderBy('categories.name', $direction);
        } elseif ($column === 'rating') {
            $query->orderByRaw('visible_reviews_avg_rating IS NULL')->orderBy('visible_reviews_avg_rating', $direction);
        } else {
            $query->orderBy('products.'.$column, $direction);
        }
        $query->orderBy('products.id', $direction);
        if (($filters['export'] ?? null) === 'csv') {
            return TableCsvExporter::download($query, 'products.csv',
                ['Product Name', 'Farmer', 'Category', 'Price (MMK/kg)', 'Stock (kg)', 'Average Rating', 'Review Count', 'Status', 'Updated At'],
                fn (Product $product) => [$product->name, trim($product->farmer_first_name.' '.$product->farmer_last_name),
                    $product->category_name, $product->price_mmk_per_kg, $product->stock_kg, $product->visible_reviews_avg_rating,
                    $product->visible_reviews_count, $product->status, $product->updated_at?->toDateTimeString()]);
        }
        $products = $query->paginate($perPage)->withQueryString();

        $categories = Category::query()->orderBy('name')->get(['id', 'name']);
        $farmers = User::query()->where('role', User::ROLE_FARMER)->orderBy('first_name')->orderBy('last_name')->get(['id', 'first_name', 'last_name']);

        return view('admin.products.index', compact('products', 'categories', 'farmers', 'filters', 'sort', 'direction', 'hasFilters'));
    }

    public function show(Product $product): View
    {
        $product->load(['farmer', 'category', 'images']);
        $product->loadVisibleRating();
        $reviews = $product->reviews()->with('customer')->orderByDesc('reviews.created_at')
            ->orderByDesc('reviews.id')->paginate(10, ['reviews.*'], 'reviews_page')->withQueryString();

        return view('admin.products.show', compact('product', 'reviews'));
    }
}
