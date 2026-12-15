<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\PayWay;
use App\Support\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class CheckoutController extends Controller
{
    public function index()
    {
        $cart = Cart::lines();

        if (!count($cart['lines'])) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Your cart is empty.']);
        }

        $need = [];
        foreach ($cart['lines'] as $l) {
            $need[$l['product']->id] = ($need[$l['product']->id] ?? 0) + $l['qty'];
        }
        foreach ($cart['lines'] as $l) {
            $p = $l['product'];
            if ($p->sold_out || $need[$p->id] > $p->stock_quantity) {
                return redirect()->route('cart.index')
                    ->withErrors(['cart' => "\"{$p->name}\" is not available in that quantity. Please update your cart."]);
            }
        }

        return view('checkout.index', $cart + ['user' => Auth::user()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_tax_id' => 'nullable|string|max:50',
            'email' => 'required|email|max:150',
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\s().-]{8,20}$/'],
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'country' => 'required|string|max:100',
            'payment_method' => 'required|in:cod,bank_transfer',
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
        ]);

        $raw = session('cart', []);
        if (!$raw) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Your cart is empty.']);
        }

        try {
            $order = DB::transaction(function () use ($raw, $data) {
                $products = Product::published()
                    ->whereIn('id', collect($raw)->pluck('product_id')->unique())
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $need = [];
                $subtotal = 0;
                $items = [];

                foreach ($raw as $item) {
                    $p = $products->get($item['product_id']);
                    if (!$p) throw new RuntimeException('A product in your cart is no longer available.');

                    $qty = (int) $item['qty'];
                    $need[$p->id] = ($need[$p->id] ?? 0) + $qty;

                    $line = $p->price * $qty;
                    $subtotal += $line;
                    $items[] = [
                        'product_id' => $p->id,
                        'product_name' => $p->name,
                        'size' => $item['size'],
                        'quantity' => $qty,
                        'price' => $p->price,
                        'subtotal' => $line,
                    ];
                }

                foreach ($need as $id => $qty) {
                    $p = $products[$id];
                    if ($p->is_sold_out || $qty > $p->stock_quantity) {
                        throw new RuntimeException("\"{$p->name}\" is out of stock or only {$p->stock_quantity} left.");
                    }
                }

                $shipping = Cart::shippingFor((int) array_sum($need));
                $taxId = isset($data['customer_tax_id']) ? trim((string) $data['customer_tax_id']) : '';

                $order = Order::create([
                    'user_id' => Auth::id(),
                    'order_number' => $this->newOrderNumber(),
                    'customer_name' => $data['customer_name'],
                    'customer_tax_id' => $taxId !== '' ? $taxId : null,
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    'city' => $data['city'],
                    'country' => $data['country'],
                    'payment_method' => $data['payment_method'],
                    'subtotal' => $subtotal,
                    'shipping_fee' => $shipping,
                    'total' => $subtotal + $shipping,
                    'status' => 'pending',
                ]);

                $order->items()->createMany($items);

                foreach ($need as $id => $qty) {
                    $p = $products[$id];
                    $p->stock_quantity -= $qty;
                    $p->is_sold_out = $p->stock_quantity <= 0;
                    $p->save();
                }

                return $order;
            });
        } catch (RuntimeException $e) {
            return redirect()->route('cart.index')->withErrors(['cart' => $e->getMessage()]);
        }

        session()->forget('cart');
        session(['last_order_id' => $order->id]);

        if ($order->payment_method === 'bank_transfer') {
            return redirect()->route('checkout.pay', $order->order_number);
        }

        return redirect()->route('checkout.success', $order->order_number);
    }

    public function pay(string $number)
    {
        $order = $this->ownedOrder($number);

        if ($order->payment_method !== 'bank_transfer' || $order->paid_at) {
            return redirect()->route('checkout.success', $order->order_number);
        }

        $payway = null;
        $error = null;
        $qrUrl = null;
        $usd = null;

        if (PayWay::enabled()) {
            $cacheKey = 'payway_qr_' . $order->id;
            $payway = Cache::get($cacheKey);

            if (!$payway) {
                $tranId = $order->order_number . '-' . strtoupper(Str::random(3));
                try {
                    $order->update(['payment_ref' => $tranId]);
                    $payway = PayWay::generateQr($order, $tranId);
                    $payway['expires_at'] = now()->addMinutes((int) config('payway.lifetime'))->timestamp;

                    Cache::put($cacheKey, $payway, now()->addMinutes((int) config('payway.lifetime') - 1));
                } catch (Throwable $e) {
                    report($e);
                    $error = 'Could not create the ABA QR code. ' . $e->getMessage();
                    $payway = null;
                }
            }
            $usd = PayWay::usdAmount((int) round((float) $order->total));
        }

        if (!$payway) {
            $setting = trim((string) env('BANK_QR_IMAGE', ''));
            if (preg_match('#^https?://#i', $setting)) {
                $qrUrl = $setting;
            } elseif ($setting !== '' && is_file(public_path('images/' . ltrim($setting, '/')))) {
                $qrUrl = asset('images/' . ltrim($setting, '/'));
            }
        }

        return view('checkout.pay', compact('order', 'payway', 'qrUrl', 'error', 'usd'));
    }

    /** Browser polling endpoint: verifies with ABA PayWay and saves full receipt details. */
    public function status(string $number)
    {
        $order = $this->ownedOrder($number);

        if ($order->paid_at) {
            return response()->json(['state' => 'paid', 'redirect' => route('checkout.success', $order->order_number)]);
        }
        if (!$order->payment_ref || !PayWay::enabled()) {
            return response()->json(['state' => 'pending']);
        }

        try {
            $tx = PayWay::checkTransaction($order->payment_ref);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['state' => 'pending']);
        }

        if (PayWay::isApproved($tx)) {
            $this->markOrderPaid($order, $tx);
            return response()->json(['state' => 'paid', 'redirect' => route('checkout.success', $order->order_number)]);
        }

        $code = data_get($tx, 'data.payment_status_code');
        if (is_numeric($code) && (int) $code === 3) {
            Cache::forget('payway_qr_' . $order->id);
            return response()->json(['state' => 'failed']);
        }

        return response()->json(['state' => 'pending']);
    }

    /** Server-to-server webhook called by ABA PayWay right when the customer pays. */
    public function callback(Request $request)
    {
        $payload = $request->all();
        $tranId = trim((string) ($payload['tran_id'] ?? data_get($payload, 'data.tran_id') ?? ''));

        Log::info('PayWay callback received', [
            'tran_id' => $tranId,
            'payload' => $payload,
        ]);

        if ($tranId === '' || !PayWay::enabled()) {
            return response()->json(['ok' => false], 400);
        }

        $order = Order::where('payment_ref', $tranId)->first();
        if (!$order) {
            return response()->json(['ok' => false], 404);
        }

        try {
            $verified = PayWay::checkTransaction($tranId);
            if (PayWay::isApproved($verified)) {
                $verifiedData = is_array($verified['data'] ?? null) ? $verified['data'] : [];
                $merged = array_merge(
                    array_filter($payload, fn ($v) => $v !== null && $v !== ''),
                    array_filter($verifiedData, fn ($v) => $v !== null && $v !== '')
                );
                $this->markOrderPaid($order, $merged);
            }
        } catch (Throwable $e) {
            report($e);
            return response()->json(['ok' => false], 500);
        }

        return response()->json(['ok' => true]);
    }

    private function markOrderPaid(Order $order, array $txData): void
    {
        $receipt = PayWay::extractReceiptData($txData);

        $order->update(array_merge($receipt, [
            'paid_at' => $receipt['paid_at'] ?? $order->paid_at ?? now(),
            'status' => $order->status === 'pending' ? 'processing' : $order->status,
        ]));

        Cache::forget('payway_qr_' . $order->id);
    }

    public function success(string $number)
    {
        $order = $this->ownedOrder($number, true);

        return view('checkout.success', compact('order'));
    }

    private function ownedOrder(string $number, bool $withItems = false): Order
    {
        $query = Order::where('order_number', $number);
        if ($withItems) $query->with('items');
        $order = $query->firstOrFail();

        $allowed = session('last_order_id') === $order->id || (Auth::check() && Auth::id() === $order->user_id);
        abort_unless($allowed, 404);

        return $order;
    }

    private function newOrderNumber(): string
    {
        do {
            $number = 'ORD-' . date('ymd') . '-' . strtoupper(Str::random(5));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}