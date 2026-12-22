<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KycDocumentPaths
{
    private const FOLDERS = ['nrc-documents', 'farm-documents', 'farm-photos'];

    public static function root(int $farmerId): string
    {
        return 'kyc/farmer-'.$farmerId;
    }

    public static function ensureDirectories(int $farmerId): void
    {
        $disk = Storage::disk('local');
        foreach (self::FOLDERS as $folder) {
            if (! $disk->makeDirectory(self::root($farmerId).'/'.$folder)) {
                throw ValidationException::withMessages([
                    'nrc_document' => 'The KYC documents could not be stored. Please try again.',
                ]);
            }
        }
    }

    public static function newPath(User $farmer, string $kind, UploadedFile $file): string
    {
        $type = match ($kind) {
            'nrc' => ['nrc-documents', 'nrc'],
            'farm-document' => ['farm-documents', 'farm-document'],
            'photo' => ['farm-photos', 'farm-photo'],
            default => throw new \InvalidArgumentException('Unsupported KYC document type.'),
        };
        $extension = match ([$kind, $file->getMimeType()]) {
            ['nrc', 'application/pdf'], ['farm-document', 'application/pdf'] => 'pdf',
            ['photo', 'image/jpeg'] => 'jpg',
            ['photo', 'image/png'] => 'png',
            ['photo', 'image/webp'] => 'webp',
            default => throw ValidationException::withMessages([
                $kind === 'photo' ? 'farm_photo' : 'nrc_document' => 'Please select a supported document type.',
            ]),
        };
        $slug = substr(Str::slug($farmer->full_name), 0, 60);
        $slug = trim($slug, '-');
        $slug = $slug !== '' ? $slug : 'farmer';
        $directory = self::root((int) $farmer->id).'/'.$type[0];

        do {
            $path = $directory.'/'.$slug.'_'.$farmer->id.'_'.$type[1].'_'.Str::uuid().'.'.$extension;
        } while (Storage::disk('local')->exists($path));

        return $path;
    }

    public static function belongsToFarmer(?string $path, int $farmerId, string $kind): bool
    {
        if (! $path || str_contains($path, '\\') || str_contains($path, '..')) {
            return false;
        }

        $folder = match ($kind) {
            'nrc' => 'nrc-documents',
            'photo' => 'farm-photos',
            default => null,
        };
        if (! $folder) {
            return false;
        }

        foreach (['farmer-kyc/'.$farmerId.'/', self::root($farmerId).'/'.$folder.'/'] as $prefix) {
            if (str_starts_with($path, $prefix)
                && preg_match('/\A[A-Za-z0-9._-]+\z/D', substr($path, strlen($prefix)))) {
                return true;
            }
        }

        return false;
    }
}
