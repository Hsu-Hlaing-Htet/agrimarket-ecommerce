<?php

namespace App\Services\Admin;

use App\Models\{Order, User};
use App\Services\Farmer\SalesReport;
use App\Support\NameSearch;
use Illuminate\Support\Facades\DB;

class Reports
{
    public function __construct(private SalesReport $sales) {}

    public function tables(string $tab, array $period, array $filters): array
    {
        [$start,$end]=[$period['start'],$period['end']];
        $sales=fn()=> $this->sales->qualifyingSales($start,$end);
        $name="TRIM(CONCAT(u.first_name, ' ', COALESCE(u.last_name, '')))";
        $tables=match($tab){
            'sales'=>[
                'farmers'=>['title'=>'Farmer Sales Report','query'=>$sales()->join('users as u','u.id','=','o.farmer_id')
                    ->selectRaw("u.id, {$name} as farmer, COUNT(DISTINCT o.id) as completed, SUM(o.subtotal_mmk) as amount")
                    ->groupBy('u.id','u.first_name','u.last_name'),
                    'columns'=>['farmer'=>['Farmer','text'],'completed'=>['Completed Orders','number'],'amount'=>['Total Sales (MMK)','money']],
                    'search'=>[],'name_columns'=>[['u.first_name','u.last_name'],['o.farmer_name']],'key'=>'u.id','default'=>'amount','link'=>'farmer'],
                'products'=>['title'=>'Product Sales Report','query'=>$sales()->join('order_items as i','i.order_id','=','o.id')
                    ->join('products as pr','pr.id','=','i.product_id')->join('categories as c','c.id','=','pr.category_id')
                    ->selectRaw('pr.id, MAX(pr.deleted_at) as deleted_at, MAX(i.product_name) as product, MAX(o.farmer_name) as farmer, c.name as category, SUM(i.quantity_kg) as quantity, COUNT(DISTINCT o.id) as completed, SUM(i.subtotal_mmk) as amount')
                    ->groupBy('pr.id','c.name'),
                    'columns'=>['product'=>['Product','text'],'farmer'=>['Farmer','text'],'category'=>['Category','text'],'quantity'=>['Quantity Sold (kg)','quantity'],'completed'=>['Completed Orders','number'],'amount'=>['Total Sales (MMK)','money']],
                    'search'=>['i.product_name'],'name_columns'=>[['o.farmer_name']],'key'=>'pr.id','default'=>'amount','link'=>'product'],
            ],
            'orders'=>['orders'=>['title'=>'Order Records','query'=>DB::table('orders as o')->whereBetween('o.created_at',[$start,$end])
                ->select('o.id','o.id as number','o.customer_name as customer','o.farmer_name as farmer','o.total_mmk as amount','o.status','o.created_at as date'),
                'columns'=>['number'=>['Order Number','order'],'customer'=>['Customer','text'],'farmer'=>['Farmer','text'],'amount'=>['Total Amount (MMK)','money'],'status'=>['Status','status'],'date'=>['Order Date','date']],
                'search'=>[],'name_columns'=>[['o.customer_name'],['o.farmer_name']],'number'=>'o.id','status'=>'o.status','options'=>Order::STATUSES,'key'=>'o.id','default'=>'date','link'=>'order']],
            'payments'=>['payments'=>['title'=>'Payment Records','query'=>DB::table('payments as p')->join('orders as o','o.id','=','p.order_id')
                ->whereBetween(DB::raw("CASE WHEN p.status = 'REFUNDED' THEN p.refunded_at WHEN p.status = 'PAID' THEN p.paid_at ELSE p.created_at END"),[$start,$end])
                ->select('p.id','o.id as number','o.customer_name as customer','o.farmer_name as farmer','p.method','p.amount_mmk as amount','p.status','p.paid_at as date','p.refunded_at'),
                'columns'=>['number'=>['Order Number','order'],'customer'=>['Customer','text'],'farmer'=>['Farmer','text'],'method'=>['Payment Method','method'],'amount'=>['Amount (MMK)','money'],'status'=>['Status','status'],'date'=>['Payment Date','date'],'refunded_at'=>['Refunded At','date']],
                'search'=>['p.reference'],'name_columns'=>[['o.customer_name'],['o.farmer_name']],'number'=>'o.id','status'=>'p.status','options'=>['PENDING','PAID','FAILED','CANCELLED','REFUNDED'],'key'=>'p.id','default'=>'date','link'=>'payment']],
            'deliveries'=>['agents'=>['title'=>'Delivery Agent Performance','query'=>DB::table('delivery_assignments as a')->join('users as u','u.id','=','a.agent_id')
                ->whereBetween('a.offered_at',[$start,$end])->selectRaw("u.id, u.first_name, u.profile_photo_path, {$name} as agent, COUNT(*) as assignments, COUNT(DISTINCT CASE WHEN a.status = 'COMPLETED' THEN a.order_id END) as completed, SUM(a.status = 'REJECTED') as rejected, SUM(a.status = 'EXPIRED') as expired")
                ->groupBy('u.id','u.first_name','u.last_name','u.profile_photo_path'),
                'columns'=>['agent'=>['Delivery Agent','avatar'],'assignments'=>['Total Assignments','number'],'completed'=>['Completed Deliveries','number'],'rejected'=>['Rejected Assignments','number'],'expired'=>['Expired Assignments','number']],
                'search'=>[],'name_columns'=>[['u.first_name','u.last_name']],'key'=>'u.id','default'=>'completed','link'=>'agent']],
            'users'=>['users'=>['title'=>'User Registrations','query'=>DB::table('users as u')->whereIn('u.role',[User::ROLE_CUSTOMER,User::ROLE_FARMER,User::ROLE_DELIVERY_AGENT])
                ->whereBetween('u.created_at',[$start,$end])->selectRaw("u.id, {$name} as name, u.role, u.account_status as status, u.created_at as date"),
                'columns'=>['name'=>['Full Name','text'],'role'=>['Role','role'],'status'=>['Account Status','status'],'date'=>['Registration Date','date']],
                'search'=>[],'name_columns'=>[['u.first_name','u.last_name']],'status'=>'u.account_status','options'=>['ACTIVE','SUSPENDED','BANNED'],'key'=>'u.id','default'=>'date','link'=>'user']],
        };
        foreach($tables as $key=>&$table){
            $term=NameSearch::normalize($filters[$key.'_search']??'');
            if($term!=='')$table['query']->where(function($q)use($table,$term){
                foreach($table['search'] as $column)$q->orWhere($column,'like','%'.addcslashes($term,'\\%_').'%');
                foreach($table['name_columns']??[] as $columns)NameSearch::orWhere($q,$columns,$term);
                $number=ltrim($term,'#');if(isset($table['number'])&&ctype_digit($number))$q->orWhere($table['number'],$number);
            });
            if(isset($table['status'])&&filled($filters[$key.'_status']??null))$table['query']->where($table['status'],$filters[$key.'_status']);
            if($key==='payments'&&filled($filters['payments_method']??null))$table['query']->where('p.method',$filters['payments_method']);
            if($key==='users'&&filled($filters['users_role']??null))$table['query']->where('u.role',$filters['users_role']);
            if($key==='products'&&filled($filters['products_category']??null))$table['query']->where('c.id',$filters['products_category']);
            $table['sort']=$filters[$key.'_sort']??$table['default'];$table['direction']=$filters[$key.'_direction']??'desc';
            // Sort the projected aggregate to avoid ambiguous joined column names.
            $table['query']=DB::query()->fromSub($table['query'],'report_rows')->orderBy($table['sort'],$table['direction'])->orderBy('id');
        }unset($table);
        return $tables;
    }

    public function analytics(string $tab,array $period): array
    {
        $metric=function(string $label,string $icon,callable $query,string $date,string $aggregate='COUNT(*)')use($period){
            $rows=$query()->whereBetween($date,[$period['previousStart'],$period['end']])->selectRaw("DATE({$date}) as day, {$aggregate} as value")->groupByRaw("DATE({$date})")->pluck('value','day');
            return $this->series($label,$icon,$rows,$period);
        };
        $sales=fn()=> $this->sales->qualifyingSales($period['previousStart'],$period['end']);
        if($tab==='sales'){
            $amount=$metric('Total Sales (MMK)','payment',$sales,'p.paid_at','SUM(o.subtotal_mmk)');
            $count=$metric('Completed Orders','circle-check',$sales,'p.paid_at');
            $average=$amount;$average['label']='Average Order Value (MMK)';$average['icon']='order';
            $average['trend']=array_map(fn($a,$b)=>$this->average($a,$b),$amount['trend'],$count['trend']);
            $average['value']=$this->average($amount['value'],$count['value']);$average['previous']=$this->average($amount['previous'],$count['previous']);$average['change']=$this->change($average['value'],$average['previous']);
            $kpis=[$amount,$count,$average];$title='Sales Performance';$note='Completed and paid product sales by payment date; delivery fees and refunded payments excluded.';
        }elseif($tab==='orders'){
            $base=fn()=>DB::table('orders');
            $kpis=[$metric('Total Orders','order',$base,'created_at'),$metric('Completed Orders','circle-check',fn()=>$base()->where('status','DELIVERED'),'created_at'),$metric('Cancelled Orders','clock',fn()=>$base()->where('status','CANCELLED'),'created_at')];
            $title='Order Trends';$note='Orders placed in the period, classified by their current order status.';
        }elseif($tab==='payments'){
            $base=fn()=>DB::table('payments');
            $collected=$metric('Total Collected (MMK)','payment',fn()=>$base()->where('status','PAID'),'paid_at','SUM(amount_mmk)');
            $pending=['label'=>'Pending Payment Amount (MMK)','icon'=>'clock','value'=>(string)$base()->where('status','PENDING')->sum('amount_mmk'),'trend'=>[],'change'=>null];
            $refunded=$metric('Refunded Amount (MMK)','payment',fn()=>$base()->where('status','REFUNDED'),'refunded_at','SUM(amount_mmk)');
            $kpis=[$collected,$pending,$refunded];$title='Payment Performance';$note='Collected payments by paid date, excluding refunded payments. Amounts include delivery fees and are not platform revenue. Pending amount is current across all dates. Refunds use refunded date.';
        }elseif($tab==='deliveries'){
            $completed=$metric('Completed Deliveries','delivery',fn()=>DB::query()->fromSub(DB::table('delivery_assignments')->where('status','COMPLETED')->whereNotNull('ended_at')->selectRaw('order_id, MAX(ended_at) as ended_at')->groupBy('order_id'),'completed_deliveries'),'ended_at');
            $active=['label'=>'Active Deliveries','icon'=>'delivery','value'=>DB::table('delivery_assignments')->where('status','ACCEPTED')->whereNull('ended_at')->distinct()->count('order_id'),'trend'=>[],'change'=>null];
            $cohort=fn($start,$end)=>DB::table('delivery_assignments')->whereNotNull('accepted_at')->whereBetween('accepted_at',[$start,$end]);
            $total=$cohort($period['start'],$period['end'])->distinct()->count('order_id');$done=$cohort($period['start'],$period['end'])->where('status','COMPLETED')->distinct()->count('order_id');
            $oldTotal=$cohort($period['previousStart'],$period['previousEnd'])->distinct()->count('order_id');$oldDone=$cohort($period['previousStart'],$period['previousEnd'])->where('status','COMPLETED')->distinct()->count('order_id');
            $rate=$total?bcdiv(bcmul((string)$done,'100',2),(string)$total,1):null;$oldRate=$oldTotal?bcdiv(bcmul((string)$oldDone,'100',2),(string)$oldTotal,1):null;
            $kpis=[$completed,$active,['label'=>'Delivery Completion Rate','icon'=>'circle-check','value'=>$rate===null?'—':$rate.'%','formatted'=>true,'trend'=>[],'change'=>$rate!==null&&$oldRate!==null?$this->change($rate,$oldRate):null]];
            $title='Delivery Performance';$note='Completed delivery orders by actual completion date. Active deliveries are current. Completion rate is completed / distinct accepted delivery orders in the period. Agent table counts offer attempts by assigned date.';
        }else{
            $base=fn()=>DB::table('users');$kpis=[];
            foreach(['CUSTOMER'=>['New Customers','users'],'FARMER'=>['New Farmers','farmer'],'DELIVERY_AGENT'=>['New Delivery Agents','delivery']] as $role=>[$label,$icon])$kpis[]=$metric($label,$icon,fn()=>$base()->where('role',$role),'created_at');
            $combined=$metric('User Registrations','users',fn()=>$base()->whereIn('role',['CUSTOMER','FARMER','DELIVERY_AGENT']),'created_at');
            $title='User Registration Trends';$note='Customer, Farmer and Delivery Agent registrations; Admin accounts and sensitive identity information excluded.';
        }
        $chart=$combined??$kpis[0];
        return ['kpis'=>$kpis,'labels'=>$chart['labels'],'trend'=>$chart['trend'],'previousTrend'=>$chart['previousTrend'],'chartTitle'=>$title,'note'=>$note];
    }

    private function series(string $label,string $icon,$rows,array $period): array
    {
        $labels=$trend=$previousTrend=[];$value=$previous='0';
        foreach($rows as $day=>$amount){
            if($day >= $period['start']->toDateString())$value=bcadd($value,(string)$amount,0);else $previous=bcadd($previous,(string)$amount,0);
        }
        for($i=0;$i<($period['monthly']?12:$period['days']);$i++){
            $date=$period['monthly']?$period['start']->addMonths($i):$period['start']->addDays($i);$prior=$period['monthly']?$date->subMonths(12):$date->subDays($period['days']);
            $sum=function($at)use($rows,$period){$result='0';foreach($rows as $day=>$amount)if(str_starts_with($day,$at->format($period['monthly']?'Y-m':'Y-m-d')))$result=bcadd($result,(string)$amount,0);return $result;};
            $labels[]=$date->format($period['monthly']?'M Y':'d M');$trend[]=$sum($date);$previousTrend[]=$sum($prior);
        }
        return compact('label','icon','value','previous','trend','previousTrend','labels')+['change'=>$this->change($value,$previous)];
    }

    private function average($amount,$count): string {return bccomp((string)$count,'0',0)>0?bcadd(bcdiv((string)$amount,(string)$count,2),'0.5',0):'0';}
    private function change($current,$previous): float|string {return bccomp((string)$previous,'0',2)>0?(float)bcdiv(bcmul(bcsub((string)$current,(string)$previous,2),'100',2),(string)$previous,1):(bccomp((string)$current,'0',2)>0?'New':0.0);}
}
