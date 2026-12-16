<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use Illuminate\Support\Facades\Schema;

class PublicPageController extends Controller
{
    public function home(): View
    {
        $products = $this->catalog()?->latest('id')->limit(8)->get() ?? collect();
        $cartReady = Schema::hasTable('cart_items');
        return view('welcome', compact('products', 'cartReady'));
    }

    public function marketplace(): View
    {
        $products = $this->catalog()?->latest('id')->paginate(12)->withQueryString();

        $cartReady = Schema::hasTable('cart_items');

        return view('public.marketplace', compact('products', 'cartReady'));
    }

    public function productDetails(string $slug): View
    {
        $query = $this->catalog();
        abort_unless($query, 404);
        $product = $query->where('slug', $slug)->firstOrFail();
        $cartReady = Schema::hasTable('cart_items');
        return view('public.product-details', compact('product', 'cartReady'));
    }

    private function catalog(): ?Builder
    {
        if (! Schema::hasTable('products') || ! Schema::hasTable('kyc_submissions')) return null;
        $query = Product::publiclyVisible()->with([
            'category:id,name', 'farmer:id,first_name,last_name',
            'farmer.farmerProfile:id,user_id,farm_name', 'images',
        ])->select('products.*');
        if (Schema::hasTable('orders') && Schema::hasTable('order_items')) {
            $reserved = DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')
                ->whereColumn('i.product_id', 'products.id')->where('o.status', 'PENDING')
                ->selectRaw('COALESCE(SUM(i.quantity_kg), 0)');
            $query->selectSub($reserved, 'reserved_kg');
        } else $query->selectRaw('0 as reserved_kg');
        return $query;
    }

    public function about(): View
    {
        return view('public.about');
    }

    public function howItWorks(): View
    {
        return view('public.how-it-works');
    }

    public function contact(): View
    {
        return view('public.contact');
    }

    public function faq(): View
    {
        return view('public.faq');
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }

    public function terms(): View
    {
        return view('public.terms');
    }
}
