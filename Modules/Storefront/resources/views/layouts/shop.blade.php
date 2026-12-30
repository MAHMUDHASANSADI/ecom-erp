<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @php
        $configuredName = \Modules\Auth\Models\Setting::getValue('app_name', config('app.name'));
        $storeName = $configuredName && $configuredName !== 'Laravel' ? $configuredName : 'Khidmah Foods';
        $shopCategories = $topCategories ?? \Modules\Catalog\Models\Category::active()->topLevel()->orderBy('name')->get();
        $cartCount = array_sum(array_column(session('storefront_cart', []), 'quantity'));
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Shop') — {{ $storeName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('storefront/shop.css') }}">
    @stack('styles')
</head>
<body class="storefront d-flex flex-column min-vh-100">
<a class="shop-skip sr-only sr-only-focusable" href="#shop-content">Skip to content</a>

<header class="shop-header">
    <div class="shop-shell shop-header-main">
        <a class="shop-brand" href="{{ route('storefront.products.index') }}">
            <span class="shop-mark" aria-hidden="true"><i class="fas fa-seedling"></i></span>
            {{ $storeName }}
        </a>
        <form class="shop-search" role="search" method="GET" action="{{ route('storefront.products.index') }}">
            <label for="shop-search" class="sr-only">Search products</label>
            <input type="search" id="shop-search" name="search" value="{{ request()->string('search') }}" placeholder="What are you looking for?">
            <button type="submit" aria-label="Search"><i class="fas fa-search" aria-hidden="true"></i></button>
        </form>
        <div class="shop-header-actions">
            @auth
                <a class="shop-admin-link" href="{{ route('admin.dashboard') }}">Admin</a>
            @endauth
            <a class="shop-cart-link" href="{{ route('storefront.cart.index') }}">
                <i class="fas fa-bag-shopping" aria-hidden="true"></i>
                <span>Cart</span><span class="shop-cart-count">{{ $cartCount }}</span>
            </a>
        </div>
    </div>
    <nav class="shop-departments" aria-label="Shop departments">
        <div class="shop-shell shop-department-links">
            <a href="{{ route('storefront.products.index') }}"
               @if(request()->routeIs('storefront.products.index') && empty($selectedCategory)) aria-current="page" @endif>Shop all</a>
            @foreach($shopCategories as $category)
                <a href="{{ route('storefront.products.category', $category->slug) }}"
                   @if(isset($selectedCategory) && ($selectedCategory->id === $category->id || $selectedCategory->parent_category_id === $category->id)) aria-current="page" @endif>{{ $category->name }}</a>
            @endforeach
        </div>
    </nav>
</header>

<main id="shop-content" class="flex-grow-1">
    @if(session('success') || session('error'))
        <div class="shop-shell mt-3">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="status">
                    {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Dismiss"><span aria-hidden="true">&times;</span></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Dismiss"><span aria-hidden="true">&times;</span></button>
                </div>
            @endif
        </div>
    @endif

    @yield('content')
</main>

<footer class="shop-footer mt-auto">
    <div class="shop-shell shop-footer-inner">
        <a class="shop-brand" href="{{ route('storefront.products.index') }}">
            <span class="shop-mark" aria-hidden="true"><i class="fas fa-seedling"></i></span>
            {{ $storeName }}
        </a>
        <nav aria-label="Footer">
            <a href="{{ route('storefront.products.index') }}">Shop</a>
            <a href="{{ route('storefront.about') }}">About us</a>
            <a href="{{ route('storefront.contact') }}">Contact</a>
        </nav>
        <small>&copy; {{ date('Y') }} {{ $storeName }}</small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
{{-- @include('storefront::partials.ai-chat-widget') --}}
@stack('scripts')
</body>
</html>
