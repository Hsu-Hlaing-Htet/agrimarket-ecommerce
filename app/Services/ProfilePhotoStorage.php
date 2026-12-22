<?php

namespace App\Services;

use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProfilePhotoStorage
{
    public function store(User $user, UploadedFile $file): string
    {
        $roleFolder = match ($user->role) {
            User::ROLE_FARMER => 'farmers',
            User::ROLE_CUSTOMER => 'customers',
            User::ROLE_DELIVERY_AGENT => 'delivery-agents',
            User::ROLE_ADMIN => 'admins',
            default => throw new \InvalidArgumentException('Unsupported account role.'),
        };
        $directory = 'profiles/'.$roleFolder.'/'.$user->id;
        $slug = trim(substr(Str::slug($user->full_name), 0, 60), '-') ?: 'user';
        $disk = Storage::disk('public');

        $png = $this->encodePng($file);
        if (! $disk->makeDirectory($directory)) {
            throw ValidationException::withMessages(['profile_photo' => __('The profile photo could not be saved. Please try again.')]);
        }
        do {
            $path = $directory.'/'.$slug.'_'.$user->id.'_profile_'.Str::uuid().'.png';
        } while ($disk->exists($path));

        try {
            $stored = $disk->put($path, $png);
        } catch (\Throwable $error) {
            $disk->delete($path);
            throw $error;
        }
        if (! $stored) {
            $disk->delete($path);
            throw ValidationException::withMessages(['profile_photo' => __('The profile photo could not be saved. Please try again.')]);
        }

        return $path;
    }

    public function deleteReplaced(User $user, ?string $oldPath): void
    {
        if (! $oldPath || ! preg_match('~\Aprofiles/(farmers|customers|delivery-agents|admins)/'.preg_quote((string) $user->id, '~').'/[A-Za-z0-9._-]+\z~D', $oldPath)) {
            return;
        }
        if (User::query()->where('profile_photo_path', $oldPath)->exists()) {
            return;
        }

        Storage::disk('public')->delete($oldPath);
    }

    private function encodePng(UploadedFile $file): string
    {
        $mime = $file->getMimeType();
        $sourcePath = $file->getRealPath();
        $dimensions = $sourcePath ? @getimagesize($sourcePath) : false;
        if (! $dimensions || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            || $dimensions[0] < 1 || $dimensions[1] < 1 || $dimensions[0] * $dimensions[1] > 25000000) {
            throw $this->invalidImage();
        }

        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
        };
        if (! $source instanceof GdImage) {
            throw $this->invalidImage();
        }

        try {
            if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
                $orientation = @exif_read_data($sourcePath, 'IFD0')['Orientation'] ?? 1;
                $source = $this->orient($source, (int) $orientation);
            }

            $width = imagesx($source);
            $height = imagesy($source);
            $scale = min(1, 512 / $width, 512 / $height);
            $newWidth = max(1, (int) round($width * $scale));
            $newHeight = max(1, (int) round($height * $scale));
            $target = imagecreatetruecolor($newWidth, $newHeight);
            if (! $target) {
                throw $this->invalidImage();
            }

            try {
                imagealphablending($target, false);
                imagesavealpha($target, true);
                imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
                if (! imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height)) {
                    throw $this->invalidImage();
                }

                ob_start();
                try {
                    if (! imagepng($target, null, 6)) {
                        throw $this->invalidImage();
                    }
                    $png = ob_get_contents();
                } finally {
                    ob_end_clean();
                }

                if (! is_string($png) || $png === '') {
                    throw $this->invalidImage();
                }

                return $png;
            } finally {
                imagedestroy($target);
            }
        } finally {
            imagedestroy($source);
        }
    }

    private function orient(GdImage $image, int $orientation): GdImage
    {
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }
        $angle = match ($orientation) {
            3 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };
        if ($angle !== 0) {
            $rotated = imagerotate($image, $angle, 0);
            if ($rotated instanceof GdImage) {
                imagedestroy($image);
                return $rotated;
            }
        }

        return $image;
    }

    private function invalidImage(): ValidationException
    {
        return ValidationException::withMessages(['profile_photo' => __('Please choose a valid JPG, PNG, or WebP image.')]);
    }
}
