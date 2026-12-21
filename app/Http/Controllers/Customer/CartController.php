<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        if (! Schema::hasTable('cart_items')) {
            return view('customer.cart.index', ['groups' => [], 'total' => '0', 'cartReady' => false]);
        }

        $items = $request->user()->cartItems()->with(['product.category', 'product.farmer', 'product.images'])
            ->orderBy('id')->get();
        $purchasableIds = Product::purchasable()->whereIn('id', $items->pluck('product_id'))
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
        $groups = [];
        $total = '0';
        foreach ($items as $item) {
            $product = $item->product;
            if (! $product) continue;
            $available = in_array($product->id, $purchasableIds, true)
                ? $this->availableStock($product) : '0.00';
            $lineSubtotal = $this->subtotal((string) $product->price_mmk_per_kg, (string) $item->quantity_kg);
            $farmerId = $product->farmer_id;
            $groups[$farmerId] ??= ['farmer' => $product->farmer, 'items' => [], 'subtotal' => '0'];
            $groups[$farmerId]['items'][] = compact('item', 'product', 'available', 'lineSubtotal');
            $groups[$farmerId]['subtotal'] = bcadd($groups[$farmerId]['subtotal'], $lineSubtotal, 0);
            $total = bcadd($total, $lineSubtotal, 0);
        }

        return view('customer.cart.index', ['groups' => $groups, 'total' => $total, 'cartReady' => true]);
    }

    public function store(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $quantity = $this->quantity($request);
        $this->requireCart();
        DB::transaction(function () use ($request, $product, $quantity): void {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $lockedProduct = $this->lockPurchasableProduct($product);
            $item = CartItem::query()->where('customer_id', $request->user()->id)
                ->where('product_id', $lockedProduct->id)->lockForUpdate()->first();
            $next = bcadd((string) ($item?->quantity_kg ?? '0'), $quantity, 2);
            $this->validateStock($lockedProduct, $next);
            if ($item) {
                $item->quantity_kg = $next;
                $item->save();
            } else {
                CartItem::create(['customer_id' => $request->user()->id, 'product_id' => $lockedProduct->id, 'quantity_kg' => $next]);
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('Product added to cart.'),
                'cart_count' => $request->user()->cartItems()->count(),
            ])->header('Cache-Control', 'private, no-store');
        }

        return redirect()->route('customer.cart.index')->with('success', 'Product added to cart.');
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->owned($request, $cartItem);
        $quantity = $this->quantity($request);
        DB::transaction(function () use ($request, $cartItem, $quantity): void {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $product = Product::withTrashed()->findOrFail($cartItem->product_id);
            $lockedProduct = $this->lockPurchasableProduct($product);
            $item = CartItem::whereKey($cartItem->id)->lockForUpdate()->firstOrFail();
            $this->owned($request, $item);
            $this->validateStock($lockedProduct, $quantity);
            $item->quantity_kg = $quantity;
            $item->save();
        });

        return $request->ajax() ? back() : back()->with('success', 'Cart quantity updated.');
    }

    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->owned($request, $cartItem);
        DB::transaction(function () use ($request, $cartItem): void {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $item = CartItem::whereKey($cartItem->id)->lockForUpdate()->firstOrFail();
            $this->owned($request, $item);
            $item->delete();
        });

        return $request->ajax() ? back() : back()->with('success', 'Product removed from cart.');
    }

    private function owned(Request $request, CartItem $item): void
    {
        abort_unless($item->customer_id === $request->user()->id, 404);
    }

    private function requireCart(): void
    {
        abort_unless(Schema::hasTable('cart_items'), 503, 'Cart setup is pending.');
    }

    private function quantity(Request $request): string
    {
        $data = $request->validate([
            'quantity_kg' => ['required', 'regex:/\A(?:0|[1-9][0-9]{0,9})(?:\.(?:00|25|50|75))?\z/'],
        ]);
        if (bccomp((string) $data['quantity_kg'], '0.25', 2) < 0) {
            throw ValidationException::withMessages(['quantity_kg' => 'Choose at least 0.25 kg.']);
        }

        return bcadd((string) $data['quantity_kg'], '0', 2);
    }

    private function lockPurchasableProduct(Product $product): Product
    {
        $farmer = User::whereKey($product->farmer_id)->lockForUpdate()->firstOrFail();
        $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
        $category = Category::whereKey($locked->category_id)->lockForUpdate()->firstOrFail();
        if (! $farmer->canSell() || $locked->status !== 'ACTIVE' || $category->status !== Category::STATUS_ACTIVE) {
            throw ValidationException::withMessages(['quantity_kg' => 'This product is unavailable.']);
        }

        return $locked;
    }

    private function validateStock(Product $product, string $quantity): void
    {
        if (bccomp($quantity, $this->availableStock($product), 2) > 0) {
            throw ValidationException::withMessages(['quantity_kg' => 'The requested quantity exceeds available stock.']);
        }
    }

    private function availableStock(Product $product): string
    {
        $reserved = '0.00';
        if (Schema::hasTable('orders') && Schema::hasTable('order_items')) {
            $reserved = (string) (DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('order_items.product_id', $product->id)->where('orders.status', 'PENDING')
                ->selectRaw('COALESCE(SUM(order_items.quantity_kg), 0) AS reserved')->value('reserved') ?? '0');
        }
        $available = bcsub((string) $product->stock_kg, $reserved, 2);

        return bccomp($available, '0', 2) < 0 ? '0.00' : $available;
    }

    private function subtotal(string $price, string $quantity): string
    {
        return bcdiv(bcadd(bcmul($price, $quantity, 2), '0.50', 2), '1', 0);
    }
}
