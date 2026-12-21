<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\TableCsvExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'stock' => ['nullable', Rule::in(['IN_STOCK', 'OUT_OF_STOCK'])],
            'sort' => ['nullable', Rule::in(['name', 'category', 'stock', 'stock-status', 'updated'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'export' => ['nullable', Rule::in(['csv'])],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $query = Product::query()->where('farmer_id', $request->user()->id)
            ->with(['category', 'images'])
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '\\%_').'%';
                $query->where(function ($matches) use ($term): void {
                    $matches->where('name', 'like', $term)
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', $term));
                });
            })
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category_id', $category))
            ->when($filters['stock'] ?? null, fn ($query, $stock) => $stock === 'IN_STOCK'
                ? $query->where('stock_kg', '>', 0)
                : $query->where('stock_kg', '=', 0))
            ->orderBy(($filters['sort'] ?? 'updated') === 'category'
                ? Category::query()->select('name')->whereColumn('categories.id', 'products.category_id')
                : match ($filters['sort'] ?? 'updated') {
                    'name' => 'name', 'stock', 'stock-status' => 'stock_kg', default => 'updated_at',
                }, $filters['direction'] ?? 'desc')
            ->orderByDesc('products.id');
        if (($filters['export'] ?? null) === 'csv') {
            return TableCsvExporter::download($query, 'my-inventory.csv',
                ['Product Name', 'Category', 'Current Stock (kg)', 'Stock Status', 'Updated At'],
                fn (Product $product) => [$product->name, $product->category?->name, $product->stock_kg,
                    bccomp((string) $product->stock_kg, '0', 2) > 0 ? 'In Stock' : 'Out of Stock', $product->updated_at?->toDateTimeString()]);
        }
        $products = $query->paginate(15)->withQueryString();
        $categories = Category::query()
            ->whereIn('id', Product::query()->select('category_id')->where('farmer_id', $request->user()->id))
            ->orderBy('name')->get(['id', 'name']);
        $selectedProduct = $request->session()->has('errors') && old('inventory_product')
            ? Product::query()->with(['category', 'images'])->where('farmer_id', $request->user()->id)->find(old('inventory_product'))
            : null;

        return view('farmer.inventory.index', compact('products', 'categories', 'filters', 'selectedProduct'));
    }

    public function adjust(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'direction' => ['required', Rule::in(['IN', 'OUT'])],
            'quantity_kg' => ['required', 'regex:/\A(?:0|[1-9][0-9]{0,9})(?:\.(?:00|25|50|75))?\z/'],
        ]);
        abort_unless($product->farmer_id === $request->user()->id, 404);
        $change = self::hundredths($data['quantity_kg']);
        if ($change === 0) {
            throw ValidationException::withMessages(['quantity_kg' => 'Enter a quantity greater than zero.']);
        }

        DB::transaction(function () use ($request, $product, $data, $change): void {
            $farmer = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($farmer->canSell(), 403);
            $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedProduct->farmer_id === $farmer->id, 404);
            $current = self::hundredths((string) $lockedProduct->stock_kg);
            $next = $data['direction'] === 'IN' ? $current + $change : $current - $change;
            if ($next < 0 || $next > 999999999975) {
                throw ValidationException::withMessages(['quantity_kg' => 'The resulting stock is outside the allowed range.']);
            }
            if ($data['direction'] === 'OUT' && Schema::hasTable('order_items') && Schema::hasTable('orders')) {
                $reserved = (string) (DB::table('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->where('order_items.product_id', $lockedProduct->id)
                    ->where('orders.status', 'PENDING')
                    ->selectRaw('COALESCE(SUM(order_items.quantity_kg), 0) AS reserved')
                    ->value('reserved') ?? '0');
                if (bccomp($lockedProduct->stock_kg, $reserved, 2) < 0 || bccomp(sprintf('%d.%02d', intdiv($next, 100), $next % 100), $reserved, 2) < 0) {
                    throw ValidationException::withMessages(['quantity_kg' => 'Stock cannot fall below quantities reserved for pending orders.']);
                }
            }
            $lockedProduct->stock_kg = sprintf('%d.%02d', intdiv($next, 100), $next % 100);
            $lockedProduct->save();
        });

        return back()->with('success', 'Stock updated.');
    }

    private static function hundredths(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }
}
