@extends('storefront::layouts.shop')

@section('title', $product->name)

@section('content')
@php
    $currency = \Modules\Auth\Models\Setting::getValue('currency_symbol', '$');
    $currentStock = $product->current_stock;
    $image = $product->image_url;
@endphp

<div class="shop-shell product-page">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb shop-breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('storefront.products.index') }}">Shop</a></li>
            @if($product->category)
                <li class="breadcrumb-item"><a href="{{ route('storefront.products.category', $product->category->slug) }}">{{ $product->category->name }}</a></li>
            @endif
            <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="product-detail">
        <div class="product-detail-image">
            @if($image)
                <img src="{{ $image }}" alt="{{ $product->name }}" width="620" height="620" fetchpriority="high">
            @else
                <i class="far fa-image" aria-hidden="true"></i>
            @endif
        </div>
        <div class="product-detail-info">
            @if($product->category)
                <a class="catalog-card-category" href="{{ route('storefront.products.category', $product->category->slug) }}">{{ $product->category->name }}</a>
            @endif
            <h1>{{ $product->name }}</h1>
            <p class="product-detail-price">{{ $currency }}{{ number_format($product->price, 2) }}</p>

            <p class="product-availability @if($currentStock <= 0) product-unavailable @elseif($currentStock <= 5) product-low-stock @endif">
                <i class="fas fa-circle" aria-hidden="true"></i>
                @if($currentStock <= 0)
                    Out of stock
                @elseif($currentStock <= 5)
                    Only {{ $currentStock }} left in stock
                @else
                    In stock
                @endif
            </p>

            @if($product->description)
                <p class="product-description">{{ $product->description }}</p>
            @endif

            @if($currentStock > 0)
                <form class="product-purchase" method="POST" action="{{ route('storefront.cart.add') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <label for="product-quantity">Quantity</label>
                    <input id="product-quantity" type="number" name="quantity" value="1" min="1" max="{{ $currentStock }}" required>
                    <button type="submit" class="shop-button"><i class="fas fa-bag-shopping" aria-hidden="true"></i> Add to cart</button>
                </form>
            @endif
            <p class="product-sku">SKU {{ $product->sku }}</p>
        </div>
    </div>

    @if($related->isNotEmpty())
        <section class="product-related" aria-labelledby="related-heading">
            <h2 id="related-heading">Related products</h2>
            <div class="product-grid">
                @foreach($related as $relatedProduct)
                    @include('storefront::shop.product-card', ['product' => $relatedProduct, 'currency' => $currency])
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
