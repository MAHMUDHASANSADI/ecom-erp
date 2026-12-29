@php
    $stock = $product->current_stock;
    $image = $product->image_url;
    $productUrl = route('storefront.products.show', $product);
@endphp

<article class="catalog-card">
    <a class="catalog-card-image" href="{{ $productUrl }}" aria-label="{{ $product->name }}">
        @if($image)
            <img src="{{ $image }}" alt="{{ $product->name }}" width="420" height="420" loading="lazy" decoding="async">
        @else
            <i class="far fa-image" aria-hidden="true"></i>
        @endif
        @if($stock <= 0)
            <span class="catalog-stock catalog-stock-empty">Out of stock</span>
        @elseif($stock <= 5)
            <span class="catalog-stock">Only {{ $stock }} left</span>
        @endif
    </a>
    <div class="catalog-card-info">
        @if($product->category)
            <a class="catalog-card-category" href="{{ route('storefront.products.category', $product->category->slug) }}">{{ $product->category->name }}</a>
        @endif
        <h3><a href="{{ $productUrl }}">{{ $product->name }}</a></h3>
        <div class="catalog-card-bottom">
            <span class="catalog-price">{{ $currency }}{{ number_format($product->price, 2) }}</span>
            @if($stock > 0)
                <form method="POST" action="{{ route('storefront.cart.add') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="shop-button shop-button-outline" aria-label="Add {{ $product->name }} to cart"><i class="fas fa-plus" aria-hidden="true"></i> Add</button>
                </form>
            @endif
        </div>
    </div>
</article>
