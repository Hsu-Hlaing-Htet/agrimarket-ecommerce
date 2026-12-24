<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Support\TableCsvExporter;
use App\Support\NameSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    private const METHODS = [
        'COD' => 'Cash on Delivery (COD)',
        'MOCK_ONLINE' => 'Online Payment',
    ];

    private const STATUSES = ['PENDING', 'PAID', 'FAILED', 'CANCELLED', 'REFUNDED'];

    private const SORTS = [
        'order' => 'payments.order_id',
        'customer' => 'orders.customer_name',
        'farmer' => 'orders.farmer_name',
        'method' => 'payments.method',
        'amount' => 'payments.amount_mmk',
        'status' => 'payments.status',
        'date' => 'payments.paid_at',
    ];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'method' => ['nullable', Rule::in(array_keys(self::METHODS))],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in([15, 30, 50])],
            'export' => ['nullable', Rule::in(['csv'])],
        ]);

        $term = NameSearch::normalize($filters['search'] ?? '');
        $sort = $filters['sort'] ?? 'date';
        $direction = $filters['direction'] ?? 'desc';
        $query = Payment::query()->select('payments.*')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->with('order');

        if ($term !== '') {
            $like = '%'.addcslashes($term, '\\%_').'%';
            $orderNumber = ltrim(ltrim($term, '#'));
            $query->where(function (Builder $matches) use ($like, $orderNumber, $term): void {
                NameSearch::orWhere($matches, ['orders.customer_name'], $term);
                NameSearch::orWhere($matches, ['orders.farmer_name'], $term);
                $matches->orWhere('payments.reference', 'like', $like);
                if (ctype_digit($orderNumber)) {
                    $matches->orWhere('payments.order_id', $orderNumber);
                }
            });
        }
        foreach (['method', 'status'] as $filter) {
            if (filled($filters[$filter] ?? null)) {
                $query->where('payments.'.$filter, $filters[$filter]);
            }
        }

        if ($sort === 'date') {
            $query->orderByRaw('payments.paid_at IS NULL');
        }
        $query->orderBy(self::SORTS[$sort], $direction)->orderBy('payments.id', $direction);
        if (($filters['export'] ?? null) === 'csv') {
            return TableCsvExporter::download($query, 'payments.csv',
                ['Order Number', 'Customer', 'Farmer', 'Payment Method', 'Amount (MMK)', 'Status', 'Payment Date'],
                fn (Payment $payment) => ['#'.$payment->order_id, $payment->order?->customer_name, $payment->order?->farmer_name,
                    self::METHODS[$payment->method] ?? $payment->method, $payment->amount_mmk, $payment->status,
                    $payment->paid_at?->toDateTimeString()]);
        }
        $payments = $query->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'filters' => $filters,
            'sort' => $sort,
            'direction' => $direction,
            'methods' => self::METHODS,
            'statuses' => self::STATUSES,
            'hasFilters' => $term !== '' || filled($filters['method'] ?? null) || filled($filters['status'] ?? null),
            'listQuery' => $request->only(['search', 'status', 'method', 'sort', 'direction', 'per_page', 'page']),
        ]);
    }

    public function show(Request $request, Payment $payment): View
    {
        return view('admin.payments.show', [
            'payment' => $payment->load('order'),
            'methods' => self::METHODS,
            'listQuery' => $request->only(['search', 'status', 'method', 'sort', 'direction', 'per_page', 'page']),
        ]);
    }
}
