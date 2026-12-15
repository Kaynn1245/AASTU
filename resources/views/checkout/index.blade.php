@extends('layouts.app')

@section('title', 'Checkout — ' . config('app.name'))

@section('content')
<section class="checkout">
    <h1>CHECKOUT</h1>

    @if ($errors->any())
        <div class="err">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </div>
    @endif

    <form method="post" action="{{ route('checkout.store') }}" class="co-grid" novalidate>
        @csrf

        <div class="co-form">
            <h2>CUSTOMER INFORMATION</h2>

            <label for="customer_name">FULL NAME</label>
            <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name', $user->name ?? '') }}" autocomplete="name" required>

            <label for="customer_tax_id">TAX ID / TIN (OPTIONAL)</label>
            <input id="customer_tax_id" name="customer_tax_id" type="text" value="{{ old('customer_tax_id') }}" autocomplete="off">

            <div class="two">
                <div>
                    <label for="email">EMAIL</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email ?? '') }}" autocomplete="email" required>
                </div>
                <div>
                    <label for="phone">PHONE</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone ?? '') }}" autocomplete="tel" required>
                </div>
            </div>

            <h2>DELIVERY ADDRESS</h2>

            <label for="address">ADDRESS</label>
            <input id="address" name="address" type="text" value="{{ old('address') }}" autocomplete="street-address" required>

            <div class="two">
                <div>
                    <label for="city">CITY</label>
                    <input id="city" name="city" type="text" value="{{ old('city') }}" autocomplete="address-level2" required>
                </div>
                <div>
                    <label for="country">COUNTRY</label>
                    <input id="country" name="country" type="text" value="{{ old('country', 'Vietnam') }}" autocomplete="country-name" required>
                </div>
            </div>

            <h2>PAYMENT METHOD</h2>

            <label class="pay">
                <input type="radio" name="payment_method" value="cod" {{ old('payment_method', 'cod') === 'cod' ? 'checked' : '' }}>
                <span><strong>CASH ON DELIVERY</strong><small>Pay in cash when your order arrives.</small></span>
            </label>
            <label class="pay">
                <input type="radio" name="payment_method" value="bank_transfer" {{ old('payment_method') === 'bank_transfer' ? 'checked' : '' }}>
                <span><strong>BANK TRANSFER</strong><small>Scan our QR code after you place the order.</small></span>
            </label>

            @guest
                <p class="co-note">Have an account? <a href="{{ route('login') }}" class="ul">LOGIN</a> to save your orders.</p>
            @endguest
        </div>

        <aside class="co-summary">
            <h2>YOUR ORDER</h2>

            @foreach ($lines as $l)
                <div class="co-line">
                    <div class="co-thumb"><img src="{{ $l['product']->imageUrl(0) }}" alt=""><span>{{ $l['qty'] }}</span></div>
                    <div class="co-name">
                        {{ $l['product']->name }}
                        @if ($l['size'])<small>SIZE: {{ $l['size'] }}</small>@endif
                    </div>
                    <div class="co-price">{{ number_format($l['subtotal'], 0, ',', '.') }}₫</div>
                </div>
            @endforeach

            <div class="co-row"><span>SUBTOTAL</span><span>{{ number_format($total, 0, ',', '.') }}₫</span></div>
            <div class="co-row"><span>SHIPPING</span><span>{{ $shipping > 0 ? number_format($shipping, 0, ',', '.') . '₫' : 'FREE' }}</span></div>
            @if ($more_for_free > 0)
                <p class="ship-hint">ADD {{ $more_for_free }} MORE ITEM{{ $more_for_free > 1 ? 'S' : '' }} FOR FREE SHIPPING</p>
            @endif
            <div class="co-row total"><span>TOTAL</span><strong>{{ number_format($grand, 0, ',', '.') }}₫</strong></div>

            <button type="submit" class="btn-black">PLACE ORDER</button>
            <a href="{{ route('cart.index') }}" class="co-back">&larr; BACK TO CART</a>
        </aside>
    </form>
</section>
@endsection