<?php

namespace App\Services;

use App\Models\User;
use App\Models\KycSubmission;
use App\Support\MyanmarNrc;
use App\Support\KycDocumentPaths;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

class FarmerSubmissionService
{
    // The caller must own the outer transaction for account creation. Files are
    // removed on failure; previous submissions and their files are never replaced.
    public function submit(User $user, array $data): KycSubmission
    {
        $paths = [];
        try {
            return DB::transaction(function () use ($user, $data, &$paths) {
                $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                abort_unless($user->hasRole(User::ROLE_FARMER) && $user->isActive(), 403);
                $latest = $user->kycSubmissions()->latest('id')->first();
                if ($latest && $latest->status !== 'REJECTED') {
                    throw ValidationException::withMessages(['application' => 'Only rejected applications can be resubmitted.']);
                }
                $canonicalNrc = MyanmarNrc::canonicalize($data['nrc_number']);
                $user->nrc = $canonicalNrc;
                $user->nrc_fingerprint = MyanmarNrc::fingerprint($canonicalNrc);
                KycDocumentPaths::ensureDirectories((int) $user->id);
                $document = KycDocumentPaths::newPath($user, 'nrc', $data['nrc_document']);
                $paths[] = $document;
                if (! Storage::disk('local')->putFileAs(dirname($document), $data['nrc_document'], basename($document))) {
                    throw ValidationException::withMessages(['nrc_document' => 'The NRC PDF could not be stored. Select the file again and retry.']);
                }
                $photo = null;
                if (! empty($data['farm_photo'])) {
                    $photo = KycDocumentPaths::newPath($user, 'photo', $data['farm_photo']);
                    $paths[] = $photo;
                    if (! Storage::disk('local')->putFileAs(dirname($photo), $data['farm_photo'], basename($photo))) {
                        throw ValidationException::withMessages(['farm_photo' => 'The farm photo could not be stored. Select the file again and retry.']);
                    }
                }
                $farm = array_replace(['village_ward' => null, 'ownership_type' => null, 'description' => null], $data['farm']);
                $user->farmerProfile()->updateOrCreate([], $farm);
                $submission = $user->kycSubmissions()->create([
                    'farm_snapshot' => $farm,
                    'personal_snapshot' => $user->only(['first_name', 'last_name', 'gender', 'email', 'phone', 'address', 'township', 'state_region', 'date_of_birth']),
                    'nrc_number' => MyanmarNrc::canonicalize($data['nrc_number']),
                    'document_path' => $document, 'farm_photo_path' => $photo, 'status' => 'PENDING',
                ]);
                $user->selling_enabled = false;
                $user->save();
                return $submission;
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($paths);
            if ($error instanceof QueryException && (str_contains($error->getMessage(), 'users_nrc_fingerprint_unique')
                || str_contains($error->getMessage(), 'users.nrc_fingerprint'))) {
                throw ValidationException::withMessages(['nrc_number' => 'This NRC number is already assigned to an account.']);
            }
            throw $error;
        }
    }
}
