@php
    $rows=$table['rows'];
    $resetKeys=[$key.'_search',$key.'_status',$key.'_sort',$key.'_direction',$key.'_per_page',$key.'_page',$key.'_method',$key.'_role',$key.'_category'];
    $resetUrl=route('admin.reports.index',collect($filters)->except(array_merge($resetKeys,['export']))->all());
@endphp
<section class="admin-card" data-sales-section="{{ $key }}" data-sales-page="{{ $key }}_page">
    <div class="admin-card__header"><h2>{{ $table['title'] }}</h2><x-button variant="quiet" :href="route('admin.reports.index',array_merge(collect($filters)->except(['export'])->all(),['tab'=>$tab,'export'=>$key]))" data-sales-export><x-admin.icon name="download" size="16" /> CSV Export</x-button></div>
    <x-admin.data-table :from="$rows->firstItem()" :to="$rows->lastItem()" :total="$rows->total()" :per-page="$rows->perPage()" :selectable="false" :page-size-enabled="true" data-table-custom-ajax>
        <x-slot:toolbar>
            <form class="admin-table-toolbar" method="GET" action="{{ route('admin.reports.index') }}" data-table-filter-form data-sales-form="{{ $key }}" data-sales-page="{{ $key }}_page">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="hidden" name="{{ $key }}_sort" value="{{ $table['sort'] }}" data-table-sort-field>
                <input type="hidden" name="{{ $key }}_direction" value="{{ $table['direction'] }}" data-table-direction-field>
                <div class="admin-table-toolbar__search"><label class="sr-only" for="report-{{ $key }}-search">Search {{ $table['title'] }}</label><div class="admin-search-field"><x-admin.icon name="search" size="18" /><input id="report-{{ $key }}-search" name="{{ $key }}_search" value="{{ $filters[$key.'_search']??'' }}" placeholder="Search {{ strtolower($table['title']) }}" maxlength="120" data-table-search></div></div>
                <div class="admin-table-toolbar__actions">
                    @if(isset($table['options']))
                        <x-admin.dropdown-select :id="'report-'.$key.'-status'" :name="$key.'_status'" label="Status" :value="$filters[$key.'_status']??''" :options="array_merge([['value'=>'','label'=>'All statuses']],array_map(fn($status)=>['value'=>$status,'label'=>match($status){'PACKING'=>'Preparing','READY_FOR_PICKUP'=>'Ready',default=>ucwords(strtolower(str_replace('_',' ',$status)))}],$table['options']))" />
                    @endif
                    @if($key==='payments')<x-admin.dropdown-select id="report-method" name="payments_method" label="Payment method" :value="$filters['payments_method']??''" :options="[['value'=>'','label'=>'All methods'],['value'=>'COD','label'=>'Cash on Delivery'],['value'=>'MOCK_ONLINE','label'=>'Mock Online Payment']]" />@endif
                    @if($key==='users')<x-admin.dropdown-select id="report-role" name="users_role" label="Role" :value="$filters['users_role']??''" :options="[['value'=>'','label'=>'All roles'],['value'=>'CUSTOMER','label'=>'Customer'],['value'=>'FARMER','label'=>'Farmer'],['value'=>'DELIVERY_AGENT','label'=>'Delivery Agent']]" />@endif
                    @if($key==='products')<x-admin.dropdown-select id="report-category" name="products_category" label="Category" :value="$filters['products_category']??''" :options="array_merge([['value'=>'','label'=>'All categories']],$categories->map(fn($category)=>['value'=>$category->id,'label'=>$category->name])->all())" />@endif
                    <x-button type="submit" variant="quiet" class="admin-toolbar-icon" aria-label="Apply filters" title="Apply filters"><x-admin.icon name="filter" size="18" /></x-button>
                    <x-button :href="$resetUrl" variant="quiet" class="admin-toolbar-icon" aria-label="Reset filters" title="Reset filters" data-sales-link><x-admin.icon name="refresh" size="18" /></x-button>
                    <x-button type="button" variant="quiet" class="admin-toolbar-icon" aria-label="Refresh" title="Refresh" data-sales-refresh><x-admin.icon name="refresh" size="18" /></x-button>
                </div>
            </form>
        </x-slot:toolbar>
        <x-slot:pagination>{{ $rows->links() }}</x-slot:pagination>
        @if($rows->isEmpty())<div class="admin-table-empty"><x-empty-state title="No matching records" message="Try another date range or filter." /></div>@else
            <table class="ui-table admin-data-table__table" data-admin-table data-server-sort data-row-number-start="{{ $rows->firstItem() }}">
                <thead><tr><x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />@foreach($table['columns'] as $column=>[$label,$type])<x-admin.table-heading :label="$label" :column="$column" :default-sort="$table['sort']===$column?$table['direction']:null" min-width="150" />@endforeach</tr></thead>
                <tbody>@foreach($rows as $row)
                    <tr @if($row->detail_url) class="admin-order-row" tabindex="0" role="link" data-admin-order-href="{{ $row->detail_url }}" @endif>
                        <td class="admin-data-table__row-number" data-table-row-number>{{ $rows->firstItem()+$loop->index }}</td>
                        @foreach($table['columns'] as $column=>[$label,$type])
                            <td>
                                @switch($type)
                                    @case('avatar')<span class="admin-delivery-agent"><x-portal.avatar :user="$row" /><span>{{ $row->$column }}</span></span>@break
                                    @case('status')<x-admin.status-badge :status="$row->$column" :label="match($row->$column){'READY_FOR_PICKUP'=>'Ready','PACKING'=>'Preparing','SUSPENDED'=>'Deactivated',default=>ucwords(strtolower(str_replace('_',' ',$row->$column)))}" />@break
                                    @case('order')#{{ $row->$column }}@break
                                    @case('money')@case('number'){{ number_format((int)$row->$column) }}@break
                                    @case('quantity'){{ rtrim(rtrim(number_format((float)$row->$column,2,'.',''),'0'),'.') }} kg @break
                                    @case('date')@if($row->$column)<time datetime="{{ \Carbon\CarbonImmutable::parse($row->$column)->toAtomString() }}">{{ \Carbon\CarbonImmutable::parse($row->$column)->format('d M Y, H:i') }}</time>@else — @endif @break
                                    @case('method'){{ $row->$column==='COD'?'Cash on Delivery':'Mock Online Payment' }}@break
                                    @case('role'){{ ucwords(strtolower(str_replace('_',' ',$row->$column))) }}@break
                                    @default {{ $row->$column ?: '—' }}
                                @endswitch
                            </td>
                        @endforeach
                    </tr>
                @endforeach</tbody>
            </table>
        @endif
    </x-admin.data-table>
</section>
