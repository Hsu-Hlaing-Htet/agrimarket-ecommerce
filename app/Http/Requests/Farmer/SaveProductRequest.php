<?php
namespace App\Http\Requests\Farmer;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class SaveProductRequest extends FormRequest {
    public function authorize(): bool { return $this->user()?->canSell() ?? false; }
    public function rules(): array {
        $product = $this->route('product');
        return [
            'name' => ['required','string','max:160'],
            'category_id' => ['required','integer',Rule::exists('categories','id'), function ($attribute, $value, $fail) use ($product) {
                if ($product instanceof \App\Models\Product && (int) $value === (int) $product->category_id) return;
                if (! Category::whereKey($value)->where('status', Category::STATUS_ACTIVE)->exists()) {
                    $fail(__('Choose an active category.'));
                }
            }],
            'description' => ['required','string','max:5000'],
            'price_mmk_per_kg' => ['required','regex:/\A(?:0|[1-9][0-9]{0,13})\z/','not_in:0'],
            'stock_kg' => $product ? ['prohibited'] : ['required','regex:/\A(?:0|[1-9][0-9]{0,9})(?:\.(?:00|25|50|75))?\z/'],

            'images' => [$product ? 'sometimes' : 'required','array','min:1','max:3'],
            'images.*' => ['required','image','mimes:jpg,jpeg,png,webp','extensions:jpg,jpeg,png,webp','max:2048'],
            'main_image' => ['required_with:images','nullable','integer','min:0','max:2', function ($attribute, $value, $fail) { if ($this->hasFile('images') && (int) $value >= count($this->file('images'))) $fail(__('Choose a main image from the uploaded images.')); }],
        ];
    }
}
