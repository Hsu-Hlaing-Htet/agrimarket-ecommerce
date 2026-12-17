<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\SaveFeedbackRequest;
use App\Models\CustomerFeedback;
use App\Services\CustomerFeedbackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('create', CustomerFeedback::class);
        $feedback = $request->user()->customerFeedback()->latest('id')->paginate(10);
        return response()->view('customer.feedback.index', compact('feedback'))->header('Cache-Control', 'private, no-store');
    }

    public function store(SaveFeedbackRequest $request, CustomerFeedbackService $service)
    {
        $service->submit($request->user(), $request->validated());
        return redirect()->route('customer.feedback.index')->with('success', 'Feedback submitted. It will stay hidden until shown by an Admin.');
    }

    public function edit(CustomerFeedback $feedback)
    {
        Gate::authorize('update', $feedback);
        return response()->view('customer.feedback.edit', compact('feedback'))->header('Cache-Control', 'private, no-store');
    }

    public function update(SaveFeedbackRequest $request, CustomerFeedback $feedback, CustomerFeedbackService $service)
    {
        $service->submit($request->user(), $request->validated(), $feedback);
        return redirect()->route('customer.feedback.index')->with('success', 'Feedback updated. It will stay hidden until shown again by an Admin.');
    }
}
