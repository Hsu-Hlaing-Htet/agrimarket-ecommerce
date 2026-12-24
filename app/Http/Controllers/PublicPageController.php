<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\Category;
use App\Models\CustomerFeedback;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

class PublicPageController extends Controller
{
    public function home(): View
    {
        $candidates = $this->catalog()?->latest('id')->limit(1200)->get() ?? collect();
        $photography = $candidates->mapWithKeys(fn ($product) => [$product->id => \App\Support\LandingProductImages::resolve($product)['main'] !== null]);
        $products = collect();
        $farmers = $groups = [];
        // Bounded showcase selection; public eligibility and stock rules remain unchanged.
        while ($products->count() < 12 && $candidates->isNotEmpty()) {
            $next = $candidates->sortBy(fn ($product) => [
                bccomp(bcsub((string) $product->stock_kg, (string) $product->reserved_kg, 2), '0.25', 2) < 0 ? 1 : 0,
                $photography[$product->id] ? 0 : 1,
                $groups[$product->category_id] ?? 0,
                $farmers[$product->farmer_id] ?? 0,
            ])->first();
            $products->push($next);
            $groups[$next->category_id] = ($groups[$next->category_id] ?? 0) + 1;
            $farmers[$next->farmer_id] = ($farmers[$next->farmer_id] ?? 0) + 1;
            $candidates = $candidates->reject(fn ($candidate) => $candidate->id === $next->id);
        }
        $categories = Schema::hasTable('categories')
            ? Category::query()->where('status', Category::STATUS_ACTIVE)->orderBy('name')->get(['id', 'name'])
            : collect();
        $cartReady = Schema::hasTable('cart_items');
        $publicTestimonials = Schema::hasTable('customer_feedback')
            ? CustomerFeedback::publiclyVisible()->with('customer:id,first_name,last_name')
                ->select(['id', 'user_id', 'rating', 'message', 'demo_key', 'moderated_at'])
                ->latest('moderated_at')->latest('id')->limit(18)->get()
                ->map(fn ($feedback) => [
                    'name' => $feedback->customer->full_name, 'comment' => $feedback->message,
                    'rating' => $feedback->rating,
                    'sample' => $feedback->demo_key !== null,
                ])->all()
            : [];
        $community = [
            'customers' => \App\Models\User::where('role', 'CUSTOMER')->where('account_status', 'ACTIVE')->count(),
            'farmers' => \App\Models\User::where('role', 'FARMER')->where('account_status', 'ACTIVE')->whereHas('latestKycSubmission', fn ($query) => $query->where('status', 'APPROVED'))->count(),
            'products' => Product::publiclyVisible()->count(),
            'orders' => \App\Models\Order::where('status', 'DELIVERED')->count(),
        ];
        return view('welcome', compact('products', 'categories', 'cartReady', 'publicTestimonials', 'community'));
    }

    public function marketplace(): View
    {
        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'integer', 'min:1'],
            'categories' => ['nullable', 'array', 'max:30'], 'categories.*' => ['integer', 'min:1'],
            'farmer' => ['nullable', 'integer', 'min:1'], 'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0', 'gte:min_price'], 'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc'],
        ]);
        $categories = Schema::hasTable('categories') ? Category::where('status', Category::STATUS_ACTIVE)->orderBy('name')->get(['id', 'name']) : collect();
        $categoryIds = array_unique(array_merge($filters['categories'] ?? [], isset($filters['category']) ? [$filters['category']] : []));
        $query = $this->catalog();
        if ($query) {
            if ($categoryIds) $query->whereIn('category_id', $categoryIds);
            if ($search = trim($filters['search'] ?? '')) $query->where(function (Builder $query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', '%'.$search.'%'))
                    ->orWhereHas('farmer', fn ($farmer) => $farmer->where('first_name', 'like', '%'.$search.'%')->orWhere('last_name', 'like', '%'.$search.'%')->orWhereHas('farmerProfile', fn ($profile) => $profile->where('farm_name', 'like', '%'.$search.'%')));
            });
            if (isset($filters['farmer'])) $query->where('farmer_id', $filters['farmer']);
            if (isset($filters['min_price'])) $query->where('price_mmk_per_kg', '>=', $filters['min_price']);
            if (isset($filters['max_price'])) $query->where('price_mmk_per_kg', '<=', $filters['max_price']);
            if ($filters['in_stock'] ?? false) $query->whereRaw("products.stock_kg - COALESCE((SELECT SUM(i.quantity_kg) FROM order_items i JOIN orders o ON o.id = i.order_id WHERE i.product_id = products.id AND o.status = 'PENDING'), 0) >= 0.25");
            match ($filters['sort'] ?? 'newest') { 'price_asc' => $query->orderBy('price_mmk_per_kg')->orderByDesc('id'), 'price_desc' => $query->orderByDesc('price_mmk_per_kg')->orderByDesc('id'), default => $query->latest('id') };
        }
        $products = $query?->paginate(12)->withQueryString();
        $cartReady = Schema::hasTable('cart_items');
        return view('public.marketplace', compact('products', 'cartReady', 'categories', 'filters', 'categoryIds'));
    }

    public function productDetails(string $slug): View
    {
        $query = $this->catalog();
        abort_unless($query, 404);
        $product = $query->where('slug', $slug)->firstOrFail();
        $cartReady = Schema::hasTable('cart_items');
        $reviews = null;
        $ratingDistribution = array_fill_keys(range(1, 5), 0);
        if (Schema::hasTable('reviews')) {
            $reviews = $product->visibleReviews()
                ->with('customer:id,first_name,last_name')
                ->orderByDesc('reviews.created_at')
                ->orderByDesc('reviews.id')
                ->paginate(6, ['reviews.*'], 'review_page')
                ->fragment('customer-reviews');

            $counts = $product->visibleReviews()
                ->selectRaw('reviews.rating, COUNT(*) as review_count')
                ->groupBy('reviews.rating')
                ->pluck('review_count', 'reviews.rating');
            foreach ($counts as $rating => $count) {
                $ratingDistribution[(int) $rating] = (int) $count;
            }
        }
        return view('public.product-details', compact('product', 'cartReady', 'reviews', 'ratingDistribution'));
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
        if (Schema::hasTable('reviews')) $query->withVisibleRating();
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

    public function contact(Request $request): View
    {
        if (! $request->session()->has('contact_submission_token')) {
            $request->session()->put('contact_submission_token', (string) Str::uuid());
        }

        return view('public.contact', [
            'submissionToken' => $request->session()->get('contact_submission_token'),
        ]);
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
