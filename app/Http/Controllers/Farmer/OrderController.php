<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\FarmerOrderService;
use App\Services\DeliveryRecoveryService;
use App\Support\TableCsvExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:PENDING,CONFIRMED,PACKING,READY_FOR_PICKUP,ASSIGNED,PICKED_UP,IN_TRANSIT,DELIVERED,REJECTED,CANCELLED,DELIVERY_FAILED'],
            'sort' => ['nullable', 'in:number,customer,items,total,payment,status,date'],
            'direction' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:15,30,50'],
            'export' => ['nullable', 'in:csv'],
        ]);
        $sortColumns = ['number' => 'id', 'customer' => 'customer_name', 'items' => 'items_count', 'total' => 'total_mmk', 'payment' => 'payment_method', 'status' => 'status', 'date' => 'created_at'];
        $sort = $filters['sort'] ?? 'number';
        $direction = $filters['direction'] ?? 'desc';
        $perPage = (int) ($filters['per_page'] ?? 15);
        $hasFilters = filled($filters['search'] ?? null) || filled($filters['status'] ?? null);
        $query = Order::query()->where('farmer_id', $request->user()->id)
            ->where(fn ($orders) => $orders->where('payment_method', 'COD')
                ->orWhere('status', '!=', 'PENDING')
                ->orWhereHas('payment', fn ($payment) => $payment->where('status', 'PAID')))
            ->with(['customer', 'payment', 'items'])
            ->withCount('items')
            ->when($filters['search'] ?? null, function ($query, $term): void {
                $orderNumber = preg_replace('/^#+\s*/', '', trim($term));
                $query->where(function ($search) use ($term, $orderNumber): void {
                    if ($orderNumber !== '') $search->where('id', 'like', '%'.$orderNumber.'%');
                    $search->orWhere('customer_name', 'like', '%'.$term.'%')
                        ->orWhere('customer_phone', 'like', '%'.$term.'%')
                        ->orWhereHas('customer', fn ($customer) => $customer->where('email', 'like', '%'.$term.'%'));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy($sortColumns[$sort], $direction)
            ->when($sortColumns[$sort] !== 'id', fn ($query) => $query->orderBy('id', $direction));
        if (($filters['export'] ?? null) === 'csv') {
            return TableCsvExporter::download($query, 'my-orders.csv',
                ['Order Number', 'Customer', 'Items', 'Total (MMK)', 'Payment Method', 'Order Status', 'Order Date'],
                fn (Order $order) => ['#'.$order->id, $order->customer_name, $order->items_count, $order->total_mmk,
                    $order->payment_method === 'COD' ? 'Cash on Delivery (COD)' : 'Online Payment', $order->status,
                    $order->created_at?->toDateTimeString()]);
        }
        $orders = $query->paginate($perPage)->withQueryString();

        return view('farmer.orders.index', compact('orders', 'filters', 'sort', 'direction', 'hasFilters'));
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->farmer_id === $request->user()->id, 404);
        if ($order->status === 'PENDING' && $order->payment_method === 'MOCK_ONLINE') {
            abort_unless($order->payment()->where('status', 'PAID')->exists(), 404);
        }
        return view('farmer.orders.show', ['order' => $order->load('items.product.images', 'payment', 'customer', 'currentDeliveryAssignment.agent', 'deliveryAssignments', 'deliveryAttempts', 'statusHistories')]);
    }

    public function transition(Request $request, Order $order, string $action, FarmerOrderService $service): RedirectResponse
    {
        abort_unless(in_array($action, ['accept', 'reject', 'ready'], true), 404);
        $service->transition($request->user(), $order, $action);
        return redirect()->route('farmer.orders.show', $order)->with('success', match ($action) {
            'accept' => $order->payment_method === 'MOCK_ONLINE' ? 'Order accepted. The simulated online payment was completed at checkout, and preparation started.' : 'Order accepted. Cash on Delivery (COD) is pending and preparation started.',
            'reject' => $order->payment_method === 'MOCK_ONLINE' ? 'Order rejected. The simulated online payment was fully refunded.' : 'Order rejected. Reservation released.',
            'ready' => 'Order is ready for pickup.',
        });
    }

    public function confirmReturn(Request $request, Order $order, DeliveryRecoveryService $recovery): RedirectResponse
    {
        $recovery->confirmReturn($request->user(), $order);
        return redirect()->route('farmer.orders.show', $order)->with('success', __('Returned goods confirmed. Admin can now resolve this delivery.'));
    }
}
