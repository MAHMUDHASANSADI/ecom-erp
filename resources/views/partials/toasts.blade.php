@php
    $toasts = collect([
        'success' => ['title' => 'Success', 'icon' => 'fa-check'],
        'info' => ['title' => 'Notice', 'icon' => 'fa-info'],
        'error' => ['title' => 'Notice', 'icon' => 'fa-exclamation'],
    ])->filter(fn($toast, $type) => session($type));
@endphp

@if($toasts->isNotEmpty())
    <div class="shop-toast-stack" aria-live="polite">
        @foreach($toasts as $type => $toast)
            <div class="shop-toast {{ $type === 'error' ? 'shop-toast-error' : '' }}" role="{{ $type === 'error' ? 'alert' : 'status' }}" data-shop-toast>
                <span class="shop-toast-icon" aria-hidden="true"><i class="fas {{ $toast['icon'] }}"></i></span>
                <div class="shop-toast-body">
                    <span class="shop-toast-title">{{ $toast['title'] }}</span>
                    <span>{{ session($type) }}</span>
                </div>
                <button type="button" class="shop-toast-close" aria-label="Dismiss">&times;</button>
                <span class="shop-toast-progress" aria-hidden="true"></span>
            </div>
        @endforeach
    </div>
    <script>
    document.querySelectorAll('[data-shop-toast]').forEach(toast => {
        const close = () => {
            if (toast.classList.contains('is-hiding')) { return; }
            toast.classList.remove('is-visible');
            toast.classList.add('is-hiding');
            setTimeout(() => toast.remove(), 240);
        };
        const progress = toast.querySelector('.shop-toast-progress');
        if (progress) {
            progress.addEventListener('animationend', close);
        }
        toast.querySelector('.shop-toast-close')?.addEventListener('click', close);
        requestAnimationFrame(() => toast.classList.add('is-visible'));
    });
    </script>
@endif
