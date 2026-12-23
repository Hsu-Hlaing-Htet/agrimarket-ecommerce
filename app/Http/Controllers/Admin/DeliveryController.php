<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\TableCsvExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['PENDING', 'ACCEPTED', 'REJECTED', 'EXPIRED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'FAILED'])],
            'sort' => ['nullable', Rule::in(['order', 'agent', 'farmer', 'customer', 'status', 'date'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in([15, 30, 50])],
            'export' => ['nullable', Rule::in(['csv'])],
        ]);
        $sort = $filters['sort'] ?? 'date';
        $direction = $filters['direction'] ?? 'desc';
        $perPage = (int) ($filters['per_page'] ?? 15);
        $statusSql = "CASE WHEN attempts.status = 'PENDING' AND attempts.expires_at <= CURRENT_TIMESTAMP THEN 'EXPIRED' "
            ."WHEN attempts.status = 'COMPLETED' THEN 'DELIVERED' "
            ."WHEN attempts.status = 'ACCEPTED' AND orders.status = 'DELIVERY_FAILED' THEN 'FAILED' "
            ."WHEN attempts.status = 'ACCEPTED' AND attempts.ended_at IS NULL AND orders.status IN ('PICKED_UP','IN_TRANSIT') THEN orders.status "
            ."WHEN attempts.status = 'ACCEPTED' THEN 'ACCEPTED' ELSE attempts.status END";

        $latestAttempt = DB::table('delivery_assignments')->selectRaw('order_id, MAX(id) AS id')->groupBy('order_id');
        $deliveries = Order::query()->select('orders.*')
            ->joinSub($latestAttempt, 'latest_attempt', 'latest_attempt.order_id', '=', 'orders.id')
            ->join('delivery_assignments as attempts', 'attempts.id', '=', 'latest_attempt.id')
            ->join('users as agents', 'agents.id', '=', 'attempts.agent_id')
            ->with(['deliveryAssignments.agent'])
            ->when($filters['search'] ?? null, function ($query, string $term): void {
                $term = trim($term);
                $like = '%'.addcslashes($term, '\\%_').'%';
                $number = ltrim($term, '#');
                $query->where(function ($search) use ($like, $number): void {
                    if (ctype_digit($number)) $search->where('orders.id', (int) $number);
                    $search->orWhere('agents.first_name', 'like', $like)
                        ->orWhere('agents.last_name', 'like', $like)
                        ->orWhereRaw("CONCAT(agents.first_name, ' ', COALESCE(agents.last_name, '')) LIKE ?", [$like])
                        ->orWhere('orders.farmer_name', 'like', $like)
                        ->orWhere('orders.customer_name', 'like', $like);
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->whereRaw($statusSql.' = ?', [$status]));

        $sortSql = match ($sort) {
            'order' => 'orders.id',
            'agent' => 'agents.first_name',
            'farmer' => 'orders.farmer_name',
            'customer' => 'orders.customer_name',
            'status' => $statusSql,
            default => 'attempts.offered_at',
        };
        $deliveries->orderByRaw($sortSql.' '.$direction)
            ->when($sortSql !== 'orders.id', fn ($query) => $query->orderBy('orders.id', $direction));

        if (($filters['export'] ?? null) === 'csv') {
            return TableCsvExporter::download($deliveries, 'deliveries.csv',
                ['Order Number', 'Delivery Agent', 'Farmer', 'Customer', 'Status', 'Assigned At'],
                static function (Order $order): array {
                    $assignment = $order->deliveryAssignments->first();
                    $status = match (true) {
                        $assignment->status === 'PENDING' && $assignment->expires_at->isPast() => 'EXPIRED',
                        $assignment->status === 'COMPLETED' => 'DELIVERED',
                        $assignment->status === 'ACCEPTED' && $order->status === 'DELIVERY_FAILED' => 'FAILED',
                        $assignment->status === 'ACCEPTED' && ! $assignment->ended_at && in_array($order->status, ['PICKED_UP', 'IN_TRANSIT'], true) => $order->status,
                        default => $assignment->status,
                    };
                    return ['#'.$order->id, $assignment->agent?->full_name, $order->farmer_name, $order->customer_name,
                        $status, $assignment->offered_at?->toDateTimeString()];
                });
        }

        return view('admin.deliveries.index', [
            'deliveries' => $deliveries->paginate($perPage)->withQueryString(),
            'filters' => $filters,
            'sort' => $sort,
            'direction' => $direction,
            'hasFilters' => filled($filters['search'] ?? null) || filled($filters['status'] ?? null),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'farmer', 'items.product.images', 'payment', 'deliveryAssignments.agent', 'deliveryAssignments.offeredByAdmin', 'deliveryAttempts.failedBy', 'deliveryAttempts.returnConfirmedBy', 'deliveryAttempts.resolvedBy', 'statusHistories']);
        $assignment = $order->deliveryAssignments->first();
        abort_unless($assignment, 404);

        return view('admin.orders.show', [
            'order' => $order,
            'selectedAgent' => null,
            'agentOptions' => [],
            'deliveryAssignment' => $assignment,
        ]);
    }
}
