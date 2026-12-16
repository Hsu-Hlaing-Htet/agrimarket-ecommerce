<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Product extends Model {
    use SoftDeletes;
    protected $fillable = ['category_id','name','slug','description','price_mmk_per_kg','stock_kg','status'];
    public function farmer() { return $this->belongsTo(User::class, 'farmer_id'); }
    public function category() { return $this->belongsTo(Category::class); }
    public function images() { return $this->hasMany(ProductImage::class)->orderBy('position'); }
    public function scopePurchasable($query) {
        return $query->publiclyVisible()->where('stock_kg', '>', 0);
    }
    public function scopePubliclyVisible($query) {
        return $query->where('status', 'ACTIVE')
            ->whereHas('category', fn ($category) => $category->where('status', Category::STATUS_ACTIVE))
            ->whereHas('farmer', fn ($farmer) => $farmer->where('role', User::ROLE_FARMER)
                ->where('account_status', User::STATUS_ACTIVE)->where('selling_enabled', true)
                ->whereHas('latestKycSubmission', fn ($kyc) => $kyc->where('status', 'APPROVED')));
    }
}
