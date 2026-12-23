<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\OrderCancellationService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(Schema::hasTable('orders') && Schema::hasTable('order_items') && Schema::hasTable('payments'), 503, 'Orders are not available yet.');
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:PENDING,CONFIRMED,PACKING,READY_FOR_PICKUP,ASSIGNED,PICKED_UP,IN_TRANSIT,DELIVERED,REJECTED,CANCELLED,DELIVERY_FAILED'],
            'sort' => ['nullable', 'in:order-number,farmer,total,payment-method,status,date'],
            'direction' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:15,30,50'],
        ]);
        $sortColumns = ['order-number' => 'id', 'farmer' => 'farmer_name', 'total' => 'total_mmk', 'payment-method' => 'payment_method', 'status' => 'status', 'date' => 'created_at'];
        $sort = $filters['sort'] ?? 'order-number';
        $direction = $filters['direction'] ?? 'desc';
        $perPage = (int) ($filters['per_page'] ?? 15);
        $hasFilters = filled($filters['q'] ?? null) || filled($filters['status'] ?? null);
        $orders = Order::query()->where('customer_id', $request->user()->id)
            ->with(['items.product.images', 'payment'])
            ->when($filters['q'] ?? null, function ($query, $term): void {
                $orderNumber = preg_replace('/^#+\s*/', '', trim($term));
                $query->where(function ($search) use ($term, $orderNumber): void {
                    if ($orderNumber !== '') $search->where('id', 'like', '%'.$orderNumber.'%');
                    $search->orWhere('farmer_name', 'like', '%'.$term.'%')
                        ->orWhereHas('items', fn ($items) => $items->where('product_name', 'like', '%'.$term.'%'));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy($sortColumns[$sort], $direction)
            ->when($sortColumns[$sort] !== 'id', fn ($query) => $query->orderBy('id', $direction))
            ->paginate($perPage)->withQueryString();

        return view('customer.orders.index', compact('orders', 'filters', 'sort', 'direction', 'hasFilters'));
    }

    public function create(Request $request, User $farmer, CheckoutService $checkout): View|RedirectResponse
    {
        if (! $this->ready()) {
            return back()->withErrors(['cart' => 'Checkout setup is pending.']);
        }
        if (! $farmer->hasRole(User::ROLE_FARMER)) abort(404);
        $customer = $request->user()->fresh();
        $farmer = $farmer->fresh();
        try {
            $quote = $checkout->preview($customer, $farmer);
        } catch (ValidationException $exception) {
            return redirect()->route('customer.cart.index')->withErrors($exception->errors());
        }
        return view('customer.checkout.create', [
            'farmer' => $farmer,
            'customer' => $customer,
            'quote' => $quote,
            'token' => Str::isUuid((string) $request->old('checkout_token'))
                ? (string) $request->old('checkout_token') : (string) Str::uuid(),
        ]);
    }

    public function store(Request $request, User $farmer, CheckoutService $checkout): RedirectResponse
    {
        abort_unless($this->ready(), 503, 'Checkout setup is pending.');
        if (! $farmer->hasRole(User::ROLE_FARMER)) abort(404);
        $data = $request->validate([
            'checkout_token' => ['required', 'uuid'],
            'quote_signature' => ['required', 'string', 'size:64', 'regex:/\A[a-f0-9]{64}\z/'],
            'payment_method' => ['required', 'in:COD,MOCK_ONLINE'],
        ]);
        try {
            $order = $checkout->place($request->user(), $farmer, $data['checkout_token'], $data['quote_signature'], $data['payment_method']);
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput($request->except('quote_signature'))
                ->withErrors(['payment_method' => 'Checkout result could not be confirmed. Check Orders before retrying.']);
        }
        $response = redirect()->route('customer.orders.show', $order)
            ->with('success', 'Order placed. Waiting for farmer acceptance.');
        return $order->wasRecentlyCreated ? $response->with('order_placed_id', $order->id) : $response;
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->customer_id === $request->user()->id, 404);
        return view('customer.checkout.show', ['order' => $order->load('items.product.images', 'items.review', 'payment', 'currentDeliveryAssignment.agent', 'deliveryAssignments', 'statusHistories')]);
    }

    public function cancel(Request $request, Order $order, OrderCancellationService $cancellations): RedirectResponse
    {
        $cancellations->cancel($request->user(), $order);

        return redirect()->route('customer.orders.show', $order)->with('success', __($order->payment_method === 'MOCK_ONLINE'
            ? 'Order cancelled. The simulated online payment was fully refunded.'
            : 'Order cancelled. No cash payment was collected.'));
    }

    private function ready(): bool
    {
        return Schema::hasTable('cart_items') && Schema::hasTable('orders')
            && Schema::hasTable('order_items') && Schema::hasTable('payments') && Schema::hasTable('delivery_fees');
    }
}
