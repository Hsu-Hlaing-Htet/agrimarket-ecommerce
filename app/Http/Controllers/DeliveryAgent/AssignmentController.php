<?php

namespace App\Http\Controllers\DeliveryAgent;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAssignment;
use App\Services\DeliveryAssignmentService;
use App\Services\DeliveryRecoveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function availability(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['is_online' => ['required','boolean']]);
        DB::transaction(function () use ($request, $data): void {
            $agent = \App\Models\User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($agent->hasRole(\App\Models\User::ROLE_DELIVERY_AGENT) && $agent->isActive(), 403);
            if (DeliveryAssignment::query()->where('agent_id', $agent->id)->where('status', 'ACCEPTED')->exists()) {
                throw ValidationException::withMessages(['is_online' => 'Complete the active delivery before changing availability.']);
            }
            if (! $data['is_online'] && DeliveryAssignment::query()->where('agent_id',$agent->id)->whereIn('status',['PENDING','ACCEPTED'])->exists()) {
                throw ValidationException::withMessages(['is_online' => 'Respond to or complete active assignments before going offline.']);
            }
            $agent->is_online = (bool) $data['is_online'];
            $agent->save();
        }, 3);

        if ($request->expectsJson()) {
            return response()->json(['is_online' => (bool) $data['is_online']])->header('Cache-Control', 'private, no-store');
        }

        return back()->with('success',$data['is_online'] ? 'You are now online for delivery offers.' : 'You are now offline.');
    }

    public function index(Request $request): View
    {
        $currentAssignment = DeliveryAssignment::query()->where('agent_id', $request->user()->id)->where('status', 'ACCEPTED')
            ->with(['order.items.product.images', 'order.farmer', 'order.customer', 'order.payment'])->first();
        $pendingAssignment = $currentAssignment ? null : DeliveryAssignment::query()->where('agent_id', $request->user()->id)
            ->where('status', 'PENDING')->where('expires_at', '>', now())->orderBy('expires_at')
            ->with(['order.items.product.images', 'order.farmer', 'order.customer', 'order.payment'])->first();

        return view('delivery-agent.assignments.index', compact('currentAssignment', 'pendingAssignment'));
    }

    public function history(Request $request): View
    {
        return $this->listing($request, true);
    }

    private function listing(Request $request, bool $history): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in($history ? ['COMPLETED','FAILED','REJECTED','EXPIRED'] : ['PENDING'])],
            'sort' => ['nullable', Rule::in(['order','farmer','customer','status','date'])],
            'direction' => ['nullable', Rule::in(['asc','desc'])],
            'per_page' => ['nullable', 'integer', Rule::in([15,30,50])],
        ]);
        $tab = $history ? 'history' : 'assignments';
        $sort = $filters['sort'] ?? 'date';
        $direction = $filters['direction'] ?? ($tab === 'assignments' ? 'asc' : 'desc');
        $perPage = (int) ($filters['per_page'] ?? 15);
        $columns = ['order'=>'orders.id','farmer'=>'orders.farmer_name','customer'=>'orders.customer_name','status'=>'orders.status','date'=>'orders.created_at'];
        $dateSort = $tab === 'history'
            ? 'delivery_assignments.updated_at'
            : "CASE WHEN delivery_assignments.status = 'PENDING' THEN delivery_assignments.expires_at ELSE delivery_assignments.updated_at END";
        $query = DeliveryAssignment::query()->join('orders', 'orders.id', '=', 'delivery_assignments.order_id')
            ->where('delivery_assignments.agent_id', $request->user()->id)
            ->when($tab === 'assignments', fn ($q) => $q->where('delivery_assignments.status', 'PENDING')->where('delivery_assignments.expires_at', '>', now()),
                fn ($q) => $q->whereIn('delivery_assignments.status', ['COMPLETED','FAILED','REJECTED','EXPIRED']))
            ->when($filters['search'] ?? null, function ($q, string $term): void {
                $number = preg_replace('/^#\s*/', '', trim($term));
                $q->where(function ($matches) use ($term, $number): void {
                    if ($number !== '') $matches->where('orders.id', 'like', '%'.$number.'%');
                    $matches->orWhere('orders.farmer_name', 'like', '%'.$term.'%')->orWhere('orders.customer_name', 'like', '%'.$term.'%')
                        ->orWhere('orders.farmer_phone', 'like', '%'.$term.'%')->orWhere('orders.customer_phone', 'like', '%'.$term.'%');
                });
            })
            ->when($filters['status'] ?? null, function ($q, string $status) use ($tab): void {
                if ($tab === 'history' || ($tab === 'assignments' && $status === 'PENDING')) $q->where('delivery_assignments.status', $status);
                else $q->where('orders.status', $status);
            })
            ->select('delivery_assignments.*')->with(['order.items.product.images','order.farmer','order.customer','order.payment']);
        if ($sort === 'date') $query->orderByRaw($dateSort.' '.$direction);
        elseif ($sort === 'status' && $tab === 'history') $query->orderBy('delivery_assignments.status', $direction);
        elseif ($sort === 'status') $query->orderByRaw("CASE WHEN delivery_assignments.status = 'PENDING' THEN delivery_assignments.status ELSE orders.status END ".$direction);
        else $query->orderBy($columns[$sort], $direction);
        $query->orderBy('delivery_assignments.id', $direction);
        $assignments = $query->paginate($perPage)->withQueryString();
        $hasFilters = filled($filters['search'] ?? null) || filled($filters['status'] ?? null);
        $online = (bool) $request->user()->is_online;
        $busy = DeliveryAssignment::query()->where('agent_id', $request->user()->id)->where('status', 'ACCEPTED')->exists();
        $currentAssignment = $history ? null : DeliveryAssignment::query()->where('agent_id', $request->user()->id)->where('status', 'ACCEPTED')
            ->with(['order.customer','order.farmer'])->first();
        $listRoute = $history ? route('delivery-agent.history') : route('delivery-agent.assignments.index');

        return view('delivery-agent.assignments.index', compact('assignments','filters','tab','sort','direction','hasFilters','busy','online','currentAssignment','listRoute'));
    }

    public function show(Request $request, DeliveryAssignment $assignment): View|RedirectResponse
    {
        abort_unless($assignment->agent_id === $request->user()->id, 404);
        if (in_array($assignment->status, ['PENDING', 'ACCEPTED'], true)) {
            return redirect()->route('delivery-agent.assignments.index');
        }
        $assignment->load(['order.items.product.images','order.farmer','order.customer','order.payment']);
        $busy = DeliveryAssignment::query()->where('agent_id', $request->user()->id)->where('status', 'ACCEPTED')->exists();

        return view('delivery-agent.assignments.show', compact('assignment','busy'));
    }

    public function respond(Request $request, DeliveryAssignment $assignment, string $action, DeliveryAssignmentService $service): RedirectResponse
    {
        abort_unless(in_array($action,['accept','reject'],true),404);
        $data = $request->validate(['reason' => [$action === 'reject' ? 'required' : 'nullable','string','max:1000']]);
        $updated = $service->respond($request->user(),$assignment,$action,$data['reason'] ?? null);
        if ($updated->status === 'EXPIRED') {
            throw \Illuminate\Validation\ValidationException::withMessages(['assignment' => 'This offer has expired.']);
        }
        return redirect()->route('delivery-agent.assignments.index')->with('success',$action === 'accept' ? 'Delivery assignment accepted.' : 'Offer declined. The order is available for reassignment.');
    }

    public function transition(Request $request, DeliveryAssignment $assignment, string $action, DeliveryAssignmentService $service, DeliveryRecoveryService $recovery): RedirectResponse
    {
        abort_unless(in_array($action, ['pickup','start','deliver','fail'], true), 404);
        if ($action === 'fail') {
            $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
            $recovery->fail($request->user(), $assignment, $data['reason']);
        } else {
            $service->transitionTask($request->user(), $assignment, $action);
        }

        return redirect()->route('delivery-agent.assignments.index')->with('success', match ($action) {
            'pickup' => 'Pickup confirmed.', 'start' => 'Delivery started.', 'fail' => 'Delivery failure reported. Await Admin resolution.', default => 'Delivery completed successfully.',
        });
    }
}
