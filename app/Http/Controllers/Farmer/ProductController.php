<?php
namespace App\Http\Controllers\Farmer;
use App\Http\Controllers\Controller;
use App\Http\Requests\Farmer\SaveProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Support\TableCsvExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class ProductController extends Controller {
    private function owned(Request $request, Product $product): void { abort_unless($product->farmer_id === $request->user()->id, 404); }
    public function index(Request $request) {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'INACTIVE'])],
            'sort' => ['nullable', Rule::in(['name', 'category', 'price', 'stock', 'rating', 'status', 'updated'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'export' => ['nullable', Rule::in(['csv'])],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $query = Product::query()->where('farmer_id', $request->user()->id)
            ->with('category')
            ->withVisibleRating()
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.addcslashes($search, '\\%_').'%';
                $query->where(function ($matches) use ($term) {
                    $matches->where('name', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', $term));
                });
            })
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category_id', $category))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when(($filters['sort'] ?? 'updated') === 'rating', fn ($query) => $query
                ->orderByRaw('visible_reviews_avg_rating IS NULL')
                ->orderBy('visible_reviews_avg_rating', $filters['direction'] ?? 'desc'))
            ->when(($filters['sort'] ?? 'updated') !== 'rating', fn ($query) => $query->orderBy(($filters['sort'] ?? 'updated') === 'category'
                ? Category::query()->select('name')->whereColumn('categories.id', 'products.category_id')
                : match ($filters['sort'] ?? 'updated') {
                    'name' => 'name', 'price' => 'price_mmk_per_kg', 'stock' => 'stock_kg',
                    'status' => 'status', default => 'updated_at',
                }, $filters['direction'] ?? 'desc'))
            ->orderByDesc('products.id');
        if (($filters['export'] ?? null) === 'csv') {
            return TableCsvExporter::download($query, 'my-products.csv',
                ['Product Name', 'Category', 'Price (MMK/kg)', 'Stock (kg)', 'Average Rating', 'Review Count', 'Status', 'Updated At'],
                fn (Product $product) => [$product->name, $product->category?->name, $product->price_mmk_per_kg,
                    $product->stock_kg, $product->visible_reviews_avg_rating, $product->visible_reviews_count,
                    $product->status, $product->updated_at?->toDateTimeString()]);
        }
        $products = $query->paginate(15)->withQueryString();
        $categories = Category::query()->whereIn('id', Product::query()->select('category_id')->where('farmer_id', $request->user()->id))
            ->orderBy('name')->get(['id', 'name']);
        return view('farmer.products.index', compact('products', 'categories', 'filters'));
    }
    public function show(Request $request, Product $product) {
        $this->owned($request, $product);
        $product->load(['category', 'images'])->loadVisibleRating();
        $reviews = $product->reviews()
            ->whereHas('orderItem.order', fn ($orders) => $orders->where('status', 'DELIVERED')
                ->whereColumn('orders.customer_id', 'reviews.customer_id'))
            ->with('customer')
            ->orderByDesc('reviews.created_at')->orderByDesc('reviews.id')
            ->paginate(10, ['reviews.*'], 'reviews_page')->withQueryString();

        return view('farmer.products.show', ['product' => $product, 'reviews' => $reviews]);
    }
    public function create() { abort_unless(auth()->user()->canSell(),403); return view('farmer.products.form',['product'=>new Product(),'categories'=>Category::where('status','ACTIVE')->orderBy('name')->get()]); }
    public function edit(Request $request, Product $product) { $this->owned($request,$product); abort_unless($request->user()->canSell(),403); return view('farmer.products.form',['product'=>$product->load('images'),'categories'=>Category::where('status','ACTIVE')->orWhereKey($product->category_id)->orderBy('name')->get()]); }
    public function store(SaveProductRequest $request) { $this->save($request,new Product()); return redirect()->route('farmer.products.index')->with('success','Product created.'); }
    public function update(SaveProductRequest $request, Product $product) { $this->owned($request,$product); $this->save($request,$product); return redirect()->route('farmer.products.index')->with('success','Product updated.'); }
    private function save(SaveProductRequest $request, Product $product): void {
        $data=$request->validated(); $paths=[]; $old=[];
        try { DB::transaction(function () use ($request,$product,$data,&$paths,&$old) {
            $farmer=User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail(); abort_unless($farmer->canSell(),403);
            if ($product->exists) { $product=Product::whereKey($product->id)->lockForUpdate()->firstOrFail(); abort_unless($product->farmer_id===$farmer->id,404); }
            $category=Category::whereKey($data['category_id'])->lockForUpdate()->firstOrFail();
            abort_unless($category->status === 'ACTIVE' || ($product->exists && (int) $product->category_id === (int) $category->id), 422);
            $product->fill(collect($data)->only(['name','category_id','description','price_mmk_per_kg','stock_kg'])->all());
            if (!$product->exists) { $product->farmer_id=$farmer->id; $product->slug=Str::slug($data['name']).'-'.Str::lower(Str::random(8)); }
            $product->save();
            if ($request->hasFile('images')) {
                $old=$product->images()->pluck('path')->all();
                foreach ($request->file('images') as $position=>$file) {
                    $path=$file->store('products/'.$product->id,'public'); if (!$path) throw new \RuntimeException('Image upload failed.'); $paths[]=$path;
                }
                $product->images()->delete();
                foreach ($paths as $position=>$path) $product->images()->create(['path'=>$path,'position'=>$position,'is_main'=>$position===(int)$data['main_image']]);
            }
        }); } catch (\Throwable $error) { Storage::disk('public')->delete($paths); throw $error; }
        foreach (array_unique($old) as $path) {
            if (! ProductImage::query()->where('path', $path)->exists()) Storage::disk('public')->delete($path);
        }
    }
    public function status(Request $request, Product $product) { $this->owned($request,$product); $request->validate(['status'=>['required','in:ACTIVE,INACTIVE']]); DB::transaction(function () use ($request,$product) { $farmer=User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail(); abort_unless($farmer->canSell(),403); $product=Product::whereKey($product->id)->lockForUpdate()->firstOrFail(); abort_unless($product->farmer_id===$farmer->id,404); if ($request->input('status')==='ACTIVE') abort_unless($product->category()->where('status','ACTIVE')->exists(),422); $product->status=$request->input('status'); $product->save(); }); return $request->expectsJson() ? response()->json(['message' => __('Product status updated.')]) : back()->with('success','Product status updated.'); }
    public function destroy(Request $request, Product $product) { $this->owned($request,$product); abort_unless($request->user()->canSell(),403); DB::transaction(function () use ($request,$product) { $product=Product::whereKey($product->id)->lockForUpdate()->firstOrFail(); $this->owned($request,$product); $product->delete(); }); return redirect()->route('farmer.products.index')->with('success','Product removed.'); }
}
