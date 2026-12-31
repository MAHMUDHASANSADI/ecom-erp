@extends('storefront::layouts.shop')

@section('title', 'Order Confirmed')

@section('content')
@php $currency = \Modules\Auth\Models\Setting::getValue('currency_symbol', '$'); @endphp

<div class="shop-shell shop-page shop-page-narrow">
    <div class="shop-result">
        <span class="shop-result-icon" aria-hidden="true"><i class="fas fa-check"></i></span>
        <h1>Order placed</h1>
        <p>
            Thank you, {{ $order->customer_name }}.
            A confirmation email has been sent to <strong>{{ $order->email }}</strong>.
        </p>
    </div>

    <section class="shop-panel" aria-labelledby="order-heading">
        <div class="shop-panel-header">
            <h2 id="order-heading">Order #{{ $order->id }}</h2>
            <span class="shop-status">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
        </div>
        <ul class="summary-lines">
            @foreach($order->items as $item)
            <li>
                <span>{{ $item->product->name ?? '—' }} <small>{{ $item->quantity }} × {{ $currency }}{{ number_format($item->unit_price, 2) }}</small></span>
                <strong>{{ $currency }}{{ number_format($item->line_total, 2) }}</strong>
            </li>
            @endforeach
        </ul>
        <div class="shop-summary-total">
            <span>Total</span>
            <strong>{{ $currency }}{{ number_format($order->total, 2) }}</strong>
        </div>
        <dl class="shop-details">
            <dt>Delivery to</dt>
            <dd>{{ $order->address }}</dd>
            <dt>Payment</dt>
            <dd>
                @if($order->payment_method === 'sslcommerz')
                    Paid online
                    @if($order->transaction_id)
                        <small>Transaction {{ $order->transaction_id }}</small>
                    @endif
                @else
                    Cash on delivery
                @endif
            </dd>
            <dt>Placed</dt>
            <dd>{{ $order->created_at->format('d M Y, H:i') }}</dd>
        </dl>
    </section>

    <div class="shop-page-actions">
        <a href="{{ route('storefront.products.index') }}" class="shop-button">Continue shopping</a>
    </div>
</div>
@endsection
