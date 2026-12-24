<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerFeedback;
use App\Services\CustomerFeedbackService;
use App\Support\TableCsvExporter;
use App\Support\NameSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', CustomerFeedback::class);
        $sorts = ['customer' => 'users.first_name', 'rating' => 'customer_feedback.rating', 'message' => 'customer_feedback.message',
            'consent' => 'customer_feedback.public_consent', 'date' => 'customer_feedback.created_at', 'status' => null];
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', Rule::in(['visible', 'hidden'])],
            'consent' => ['nullable', Rule::in(['yes', 'no'])], 'sort' => ['nullable', Rule::in(array_keys($sorts))],
            'direction' => ['nullable', 'in:asc,desc'], 'per_page' => ['nullable', 'integer', 'in:15,30,50'],
            'export' => ['nullable', 'in:csv'],
        ]);
        $sort = $filters['sort'] ?? 'date'; $direction = $filters['direction'] ?? 'desc';
        $query = CustomerFeedback::query()->select('customer_feedback.*')->join('users', 'users.id', '=', 'customer_feedback.user_id')
            ->with('customer:id,first_name,last_name,role');
        if ($search = NameSearch::normalize($filters['search'] ?? '')) {
            $term = '%'.addcslashes($search, '\\%_').'%';
            $query->where(function ($q) use ($search, $term): void {
                NameSearch::orWhere($q, ['users.first_name', 'users.last_name'], $search);
                $q->orWhere('customer_feedback.message', 'like', $term);
            });
        }
        if (($filters['status'] ?? null) === 'visible') {
            $query->whereIn('customer_feedback.id', CustomerFeedback::publiclyVisible()->select('customer_feedback.id'));
        } elseif (($filters['status'] ?? null) === 'hidden') {
            $query->hiddenFromPublic();
        }
        if (filled($filters['consent'] ?? null)) $query->where('customer_feedback.public_consent', $filters['consent'] === 'yes');
        if ($sort === 'status') {
            $demoCondition = app()->environment('local') ? '' : ' AND customer_feedback.demo_key IS NULL';
            $query->orderByRaw("CASE WHEN customer_feedback.status = 'APPROVED' AND customer_feedback.public_consent = 1 AND users.role = 'CUSTOMER'{$demoCondition} THEN 1 ELSE 0 END {$direction}");
        } else {
            $query->orderBy($sorts[$sort], $direction);
        }
        $query->orderBy('customer_feedback.id', $direction);
        if (($filters['export'] ?? null) === 'csv') {
            return TableCsvExporter::download($query, 'customer-feedback.csv',
                ['Customer', 'Rating', 'Feedback', 'Public Consent', 'Submitted At', 'Visibility'],
                fn (CustomerFeedback $entry) => [$entry->customer?->full_name, $entry->rating, $entry->message,
                    $entry->public_consent ? 'Yes' : 'No', $entry->created_at?->toDateTimeString(), $entry->isVisible() ? 'Visible' : 'Hidden']);
        }
        $feedback = $query->paginate((int)($filters['per_page'] ?? 15))->withQueryString();
        return response()->view('admin.feedback.index', compact('feedback', 'filters', 'sort', 'direction'))->header('Cache-Control', 'private, no-store');
    }

    public function show(CustomerFeedback $feedback)
    {
        Gate::authorize('view', $feedback);
        return response()->view('admin.feedback.show', ['feedback' => $feedback->load(['customer:id,first_name,last_name,role', 'moderator:id,first_name,last_name'])])->header('Cache-Control', 'private, no-store');
    }

    public function moderate(Request $request, CustomerFeedback $feedback, CustomerFeedbackService $service)
    {
        Gate::authorize('moderate', $feedback);
        $data = $request->validate([
            'action' => ['required', 'in:show,hide'], 'revision' => ['required', 'string', 'size:64'],
            'message' => ['prohibited'], 'rating' => ['prohibited'], 'public_consent' => ['prohibited'],
            'user_id' => ['prohibited'], 'demo_key' => ['prohibited'],
        ]);
        $service->moderate($request->user(), $feedback, $data['action'], $data['revision']);
        $message = $data['action'] === 'show' ? 'Feedback is visible.' : 'Feedback is hidden.';
        if ($request->expectsJson()) {
            $feedback->refresh()->load('customer:id,first_name,last_name,role');
            return response()->json([
                'badge' => view('components.feedback.visibility-badge', compact('feedback'))->render(),
                'actions' => view('components.feedback.moderation-actions', compact('feedback'))->render(),
                'message' => $message,
            ]);
        }
        return redirect()->back()->with('success', $message);
    }
}
