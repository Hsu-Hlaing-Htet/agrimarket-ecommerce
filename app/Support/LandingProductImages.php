<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;

final class LandingProductImages
{
    public static function resolve(Product $product): array
    {
        $images = $product->images->sortByDesc('is_main');
        $main = $images->first();
        $seedImage = fn ($image) => preg_match('~(?:-demo-farmer-|-demo-)[0-9]+$~', $product->slug)
            && preg_match('~^products/[0-9]+/demo-[0-9]+-[0-9]+\.jpg$~', $image->path);
        if ($main && $seedImage($main)) {
            $name = mb_strtolower($product->name);
            $crop = match (true) {
                str_contains($name, 'mango') => 'mango',
                str_contains($name, 'tomato') => 'tomato',
                str_contains($name, 'carrot') => 'carrots',
                str_contains($name, 'onion') => 'onion',
                str_contains($name, 'cabbage') => 'cabbage',
                default => null,
            };
            $path = $crop ? 'images/hero/'.$crop.'.webp' : null;
            return ['main' => $path && is_file(public_path($path)) ? asset($path) : null, 'second' => null, 'cutout' => true];
        }
        // Preserve uploaded photography; skip missing files and synthetic alternate images.
        $photos = $images->filter(fn ($image) => !$seedImage($image) && Storage::disk('public')->exists($image->path))->take(2)->values();
        return [
            'main' => isset($photos[0]) ? Storage::url($photos[0]->path) : null,
            'second' => isset($photos[1]) ? Storage::url($photos[1]->path) : null,
            'cutout' => false,
        ];
    }
}
