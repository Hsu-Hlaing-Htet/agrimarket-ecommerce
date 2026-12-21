@extends('layouts.app', ['title' => 'How It Works · AgriMarket'])

@section('content')
    @php
        $guides = [
            'customers' => [['shopping-bag','Browse local crops','Explore available products and prices per kilogram.'],['cart','Build a farmer-based cart','Items are grouped by farmer. Each checkout contains crops from one farmer.'],['payment','Confirm checkout','Review stock, price, registered address and delivery fee. Choose Cash on Delivery (COD) or Online Payment.'],['package-check','Follow your order','See acceptance, preparation, pickup and delivery status in Orders.'],['delivery','Receive your harvest','Accept the goods at your registered address. Pay COD after successful delivery when applicable.']],
            'farmers' => [['farmer','Register your farm','Create a farmer account with personal and farm details.'],['kyc','Submit verification','Upload the required NRC PDF for Admin review. Approval is required before selling.'],['product','List your crops','Set photos, price per kilogram and initial stock for eligible crop products.'],['category','Manage stock','Record stock changes through Inventory.'],['order','Process orders','Accept or reject pending orders. Accepted orders move to Preparing. Mark them Ready when packed.'],['hand','Hand over the harvest','Give the prepared order to the assigned delivery agent.']],
            'agents' => [['user-check','Activate your account','Use the account provided by Admin and complete onboarding.'],['circle-check','Set availability','Go Online when available. An accepted assignment makes you Busy.'],['assignment','Respond to an offer','Accept or reject a new assignment before its countdown expires.'],['hand','Collect from the farmer','Use the saved pickup address and confirm collection.'],['delivery','Deliver to the customer','Start Delivery and use the saved destination address.'],['payment','Complete the delivery','Collect COD when applicable and confirm Delivered. Availability returns to Online.']],
        ];
    @endphp
    <div class="page-shell role-guide" data-role-guide>
        <header class="role-guide__intro"><p>{{ __('HOW AGRIMARKET WORKS') }}</p><h1>{{ __('From farm to') }} <em>{{ __('doorstep.') }}</em></h1><p>{{ __('Explore the steps for shopping, selling, and delivering local harvests.') }}</p></header>
        <div class="role-guide__tabs" role="tablist" aria-label="{{ __('Choose a marketplace guide') }}">
            @foreach (['customers'=>'Customers','farmers'=>'Farmers','agents'=>'Delivery Agents'] as $key=>$label)<button type="button" role="tab" id="guide-tab-{{ $key }}" aria-controls="guide-panel-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}">{{ __($label) }}</button>@endforeach
        </div>
        @foreach ($guides as $role=>$steps)
            <section class="role-guide__panel" role="tabpanel" id="guide-panel-{{ $role }}" aria-labelledby="guide-tab-{{ $role }}" tabindex="0" @if (!$loop->first) hidden @endif><ol class="role-guide__steps">
                @foreach ($steps as [$icon,$title,$description])<li class="role-guide__step" style="--step-delay: {{ $loop->index * 70 }}ms"><span class="role-guide__icon"><x-admin.icon :name="$icon" size="26" /></span><div><small>{{ sprintf('%02d', $loop->iteration) }}</small><h2>{{ __($title) }}</h2><p>{{ __($description) }}</p></div></li>@endforeach
            </ol><div class="role-guide__footer"><p>{{ __('One Farmer = One Checkout = One Order = One Payment = One Delivery.') }}</p>
                @if ($role==='customers')<x-button :href="route('marketplace')">{{ __('Explore Crops') }} <x-admin.icon name="arrow-right" size="18" /></x-button>
                @elseif ($role==='farmers')<x-button :href="route('register', ['role'=>'FARMER'])">{{ __('Become a Farmer') }} <x-admin.icon name="arrow-right" size="18" /></x-button>
                @else<x-button :href="route('login')">{{ __('Agent Login') }} <x-admin.icon name="arrow-right" size="18" /></x-button>@endif
            </div></section>
        @endforeach
    </div>
@endsection
