@extends('layouts.app')

@section('title', 'Payment — ' . config('app.name'))

@section('content')
@php
    $remaining = !empty($payway['expires_at']) ? max(0, $payway['expires_at'] - now()->timestamp) : null;
@endphp

<section class="payx">
    <div class="payx-head">
        <span class="payx-eyebrow">{{ !empty($payway) ? 'INSTANT KHQR CHECKOUT' : 'BANK TRANSFER CHECKOUT' }}</span>
        <h1>COMPLETE YOUR PAYMENT</h1>
        <p class="payx-order-meta">ORDER <strong>{{ $order->order_number }}</strong> &middot; {{ strtoupper($order->customer_name) }}</p>
    </div>

    @if (!empty($error))
        <div class="err">{{ $error }} <a href="{{ url()->current() }}" class="ul">TRY AGAIN</a></div>
    @endif

    <div class="payx-grid">
        {{-- LEFT: QR / Payment Card --}}
        <div class="payx-card payx-qr" id="payx-qr">
            @if (!empty($payway))
                <div class="payx-card-top">
                    <span class="payx-badge">ABA PAYWAY &middot; KHQR</span>
                    @if ($remaining !== null)
                        <span class="payx-timer">EXPIRES IN <strong id="timer">--:--</strong></span>
                    @endif
                </div>

                <div class="payx-qr-frame">
                    <img src="{{ $payway['qr_image'] }}" alt="ABA KHQR payment code">
                </div>

                <p class="payx-qr-caption">Scan with ABA Mobile or any KHQR-supported banking app</p>

                @if (!empty($payway['deeplink']))
                    <a href="{{ $payway['deeplink'] }}" class="btn-black open-aba">OPEN ABA MOBILE</a>
                @endif

                <div class="payx-state-wrap">
                    <p class="payx-state" id="pay-state">
                        <span class="pulse"></span>
                        <span>WAITING FOR PAYMENT CONFIRMATION</span>
                    </p>
                </div>
            @elseif (!empty($qrUrl))
                <div class="payx-card-top">
                    <span class="payx-badge">MANUAL TRANSFER QR</span>
                </div>

                <div class="payx-qr-frame">
                    <img src="{{ $qrUrl }}" alt="Payment QR code">
                </div>

                <p class="payx-qr-caption">Scan to transfer and include order reference <strong>{{ $order->order_number }}</strong></p>
            @else
                <div class="payx-card-top">
                    <span class="payx-badge">BANK TRANSFER</span>
                </div>
                <p class="muted">The QR code is not available right now. Please use the bank transfer details on the right.</p>
            @endif
        </div>

        {{-- RIGHT: Amount, Steps & Order Summary Card --}}
        <aside class="payx-card payx-side">
            <div class="payx-total-box">
                <p class="payx-label">AMOUNT DUE</p>
                @if (!empty($payway))
                    <p class="payx-amount">${{ $payway['amount'] }} <small>USD</small></p>
                    <p class="payx-sub">Converted from {{ number_format($order->total, 0, ',', '.') }}₫ order total</p>
                @else
                    <p class="payx-amount">{{ number_format($order->total, 0, ',', '.') }}<small>₫</small></p>
                @endif
            </div>

            @if (!empty($payway))
                <div class="payx-block">
                    <p class="payx-label">HOW TO PAY</p>
                    <ol class="payx-steps">
                        <li>
                            <span class="step-num">01</span>
                            <div><strong>Open ABA Mobile</strong> or any KHQR banking app</div>
                        </li>
                        <li>
                            <span class="step-num">02</span>
                            <div><strong>Scan the QR code</strong> or tap Open ABA Mobile</div>
                        </li>
                        <li>
                            <span class="step-num">03</span>
                            <div><strong>Approve transfer.</strong> Status updates automatically</div>
                        </li>
                    </ol>
                </div>
            @else
                <div class="payx-block">
                    <p class="payx-label">TRANSFER DETAILS</p>
                    <div class="pay-info">
                        <div class="co-row"><span>TRANSFER NOTE</span><strong>{{ $order->order_number }}</strong></div>
                        @if (env('BANK_NAME'))<div class="co-row"><span>BANK</span><span>{{ env('BANK_NAME') }}</span></div>@endif
                        @if (env('BANK_ACCOUNT'))<div class="co-row"><span>ACCOUNT NUMBER</span><span>{{ env('BANK_ACCOUNT') }}</span></div>@endif
                        @if (env('BANK_HOLDER'))<div class="co-row"><span>ACCOUNT HOLDER</span><span>{{ env('BANK_HOLDER') }}</span></div>@endif
                    </div>
                    <p class="muted">Include your order number as the transfer note so we can verify your payment quickly.</p>
                    <a href="{{ route('checkout.success', $order->order_number) }}" class="btn-black inline">I HAVE TRANSFERRED &mdash; CONTINUE</a>
                </div>
            @endif

            <div class="payx-sum">
                <p class="payx-label">ORDER SUMMARY</p>
                <div class="payx-items">
                    @foreach ($order->items as $item)
                        <div class="co-row">
                            <span>{{ $item->quantity }} &times; {{ $item->product_name }}{{ $item->size ? ' (' . $item->size . ')' : '' }}</span>
                            <span>{{ number_format($item->subtotal, 0, ',', '.') }}₫</span>
                        </div>
                    @endforeach
                </div>
                <div class="co-row">
                    <span>SHIPPING</span>
                    <span>{{ $order->shipping_fee > 0 ? number_format($order->shipping_fee, 0, ',', '.') . '₫' : 'FREE' }}</span>
                </div>
                <div class="co-row total">
                    <span>TOTAL</span>
                    <strong>{{ number_format($order->total, 0, ',', '.') }}₫</strong>
                </div>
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