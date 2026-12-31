@extends('storefront::layouts.shop')

@section('title', 'About Us')

@section('content')
<div class="shop-shell shop-page">
    <div class="shop-intro">
        <div>
            <h1>About us</h1>
            <p>We are dedicated to providing the best products and customer service.</p>
            <p>Our range covers tech, clothing, pantry staples and desk essentials, so you can get everyday things in one order. You pay in cash when it arrives.</p>
            <div class="shop-page-actions">
                <a class="shop-button" href="{{ route('storefront.products.index') }}">Browse products</a>
                <a class="shop-button shop-button-outline" href="{{ route('storefront.contact') }}">Contact us</a>
            </div>
        </div>
        <img src="{{ asset('storefront/catalog-hero.webp') }}" width="1320" height="880" alt="A laptop, canvas tote, notebook and water bottle from the shop">
    </div>
</div>
@endsection
