@extends('storefront::layouts.shop')

@section('title', 'Your Cart')

@section('content')
@php
    $currency = \Modules\Auth\Models\Setting::getValue('currency_symbol', '$');
    $cartTotal = collect($cart)->sum(fn($i) => $i['price'] * $i['quantity']);
@endphp

<div class="shop-shell shop-page">
    <div class="shop-page-heading">
        <h1>Your cart</h1>
    </div>

    @if(empty($cart))
        <div class="catalog-empty">
            <i class="fas fa-bag-shopping fa-2x" aria-hidden="true"></i>
            <h2>Your cart is empty</h2>
            <p>Items you add will show up here.</p>
            <a href="{{ route('storefront.products.index') }}" class="shop-button">Browse products</a>
        </div>
    @else
        <div class="shop-columns">
            <section class="shop-panel" aria-label="Cart items">
                <ul class="cart-lines">
                    @foreach($cart as $item)
                    <li class="cart-line">
                        <a class="cart-line-image" href="{{ route('storefront.products.show', $item['product_id']) }}" tabindex="-1" aria-hidden="true">
                            @if($item['image_url'])
                                <img src="{{ $item['image_url'] }}" alt="">
                            @else
                                <i class="far fa-image"></i>
                            @endif
                        </a>
                        <div class="cart-line-name">
                            <a href="{{ route('storefront.products.show', $item['product_id']) }}">{{ $item['name'] }}</a>
                            <small>{{ $currency }}{{ number_format($item['price'], 2) }} each</small>
                        </div>
                        <form method="POST" action="{{ route('storefront.cart.update', $item['product_id']) }}" class="cart-line-quantity">
                            @csrf @method('PATCH')
                            <label class="sr-only" for="quantity-{{ $item['product_id'] }}">Quantity of {{ $item['name'] }}</label>
                            <input type="number" id="quantity-{{ $item['product_id'] }}" name="quantity" value="{{ $item['quantity'] }}"
                                   min="0" max="{{ $item['stock'] }}" class="shop-input"
                                   data-cart-update="{{ route('storefront.cart.update', $item['product_id']) }}"
                                   data-row-id="{{ $item['product_id'] }}"
                                   onchange="updateCartQuantity(this)">
                        </form>
                        <strong class="cart-line-total" id="row-total-{{ $item['product_id'] }}">{{ $currency }}{{ number_format($item['price'] * $item['quantity'], 2) }}</strong>
                        <form method="POST" action="{{ route('storefront.cart.remove', $item['product_id']) }}" class="cart-line-remove">
                            @csrf @method('DELETE')
                            <button type="submit" class="shop-icon-button" aria-label="Remove {{ $item['name'] }}" title="Remove">
                                <i class="fas fa-times" aria-hidden="true"></i>
                            </button>
                        </form>
                    </li>
                    @endforeach
                </ul>
                <div class="shop-panel-footer">
                    <a class="shop-text-link" href="{{ route('storefront.products.index') }}">Continue shopping</a>
                    <form method="POST" action="{{ route('storefront.cart.clear') }}">
                        @csrf
                        <button type="submit" class="shop-text-link is-danger">Clear cart</button>
                    </form>
                </div>
            </section>

            <aside class="shop-panel shop-summary" aria-labelledby="summary-heading">
                <h2 id="summary-heading">Order summary</h2>
                <div class="shop-summary-total">
                    <span>Total</span>
                    <strong id="cart-order-total">{{ $currency }}{{ number_format($cartTotal, 2) }}</strong>
                </div>
                <a href="{{ route('storefront.checkout.index') }}" class="shop-button shop-button-block">Go to checkout</a>
                <p class="shop-note"><i class="fas fa-truck" aria-hidden="true"></i> Pay in cash when your order arrives.</p>
            </aside>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
const CART_CURRENCY = @json(\Modules\Auth\Models\Setting::getValue('currency_symbol', '$'));

async function updateCartQuantity(input) {
    const url = input.dataset.cartUpdate;
    const rowId = input.dataset.rowId;
    const quantity = input.value;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    try {
        const response = await fetch(url, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ quantity })
        });

        if (response.ok) {
            const data = await response.json();
            if (data.success) {
                if (quantity <= 0) {
                    window.location.reload();
                    return;
                }
                const rowTotalEl = document.getElementById('row-total-' + rowId);
                if (rowTotalEl) { rowTotalEl.innerText = CART_CURRENCY + data.item_total; }

                const orderTotalEl = document.getElementById('cart-order-total');
                if (orderTotalEl) { orderTotalEl.innerText = CART_CURRENCY + data.cart_total; }

                const cartCountEl = document.querySelector('.shop-cart-count');
                if (cartCountEl) { cartCountEl.innerText = data.cart_count; }
            }
        }
    } catch (e) {
        console.error('Failed to update cart', e);
    }
}
</script>
@endpush
