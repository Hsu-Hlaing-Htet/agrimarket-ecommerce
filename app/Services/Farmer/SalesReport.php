<?php

namespace App\Services\Farmer;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SalesReport
{
    public function period(array $filters): array
    {
        $now = CarbonImmutable::now();
        $range = $filters['range'] ?? '30D';
        $monthly = $range === '12M';
        $end = $range === 'custom' ? CarbonImmutable::parse($filters['end'])->endOfDay()->min($now) : $now;
        $start = match ($range) {
            'custom' => CarbonImmutable::parse($filters['start'])->startOfDay(),
            '12M' => $now->startOfMonth()->subMonths(11),
            default => $now->startOfDay()->subDays((['7D'=>7,'30D'=>30,'90D'=>90][$range] ?? 30)-1),
        };
        $days = (int) $start->startOfDay()->diffInDays($end->startOfDay()) + 1;
        $previousStart = $monthly ? $start->subMonths(12) : $start->subDays($days);
        $previousEnd = $start->subSecond();
        return compact('start','end','previousStart','previousEnd','monthly','days','range');
    }

    public function base(int $farmer, $start, $end)
    {
        return $this->qualifyingSales($start, $end)->where('o.farmer_id', $farmer);
    }

    public function qualifyingSales($start, $end)
    {
        // One payment per order; immutable product subtotal excludes delivery fees.
        return DB::table('orders as o')->join('payments as p','p.order_id','=','o.id')
            ->where('o.status','DELIVERED')->where('p.status','PAID')
            ->whereBetween('p.paid_at',[$start,$end]);
    }

    public function products(int $farmer, array $period, array $filters)
    {
        return $this->base($farmer,$period['start'],$period['end'])->join('order_items as i','i.order_id','=','o.id')
            ->join('products as pr','pr.id','=','i.product_id')->join('categories as c','c.id','=','pr.category_id')
            ->when($filters['product_search'] ?? null, fn($q,$term)=>$q->where('i.product_name','like','%'.addcslashes(trim($term),'\\%_').'%'))
            ->when($filters['category'] ?? null, fn($q,$id)=>$q->where('c.id',$id))
            ->selectRaw('pr.id, MAX(i.product_name) as name, c.name as category, SUM(i.quantity_kg) as quantity, COUNT(DISTINCT o.id) as completed_orders, SUM(i.subtotal_mmk) as sales')
            ->groupBy('pr.id','c.name');
    }

    public function transactions(int $farmer, array $period, array $filters)
    {
        $completion = DB::table('delivery_assignments')->where('status','COMPLETED')->whereNotNull('ended_at')->selectRaw('order_id, MAX(ended_at) as completed_at')->groupBy('order_id');
        return $this->base($farmer,$period['start'],$period['end'])->leftJoinSub($completion,'d','d.order_id','=','o.id')
            ->when($filters['transaction_search'] ?? null,function($q,$term){
                $q->where(function($q)use($term){$q->where('o.customer_name','like','%'.addcslashes(trim($term),'\\%_').'%');$id=ltrim(trim($term),'#');if(ctype_digit($id))$q->orWhere('o.id',$id);});
            })->when($filters['method'] ?? null,fn($q,$method)=>$q->where('p.method',$method))
            ->select('o.id','o.customer_name','p.method','o.subtotal_mmk as sales','p.status','d.completed_at');
    }

    public function summary(int $farmer, array $period): array
    {
        $current = $this->base($farmer,$period['start'],$period['end'])->selectRaw('COALESCE(SUM(o.subtotal_mmk),0) as sales, COUNT(*) as orders')->first();
        $prior = $this->base($farmer,$period['previousStart'],$period['previousEnd'])->selectRaw('COALESCE(SUM(o.subtotal_mmk),0) as sales, COUNT(*) as orders')->first();
        $rows = $this->base($farmer,$period['previousStart'],$period['end'])->selectRaw('DATE(p.paid_at) as day, SUM(o.subtotal_mmk) as sales, COUNT(*) as orders')->groupByRaw('DATE(p.paid_at)')->get();
        $labels=$salesTrend=$priorTrend=$orderTrend=$averageTrend=[];
        for($i=0;$i<($period['monthly']?12:$period['days']);$i++){
            $at=$period['monthly']?$period['start']->addMonths($i):$period['start']->addDays($i);
            $before=$period['monthly']?$at->subMonths(12):$at->subDays($period['days']);
            $prefix=$at->format($period['monthly']?'Y-m':'Y-m-d');$priorPrefix=$before->format($period['monthly']?'Y-m':'Y-m-d');
            $bucket=$rows->filter(fn($r)=>str_starts_with($r->day,$prefix));
            $total='0';foreach($bucket as $row)$total=bcadd($total,(string)$row->sales,0);
            $old='0';foreach($rows->filter(fn($r)=>str_starts_with($r->day,$priorPrefix)) as $row)$old=bcadd($old,(string)$row->sales,0);
            $count=(int)$bucket->sum('orders');
            $labels[]=$at->format($period['monthly']?'M Y':'d M');$salesTrend[]=$total;$priorTrend[]=$old;$orderTrend[]=$count;$averageTrend[]=$count?$this->average($total,$count):'0';
        }
        $average=$this->average((string)$current->sales,(int)$current->orders);$priorAverage=$this->average((string)$prior->sales,(int)$prior->orders);
        $kpis=[
            ['label'=>'Total Sales (MMK)','value'=>$current->sales,'icon'=>'payment','trend'=>$salesTrend,'change'=>$this->change((string)$current->sales,(string)$prior->sales)],
            ['label'=>'Completed Orders','value'=>$current->orders,'icon'=>'circle-check','trend'=>$orderTrend,'change'=>$this->change((string)$current->orders,(string)$prior->orders)],
            ['label'=>'Average Order Value (MMK)','value'=>$average,'icon'=>'order','trend'=>$averageTrend,'change'=>$this->change($average,$priorAverage)],
        ];
        return compact('kpis','labels','salesTrend','priorTrend');
    }

    private function average(string $sales,int $count): string
    {
        return $count ? bcadd(bcdiv($sales,(string)$count,2),'0.5',0) : '0';
    }

    private function change(string $current,string $previous): float|string
    {
        return bccomp($previous,'0',0)>0 ? (float)bcdiv(bcmul(bcsub($current,$previous,0),'100',2),$previous,1) : (bccomp($current,'0',0)>0?'New':0.0);
    }
}
