@php
    $cartCount = collect(session('cart', []))->sum('qty');

    // Logo: LOGO_IMAGE in .env can be a web link, or a file name inside public/images
    $logoSetting = trim((string) env('LOGO_IMAGE', ''));
    $logoUrl = null;
    if (preg_match('#^https?://#i', $logoSetting)) {
        $logoUrl = $logoSetting;
    } elseif ($logoSetting !== '' && is_file(public_path('images/' . ltrim($logoSetting, '/')))) {
        $logoUrl = asset('images/' . ltrim($logoSetting, '/'));
    }
@endphp

<header class="site-header">
    <div class="bar">
        <div class="bar-left">
            <button class="icon-btn" @click="menu = true" aria-label="Open menu">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
            </button>
        </div>

        <a href="{{ route('home') }}" class="brand {{ $logoUrl ? 'has-logo' : '' }}" aria-label="{{ config('app.name') }}">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ config('app.name') }}">
            @else
                {{ config('app.name') }}
            @endif
        </a>

        <div class="bar-right">
            <button class="icon-btn" @click="search = true" aria-label="Search">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
            </button>
            @guest
                <a href="{{ route('login') }}" class="icon-btn" aria-label="Login">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                </a>
            @endguest
            <a href="{{ route('cart.index') }}" class="icon-btn cart-link" aria-label="Cart">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 016 0v2"/></svg>
                <span class="badge" id="cart-count" @if(!$cartCount) hidden @endif>{{ $cartCount }}</span>
            </a>
        </div>
    </div>
</header>

<div class="search-overlay" x-show="search" x-cloak x-transition.opacity @click.self="search = false">
    <button class="close-btn" @click="search = false" aria-label="Close search">&times;</button>
    <form action="{{ route('search') }}" method="get" class="search-form">
        <input type="search" name="q" placeholder="SEARCH PRODUCTS" autocomplete="off" x-ref="q"
               x-init="$watch('search', v => v && $nextTick(() => $refs.q.focus()))">
        <button type="submit">SEARCH</button>
    </form>
</div>