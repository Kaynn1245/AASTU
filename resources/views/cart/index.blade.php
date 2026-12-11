@extends('layouts.app')

@section('title', 'Cart — ' . config('app.name'))

@section('content')
    <section class="cart">
        <h1>SHOPPING CART</h1>

        @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

        @if (count($lines))
            @foreach ($lines as $l)
                <div class="cart-row">
                    <a href="{{ route('products.show', $l['product']->slug) }}" class="cart-img"><img src="{{ $l['product']->imageUrl(0) }}" alt=""></a>
                    <div class="cart-info">
                        <a href="{{ route('products.show', $l['product']->slug) }}" class="cart-name">{{ $l['product']->name }}</a>
                        @if ($l['size'])<p>SIZE: {{ $l['size'] }}</p>@endif
                        <p>{{ number_format($l['price'], 0, ',', '.') }}₫</p>
                        <form method="post" action="{{ route('cart.remove', $l['key']) }}">@csrf @method('DELETE')<button class="link">REMOVE</button></form>
                    </div>
                    <form method="post" action="{{ route('cart.update', $l['key']) }}" class="cart-qty">
                        @csrf @method('PATCH')
                        <input type="number" name="quantity" min="0" max="20" value="{{ $l['qty'] }}" onchange="this.form.submit()" aria-label="Quantity">
                    </form>
                    <div class="cart-sub">{{ number_format($l['subtotal'], 0, ',', '.') }}₫</div>
                </div>
            @endforeach

            <div class="cart-sums">
                <div><span>SUBTOTAL</span><span>{{ number_format($total, 0, ',', '.') }}₫</span></div>
                <div><span>SHIPPING</span><span>{{ $shipping > 0 ? number_format($shipping, 0, ',', '.') . '₫' : 'FREE' }}</span></div>
                @if ($more_for_free > 0)
                    <p class="ship-hint">ADD {{ $more_for_free }} MORE ITEM{{ $more_for_free > 1 ? 'S' : '' }} FOR FREE SHIPPING</p>
                @endif
            </div>
            <div class="cart-total">
                <span>TOTAL</span><strong>{{ number_format($grand, 0, ',', '.') }}₫</strong>
            </div>
            <div class="cart-actions">
                <a href="{{ route('collections.all') }}" class="btn-line">CONTINUE SHOPPING</a>
                <a href="{{ route('checkout') }}" class="btn-black inline">PROCEED TO CHECKOUT</a>
            </div>
        @else
            <p class="empty">YOUR CART IS EMPTY.</p>
            <div class="cart-actions center"><a href="{{ route('collections.all') }}" class="btn-black inline">CONTINUE SHOPPING</a></div>
        @endif
    </section>
@endsection