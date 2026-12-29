@extends('storefront::layouts.shop')

@section('title', $selectedCategory?->name ?? 'Shop')

@section('content')
@php
    $search = $filters['search'];
    $sort = $filters['sort'];
    $currency = \Modules\Auth\Models\Setting::getValue('currency_symbol', '$');
    $showHero = !$selectedCategory && $search === '' && $sort === '' && $productList->onFirstPage();
    $catalogUrl = $selectedCategory
        ? route('storefront.products.category', $selectedCategory->slug)
        : route('storefront.products.index');
@endphp

<div class="shop-shell catalog-page">
    @if($showHero)
        <section class="catalog-hero" aria-labelledby="hero-heading">
            <div class="catalog-hero-copy">
                <h1 id="hero-heading">Everyday goods.<br>Better chosen.</h1>
                <p>Shop tech, clothing, pantry staples, and desk essentials in one place.</p>
                <a class="shop-button shop-button-lime" href="#catalog">Explore the shop <i class="fas fa-arrow-down" aria-hidden="true"></i></a>
            </div>
            <img src="{{ asset('storefront/catalog-hero.webp') }}" width="1320" height="880" alt="" fetchpriority="high">
        </section>
    @endif

    <section id="catalog" class="catalog-section" aria-labelledby="catalog-heading">
        <div class="catalog-heading">
            <div>
                @if($showHero)
                    <h2 id="catalog-heading">Shop all products</h2>
                @else
                    <h1 id="catalog-heading">{{ $selectedCategory?->name ?? ($search !== '' ? 'Search results' : 'Shop all products') }}</h1>
                @endif
                <p>{{ $productList->total() }} {{ Str::plural('product', $productList->total()) }}@if($search !== '') for “{{ $search }}”@endif</p>
            </div>
            <form class="catalog-sort" action="{{ $catalogUrl }}#catalog" method="GET">
                @if($search !== '')
                    <input type="hidden" name="search" value="{{ $search }}">
                @endif
                <label for="catalog-sort">Sort by</label>
                <select id="catalog-sort" name="sort">
                    <option value="">Name A–Z</option>
                    <option value="price-asc" @selected($sort === 'price-asc')>Price: low to high</option>
                    <option value="price-desc" @selected($sort === 'price-desc')>Price: high to low</option>
                </select>
                <button type="submit" class="shop-button shop-button-outline">Apply</button>
            </form>
        </div>

        <div class="catalog-layout">
            <aside class="catalog-sidebar">
                <nav aria-label="Catalog categories">
                    <h2>Categories</h2>
                    <a href="{{ route('storefront.products.index') }}#catalog" @if(!$selectedCategory) aria-current="page" @endif>All products</a>
                    @foreach($topCategories as $category)
                        <a href="{{ route('storefront.products.category', $category->slug) }}" @if($selectedCategory?->id === $category->id) aria-current="page" @endif>{{ $category->name }}</a>
                        @if($selectedCategory && ($selectedCategory->id === $category->id || $selectedCategory->parent_category_id === $category->id))
                            @foreach($category->children as $child)
                                <a class="catalog-subcategory" href="{{ route('storefront.products.category', $child->slug) }}" @if($selectedCategory->id === $child->id) aria-current="page" @endif>{{ $child->name }}</a>
                            @endforeach
                        @endif
                    @endforeach
                </nav>
            </aside>

            <div class="catalog-results">
                @if($productList->isEmpty())
                    <div class="catalog-empty">
                        <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                        <h2>No products found</h2>
                        <a class="shop-button" href="{{ route('storefront.products.index') }}#catalog">Browse all products</a>
                    </div>
                @else
                    <div class="product-grid">
                        @foreach($productList as $product)
                            @include('storefront::shop.product-card', ['product' => $product, 'currency' => $currency])
                        @endforeach
                    </div>
                    @if($productList->hasPages())
                        <div class="catalog-pagination">{{ $productList->fragment('catalog')->links() }}</div>
                    @endif
                @endif
            </div>
        </div>
    </section>
</div>
@endsection
