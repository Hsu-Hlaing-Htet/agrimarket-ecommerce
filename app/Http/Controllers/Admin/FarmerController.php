<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\KycSubmission;
use App\Services\FarmerReviewService;
use App\Support\TableCsvExporter;
use App\Support\KycDocumentPaths;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FarmerController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->hasRole(User::ROLE_ADMIN) && $request->user()->isActive(), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);
        if ($request->query('pending_count') === '1' && $request->wantsJson()) {
            return response()->json(['pending_count' => $this->pendingCount()])->header('Cache-Control', 'private, no-store');
        }
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['verified', 'new'])],
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'SUSPENDED', 'BANNED', 'PENDING', 'REJECTED'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', Rule::in(['name', 'email', 'phone', 'farm', 'status', 'date'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'export' => ['nullable', Rule::in(['csv'])],
        ]);
        $tab = $filters['tab'] ?? 'verified';
        $statuses = $tab === 'verified' ? ['ACTIVE', 'SUSPENDED', 'BANNED'] : ['PENDING', 'REJECTED'];
        if (filled($filters['status'] ?? null) && ! in_array($filters['status'], $statuses, true)) {
            throw ValidationException::withMessages(['status' => 'Choose a status available for this tab.']);
        }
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
        $sort = $filters['sort'] ?? 'date';
        $direction = $filters['direction'] ?? 'asc';
        $query->orderBy(match ($sort) {
            'email' => 'users.email', 'phone' => 'users.phone',
            'farm' => \App\Models\FarmerProfile::query()->select('farm_name')->whereColumn('farmer_profiles.user_id', 'users.id'),
            'status' => $tab === 'verified' ? 'users.account_status' : \App\Models\KycSubmission::query()->select('status')->whereColumn('kyc_submissions.farmer_id', 'users.id')->latest('id')->limit(1),
            'date' => $tab === 'verified' ? \App\Models\KycSubmission::query()->select('reviewed_at')->whereColumn('kyc_submissions.farmer_id', 'users.id')->latest('id')->limit(1) : 'users.created_at',
            default => 'users.first_name',
        }, $direction);
        if ($sort === 'name') $query->orderBy('users.last_name', $direction);
        $query->orderBy('users.id');
        if (($filters['export'] ?? null) === 'csv') {
            return TableCsvExporter::download($query, 'farmers-'.$tab.'.csv',
                ['Full Name', 'Email', 'Phone Number', 'Farm Name', $tab === 'verified' ? 'Account Status' : 'Application Status', $tab === 'verified' ? 'Approved At' : 'Registered At'],
                fn (User $farmer) => [$farmer->full_name, $farmer->email, $farmer->phone, $farmer->farmerProfile?->farm_name,
                    $tab === 'verified' ? $farmer->account_status : $farmer->latestKycSubmission?->status,
                    ($tab === 'verified' ? $farmer->latestKycSubmission?->reviewed_at : $farmer->created_at)?->toDateTimeString()]);
        }
        $farmers = $query->paginate(15)->withQueryString();
        $pendingCount = $this->pendingCount();
        return view('admin.farmers.index', compact('farmers', 'filters', 'tab', 'statuses', 'pendingCount'));
    }

    public function show(Request $request, User $farmer)
    {
        $this->authorizeAdmin($request);
        abort_unless($farmer->hasRole(User::ROLE_FARMER), 404);
        $farmer->load(['farmerProfile', 'latestKycSubmission.reviewer', 'farmerAccountActions']);
        $list = $request->validate(['tab' => ['nullable', Rule::in(['verified', 'new'])], 'search' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', 'string', 'max:20'], 'sort' => ['nullable', Rule::in(['name', 'email', 'phone', 'farm', 'status', 'date'])], 'direction' => ['nullable', Rule::in(['asc', 'desc'])], 'page' => ['nullable', 'integer', 'min:1']]);
        $submission = $farmer->latestKycSubmission;
        $disk = Storage::disk('local');
        $nrcAvailable = KycDocumentPaths::belongsToFarmer($submission?->document_path, (int) $farmer->id, 'nrc')
            && $disk->exists($submission->document_path)
            && $disk->mimeType($submission->document_path) === 'application/pdf';
        $photoAvailable = KycDocumentPaths::belongsToFarmer($submission?->farm_photo_path, (int) $farmer->id, 'photo')
            && $disk->exists($submission->farm_photo_path)
            && in_array($disk->mimeType($submission->farm_photo_path), ['image/jpeg', 'image/png', 'image/webp'], true);
        $nrcPageCount = null;
        if ($nrcAvailable) {
            // A best-effort count of page objects. Unknown PDFs keep the back preview unavailable.
            $pdf = $disk->get($submission->document_path);
            $nrcPageCount = preg_match_all('/\/Type\s*\/Page\b/', $pdf);
        }
        return view('admin.farmers.show', compact('farmer', 'list', 'nrcAvailable', 'photoAvailable', 'nrcPageCount'));
    }

    public function update(Request $request, User $farmer, FarmerReviewService $service)
    {
        $this->authorizeAdmin($request);
        abort_unless($farmer->hasRole(User::ROLE_FARMER), 404);
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject', 'ban', 'unban'])],
            'reason' => ['required_if:action,reject,ban', 'nullable', 'string', 'max:2000'],
            'submission_id' => ['required_if:action,approve,reject', 'nullable', 'integer'],
            'expected_status' => ['required_unless:action,approve,reject', 'nullable', Rule::in(['ACTIVE', 'BANNED'])],
        ]);
        if (in_array($data['action'], ['approve', 'reject'], true)) {
            $service->review($request->user(), $farmer, (int) $data['submission_id'], $data['action'] === 'approve' ? 'APPROVED' : 'REJECTED', $data['reason'] ?? null);
        } else {
            $service->accountAction($request->user(), $farmer, $data['action'], $data['expected_status'], $data['reason'] ?? null);
        }
        $message = 'Farmer '.match ($data['action']) {
            'approve' => 'registration approved.', 'reject' => 'registration rejected.',
            'ban' => 'account banned.',
            'unban' => 'unbanned. Selling still requires KYC approval and permission.',
        };
        if ($request->expectsJson()) return response()->json([
            'message' => $message,
            'pending_count' => in_array($data['action'], ['approve', 'reject'], true) ? $this->pendingCount() : null,
        ]);
        return back()->with('success', $message);
    }

    private function pendingCount(): int
    {
        return User::where('role', User::ROLE_FARMER)
            ->whereHas('latestKycSubmission', fn ($query) => $query->where('status', 'PENDING'))->count();
    }

    public function document(Request $request, User $farmer, KycSubmission $submission, string $kind)
    {
        $this->authorizeAdmin($request);
        abort_unless($farmer->hasRole(User::ROLE_FARMER) && $submission->farmer_id === $farmer->id, 404);
        abort_unless(in_array($kind, ['nrc', 'photo'], true), 404);
        $path = $kind === 'nrc' ? $submission->document_path : $submission->farm_photo_path;
        abort_unless(KycDocumentPaths::belongsToFarmer($path, (int) $farmer->id, $kind) && Storage::disk('local')->exists($path), 404);
        $mime = Storage::disk('local')->mimeType($path);
        abort_unless(in_array($mime, $kind === 'nrc' ? ['application/pdf'] : ['image/jpeg', 'image/png', 'image/webp'], true), 415);
        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $mime, 'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "sandbox; default-src 'none'; frame-ancestors 'self'",
        ]);
    }
}
