<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\KycSubmission;
use App\Services\FarmerReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class FarmerController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->hasRole(User::ROLE_ADMIN) && $request->user()->isActive(), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['verified', 'new'])],
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'SUSPENDED', 'BANNED', 'PENDING', 'REJECTED'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $tab = $filters['tab'] ?? 'verified';
        $statuses = $tab === 'verified' ? ['ACTIVE', 'SUSPENDED', 'BANNED'] : ['PENDING', 'REJECTED'];
        if (! in_array($filters['status'] ?? '', $statuses, true)) unset($filters['status']);
        $query = User::query()->where('role', User::ROLE_FARMER)
            ->with(['farmerProfile', 'latestKycSubmission'])
            ->whereHas('latestKycSubmission', fn ($q) => $q->whereIn('status', $tab === 'verified' ? ['APPROVED'] : ['PENDING', 'REJECTED']));
        if ($search = trim($filters['search'] ?? '')) {
            $term = '%'.addcslashes($search, '\\%_').'%';
            $query->where(fn ($q) => $q->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term)
                ->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term)
                ->orWhereHas('farmerProfile', fn ($farm) => $farm->where('farm_name', 'like', $term)));
        }
        if ($status = $filters['status'] ?? null) {
            $tab === 'verified' ? $query->where('account_status', $status)
                : $query->whereHas('latestKycSubmission', fn ($q) => $q->where('status', $status));
        }
        if ($tab === 'new') {
            $query->orderByRaw("(SELECT status FROM kyc_submissions WHERE farmer_id = users.id ORDER BY id DESC LIMIT 1) = 'PENDING' DESC");
        }
        $farmers = $query->orderBy('created_at')->orderBy('id')->paginate(15)->withQueryString();
        $pendingCount = User::where('role', User::ROLE_FARMER)->whereHas('latestKycSubmission', fn ($q) => $q->where('status', 'PENDING'))->count();
        return view('admin.farmers.index', compact('farmers', 'filters', 'tab', 'statuses', 'pendingCount'));
    }

    public function show(Request $request, User $farmer)
    {
        $this->authorizeAdmin($request);
        abort_unless($farmer->hasRole(User::ROLE_FARMER), 404);
        $farmer->load(['farmerProfile', 'latestKycSubmission.reviewer', 'kycSubmissions.reviewer', 'farmerAccountActions.admin']);
        $list = $request->validate(['tab' => ['nullable', Rule::in(['verified', 'new'])], 'search' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', 'string', 'max:20'], 'page' => ['nullable', 'integer', 'min:1']]);
        return view('admin.farmers.show', compact('farmer', 'list'));
    }

    public function update(Request $request, User $farmer, FarmerReviewService $service)
    {
        $this->authorizeAdmin($request);
        abort_unless($farmer->hasRole(User::ROLE_FARMER), 404);
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject', 'suspend', 'ban', 'reactivate', 'unban'])],
            'reason' => ['required_if:action,reject,suspend,ban', 'nullable', 'string', 'max:2000'],
            'submission_id' => ['required_if:action,approve,reject', 'nullable', 'integer'],
            'expected_status' => ['required_unless:action,approve,reject', 'nullable', Rule::in(['ACTIVE', 'SUSPENDED', 'BANNED'])],
        ]);
        if (in_array($data['action'], ['approve', 'reject'], true)) {
            $service->review($request->user(), $farmer, (int) $data['submission_id'], $data['action'] === 'approve' ? 'APPROVED' : 'REJECTED', $data['reason'] ?? null);
        } else {
            $service->accountAction($request->user(), $farmer, $data['action'], $data['expected_status'], $data['reason'] ?? null);
        }
        $message = 'Farmer '.match ($data['action']) {
            'approve' => 'registration approved.', 'reject' => 'registration rejected.',
            'suspend' => 'account suspended.', 'ban' => 'account banned.',
            'reactivate' => 'account reactivated.', 'unban' => 'ban removed. The account remains suspended until reactivated.',
        };
        if ($request->expectsJson()) return response()->json(['message' => $message]);
        return back()->with('success', $message);
    }

    public function document(Request $request, User $farmer, KycSubmission $submission, string $kind)
    {
        $this->authorizeAdmin($request);
        abort_unless($farmer->hasRole(User::ROLE_FARMER) && $submission->farmer_id === $farmer->id, 404);
        abort_unless(in_array($kind, ['nrc', 'photo'], true), 404);
        $path = $kind === 'nrc' ? $submission->document_path : $submission->farm_photo_path;
        abort_unless($path && str_starts_with($path, 'farmer-kyc/'.$farmer->id.'/') && Storage::disk('local')->exists($path), 404);
        $mime = Storage::disk('local')->mimeType($path);
        abort_unless(in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true), 415);
        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $mime, 'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "sandbox; default-src 'none'; frame-ancestors 'self'",
        ]);
    }
}
