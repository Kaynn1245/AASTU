@php
    $catalogue = [
        ['label' => 'NEW', 'slug' => 'new'],
        ['label' => 'TOPS', 'slug' => 'tops', 'children' => [['TEE', 'tee'], ['TANKTOP', 'tanktop'], ['LONG-SLEEVE', 'long-sleeve'], ['SWEATER', 'sweater'], ['POLO', 'polo'], ['SHIRTS', 'shirts'], ['ALL TOPS', 'tops']]],
        ['label' => 'BOTTOMS', 'slug' => 'bottoms', 'children' => [['SHORTS', 'shorts'], ['UNDERWEAR', 'underwear'], ['PANTS', 'pants'], ['ALL BOTTOMS', 'bottoms']]],
        ['label' => 'OUTERWEAR', 'slug' => 'outerwear', 'children' => [['HOODIE', 'hoodie'], ['JACKET', 'jacket'], ['SWEATER', 'sweater'], ['BLAZER', 'blazer'], ['ALL OUTERWEARS', 'outerwear']]],
        ['label' => 'ACCESSORIES', 'slug' => 'accessories', 'children' => [['CAP', 'cap'], ['BELT', 'belt'], ['SCARF', 'scarf'], ['NECKLACE', 'necklace'], ['BAG', 'bag'], ['OTHER', 'other'], ['ALL ACCESSORIES', 'accessories']]],
        ['label' => 'FOOTWEAR', 'slug' => 'footwear'],
        ['label' => 'ALL PRODUCTS', 'all' => true],
        ['label' => '#HANDCRAFT', 'slug' => 'handcraft'],
    ];
@endphp

<div class="overlay" x-show="menu" x-cloak x-transition.opacity @click="menu = false"></div>

<aside class="drawer" :class="{ 'open': menu }" x-data="{ cat: true, sub: null }" aria-label="Main menu">
       <div class="drawer-head">
        <span></span>
        <button class="close-btn" @click="menu = false" aria-label="Close menu">&times;</button>
    </div>

    <nav class="drawer-nav">
        <button class="acc-row" @click="cat = !cat">
            <span>CATALOGUE</span><span x-text="cat ? '−' : '+'">−</span>
        </button>

        <div class="acc-body" x-show="cat" x-collapse.duration.0ms>
            @foreach ($catalogue as $i => $item)
                @if (isset($item['children']))
                    <button class="acc-row sub-row" @click="sub = (sub === {{ $i }}) ? null : {{ $i }}">
                        <span>{{ $item['label'] }}</span><span x-text="sub === {{ $i }} ? '−' : '+'">+</span>
                    </button>
                    <div class="acc-body inner" x-show="sub === {{ $i }}" x-cloak>
                        @foreach ($item['children'] as [$label, $slug])
                            <a href="{{ route('collections.show', $slug) }}">{{ $label }}</a>
                        @endforeach
                    </div>
                @elseif (!empty($item['all']))
                    <a class="plain-row" href="{{ route('collections.all') }}">{{ $item['label'] }}</a>
                @else
                    <a class="plain-row" href="{{ route('collections.show', $item['slug']) }}">{{ $item['label'] }}</a>
                @endif
            @endforeach
        </div>

        <a class="plain-row top" href="{{ route('about') }}">ABOUT US</a>
        <a class="plain-row top" href="{{ route('policy') }}">POLICY</a>
        <a class="plain-row top" href="{{ route('payment') }}">PAYMENT METHOD</a>
        <a class="plain-row top" href="{{ route('contact') }}">CONTACT</a>
    </nav>

    <div class="drawer-foot">
        @auth
            <span>HELLO, {{ strtoupper(auth()->user()->name) }}</span>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="foot-link">LOGOUT</button>
            </form>
        @else
            <a href="{{ route('login') }}">LOGIN</a>
            <a href="{{ route('register') }}">REGISTER</a>
        @endauth
    </div>
</aside>