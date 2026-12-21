<?php

namespace App\Http\Controllers\Farmer;
use App\Support\TableCsvExporter;

use App\Http\Controllers\Controller;
use App\Models\{Category,Product};
use App\Services\Farmer\SalesReport;
use Illuminate\Http\Request;

class SalesReportController extends Controller
{
    public function index(Request $request,SalesReport $report)
    {
        $filters=$request->validate([
            'range'=>['nullable','in:7D,30D,90D,12M,custom'],
            'start'=>['required_if:range,custom','nullable','date_format:Y-m-d','before_or_equal:today'],
            'end'=>['required_if:range,custom','nullable','date_format:Y-m-d','after_or_equal:start','before_or_equal:today'],
            'product_search'=>['nullable','string','max:120'],'transaction_search'=>['nullable','string','max:120'],
            'category'=>['nullable','integer','exists:categories,id'],'method'=>['nullable','in:COD,MOCK_ONLINE'],
            'product_sort'=>['nullable','in:name,category,quantity,completed_orders,sales'],
            'transaction_sort'=>['nullable','in:id,customer_name,method,sales,status,completed_at'],
            'product_direction'=>['nullable','in:asc,desc'],'transaction_direction'=>['nullable','in:asc,desc'],
            'product_per_page'=>['nullable','integer','in:15,30,50'],'transaction_per_page'=>['nullable','integer','in:15,30,50'],
            'products_page'=>['nullable','integer','min:1'],'transactions_page'=>['nullable','integer','min:1'],
            'export'=>['nullable','in:products,transactions'],
        ]);
        $period=$report->period($filters);$farmer=(int)$request->user()->id;
        $products=$report->products($farmer,$period,$filters)->orderBy($filters['product_sort']??'sales',$filters['product_direction']??'desc')->orderBy('pr.id');
        $transactionSortColumns = [
            'id' => 'o.id', 'customer_name' => 'o.customer_name', 'method' => 'p.method',
            'sales' => 'o.subtotal_mmk', 'status' => 'p.status', 'completed_at' => 'd.completed_at',
        ];
        $transactions=$report->transactions($farmer,$period,$filters)
            ->orderBy($transactionSortColumns[$filters['transaction_sort']??'id'],$filters['transaction_direction']??'desc')
            ->orderBy('o.id');
        if($type=$filters['export']??null){
            $query=$type==='products'?$products:$transactions;
            return TableCsvExporter::download($query,'sales-'.$type.'-'.$period['start']->format('Y-m-d').'.csv',
                $type==='products'?['Product','Category','Quantity (kg)','Completed Orders','Product Sales (MMK)']:['Order Number','Customer','Payment Method','Product Sales (MMK)','Payment Status','Completed At'],
                static function ($row) use ($type): array {
                    $data=$type==='products'?[$row->name,$row->category,$row->quantity,$row->completed_orders,$row->sales]:['#'.$row->id,$row->customer_name,$row->method==='COD'?'Cash on Delivery (COD)':'Online Payment',$row->sales,$row->status,$row->completed_at??''];
                    return $data;
                });
        }
        $products=$products->paginate($filters['product_per_page']??15,['*'],'products_page')->withQueryString();
        $transactions=$transactions->paginate($filters['transaction_per_page']??15,['*'],'transactions_page')->withQueryString();
        $images=Product::withTrashed()->where('farmer_id',$farmer)->whereIn('id',$products->pluck('id'))->with('images')->get()->keyBy('id');
        $categories=Category::whereIn('id',Product::withTrashed()->where('farmer_id',$farmer)->select('category_id'))->orderBy('name')->get();
        return view('farmer.sales-reports.index',$report->summary($farmer,$period)+compact('filters','period','products','transactions','images','categories'));
    }
}
