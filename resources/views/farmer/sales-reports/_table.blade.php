@php
    $isProduct=$kind==='product';
    $sort=$filters[$kind.'_sort']??($isProduct?'sales':'id');
    $direction=$filters[$kind.'_direction']??'desc';
    $columns=$isProduct?['name'=>'Product','category'=>'Category','quantity'=>'Quantity Sold (kg)','completed_orders'=>'Completed Orders','sales'=>'Total Sales (MMK)']:['id'=>'Order Number','customer_name'=>'Customer','method'=>'Payment Method','sales'=>'Product Sales (MMK)','status'=>'Payment Status','completed_at'=>'Completed At'];
@endphp
<section class="admin-card" data-sales-section="{{ $kind }}">
    <div class="admin-card__header"><h2>{{ $isProduct?'Product Sales Report':'Sales Transactions' }}</h2></div>
    <x-admin.data-table :from="$rows->firstItem()" :to="$rows->lastItem()" :total="$rows->total()" :per-page="$rows->perPage()" :selectable="false" :page-size-enabled="true" data-table-custom-ajax>
        <x-slot:toolbar>
            <form class="admin-table-toolbar" method="GET" action="{{ route('farmer.sales-reports.index') }}" data-table-filter-form data-sales-form="{{ $kind }}">
                <input type="hidden" name="{{ $kind }}_sort" value="{{ $sort }}" data-table-sort-field>
                <input type="hidden" name="{{ $kind }}_direction" value="{{ $direction }}" data-table-direction-field>
                <div class="admin-table-toolbar__search"><label class="sr-only" for="sales-{{ $kind }}-search">Search {{ $kind }} sales</label><div class="admin-search-field"><x-admin.icon name="search" size="18" /><input id="sales-{{ $kind }}-search" name="{{ $kind }}_search" value="{{ $filters[$kind.'_search']??'' }}" placeholder="{{ $isProduct?'Search products':'Search order or customer' }}" maxlength="120" data-table-search></div></div>
                <div class="admin-table-toolbar__actions">
                    @if($isProduct)<x-admin.dropdown-select id="sales-category" name="category" label="Category" :value="$filters['category']??''" :options="array_merge([['value'=>'','label'=>'All categories']],$categories->map(fn($c)=>['value'=>$c->id,'label'=>$c->name])->all())" />
                    @else<x-admin.dropdown-select id="sales-method" name="method" label="Payment method" :value="$filters['method']??''" :options="[['value'=>'','label'=>'All methods'],['value'=>'COD','label'=>'Cash on Delivery'],['value'=>'MOCK_ONLINE','label'=>'Mock Online Payment']]" />@endif
                    <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="Apply filters" aria-label="Apply filters"><x-admin.icon name="filter" size="18" /></x-button>
                    <x-button type="button" variant="quiet" class="admin-toolbar-icon" title="Reset filters" aria-label="Reset filters" data-sales-reset="{{ $kind }}"><x-admin.icon name="refresh" size="18" /></x-button>
                    <x-button type="button" variant="quiet" class="admin-toolbar-icon" title="Refresh" aria-label="Refresh" data-sales-refresh><x-admin.icon name="refresh" size="18" /></x-button>
                </div>
            </form>
        </x-slot:toolbar>
        <x-slot:pagination>{{ $rows->links() }}</x-slot:pagination>
        @if($rows->isEmpty())<div class="admin-table-empty"><x-empty-state title="No qualifying sales" message="Try another date range or filter." /></div>@else
        <table class="ui-table admin-data-table__table" data-admin-table data-server-sort data-row-number-start="{{ $rows->firstItem() }}"><thead><tr><x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />@foreach($columns as $column=>$label)<x-admin.table-heading :label="$label" :column="$column" :default-sort="$sort===$column?$direction:null" min-width="145" />@endforeach</tr></thead><tbody>
        @foreach($rows as $row)<tr @unless($isProduct) class="admin-order-row" tabindex="0" role="link" data-admin-order-href="{{ route('farmer.orders.show',$row->id) }}" @endunless>
            <td data-table-row-number>{{ $rows->firstItem()+$loop->index }}</td>
            @if($isProduct)
                @php($image=$images->get($row->id)?->images->firstWhere('is_main',true) ?? $images->get($row->id)?->images->first())
                <th scope="row"><span class="admin-delivery-agent">@if($image)<img src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" width="34" height="34" alt="" loading="lazy">@else<x-admin.icon name="product" size="24" />@endif<span>{{ $row->name }}</span></span></th><td>{{ $row->category }}</td><td>{{ rtrim(rtrim(number_format((float)$row->quantity,2,'.',''),'0'),'.') }} kg</td><td>{{ number_format($row->completed_orders) }}</td><td>{{ number_format((int)$row->sales) }}</td>
            @else
                <th scope="row">#{{ $row->id }}</th><td>{{ $row->customer_name }}</td><td>{{ $row->method==='COD'?'Cash on Delivery':'Mock Online Payment' }}</td><td>{{ number_format((int)$row->sales) }}</td><td><x-admin.status-badge :status="$row->status" /></td><td>@if($row->completed_at)<time datetime="{{ \Carbon\CarbonImmutable::parse($row->completed_at)->toAtomString() }}">{{ \Carbon\CarbonImmutable::parse($row->completed_at)->format('d M Y, H:i') }}</time>@else — @endif</td>
            @endif
        </tr>@endforeach
        </tbody></table>@endif
    </x-admin.data-table>
</section>
