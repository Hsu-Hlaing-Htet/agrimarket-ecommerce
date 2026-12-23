<?php

namespace App\Support;

use App\Models\KycSubmission;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

final class KycDocumentPreview
{
    public static function inspect(User $farmer, ?KycSubmission $submission): array
    {
        $disk = Storage::disk('local');
        $nrcAvailable = KycDocumentPaths::belongsToFarmer($submission?->document_path, (int) $farmer->id, 'nrc')
            && $disk->exists($submission->document_path)
            && $disk->mimeType($submission->document_path) === 'application/pdf';
        $photoAvailable = KycDocumentPaths::belongsToFarmer($submission?->farm_photo_path, (int) $farmer->id, 'photo')
            && $disk->exists($submission->farm_photo_path)
            && in_array($disk->mimeType($submission->farm_photo_path), ['image/jpeg', 'image/png', 'image/webp'], true);

        // PDF page objects are counted only when detectable; an unknown second
        // page remains unavailable rather than showing a misleading preview.
        $nrcPageCount = $nrcAvailable
            ? preg_match_all('/\/Type\s*\/Page\b/', $disk->get($submission->document_path))
            : null;

        return compact('nrcAvailable', 'photoAvailable', 'nrcPageCount');
    }
}
