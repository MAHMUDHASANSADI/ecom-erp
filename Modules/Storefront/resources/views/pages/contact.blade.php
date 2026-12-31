@extends('storefront::layouts.shop')

@section('title', 'Contact Us')

@section('content')
@php $storeEmail = \Modules\Auth\Models\Setting::getValue('store_email', 'support@example.com'); @endphp

<div class="shop-shell shop-page shop-page-narrow">
    <div class="shop-page-heading">
        <h1>Contact us</h1>
        <p>Questions about a product or an order? Send us an email.</p>
    </div>
    <section class="shop-panel shop-contact">
        <span class="shop-result-icon" aria-hidden="true"><i class="far fa-envelope"></i></span>
        <div>
            <h2>Email</h2>
            <a href="mailto:{{ $storeEmail }}">{{ $storeEmail }}</a>
            <p>Asking about an order? Include your order number so we can find it quickly.</p>
        </div>
    </section>
</div>
@endsection
