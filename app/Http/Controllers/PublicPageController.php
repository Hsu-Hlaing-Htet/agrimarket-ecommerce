<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use App\Models\Product;
use Illuminate\Support\Facades\Schema;

class PublicPageController extends Controller
{
    public function home(): View
    {
        return view('welcome');
    }

    public function marketplace(): View
    {
        $products = Schema::hasTable('products') && Schema::hasTable('kyc_submissions')
            ? Product::purchasable()->with(['category', 'farmer', 'images'])->latest('id')->paginate(12)
            : null;

        $cartReady = Schema::hasTable('cart_items');

        return view('public.marketplace', compact('products', 'cartReady'));
    }

    public function productDetails(string $slug): View
    {
        return view('public.product-details-unavailable', ['slug' => $slug]);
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
