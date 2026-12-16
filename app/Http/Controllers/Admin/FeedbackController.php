<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerFeedback;
use App\Services\CustomerFeedbackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', CustomerFeedback::class);
        $sorts = ['customer' => 'users.first_name', 'rating' => 'customer_feedback.rating', 'message' => 'customer_feedback.message',
            'consent' => 'customer_feedback.public_consent', 'date' => 'customer_feedback.created_at', 'status' => 'customer_feedback.status'];
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', Rule::in(CustomerFeedback::STATUSES)],
            'consent' => ['nullable', Rule::in(['yes', 'no'])], 'sort' => ['nullable', Rule::in(array_keys($sorts))],
            'direction' => ['nullable', 'in:asc,desc'], 'per_page' => ['nullable', 'integer', 'in:15,30,50'],
        ]);
        $sort = $filters['sort'] ?? 'date'; $direction = $filters['direction'] ?? 'desc';
        $query = CustomerFeedback::query()->select('customer_feedback.*')->join('users', 'users.id', '=', 'customer_feedback.user_id')
            ->with('customer:id,first_name,last_name');
        if ($search = trim($filters['search'] ?? '')) {
            $term = '%'.addcslashes($search, '\\%_').'%';
            $query->where(fn ($q) => $q->where('users.first_name', 'like', $term)->orWhere('users.last_name', 'like', $term)->orWhere('customer_feedback.message', 'like', $term));
        }
        $query->when($filters['status'] ?? null, fn ($q, $status) => $q->where('customer_feedback.status', $status));
        if (filled($filters['consent'] ?? null)) $query->where('customer_feedback.public_consent', $filters['consent'] === 'yes');
        $feedback = $query->orderBy($sorts[$sort], $direction)->orderBy('customer_feedback.id', $direction)
            ->paginate((int)($filters['per_page'] ?? 15))->withQueryString();
        return response()->view('admin.feedback.index', compact('feedback', 'filters', 'sort', 'direction'))->header('Cache-Control', 'private, no-store');
    }

    public function show(CustomerFeedback $feedback)
    {
        Gate::authorize('view', $feedback);
        return response()->view('admin.feedback.show', ['feedback' => $feedback->load(['customer:id,first_name,last_name', 'moderator:id,first_name,last_name'])])->header('Cache-Control', 'private, no-store');
    }

    public function moderate(Request $request, CustomerFeedback $feedback, CustomerFeedbackService $service)
    {
        Gate::authorize('moderate', $feedback);
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject,hide'], 'revision' => ['required', 'string', 'size:64'],
            'message' => ['prohibited'], 'rating' => ['prohibited'], 'public_consent' => ['prohibited'],
            'user_id' => ['prohibited'], 'demo_key' => ['prohibited'],
        ]);
        $service->moderate($request->user(), $feedback, $data['action'], $data['revision']);
        return redirect()->back()->with('success', 'Feedback moderation saved. Public display still requires customer consent.');
    }
}
