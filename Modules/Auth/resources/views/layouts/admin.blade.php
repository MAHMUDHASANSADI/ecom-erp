<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @php $storeName = \Modules\Auth\Models\Setting::storeName(); @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $storeName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Font Awesome 6 --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

    {{-- AdminLTE 3 (bundles Bootstrap 4) --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

    {{-- SweetAlert2 --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    {{-- Admin theme --}}
    <link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}?v={{ filemtime(public_path('admin-assets/admin.css')) }}">

    <link rel="stylesheet" href="{{ asset('shared/toast.css') }}?v={{ filemtime(public_path('shared/toast.css')) }}">

    @stack('styles')
</head>
<body class="erp hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    {{-- Top Navbar --}}
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Toggle menu"><i class="fas fa-bars"></i></a>
            </li>
        </ul>

        <ul class="navbar-nav ml-auto">
            {{-- AI Copilot Quick Button (disabled)
            <li class="nav-item">
                <a class="nav-link text-primary font-weight-bold" id="admin-ai-nav-btn" href="#" role="button" title="Open ERP AI Copilot">
                    <i class="fas fa-brain mr-1"></i> <span class="d-none d-sm-inline">AI Copilot</span>
                </a>
            </li>
            --}}

            <li class="nav-item">
                <a class="nav-link" href="{{ route('storefront.products.index') }}" target="_blank" rel="noopener">
                    <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    <span class="d-none d-md-inline">View shop</span><span class="sr-only"> (opens in a new tab)</span>
                </a>
            </li>

            {{-- Low stock alerts --}}
            @can('view_inventory')
            <li class="nav-item">
                <a class="nav-link" href="{{ route('admin.inventory.index', ['low_stock' => 1]) }}" title="Low stock alerts" aria-label="Low stock alerts">
                    <i class="far fa-bell" aria-hidden="true"></i>
                    @if(($lowStockCount ?? 0) > 0)
                        <span class="badge badge-warning navbar-badge">{{ $lowStockCount }}</span>
                    @endif
                </a>
            </li>
            @endcan

            {{-- User menu --}}
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false" aria-label="Account menu">
                    <span class="erp-avatar" aria-hidden="true">{{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="erp-user d-none d-md-block">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->roles->first()?->name ?? 'No role' }}</small>
                    </span>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item">
                            <i class="fas fa-sign-out-alt mr-2"></i> Sign out
                        </button>
                    </form>
                </div>
            </li>
        </ul>
    </nav>

    {{-- Sidebar --}}
    <aside class="main-sidebar sidebar-dark-primary">
        <a href="{{ route('admin.dashboard') }}" class="brand-link">
            <span class="erp-mark" aria-hidden="true"><i class="fas fa-seedling"></i></span>
            <span class="brand-text">{{ $storeName }}</span>
        </a>

        <div class="sidebar">
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                    @include('auth::partials.navigation')
                </ul>
            </nav>
        </div>
    </aside>

    {{-- Content Wrapper --}}
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">@yield('page-title', 'Dashboard')</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                            @yield('breadcrumb')
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="content">
            <div class="container-fluid">

                {{-- Validation errors --}}
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show">
                        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                        <strong><i class="fas fa-exclamation-triangle mr-1"></i>Please fix the following errors:</strong>
                        <ul class="mb-0 mt-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </div>
    </div>

    {{-- Footer --}}
    <footer class="main-footer">
        &copy; {{ date('Y') }} {{ $storeName }}
    </footer>

    <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

{{-- Success, info and error messages --}}
@include('partials.toasts')

{{-- Scripts --}}
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

<script>
    // Confirm delete dialogs
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const form = this.closest('form');
            Swal.fire({
                title: 'Are you sure?',
                text: this.dataset.confirm || 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#b3362b',
                cancelButtonColor: '#5c685f',
                confirmButtonText: 'Yes, proceed'
            }).then(result => { if (result.isConfirmed) { form.submit(); } });
        });
    });
</script>

{{-- Admin ERP AI Copilot Widget (disabled)
@include('auth::partials.ai-admin-widget')
--}}

@stack('scripts')
</body>
</html>
