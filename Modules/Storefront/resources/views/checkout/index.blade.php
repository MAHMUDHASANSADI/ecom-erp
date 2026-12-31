@extends('storefront::layouts.shop')

@section('title', 'Checkout')

@section('content')
@php $currency = \Modules\Auth\Models\Setting::getValue('currency_symbol', '$'); @endphp

<div class="shop-shell shop-page">
    <div class="shop-page-heading">
        <h1>Checkout</h1>
    </div>

    <div class="shop-columns">

        {{-- Left: Customer details + payment method --}}
        <div>
            <section class="shop-panel" aria-labelledby="delivery-heading">
                <div class="shop-panel-header">
                    <h2 id="delivery-heading">Delivery information</h2>
                </div>
                <div class="shop-panel-body">
                    <form method="POST" action="{{ route('storefront.checkout.store') }}" id="checkoutForm">
                        @csrf

                        @if($errors->any())
                            <div class="alert alert-danger py-2">
                                @foreach($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        <div class="form-group">
                            <label for="customer_name">Full name <span class="text-danger">*</span></label>
                            <input type="text" id="customer_name" name="customer_name" autocomplete="name"
                                   value="{{ old('customer_name') }}"
                                   class="form-control @error('customer_name') is-invalid @enderror"
                                   placeholder="e.g. Sadi Rahman" required autofocus>
                            @error('customer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="form-group">
                            <label for="email">Email address <span class="text-danger">*</span></label>
                            <input type="email" id="email" name="email" autocomplete="email"
                                   value="{{ old('email') }}"
                                   class="form-control @error('email') is-invalid @enderror"
                                   placeholder="e.g. sadi@example.com" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="text-muted">Order confirmation will be sent here.</small>
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone number <span class="text-danger">*</span></label>
                            <input type="tel" id="phone" name="phone" autocomplete="tel" maxlength="30"
                                   value="{{ old('phone') }}"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   placeholder="e.g. 01712 345678" required>
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="text-muted">We'll call this number about your delivery.</small>
                        </div>

                        <div class="form-group">
                            <label for="address">Delivery address <span class="text-danger">*</span></label>
                            <textarea id="address" name="address" rows="3" autocomplete="street-address"
                                      class="form-control @error('address') is-invalid @enderror"
                                      placeholder="House/Road, Area, District" required>{{ old('address') }}</textarea>
                            @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        {{-- Payment method selector --}}
                        <div class="form-group mb-3">
                            <h3 class="shop-field-heading">Payment method</h3>
                            @error('payment_method')
                                <div class="text-danger small mb-2">{{ $message }}</div>
                            @enderror

                            {{-- SSLCommerz Online Payment (disabled)
                            <div class="payment-option border rounded p-3 mb-2 cursor-pointer"
                                 id="opt-sslcommerz"
                                 onclick="selectPayment('sslcommerz')"
                                 style="cursor:pointer; transition:border-color .2s;">
                                <div class="d-flex align-items-center">
                                    <div class="mr-3">
                                        <div class="rounded-circle border d-flex align-items-center justify-content-center"
                                             style="width:20px;height:20px;" id="radio-sslcommerz">
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="font-weight-bold">Pay Online</div>
                                        <small class="text-muted">
                                            Credit/Debit Card, bKash, Nagad, Rocket &amp; all bank cards
                                        </small>
                                    </div>
                                    <div class="ml-2 d-flex align-items-center" style="gap:4px;">
                                        <span class="badge" style="background:#e8f5e9;color:#1b5e20;font-size:.7rem;">bKash</span>
                                        <span class="badge" style="background:#fff3e0;color:#e65100;font-size:.7rem;">Nagad</span>
                                        <span class="badge" style="background:#e3f2fd;color:#0d47a1;font-size:.7rem;">VISA</span>
                                    </div>
                                </div>
                            </div>
                            --}}

                            {{-- Cash on Delivery --}}
                            <div class="payment-option border rounded p-3"
                                 id="opt-cod"
                                 onclick="selectPayment('cod')">
                                <div class="d-flex align-items-center">
                                    <div class="mr-3">
                                        <div class="rounded-circle border d-flex align-items-center justify-content-center"
                                             style="width:20px;height:20px;" id="radio-cod">
                                        </div>
                                    </div>
                                    <div>
                                        <div class="font-weight-bold">Cash on delivery</div>
                                        <small class="text-muted">Pay in cash when your order arrives</small>
                                    </div>
                                </div>
                            </div>

                            {{-- Hidden input --}}
                            <input type="hidden" name="payment_method" id="paymentMethodInput"
                                   value="{{ old('payment_method') === 'sslcommerz' ? 'cod' : old('payment_method', 'cod') }}">
                        </div>

                        <button type="submit" class="shop-button shop-button-block" id="placeOrderBtn">
                            <span id="btnText">Place order</span>
                        </button>
                    </form>
                </div>
            </section>
        </div>

        {{-- Right: Order summary --}}
        <aside>
            <section class="shop-panel shop-summary" aria-labelledby="summary-heading">
                <h2 id="summary-heading">Order summary</h2>
                <ul class="summary-lines">
                    @foreach($cart as $item)
                    <li>
                        <span>{{ $item['name'] }} <small>Quantity {{ $item['quantity'] }}</small></span>
                        <strong>{{ $currency }}{{ number_format($item['price'] * $item['quantity'], 2) }}</strong>
                    </li>
                    @endforeach
                </ul>
                <div class="shop-summary-total">
                    <span>Total</span>
                    <strong>{{ $currency }}{{ number_format($total, 2) }}</strong>
                </div>
                <a href="{{ route('storefront.cart.index') }}" class="shop-text-link">Edit cart</a>
            </section>

            {{-- SSLCommerz security badge (disabled)
            <div class="text-center mt-3">
                <small class="text-muted">
                    <i class="fas fa-shield-alt text-success mr-1"></i>
                    Payments secured by <strong>SSLCommerz</strong>
                </small>
            </div>
            --}}
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Initialise with Cash on Delivery while online payment is disabled
    selectPayment('cod');

    function selectPayment(method) {
        document.getElementById('paymentMethodInput').value = method;

        // Reset available options
        ['cod'].forEach(m => {
            const opt = document.getElementById('opt-' + m);
            const radio = document.getElementById('radio-' + m);
            if (!opt || !radio) { return; }
            opt.classList.remove('is-selected');
        });

        // Highlight selected
        const selected = document.getElementById('opt-' + method);
        const selectedRadio = document.getElementById('radio-' + method);
        if (!selected || !selectedRadio) { return; }
        selected.classList.add('is-selected');

        // Update button text
        const btnText = document.getElementById('btnText');
        btnText.textContent = method === 'sslcommerz' ? 'Proceed to payment' : 'Place order';
    }
</script>
@endpush
