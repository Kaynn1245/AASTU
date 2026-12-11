@extends('layouts.app')

@section('title', 'Payment — ' . config('app.name'))

@section('content')
@php
    $remaining = !empty($payway['expires_at']) ? max(0, $payway['expires_at'] - now()->timestamp) : null;
@endphp

<section class="payx">
    <div class="payx-head">
        <h1>COMPLETE YOUR PAYMENT</h1>
        <p>ORDER <strong>{{ $order->order_number }}</strong></p>
    </div>

    @if (!empty($error))
        <div class="err">{{ $error }} <a href="{{ url()->current() }}" class="ul">TRY AGAIN</a></div>
    @endif

    <div class="payx-grid">
        {{-- LEFT: the QR code --}}
        <div class="payx-qr" id="payx-qr">
            @if (!empty($payway))
                                <div class="qr-crop"><img src="{{ $payway['qr_image'] }}" alt="ABA KHQR payment code"></div>

                @if (!empty($payway['deeplink']))
                    <a href="{{ $payway['deeplink'] }}" class="btn-black open-aba">OPEN ABA MOBILE</a>
                @endif

                @if ($remaining !== null)
                    <p class="payx-timer">QR VALID FOR <strong id="timer">--:--</strong></p>
                @endif
                <p class="payx-state" id="pay-state"><span class="pulse"></span> WAITING FOR YOUR PAYMENT</p>
            @elseif (!empty($qrUrl))
                <img src="{{ $qrUrl }}" alt="Payment QR code">
            @else
                <p class="muted">The QR code is not available right now. Please use the bank details.</p>
            @endif
        </div>

        {{-- RIGHT: amount, steps, summary --}}
        <aside class="payx-side">
            <p class="payx-label">TOTAL TO PAY</p>
            @if (!empty($payway))
                <p class="payx-amount">${{ $payway['amount'] }} <small>USD</small></p>
                <p class="payx-sub">{{ number_format($order->total, 0, ',', '.') }}₫ order total</p>
            @else
                <p class="payx-amount">{{ number_format($order->total, 0, ',', '.') }}<small>₫</small></p>
            @endif

            @if (!empty($payway))
                <ol class="payx-steps">
                    <li><span>1</span><div><strong>Open ABA Mobile</strong> or any KHQR banking app</div></li>
                    <li><span>2</span><div><strong>Scan the QR code</strong> on this page</div></li>
                    <li><span>3</span><div><strong>Confirm the payment.</strong> This page continues by itself</div></li>
                </ol>
            @else
                <div class="pay-info">
                    <div class="co-row"><span>TRANSFER NOTE</span><strong>{{ $order->order_number }}</strong></div>
                    @if (env('BANK_NAME'))<div class="co-row"><span>BANK</span><span>{{ env('BANK_NAME') }}</span></div>@endif
                    @if (env('BANK_ACCOUNT'))<div class="co-row"><span>ACCOUNT NUMBER</span><span>{{ env('BANK_ACCOUNT') }}</span></div>@endif
                    @if (env('BANK_HOLDER'))<div class="co-row"><span>ACCOUNT HOLDER</span><span>{{ env('BANK_HOLDER') }}</span></div>@endif
                </div>
                <p class="muted">Please write the transfer note exactly. We check payments by hand and will confirm your order.</p>
                <a href="{{ route('checkout.success', $order->order_number) }}" class="btn-black inline">I HAVE TRANSFERRED &mdash; CONTINUE</a>
            @endif

            <div class="payx-sum">
                <p class="payx-label">YOUR ORDER</p>
                @foreach ($order->items as $item)
                    <div class="co-row"><span>{{ $item->quantity }} &times; {{ $item->product_name }}{{ $item->size ? ' (' . $item->size . ')' : '' }}</span><span>{{ number_format($item->subtotal, 0, ',', '.') }}₫</span></div>
                @endforeach
                <div class="co-row"><span>SHIPPING</span><span>{{ $order->shipping_fee > 0 ? number_format($order->shipping_fee, 0, ',', '.') . '₫' : 'FREE' }}</span></div>
                <div class="co-row total"><span>TOTAL</span><strong>{{ number_format($order->total, 0, ',', '.') }}₫</strong></div>
            </div>
        </aside>
    </div>
</section>

@if (!empty($payway))
<script>
(function () {
    var url = @json(route('checkout.status', $order->order_number));
    var remaining = @json($remaining);
    var stateEl = document.getElementById('pay-state');
    var qrBox = document.getElementById('payx-qr');
    var timerEl = document.getElementById('timer');
    var stopped = false;
    var started = Date.now();

    function pad(n) { return (n < 10 ? '0' : '') + n; }

    function expire() {
        stopped = true;
        qrBox.classList.add('expired');
        stateEl.innerHTML = 'THIS QR CODE HAS EXPIRED. <a href="' + location.href + '" class="ul">GET A NEW QR CODE</a>';
    }

    function tick() {
        if (stopped || remaining === null) return;
        var left = Math.max(0, remaining - Math.round((Date.now() - started) / 1000));
        timerEl.textContent = pad(Math.floor(left / 60)) + ':' + pad(left % 60);
        if (left <= 0) { expire(); return; }
        setTimeout(tick, 1000);
    }
    if (remaining !== null) { remaining <= 0 ? expire() : tick(); }

    function poll() {
        if (stopped) return;
        fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.state === 'paid') {
                    stopped = true;
                    stateEl.innerHTML = '&#10003; PAYMENT RECEIVED. REDIRECTING...';
                    window.location = d.redirect;
                    return;
                }
                if (d.state === 'failed') {
                    stopped = true;
                    stateEl.innerHTML = 'PAYMENT WAS DECLINED. <a href="' + location.href + '" class="ul">TRY AGAIN</a>';
                    return;
                }
                setTimeout(poll, 4000);
            })
            .catch(function () { setTimeout(poll, 6000); });
    }
    setTimeout(poll, 4000);
})();
</script>
@endif
@endsection