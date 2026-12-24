<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAssignment;
use App\Models\Order;
use App\Models\User;
use App\Services\DeliveryAssignmentService;
use App\Services\OrderCancellationService;
use App\Services\DeliveryRecoveryService;
use App\Support\TableCsvExporter;
use App\Support\NameSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['PENDING','CONFIRMED','PACKING','READY_FOR_PICKUP','ASSIGNED','PICKED_UP','IN_TRANSIT','DELIVERED','REJECTED','CANCELLED','DELIVERY_FAILED'])],
            'sort' => ['nullable', Rule::in(['number','customer','farmer','total','payment','status','date'])],
            'direction' => ['nullable', Rule::in(['asc','desc'])],
            'per_page' => ['nullable', 'integer', Rule::in([15,30,50])],
            'export' => ['nullable', Rule::in(['csv'])],
        ]);
        $columns = ['number'=>'id','customer'=>'customer_name','farmer'=>'farmer_name','total'=>'total_mmk','payment'=>'payment_method','status'=>'status','date'=>'created_at'];
        $sort = $filters['sort'] ?? 'number';
        $direction = $filters['direction'] ?? 'desc';
        $perPage = (int) ($filters['per_page'] ?? 15);
        $hasFilters = filled($filters['search'] ?? null) || filled($filters['status'] ?? null);
        $query = Order::query()->with(['farmer','payment','items'])->withCount('items')
            ->when($filters['search'] ?? null, function ($query, string $term): void {
                $term = NameSearch::normalize($term);
                if ($term === '') return;
                $id = preg_replace('/^#+\s*/', '', $term);
                $like = '%'.addcslashes($term, '\\%_').'%';
                $query->where(function ($search) use ($term, $id, $like): void {
                    if ($id !== '') $search->where('id', 'like', '%'.$id.'%');
                    NameSearch::orWhere($search, ['orders.customer_name'], $term);
                    NameSearch::orWhere($search, ['orders.farmer_name'], $term);
                    $search->orWhere('customer_phone', 'like', $like)
                        ->orWhereHas('items', fn ($items) => $items->where('product_name', 'like', $like));
                });
            })->when($filters['status'] ?? null, fn ($query,$status) => $query->where('status',$status))
            ->orderBy($columns[$sort],$direction)->when($columns[$sort] !== 'id', fn ($query) => $query->orderBy('id',$direction));
        if (($filters['export'] ?? null) === 'csv') {
            return TableCsvExporter::download($query, 'orders.csv',
                ['Order Number', 'Customer', 'Farmer', 'Total (MMK)', 'Payment Method', 'Order Status', 'Order Date'],
                fn (Order $order) => ['#'.$order->id, $order->customer_name, $order->farmer_name, $order->total_mmk,
                    $order->payment_method === 'COD' ? 'Cash on Delivery (COD)' : 'Online Payment', $order->status, $order->created_at?->toDateTimeString()]);
        }
        $orders = $query->paginate($perPage)->withQueryString();

        return view('admin.orders.index', compact('orders','filters','sort','direction','hasFilters'));
    }

    public function show(Request $request, Order $order): View
    {
        $order->load(['customer','farmer','items.product.images','payment','deliveryAssignments.agent','deliveryAssignments.offeredByAdmin','deliveryAttempts.failedBy','deliveryAttempts.returnConfirmedBy','deliveryAttempts.resolvedBy','statusHistories']);
        $recoveryAgentId = $order->status === 'DELIVERY_FAILED' && $order->currentDeliveryAssignment?->status === 'ACCEPTED'
            ? $order->currentDeliveryAssignment->agent_id : null;
        $selectedAgent = in_array($order->status, ['READY_FOR_PICKUP', 'DELIVERY_FAILED'], true) && $request->old('agent_id')
            ? $this->eligibleAgentsQuery($recoveryAgentId)->whereKey($request->old('agent_id'))->first()
            : null;
        $agentOptions = $selectedAgent ? [[
            'value' => (string) $selectedAgent->id,
            'label' => $selectedAgent->full_name,
            'initials' => $this->initials($selectedAgent),
            'avatar_url' => $selectedAgent->profile_photo_url,
        ]] : [];

        return view('admin.orders.show', compact('order','selectedAgent','agentOptions'));
    }

    public function eligibleAgents(Request $request, Order $order)
    {
        abort_unless(in_array($order->status, ['READY_FOR_PICKUP', 'DELIVERY_FAILED'], true), 409);
        $recoveryAgentId = null;
        if ($order->status === 'DELIVERY_FAILED') {
            abort_if($order->deliveryAttempts()->count() >= DeliveryRecoveryService::MAX_FAILED_ATTEMPTS, 409);
            $assignment = $order->currentDeliveryAssignment;
            abort_unless($assignment?->status === 'ACCEPTED' && ! $assignment->ended_at
                && $order->deliveryAttempts()->where('delivery_assignment_id', $assignment->id)->whereNull('resolved_at')->exists(), 409);
            $recoveryAgentId = $assignment->agent_id;
        }
        $filters = $request->validate(['search' => ['nullable','string','max:100']]);
        $term = NameSearch::normalize($filters['search'] ?? '');
        $agents = $this->eligibleAgentsQuery($recoveryAgentId)->when($term !== '', function ($query) use ($term): void {
            $query->where(fn ($matches) => NameSearch::orWhere($matches, ['users.first_name', 'users.last_name'], $term));
        })->limit(30)->get(['id','first_name','last_name','profile_photo_path']);

        return response()->json(['options' => $agents->map(fn (User $agent) => [
            'value' => (string) $agent->id,
            'label' => $agent->full_name,
            'initials' => $this->initials($agent),
            'avatar_url' => $agent->profile_photo_url,
        ])])->header('Cache-Control', 'private, no-store');
    }

    private function eligibleAgentsQuery(?int $recoveryAgentId = null)
    {
        return User::query()->where('role', User::ROLE_DELIVERY_AGENT)
            ->where('account_status', User::STATUS_ACTIVE)
            ->where('is_online', true)
            ->where(function ($query) use ($recoveryAgentId): void {
                $query->whereDoesntHave('deliveryAssignments', fn ($assignments) => $assignments
                    ->where('status', 'ACCEPTED')
                    ->orWhere(fn ($pending) => $pending->where('status', 'PENDING')->where('expires_at', '>', now())));
                if ($recoveryAgentId !== null) $query->orWhereKey($recoveryAgentId);
            })
            ->when($recoveryAgentId !== null, fn ($query) => $query->orderByRaw('users.id = ? DESC', [$recoveryAgentId]))
            ->orderBy('first_name')->orderBy('last_name');
    }

    private function initials(User $agent): string
    {
        return mb_strtoupper(mb_substr($agent->first_name, 0, 1).mb_substr($agent->last_name ?? '', 0, 1));
    }

    public function assign(Request $request, Order $order, DeliveryAssignmentService $service): RedirectResponse
    {
        $data = $request->validate(['agent_id' => ['required','integer',Rule::exists('users','id')->where('role',User::ROLE_DELIVERY_AGENT)]]);
        $service->offer($request->user(), $order, (int) $data['agent_id']);
        return back()->with('success','Delivery offer sent. The agent has five minutes to respond.');
    }

    public function cancel(Request $request, Order $order, OrderCancellationService $cancellations): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $failedDelivery = $order->status === 'DELIVERY_FAILED';
        if ($failedDelivery) {
            app(DeliveryRecoveryService::class)->cancel($request->user(), $order, $data['reason']);
        } else {
            $cancellations->cancel($request->user(), $order, $data['reason']);
        }

        $message = $order->payment_method === 'MOCK_ONLINE'
            ? 'Order cancelled. The simulated online payment was fully refunded.'
            : ($failedDelivery ? 'Delivery failure finalized. No cash payment was collected.' : 'Order cancelled. No cash payment was collected.');
        return redirect()->route('admin.orders.show', $order)->with('success', __($message));
    }

    public function recoverDelivery(Request $request, Order $order, DeliveryRecoveryService $recovery): RedirectResponse
    {
        $data = $request->validate(['agent_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_DELIVERY_AGENT)]]);
        $resumed = $recovery->reassign($request->user(), $order, (int) $data['agent_id']);

        return redirect()->route('admin.orders.show', $order)->with('success', __($resumed ? 'Delivery resumed with the same agent.' : 'A new delivery offer was sent.'));
    }
}
