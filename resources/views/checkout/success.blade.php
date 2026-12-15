@extends('layouts.app')

@section('title', 'Order confirmed — ' . config('app.name'))

@section('content')
<section class="success">
    <p class="tick">&#10003;</p>
    <h1>THANK YOU, YOUR ORDER IS PLACED</h1>
    <p class="order-no">ORDER NUMBER: <strong>{{ $order->order_number }}</strong></p>
    <p class="muted">A copy of these details is saved with your order. We will contact you on {{ $order->phone }} to confirm delivery.</p>

    <div class="suc-grid">
        <div class="box">
            <h2>DELIVERY</h2>
            <p>{{ $order->customer_name }}</p>
            @if ($order->customer_tax_id)
                <p>Tax ID: <strong>{{ $order->customer_tax_id }}</strong></p>
            @endif
            <p>{{ $order->address }}</p>
            <p>{{ $order->city }}, {{ $order->country }}</p>
            <p>{{ $order->email }}</p>
            <p>{{ $order->phone }}</p>
        </div>

        <div class="box">
            <h2>PAYMENT</h2>
            @if ($order->payment_method === 'bank_transfer' && ($order->payway_trx_id || $order->payway_apv || $order->payment_ref))
                <p><strong>ABA PAYWAY &middot; KHQR</strong></p>
                @if ($order->customer_tax_id)
                    <p>Client Tax ID: <strong>{{ $order->customer_tax_id }}</strong></p>
                @endif
                @if ($order->payer_name)
                    <p>Paid by: <strong>{{ $order->payer_name }}</strong></p>
                @endif
                @if ($order->payer_bank)
                    <p>From bank: <strong>{{ $order->payer_bank }}</strong></p>
                @endif
                @if ($order->payer_account)
                    <p>Account number: <strong>{{ $order->payer_account }}</strong></p>
                @endif
                @if ($order->payway_trx_id)
                    <p>Transaction ID: <strong>{{ $order->payway_trx_id }}</strong></p>
                @endif
                @if ($order->payway_apv)
                    <p>Approval code (APV): <strong>{{ $order->payway_apv }}</strong></p>
                @endif
                @if ($order->paid_amount)
                    <p>Amount paid: <strong>{{ number_format((float) $order->paid_amount, 2) }} {{ $order->paid_currency ?? 'USD' }}</strong></p>
                @else
                    <p>Amount: <strong>{{ number_format($order->total, 0, ',', '.') }}₫</strong></p>
                @endif
                @if ($order->payment_ref)
                    <p>Reference: <strong>{{ $order->payment_ref }}</strong></p>
                @endif
            @elseif ($order->payment_method === 'bank_transfer')
                <p><strong>BANK TRANSFER</strong></p>
                @if ($order->customer_tax_id)
                    <p>Client Tax ID: <strong>{{ $order->customer_tax_id }}</strong></p>
                @endif
                <p>Bank: {{ env('BANK_NAME', 'Your bank name') }}</p>
                <p>Account number: {{ env('BANK_ACCOUNT', '0000 0000 0000') }}</p>
                <p>Account holder: {{ env('BANK_HOLDER', config('app.name')) }}</p>
                <p>Amount: {{ number_format($order->total, 0, ',', '.') }}₫</p>
                <p>Transfer note: <strong>{{ $order->order_number }}</strong></p>
                <p class="muted">Payments are checked by hand. No online payment gateway is connected.</p>
            @else
                <p><strong>CASH ON DELIVERY</strong></p>
                @if ($order->customer_tax_id)
                    <p>Client Tax ID: <strong>{{ $order->customer_tax_id }}</strong></p>
                @endif
                <p>Please prepare {{ number_format($order->total, 0, ',', '.') }}₫ in cash.</p>
            @endif

            @if ($order->paid_at)
                <p><strong>PAID</strong> &mdash; payment received {{ $order->paid_at }}</p>
            @endif
            <p class="muted">Status: {{ strtoupper($order->status) }}</p>
        </div>
    </div>

    <div class="box wide">
        <h2>ITEMS</h2>
        <table>
            <thead><tr><th>PRODUCT</th><th>SIZE</th><th>QTY</th><th>PRICE</th><th>SUBTOTAL</th></tr></thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td class="left">{{ $item->product_name }}</td>
                        <td>{{ $item->size ?: '-' }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ number_format($item->price, 0, ',', '.') }}₫</td>
                        <td>{{ number_format($item->subtotal, 0, ',', '.') }}₫</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="4" class="left">SUBTOTAL</td><td>{{ number_format($order->subtotal, 0, ',', '.') }}₫</td></tr>
                <tr><td colspan="4" class="left">SHIPPING</td><td>{{ $order->shipping_fee > 0 ? number_format($order->shipping_fee, 0, ',', '.') . '₫' : 'FREE' }}</td></tr>
                <tr><td colspan="4" class="left"><strong>TOTAL</strong></td><td><strong>{{ number_format($order->total, 0, ',', '.') }}₫</strong></td></tr>
            </tfoot>
        </table>
    </div>

    <a href="{{ route('collections.all') }}" class="btn-black inline">CONTINUE SHOPPING</a>
</section>
@endsection