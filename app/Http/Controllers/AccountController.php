<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use App\Models\KycSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Support\EmailUniqueness;
use App\Support\EmailVerificationDelivery;
use App\Support\KycDocumentPaths;
use App\Support\KycDocumentPreview;
use App\Services\ProfilePhotoStorage;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AccountController extends Controller
{
    public function show(): View
    {
        $user = request()->user()->fresh();
        if ($user->hasRole('FARMER')) $user->loadMissing(['farmerProfile', 'latestKycSubmission']);

        return view($user->hasRole('CUSTOMER') ? 'account.customer-profile' : 'account.role-profile', [
            'user' => $user,
            'kycPreview' => $user->hasRole('FARMER') ? KycDocumentPreview::inspect($user, $user->latestKycSubmission) : null,
        ]);
    }

    public function edit(): View
    {
        $user = request()->user()->fresh();
        if ($user->hasRole('FARMER')) $user->loadMissing(['farmerProfile', 'latestKycSubmission']);

        return view($user->hasRole('CUSTOMER') ? 'account.customer-profile' : 'account.role-profile', [
            'user' => $user,
            'kycPreview' => $user->hasRole('FARMER') ? KycDocumentPreview::inspect($user, $user->latestKycSubmission) : null,
        ]);
    }

    public function update(UpdateProfileRequest $request, ProfilePhotoStorage $profilePhotos): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $emailChanged = $user->email !== $data['email'];
        $passwordChanged = ! empty($data['password']);
        $newPhotoPath = null;
        $oldPhotoPath = null;

        try {
            DB::transaction(function () use ($user, $data, $emailChanged, $passwordChanged, $profilePhotos, &$newPhotoPath, &$oldPhotoPath): void {
                $user = \App\Models\User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $oldPhotoPath = $user->profile_photo_path;
                $user->fill(collect($data)->only(['first_name', 'last_name', 'gender', 'email', 'phone', 'address', 'township', 'state_region'])->all());
                if (! empty($data['profile_photo'])) {
                    $newPhotoPath = $profilePhotos->store($user, $data['profile_photo']);
                }
                if ($newPhotoPath) $user->profile_photo_path = $newPhotoPath;
                if ($emailChanged) $user->email_verified_at = null;
                if ($passwordChanged) {
                    $user->password = $data['password'];
                    $user->revokeAccess();
                }
                $user->save();
            });
        } catch (\Throwable $exception) {
            if ($newPhotoPath) Storage::disk('public')->delete($newPhotoPath);
            if ($exception instanceof QueryException && EmailUniqueness::isConflict($exception)) {
                throw ValidationException::withMessages(['email' => EmailUniqueness::MESSAGE]);
            }

            throw $exception;
        }
        if ($newPhotoPath) $profilePhotos->deleteReplaced($user, $oldPhotoPath);
        $user->refresh();

        if ($passwordChanged) {
            $request->session()->put('access_generation', $user->accessGeneration());
        }

        if ($emailChanged) {
            if ($user->hasRole('CUSTOMER') || $user->hasRole('FARMER')) {
                try {
                    EmailVerificationDelivery::send($user);
                } catch (TransportExceptionInterface $error) {
                    report($error);

                    return redirect()->route('verification.notice')
                        ->with('warning', 'Your new email was saved, but the verification email could not be sent. Please request another link.');
                }

                return redirect()->route('verification.notice')->with('status', 'email-changed');
            }

            $user->sendEmailVerificationNotification();

            return redirect()->route('account.show')->with('status', 'email-changed');
        }

        return redirect()->route('account.show')->with('status', 'profile-updated');
    }

    public function document(Request $request, KycSubmission $submission, string $kind): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('FARMER') && $submission->farmer_id === $user->id, 404);
        abort_unless(in_array($kind, ['nrc', 'photo'], true), 404);
        $path = $kind === 'nrc' ? $submission->document_path : $submission->farm_photo_path;
        abort_unless(KycDocumentPaths::belongsToFarmer($path, (int) $user->id, $kind)
            && Storage::disk('local')->exists($path), 404);
        $mime = Storage::disk('local')->mimeType($path);
        abort_unless(in_array($mime, $kind === 'nrc' ? ['application/pdf'] : ['image/jpeg', 'image/png', 'image/webp'], true), 415);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "sandbox; default-src 'none'; frame-ancestors 'self'",
        ]);
    }
}
