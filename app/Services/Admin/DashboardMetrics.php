<?php

namespace App\Services\Admin;

use App\Models\DeliveryAssignment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class DashboardMetrics
{
    public function get(string $range): array
    {
        $now = CarbonImmutable::now();
        $months = $range === '12M';
        $days = ['7D' => 7, '30D' => 30, '90D' => 90][$range] ?? 30;
        $start = $months ? $now->startOfMonth()->subMonths(11) : $now->startOfDay()->subDays($days - 1);
        $previous = $months ? $start->subMonths(12) : $start->subDays($days);
        $previousEnd = $start->subMicrosecond();
        $end = $now->endOfDay();
        $sales = fn ($from, $to) => DB::table('payments as p')->join('orders as o', 'o.id', '=', 'p.order_id')
            ->where('p.status', 'PAID')->where('o.status', 'DELIVERED')->whereBetween('p.paid_at', [$from, $to]);
        $orders = fn ($from, $to) => Order::query()->whereBetween('created_at', [$from, $to]);
        $salesTotal = (string) $sales($start, $end)->sum('o.subtotal_mmk');
        $previousSales = (string) $sales($previous, $previousEnd)->sum('o.subtotal_mmk');
        $orderCount = $orders($start, $end)->count();
        $previousOrders = $orders($previous, $previousEnd)->count();
        $customerCount = User::where('role', User::ROLE_CUSTOMER)->count();
        $farmerCount = User::where('role', User::ROLE_FARMER)->count();
        $productCount = Product::count();
        ['activeDeliveries' => $activeDeliveries, 'agents' => $agents] = $this->live();
        $registered = fn ($role, $from, $to) => User::where('role', $role)->whereBetween('created_at', [$from, $to])->count();

        $salesRows = $sales($previous, $end)->selectRaw('DATE(p.paid_at) as day, SUM(o.subtotal_mmk) as amount')->groupByRaw('DATE(p.paid_at)')->pluck('amount', 'day');
        $orderRows = $orders($start, $end)->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupByRaw('DATE(created_at)')->pluck('total', 'day');
        $registrationRows = User::whereIn('role', [User::ROLE_CUSTOMER, User::ROLE_FARMER])->where('created_at', '<=', $now)
            ->selectRaw('role, DATE(created_at) as day, COUNT(*) as total')->groupBy('role')->groupByRaw('DATE(created_at)')->get();
        $productRows = Product::withTrashed()->where('created_at', '<=', $now)->get(['created_at', 'deleted_at']);
        $registrationDays = [];
        foreach ($registrationRows as $row) {
            $registrationDays[$row->day][$row->role] = (int) $row->total;
        }
        ksort($registrationDays);
        $registrationDates = array_keys($registrationDays);
        $registrationCursor = 0;
        $registeredCustomers = $registeredFarmers = 0;
        $productDays = [];
        foreach ($productRows as $product) {
            $createdDay = $product->created_at->toDateString();
            $productDays[$createdDay] = ($productDays[$createdDay] ?? 0) + 1;
            if ($product->deleted_at && $product->deleted_at <= $now) {
                $deletedDay = $product->deleted_at->toDateString();
                $productDays[$deletedDay] = ($productDays[$deletedDay] ?? 0) - 1;
            }
        }
        ksort($productDays);
        $productDates = array_keys($productDays);
        $productCursor = $runningProducts = 0;
        $labels = $currentSales = $priorSales = $orderTrend = $customerTrend = $farmerTrend = $productTrend = [];
        $buckets = $months ? 12 : $days;
        for ($i = 0; $i < $buckets; $i++) {
            $date = $months ? $start->addMonths($i) : $start->addDays($i);
            $priorDate = $months ? $date->subMonths(12) : $date->subDays($days);
            $labels[] = $date->format($months ? 'M Y' : 'd M');
            $currentSales[] = $this->bucketSum($salesRows, $date, $months);
            $priorSales[] = $this->bucketSum($salesRows, $priorDate, $months);
            $orderTrend[] = $this->bucketSum($orderRows, $date, $months);
            $bucketEnd = $months ? $date->endOfMonth()->min($now) : $date->endOfDay()->min($now);
            $lastDay = $bucketEnd->toDateString();
            while (isset($registrationDates[$registrationCursor]) && $registrationDates[$registrationCursor] <= $lastDay) {
                $counts = $registrationDays[$registrationDates[$registrationCursor++]];
                $registeredCustomers += $counts[User::ROLE_CUSTOMER] ?? 0;
                $registeredFarmers += $counts[User::ROLE_FARMER] ?? 0;
            }
            while (isset($productDates[$productCursor]) && $productDates[$productCursor] <= $lastDay) {
                $runningProducts += $productDays[$productDates[$productCursor++]];
            }
            $customerTrend[] = $registeredCustomers;
            $farmerTrend[] = $registeredFarmers;
            $productTrend[] = $runningProducts;
        }
        $topFarmers = $sales($start, $end)->join('users as u', 'u.id', '=', 'o.farmer_id')
            ->selectRaw('u.id, u.first_name, u.last_name, u.profile_photo_path, COUNT(DISTINCT o.id) as completed_orders, SUM(o.subtotal_mmk) as sales_mmk')
            ->groupBy('u.id', 'u.first_name', 'u.last_name', 'u.profile_photo_path')->orderByDesc('sales_mmk')->limit(5)->get();
        $recentOrders = $orders($start, $end)->latest()->limit(6)->get();
        $activity = collect();
        foreach (User::whereIn('role', [User::ROLE_CUSTOMER, User::ROLE_FARMER])->whereBetween('created_at', [$start, $end])->latest()->limit(5)->get(['id', 'role', 'first_name', 'last_name', 'created_at']) as $user) {
            $activity->push(['label' => $user->role === User::ROLE_FARMER ? 'New farmer registration' : 'New customer registration', 'detail' => $user->full_name, 'at' => $user->created_at]);
        }
        foreach ($orders($start, $end)->latest()->limit(5)->get(['id', 'created_at']) as $order) $activity->push(['label' => 'New order placed', 'detail' => '#'.$order->id, 'at' => $order->created_at]);
        foreach (Payment::whereIn('status', ['PAID', 'REFUNDED'])->whereBetween('paid_at', [$start, $end])->latest('paid_at')->limit(5)->get(['order_id', 'paid_at']) as $payment) $activity->push(['label' => 'Successful payment', 'detail' => '#'.$payment->order_id, 'at' => $payment->paid_at]);
        foreach (DeliveryAssignment::where('status', 'COMPLETED')->whereBetween('ended_at', [$start, $end])->latest('ended_at')->limit(5)->get(['order_id', 'ended_at']) as $assignment) $activity->push(['label' => 'Completed delivery', 'detail' => '#'.$assignment->order_id, 'at' => $assignment->ended_at]);

        return compact('range', 'salesTotal', 'orderCount', 'customerCount', 'farmerCount', 'productCount', 'activeDeliveries', 'labels', 'currentSales', 'priorSales', 'orderTrend', 'customerTrend', 'farmerTrend', 'productTrend', 'topFarmers', 'recentOrders', 'agents') + [
            'activity' => $activity->sortByDesc('at')->take(6)->values(),
            'comparisons' => [
                'sales' => $this->change($salesTotal, $previousSales), 'orders' => $this->change($orderCount, $previousOrders),
                'customers' => $this->change($customerCount, $customerCount - $registered(User::ROLE_CUSTOMER, $start, $end)),
                'farmers' => $this->change($farmerCount, $farmerCount - $registered(User::ROLE_FARMER, $start, $end)),
                'products' => $this->change($productCount, $productRows->filter(fn ($product) => $product->created_at <= $previousEnd && (! $product->deleted_at || $product->deleted_at > $previousEnd))->count()),
            ],
        ];
    }

    public function live(): array
    {
        $activeDeliveries = DeliveryAssignment::where('status', 'ACCEPTED')->whereNull('ended_at')->count();
        $agents = User::query()->where('role', User::ROLE_DELIVERY_AGENT)->where('account_status', User::STATUS_ACTIVE)
            ->where(function ($q) { $q->where('is_online', true)->orWhereHas('deliveryAssignments', fn ($a) => $a->where('status', 'ACCEPTED')->whereNull('ended_at')); })
            ->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'profile_photo_path', 'is_online']);

        return compact('activeDeliveries', 'agents');
    }

    private function bucketSum($rows, CarbonImmutable $date, bool $months): int
    {
        if (! $months) return (int) ($rows[$date->toDateString()] ?? 0);
        return (int) $rows->filter(fn ($value, $day) => str_starts_with($day, $date->format('Y-m-')))->sum();
    }

    private function change(int|string $current, int|string $previous): float|string
    {
        return (float) $previous > 0 ? round((((float) $current - (float) $previous) / (float) $previous) * 100, 1) : ((float) $current > 0 ? 'New' : 0.0);
    }
}
