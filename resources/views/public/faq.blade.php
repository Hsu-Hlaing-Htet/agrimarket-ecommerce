@extends('layouts.app', ['title' => 'FAQ · AgriMarket'])

@section('content')
    <x-public-page title="Frequently asked questions" eyebrow="FAQ" intro="Answers below reflect the approved AgriMarket business rules. Some related operations are still being built.">
        <div class="faq-list">
            <details><summary>What products are in scope?</summary><p>Agricultural crop products only. Livestock, dairy, meat, fish and equipment are outside the approved scope.</p></details>
            <details><summary>What units and currency are used?</summary><p>Product quantities and prices use kilograms and Myanmar Kyat (MMK).</p></details>
            <details><summary>Can a Farmer sell immediately after registration?</summary><p>No. The Farmer must pass KYC review and have selling permission enabled by Admin.</p></details>
            <details><summary>Can one checkout include multiple farmers?</summary><p>No. One checkout is for one farmer and creates one order, one payment and one logical delivery.</p></details>
            <details><summary>Which payment methods are planned?</summary><p>Cash on Delivery and a simulated online payment are in scope. No real payment gateway is used.</p></details>
            <details><summary>Can an Admin or Delivery Agent register publicly?</summary><p>No. Public registration is limited to Customer and Farmer accounts.</p></details>
        </div>
    </x-public-page>
@endsection
