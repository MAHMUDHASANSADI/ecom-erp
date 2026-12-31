@extends('storefront::layouts.shop')

@section('title', 'Payment Failed')

@section('content')
@php $currency = \Modules\Auth\Models\Setting::getValue('currency_symbol', '$'); @endphp

<div class="shop-shell shop-page shop-page-narrow">
    <div class="shop-result shop-result-error">
        <span class="shop-result-icon" aria-hidden="true"><i class="fas fa-exclamation"></i></span>
        <h1>Payment failed</h1>
        <p>
            Your payment could not be processed.
            Order <strong>#{{ $order->id }}</strong> has been placed but is awaiting payment.
        </p>
    </div>

    <section class="shop-panel" aria-label="Order details">
        <dl class="shop-details">
            <dt>Order</dt>
            <dd>#{{ $order->id }}</dd>
            <dt>Status</dt>
            <dd><span class="shop-status shop-status-error">Payment failed</span></dd>
            <dt>Amount</dt>
            <dd><strong>{{ $currency }}{{ number_format($order->total, 2) }}</strong></dd>
        </dl>
    </section>

    <div class="shop-page-actions">
        {{-- Retry with SSLCommerz (disabled)
        <a href="{{ $order->privateUrl('storefront.payment.retry') }}" class="shop-button">Retry payment</a>
        --}}

        {{-- Switch to COD --}}
        <form method="POST" action="{{ $order->privateUrl('storefront.payment.switch-to-cod') }}">
            @csrf
            <button type="submit" class="shop-button">Switch to cash on delivery</button>
        </form>
        <a href="{{ route('storefront.products.index') }}" class="shop-button shop-button-outline">Continue shopping</a>
    </div>

    <p class="shop-help">
        Need help? <a href="{{ route('storefront.contact') }}">Contact us</a> and quote order #{{ $order->id }}.
    </p>
</div>
@endsection
