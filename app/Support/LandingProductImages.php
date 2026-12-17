<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;

final class LandingProductImages
{
    public static function resolve(Product $product): array
    {
        $images = $product->images->sortByDesc('is_main');
        $seedImage = fn ($image) => preg_match('~^products/[0-9]+/demo-[0-9]+-[0-9]+\.jpg$~', $image->path);
        // Legacy generated demo illustrations are not product photography.
        $disk = Storage::disk('public');
        $gallery = $images
            ->filter(fn ($image) => is_string($image->path) && $image->path !== ''
                && !$seedImage($image) && $disk->exists($image->path))
            ->map(fn ($image) => $disk->url($image->path))
            ->values();
        return [
            'main' => $gallery->get(0),
            'second' => $gallery->get(1),
            'gallery' => $gallery,
            'cutout' => false,
        ];
    }
}
