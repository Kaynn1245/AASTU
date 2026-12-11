@php $urls = $product->galleryUrls(); @endphp

<div class="card {{ $product->sold_out ? 'is-sold' : '' }}"
     x-data="{ i: 0, urls: @js($urls), x: 0, go(n) { this.i = (this.i + n + this.urls.length) % this.urls.length } }">

    <div class="card-img"
         @touchstart.passive="x = $event.touches[0].clientX"
         @touchend.passive="go($event.changedTouches[0].clientX - x < -40 ? 1 : ($event.changedTouches[0].clientX - x > 40 ? -1 : 0))">

        <a href="{{ route('products.show', $product->slug) }}" aria-label="{{ $product->name }}">
            <img :src="urls[i]" alt="{{ $product->name }}" loading="lazy">
        </a>

        @if ($product->sold_out)<span class="sold-tag">SOLD OUT</span>@endif

        @if (count($urls) > 1)
            <button type="button" class="arrow prev" @click.prevent.stop="go(-1)" aria-label="Previous picture">&#8249;</button>
            <button type="button" class="arrow next" @click.prevent.stop="go(1)" aria-label="Next picture">&#8250;</button>
            <div class="dots">
                <template x-for="(u, n) in urls" :key="n"><span :class="{ 'on': n === i }"></span></template>
            </div>
        @endif
    </div>

    <a href="{{ route('products.show', $product->slug) }}" class="card-text">
        <h3 class="card-name">{{ $product->name }}</h3>
        <p class="card-price">{{ $product->price_formatted }}</p>
    </a>
</div>