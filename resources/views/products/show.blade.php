@extends('layouts.app')

@section('title', $product->name . ' — ' . config('app.name'))

@section('content')
<div x-data="{
        images: @js($urls),
        cur: 0,
        zoom: false,
        size: null,
        qty: 1,
        max: {{ max($product->stock_quantity, 1) }}
    }"
    @keydown.escape.window="zoom = false">

    <div class="pd">
        <div class="thumbs">
            <template x-for="(src, i) in images" :key="i">
                <button type="button" :class="{ 'on': cur === i }" @click="cur = i" aria-label="Show image">
                    <img :src="src" alt="">
                </button>
            </template>
        </div>

        <div class="main-img">
            <img :src="images[cur]" alt="{{ $product->name }}">
            <button type="button" class="zoom-btn" @click="zoom = true" aria-label="Zoom">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
            </button>
        </div>

        <div class="info">
            <h1>{{ $product->name }}</h1>
            <p class="price">{{ $product->price_formatted }}</p>
            <p class="stock">
                @if ($product->sold_out) SOLD OUT
                @elseif ($product->stock_quantity <= 5) ONLY {{ $product->stock_quantity }} LEFT
                @else IN STOCK @endif
            </p>

            @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

            <form method="post" action="{{ route('cart.add') }}">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="size" :value="size">
                <input type="hidden" name="quantity" :value="qty">

                @if ($product->sizes->isNotEmpty())
                    <p class="label">SIZE</p>
                    <div class="sizes">
                        @foreach ($product->sizes as $s)
                            <button type="button" class="size" :class="{ 'on': size === '{{ $s->size }}' }" @click="size = '{{ $s->size }}'">{{ $s->size }}</button>
                        @endforeach
                    </div>
                @endif

                <p class="label">QUANTITY</p>
                <div class="qty">
                    <button type="button" @click="qty = Math.max(1, qty - 1)" aria-label="Less">&minus;</button>
                    <span x-text="qty">1</span>
                    <button type="button" @click="qty = Math.min(max, qty + 1)" aria-label="More">+</button>
                </div>

                <button type="submit" class="btn-black" {{ $product->sold_out ? 'disabled' : '' }}>
                    {{ $product->sold_out ? 'SOLD OUT' : 'ADD TO CART' }}
                </button>
            </form>

            <p class="label">DESCRIPTION</p>
            <div class="desc">{!! nl2br(e($product->description)) !!}</div>
        </div>
    </div>

    @if ($product->sizes->whereNotNull('width')->isNotEmpty())
        <section class="chart">
            <h2>SIZE CHART</h2>
            <div class="chart-grid">
                <svg viewBox="0 0 240 220" width="240" height="220" fill="none" stroke="currentColor" stroke-width="1.5" aria-label="Garment diagram">
                    <path d="M70 20 L95 12 Q120 30 145 12 L170 20 L215 55 L195 80 L172 65 L172 200 L68 200 L68 65 L45 80 L25 55 Z"/>
                    <g stroke-width="1" stroke-dasharray="4 3">
                        <line x1="68" y1="120" x2="172" y2="120"/><line x1="186" y1="20" x2="186" y2="200"/>
                        <line x1="172" y1="20" x2="215" y2="55"/><line x1="70" y1="20" x2="170" y2="20"/>
                    </g>
                    <g font-family="monospace" font-size="13" font-weight="700" fill="currentColor" stroke="none">
                        <text x="115" y="114">A</text><text x="194" y="115">B</text><text x="206" y="34">C</text><text x="115" y="8">D</text>
                    </g>
                </svg>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>CM</th><th>WIDTH (A)</th><th>LENGTH (B)</th><th>SLEEVE (C)</th><th>SHOULDER (D)</th></tr></thead>
                        <tbody>
                            @foreach ($product->sizes as $s)
                                <tr><td>{{ $s->size }}</td><td>{{ rtrim(rtrim($s->width, '0'), '.') }}</td><td>{{ rtrim(rtrim($s->length, '0'), '.') }}</td><td>{{ rtrim(rtrim($s->sleeve, '0'), '.') }}</td><td>{{ rtrim(rtrim($s->shoulder, '0'), '.') }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="note">A = Width · B = Length · C = Sleeve · D = Shoulder</p>
                </div>
            </div>
        </section>
    @endif

    <section class="related">
        <h2>RECOMMENDED PRODUCTS</h2>
        <div class="grid">
            @foreach ($related as $product)
                @include('partials.product-card')
            @endforeach
        </div>
    </section>

    <div class="lightbox" x-show="zoom" x-cloak x-transition.opacity @click="zoom = false">
        <img :src="images[cur]" alt="">
    </div>
</div>
@endsection