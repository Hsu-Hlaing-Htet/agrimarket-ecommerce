<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Category, User};
use App\Services\Admin\Reports;
use App\Services\Farmer\SalesReport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function index(Request $request, Reports $reports, SalesReport $dates)
    {
        abort_unless($request->user()->hasRole(User::ROLE_ADMIN) && $request->user()->isActive(),403);
        $filters=$request->validate([
            'tab'=>['nullable','in:sales,orders,payments,deliveries,users'],
            'range'=>['nullable','in:7D,30D,90D,12M,custom'],
            'start'=>['required_if:range,custom','nullable','date_format:Y-m-d','before_or_equal:today'],
            'end'=>['required_if:range,custom','nullable','date_format:Y-m-d','after_or_equal:start','before_or_equal:today'],
            'export'=>['nullable','in:farmers,products,orders,payments,agents,users'],
        ]);
        $tab=$filters['tab']??'sales';$period=$dates->period($filters);
        $definitions=$reports->tables($tab,$period,[]);
        $rules=[];
        foreach($definitions as $key=>$definition){
            $rules[$key.'_search']=['nullable','string','max:120'];
            $rules[$key.'_sort']=['nullable',Rule::in(array_keys($definition['columns']))];
            $rules[$key.'_direction']=['nullable','in:asc,desc'];
            $rules[$key.'_per_page']=['nullable','integer','in:15,30,50'];
            $rules[$key.'_page']=['nullable','integer','min:1'];
            if(isset($definition['options']))$rules[$key.'_status']=['nullable',Rule::in($definition['options'])];
        }
        if($tab==='payments')$rules['payments_method']=['nullable','in:COD,MOCK_ONLINE'];
        if($tab==='users')$rules['users_role']=['nullable','in:CUSTOMER,FARMER,DELIVERY_AGENT'];
        if($tab==='sales')$rules['products_category']=['nullable','integer','exists:categories,id'];
        $filters+=$request->validate($rules);
        $tables=$reports->tables($tab,$period,$filters);
        if($export=$filters['export']??null){
            abort_unless(isset($tables[$export]),422);
            $table=$tables[$export];
            return response()->streamDownload(function()use($table){
                $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
                fputcsv($out,array_column(array_values($table['columns']),0),',','"','');
                foreach($table['query']->cursor() as $row){
                    $data=[];
                    foreach($table['columns'] as $key=>[$label,$type]){
                        $value=$row->$key??'';
                        if($type==='order')$value='#'.$value;
                        if($type==='method')$value=$value==='COD'?'Cash on Delivery':'Mock Online Payment';
                        if($type==='status'||$type==='role')$value=match($value){'READY_FOR_PICKUP'=>'Ready','PACKING'=>'Preparing',default=>ucwords(strtolower(str_replace('_',' ',$value)))};
                        $data[]=preg_match('/^[\s]*[=+\-@]/u',(string)$value)?"'".$value:$value;
                    }
                    fputcsv($out,$data,',','"','');
                }fclose($out);
            },'admin-'.$tab.'-'.$export.'-'.$period['start']->format('Y-m-d').'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
        }
        foreach($tables as $key=>&$table){
            $table['rows']=$table['query']->paginate((int)($filters[$key.'_per_page']??15),['*'],$key.'_page')->withQueryString();
            $table['rows']->getCollection()->transform(function($row)use($table){
                $row->detail_url=match($table['link']){
                    'farmer'=>route('admin.farmers.show',$row->id),
                    'product'=>($row->deleted_at ?? null) ? null : route('admin.products.show',$row->id),
                    'order'=>route('admin.orders.show',$row->id),
                    'payment'=>route('admin.payments.show',$row->id),
                    'agent'=>route('admin.delivery-agents.show',$row->id),
                    'user'=>route(match($row->role){'CUSTOMER'=>'admin.customers.show','FARMER'=>'admin.farmers.show',default=>'admin.delivery-agents.show'},$row->id),
                };
                return $row;
            });
            unset($table['query']);
        }unset($table);
        $categories=$tab==='sales'?Category::orderBy('name')->get(['id','name']):collect();
        return response()->view('admin.reports.index',$reports->analytics($tab,$period)+compact('tab','filters','period','tables','categories'))->header('Cache-Control','private, no-store');
    }
}
