@extends('layouts.app')

@section('title', 'Payment — ' . config('app.name'))

@section('content')
<section class="payqr">
    <h1>SCAN TO PAY</h1>
    <p class="muted">Order <strong>{{ $order->order_number }}</strong> is saved. Scan the QR code with ABA Mobile or any KHQR banking app.</p>

    @if (!empty($error))
        <div class="err">{{ $error }}</div>
    @endif

    <div class="qr-box">
        @if (!empty($payway['qr_image']))
            <img src="{{ $payway['qr_image'] }}" alt="ABA KHQR payment code">
        @elseif (!empty($qrUrl))
            <img src="{{ $qrUrl }}" alt="Payment QR code">
        @else
            <p class="muted">The QR code is not available. Use the bank details below.</p>
        @endif
    </div>

    <div class="pay-info">
        @if (!empty($payway))
            <div class="co-row"><span>PAY</span><strong>${{ $payway['amount'] }} USD</strong></div>
            <div class="co-row"><span>ORDER TOTAL</span><span>{{ number_format($order->total, 0, ',', '.') }}₫</span></div>
        @else
            <div class="co-row"><span>AMOUNT</span><strong>{{ number_format($order->total, 0, ',', '.') }}₫</strong></div>
            <div class="co-row"><span>TRANSFER NOTE</span><strong>{{ $order->payment_ref ?? $order->order_number }}</strong></div>
            @if (config('services.bank.name'))<div class="co-row"><span>BANK</span><span>{{ config('services.bank.name') }}</span></div>@endif
            @if (config('services.bank.account'))<div class="co-row"><span>ACCOUNT NUMBER</span><span>{{ config('services.bank.account') }}</span></div>@endif
            @if (config('services.bank.holder'))<div class="co-row"><span>ACCOUNT HOLDER</span><span>{{ config('services.bank.holder') }}</span></div>@endif
        @endif
    </div>

    @if (!empty($payway))
        @if (!empty($payway['deeplink']))
            <a href="{{ $payway['deeplink'] }}" class="btn-line">OPEN ABA MOBILE</a>
        @endif
        <p id="pay-state" class="muted">WAITING FOR PAYMENT&hellip;</p>
        <p class="muted">This QR code works for {{ (int) config('payway.lifetime', 15) }} minutes. This page continues by itself once your payment is received. Please do not close it.</p>

        <script>
        (function () {
            var url = @json(route('checkout.status', $order->order_number));
            var stateEl = document.getElementById('pay-state');
            var tries = 0;

            function poll() {
                tries++;
                fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        if (d.state === 'paid') {
                            stateEl.textContent = 'PAYMENT RECEIVED. REDIRECTING...';
                            window.location = d.redirect;
                            return;
                        }
                        if (d.state === 'failed') {
                            stateEl.textContent = 'PAYMENT WAS DECLINED. REFRESH THIS PAGE FOR A NEW QR CODE.';
                            return;
                        }
                        if (tries < 150) setTimeout(poll, 4000);
                        else stateEl.textContent = 'THE QR CODE EXPIRED. REFRESH THIS PAGE FOR A NEW ONE.';
                    })
                    .catch(function () { if (tries < 150) setTimeout(poll, 6000); });
            }
            setTimeout(poll, 4000);
        })();
        </script>
    @else
        <p class="muted">Please write the transfer note exactly, so we can find your payment. We check payments by hand and will confirm your order.</p>
        <a href="{{ route('checkout.success', $order->order_number) }}" class="btn-black inline">I HAVE TRANSFERRED &mdash; CONTINUE</a>
    @endif
</section>
@endsection