<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContactMessageController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9][0-9\s().-]{6,30}$/'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:5000'],
            'submission_token' => ['required', 'uuid'],
        ]);

        if (! hash_equals((string) $request->session()->get('contact_submission_token', ''), $data['submission_token'])) {
            throw ValidationException::withMessages([
                'submission_token' => __('This form has expired. Refresh the page and try again.'),
            ]);
        }

        try {
            ContactMessage::query()->firstOrCreate(
                ['submission_token' => $data['submission_token']],
                [
                    'user_id' => $request->user()?->id,
                    'name' => trim($data['name']),
                    'email' => mb_strtolower(trim($data['email'])),
                    'phone' => trim($data['phone']),
                    'subject' => trim($data['subject']),
                    'message' => trim($data['message']),
                ],
            );
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput($request->except('submission_token'))
                ->with('error', 'Your message could not be sent. Please try again.');
        }

        $request->session()->put('contact_submission_token', (string) Str::uuid());

        return redirect()->route('contact')->with('success', 'Your message was sent successfully.');
    }
}
