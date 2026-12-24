<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Closure;
class Product extends Model {
    use SoftDeletes;
    protected $fillable = ['category_id','name','slug','description','price_mmk_per_kg','stock_kg','status'];
    public function farmer() { return $this->belongsTo(User::class, 'farmer_id'); }
    public function category() { return $this->belongsTo(Category::class); }
    public function images() { return $this->hasMany(ProductImage::class)->orderBy('position'); }
    public function favourites() { return $this->hasMany(Favourite::class); }
    public function reviews(): HasManyThrough { return $this->hasManyThrough(Review::class, OrderItem::class, 'product_id', 'order_item_id'); }
    public function visibleReviews(): HasManyThrough {
        $reviews = $this->reviews();
        (self::visibleReviewConstraint())($reviews);
        return $reviews;
    }
    private static function visibleReviewConstraint(): Closure {
        return static fn ($reviews) => $reviews->where('is_hidden', false)
            ->whereHas('orderItem.order', fn ($order) => $order->where('status', 'DELIVERED')
                ->whereColumn('orders.customer_id', 'reviews.customer_id'));
    }
    public function scopeWithVisibleRating($query) {
        $visible = self::visibleReviewConstraint();
        return $query->withCount(['reviews as visible_reviews_count' => $visible])
            ->withAvg(['reviews as visible_reviews_avg_rating' => $visible], 'rating');
    }
    public function loadVisibleRating(): self {
        $visible = self::visibleReviewConstraint();
        return $this->loadCount(['reviews as visible_reviews_count' => $visible])
            ->loadAvg(['reviews as visible_reviews_avg_rating' => $visible], 'rating');
    }
    public function scopePurchasable($query) {
        return $query->publiclyVisible()->where('stock_kg', '>', 0);
    }
    public function scopePubliclyVisible($query) {
        return $query->where('status', 'ACTIVE')
            ->whereHas('category', fn ($category) => $category->where('status', Category::STATUS_ACTIVE))
            ->whereHas('farmer', fn ($farmer) => $farmer->where('role', User::ROLE_FARMER)
                ->where('account_status', User::STATUS_ACTIVE)->whereNotNull('email_verified_at')->where('selling_enabled', true)
                ->whereHas('latestKycSubmission', fn ($kyc) => $kyc->where('status', 'APPROVED')));
    }
}
