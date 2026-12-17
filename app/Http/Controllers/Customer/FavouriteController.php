<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Favourite;
use App\Models\Product;
use App\Support\LandingProductImages;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FavouriteController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        abort_unless(Schema::hasTable('favourites'), 503);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim((string) ($filters['search'] ?? ''));
        $query = Favourite::query()->where('customer_id', $request->user()->id)
            ->whereHas('product', fn ($query) => $query->publiclyVisible()
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                    $term = '%'.addcslashes($search, '\\%_').'%';
                    $query->where('name', 'like', $term)
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', $term));
                })))
            ->latest('id');
        if ($request->boolean('suggest')) {
            $matches = $search === '' ? collect() : $query->with(['product.category', 'product.images'])->limit(6)->get();
            return response()->json(['suggestions' => $matches->map(fn ($favourite) => [
                'name' => $favourite->product->name,
                'category' => $favourite->product->category->name,
                'image' => LandingProductImages::resolve($favourite->product)['main'],
                'url' => route('products.show', ['slug' => $favourite->product->slug]),
            ])->values()])->header('Cache-Control', 'private, no-store');
        }
        $favourites = $query
            ->with(['product' => fn ($query) => Schema::hasTable('reviews') ? $query->withVisibleRating() : $query,
                'product.category','product.farmer.farmerProfile','product.images'])
            ->paginate(12)->withQueryString();
        if ($favourites->isNotEmpty() && Schema::hasTable('orders') && Schema::hasTable('order_items')) {
            $reserved = DB::table('order_items as items')
                ->join('orders', 'orders.id', '=', 'items.order_id')
                ->where('orders.status', 'PENDING')
                ->whereIn('items.product_id', $favourites->pluck('product_id'))
                ->select('items.product_id')
                ->selectRaw('SUM(items.quantity_kg) as reserved_kg')
                ->groupBy('items.product_id')
                ->pluck('reserved_kg', 'product_id');
            foreach ($favourites as $favourite) {
                $favourite->product->setAttribute('reserved_kg', $reserved[$favourite->product_id] ?? '0');
            }
        }
        $cartReady = Schema::hasTable('cart_items');
        return view('customer.favourites.index', compact('favourites', 'search', 'cartReady'));
    }
    public function store(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        abort_unless(Schema::hasTable('favourites'), 503);
        abort_unless(Product::publiclyVisible()->whereKey($product->id)->exists(), 404);
        Favourite::query()->createOrFirst(['customer_id' => $request->user()->id, 'product_id' => $product->id]);
        return $request->expectsJson()
            ? response()->json(['saved' => true])->header('Cache-Control', 'private, no-store')
            : back();
    }
    public function destroy(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        abort_unless(Schema::hasTable('favourites'), 503);
        Favourite::where('customer_id', $request->user()->id)->where('product_id', $product->id)->delete();
        return $request->expectsJson()
            ? response()->json(['saved' => false])->header('Cache-Control', 'private, no-store')
            : back();
    }
}
