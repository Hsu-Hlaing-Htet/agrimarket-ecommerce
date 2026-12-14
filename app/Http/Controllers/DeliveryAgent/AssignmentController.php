<?php

namespace App\Http\Controllers\DeliveryAgent;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAssignment;
use App\Services\DeliveryAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function availability(Request $request): RedirectResponse
    {
        $data = $request->validate(['is_online' => ['required','boolean']]);
        DB::transaction(function () use ($request, $data): void {
            $agent = \App\Models\User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($agent->hasRole(\App\Models\User::ROLE_DELIVERY_AGENT) && $agent->isActive(), 403);
            if (! $data['is_online'] && DeliveryAssignment::query()->where('agent_id',$agent->id)->whereIn('status',['PENDING','ACCEPTED'])->exists()) {
                throw ValidationException::withMessages(['is_online' => 'Respond to or complete active assignments before going offline.']);
            }
            $agent->is_online = (bool) $data['is_online'];
            $agent->save();
        }, 3);

        return back()->with('success',$data['is_online'] ? 'You are now online for delivery offers.' : 'You are now offline.');
    }

    public function index(Request $request): View
    {
        $assignments = DeliveryAssignment::query()->where('agent_id',$request->user()->id)->where('status','PENDING')
            ->where('expires_at','>',now())->with(['order.items','order.farmer'])->orderBy('expires_at')->paginate(15)->withQueryString();
        return view('delivery-agent.assignments.index', compact('assignments'));
    }

    public function respond(Request $request, DeliveryAssignment $assignment, string $action, DeliveryAssignmentService $service): RedirectResponse
    {
        abort_unless(in_array($action,['accept','reject'],true),404);
        $data = $request->validate(['reason' => [$action === 'reject' ? 'required' : 'nullable','string','max:1000']]);
        $updated = $service->respond($request->user(),$assignment,$action,$data['reason'] ?? null);
        if ($updated->status === 'EXPIRED') {
            throw \Illuminate\Validation\ValidationException::withMessages(['assignment' => 'This offer has expired.']);
        }
        return back()->with('success',$action === 'accept' ? 'Delivery assignment accepted.' : 'Offer declined. The order is available for reassignment.');
    }
}
