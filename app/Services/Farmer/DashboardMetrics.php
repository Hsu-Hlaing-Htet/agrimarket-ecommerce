<?php

namespace App\Services\Farmer;

use App\Models\{Order, Payment, Product, User, DeliveryAssignment};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class DashboardMetrics
{
    public function get(User $farmer, string $range): array
    {
        abort_unless($farmer->hasRole(User::ROLE_FARMER), 403);
        $now = CarbonImmutable::now();
        $monthly = $range === '12M';
        $days = ['7D'=>7, '30D'=>30, '90D'=>90][$range] ?? 30;
        $start = $monthly ? $now->startOfMonth()->subMonths(11) : $now->startOfDay()->subDays($days - 1);
        $previous = $monthly ? $start->subMonths(12) : $start->subDays($days);
        $orders = fn () => Order::where('farmer_id', $farmer->id);
        $sales = fn () => DB::table('orders as o')->join('payments as p', 'p.order_id', '=', 'o.id')
            ->where('o.farmer_id', $farmer->id)->where('o.status', 'DELIVERED')->where('p.status', 'PAID');
        $salesRows = $sales()->whereBetween('p.paid_at', [$previous, $now])->selectRaw('DATE(p.paid_at) as day, SUM(o.subtotal_mmk) as total')->groupByRaw('DATE(p.paid_at)')->pluck('total', 'day');
        $orderRows = $orders()->whereBetween('created_at', [$previous, $now])->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupByRaw('DATE(created_at)')->pluck('total', 'day');
        // Completed order analytics use verifiable completed-assignment timestamps.
        $completedRows = DB::table('delivery_assignments as a')->join('orders as o','o.id','=','a.order_id')
            ->where('o.farmer_id',$farmer->id)->where('o.status','DELIVERED')->where('a.status','COMPLETED')
            ->whereBetween('a.ended_at',[$previous,$now])->selectRaw('DATE(a.ended_at) as day, COUNT(DISTINCT o.id) as total')->groupByRaw('DATE(a.ended_at)')->pluck('total','day');
        $products = Product::withTrashed()->where('farmer_id', $farmer->id)->get(['id','created_at','deleted_at']);
        $labels = $salesTrend = $previousSales = $orderTrend = $previousOrderTrend = $completedTrend = $productTrend = [];
        for ($i = 0; $i < ($monthly ? 12 : $days); $i++) {
            $date = $monthly ? $start->addMonths($i) : $start->addDays($i);
            $prior = $monthly ? $date->subMonths(12) : $date->subDays($days);
            $labels[] = $date->format($monthly ? 'M Y' : 'd M');
            $bucket = fn ($rows, $at) => (int) $rows->filter(fn ($value, $day) => str_starts_with($day, $at->format($monthly ? 'Y-m' : 'Y-m-d')))->sum();
            $salesTrend[] = $bucket($salesRows, $date);
            $previousSales[] = $bucket($salesRows, $prior);
            $orderTrend[] = $bucket($orderRows, $date);
            $previousOrderTrend[] = $bucket($orderRows, $prior);
            $completedTrend[] = $bucket($completedRows, $date);
            $at = ($monthly ? $date->endOfMonth() : $date->endOfDay())->min($now);
            $productTrend[] = $products->filter(fn ($p) => $p->created_at <= $at && (!$p->deleted_at || $p->deleted_at > $at))->count();
        }
        $productCount = $products->whereNull('deleted_at')->count();
        $priorProducts = $products->filter(fn ($p) => $p->created_at < $start && (!$p->deleted_at || $p->deleted_at >= $start))->count();
        $completedPrior = (int) $completedRows->filter(fn ($value, $day) => $day < $start->toDateString())->sum();
        $kpis = [
            ['label'=>'Total Sales (MMK)','value'=>array_sum($salesTrend),'icon'=>'payment','trend'=>$salesTrend,'change'=>$this->change(array_sum($salesTrend),array_sum($previousSales))],
            ['label'=>'Total Orders','value'=>array_sum($orderTrend),'icon'=>'order','trend'=>$orderTrend,'change'=>$this->change(array_sum($orderTrend),array_sum($previousOrderTrend))],
            ['label'=>'Total Products','value'=>$productCount,'icon'=>'product','trend'=>$productTrend,'change'=>$this->change($productCount,$priorProducts)],
            ['label'=>'Pending Orders','value'=>$orders()->where('status','PENDING')->count(),'icon'=>'clock','trend'=>[],'change'=>null],
            ['label'=>'Completed Orders','value'=>array_sum($completedTrend),'icon'=>'circle-check','trend'=>$completedTrend,'change'=>$this->change(array_sum($completedTrend),$completedPrior)],
        ];
        $available = Product::where('farmer_id',$farmer->id)->select('products.*')->selectRaw("stock_kg - COALESCE((SELECT SUM(oi.quantity_kg) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.product_id = products.id AND o.status = 'PENDING'), 0) as available_kg");
        $lowStockCount = DB::query()->fromSub((clone $available)->having('available_kg','<',10), 'inventory')->count();
        $lowStock = (clone $available)->with('images')->having('available_kg','<',10)->orderBy('available_kg')->limit(5)->get();
        $kpis[] = ['label'=>'Low-stock Products','value'=>$lowStockCount,'icon'=>'product','trend'=>[],'change'=>null];
        $bestSales = $sales()->whereBetween('p.paid_at',[$start,$now])->join('order_items as oi','oi.order_id','=','o.id')
            ->selectRaw('oi.product_id, SUM(oi.quantity_kg) as quantity, SUM(oi.subtotal_mmk) as sales')->groupBy('oi.product_id')->orderByDesc('sales')->limit(5)->get();
        $bestProducts = Product::withTrashed()->where('farmer_id',$farmer->id)->with('images')->whereIn('id',$bestSales->pluck('product_id'))->get()->keyBy('id');
        $recentOrders = $orders()->whereBetween('created_at',[$start,$now])->latest()->limit(6)->get();
        $activity = collect();
        foreach ($recentOrders as $order) $activity->push(['label'=>'Order placed','detail'=>'#'.$order->id,'at'=>$order->created_at]);
        foreach (Payment::whereHas('order',fn ($q)=>$q->where('farmer_id',$farmer->id))->whereBetween('paid_at',[$start,$now])->latest('paid_at')->limit(6)->get() as $payment) $activity->push(['label'=>'Successful payment','detail'=>'#'.$payment->order_id,'at'=>$payment->paid_at]);
        foreach (DeliveryAssignment::whereHas('order',fn ($q)=>$q->where('farmer_id',$farmer->id))->where('status','COMPLETED')->whereBetween('ended_at',[$start,$now])->latest('ended_at')->limit(6)->get() as $assignment) $activity->push(['label'=>'Completed delivery','detail'=>'#'.$assignment->order_id,'at'=>$assignment->ended_at]);
        $activity = $activity->sortByDesc('at')->take(6);
        return compact('range','kpis','labels','salesTrend','previousSales','orderTrend','previousOrderTrend','recentOrders','bestSales','bestProducts','lowStock','activity');
    }

    private function change(int $current, int $previous): float|string
    {
        return $previous > 0 ? round(($current-$previous)/$previous*100,1) : ($current > 0 ? 'New' : 0.0);
    }
}
