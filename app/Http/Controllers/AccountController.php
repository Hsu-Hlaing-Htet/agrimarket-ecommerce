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

class AccountController extends Controller
{
    public function show(): View
    {
        $user = request()->user();
        if ($user->hasRole('FARMER')) $user->loadMissing(['farmerProfile', 'latestKycSubmission']);

        return view($user->hasRole('CUSTOMER') ? 'account.customer-profile' : 'account.role-profile', [
            'user' => $user,
        ]);
    }

    public function edit(): View
    {
        $user = request()->user();
        if ($user->hasRole('FARMER')) $user->loadMissing(['farmerProfile', 'latestKycSubmission']);

        return view($user->hasRole('CUSTOMER') ? 'account.customer-profile' : 'account.role-profile', [
            'user' => $user,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $emailChanged = $user->email !== $data['email'];
        $passwordChanged = ! empty($data['password']);

        DB::transaction(function () use ($user, $data, $emailChanged, $passwordChanged): void {
            $user->fill(collect($data)->only(['first_name', 'last_name', 'gender', 'email', 'phone', 'address', 'township', 'state_region'])->all());
            if ($emailChanged) $user->email_verified_at = null;
            if ($passwordChanged) {
                $user->password = $data['password'];
                $user->revokeAccess();
            }
            $user->save();
        });

        if ($passwordChanged) {
            $request->session()->put('access_generation', $user->accessGeneration());
        }

        if ($emailChanged) {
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
        abort_unless($path && str_starts_with($path, 'farmer-kyc/'.$user->id.'/')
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
