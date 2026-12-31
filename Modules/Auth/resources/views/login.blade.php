<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @php $storeName = \Modules\Auth\Models\Setting::storeName(); @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in — {{ $storeName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}?v={{ filemtime(public_path('admin-assets/admin.css')) }}">
</head>
<body class="auth">
<main class="auth-main">
    <div class="auth-panel">
        <div class="auth-brand">
            <span class="erp-mark" aria-hidden="true"><i class="fas fa-seedling"></i></span>
            {{ $storeName }}
        </div>

        <h1>Sign in</h1>
        <p class="auth-intro">Manage your store, stock and sales.</p>

        @if($errors->any())
            <div class="auth-error" role="alert">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}">
            @csrf

            <div class="auth-field">
                <label for="email">Email address</label>
                <div class="auth-input">
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           autocomplete="username" @error('email') aria-invalid="true" @enderror autofocus required>
                </div>
            </div>

            <div class="auth-field">
                <label for="password">Password</label>
                <div class="auth-input">
                    <input type="password" id="password" name="password"
                           autocomplete="current-password" @error('password') aria-invalid="true" @enderror required>
                    <button type="button" class="auth-reveal" id="password-reveal" aria-label="Show password" aria-pressed="false">
                        <i class="far fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <label class="auth-remember" for="remember">
                <input type="checkbox" name="remember" id="remember" value="1">
                Remember me
            </label>

            <button type="submit" class="auth-submit">Sign in</button>
        </form>

        <a class="auth-back" href="{{ route('storefront.products.index') }}">Back to the shop</a>
    </div>
</main>
<div class="auth-art" aria-hidden="true"></div>

<script>
    document.getElementById('password-reveal').addEventListener('click', function () {
        const input = document.getElementById('password');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        this.setAttribute('aria-pressed', String(show));
        this.querySelector('i').className = show ? 'far fa-eye-slash' : 'far fa-eye';
    });
</script>
</body>
</html>
