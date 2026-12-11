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

        // Warn early if something in the cart is no longer available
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
                // Lock the product rows so two customers cannot buy the last item at the same time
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

                    $line = $p->price * $qty;               // price from the database, never from the browser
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

                // Shipping is calculated on the server from the real item count
                $shipping = Cart::shippingFor((int) array_sum($need));

                $order = Order::create([
                    'user_id' => Auth::id(),
                    'order_number' => $this->newOrderNumber(),
                    'customer_name' => $data['customer_name'],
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

        // Bank transfer: show the QR payment page first
        if ($order->payment_method === 'bank_transfer') {
            return redirect()->route('checkout.pay', $order->order_number);
        }

        return redirect()->route('checkout.success', $order->order_number);
    }

    /** QR payment page. With PayWay keys it shows a live ABA KHQR, otherwise your static QR picture. */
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
                $tranId = $order->order_number . '-' . strtoupper(Str::random(3)); // max 20 characters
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
            // Fallback: your own QR picture (BANK_QR_IMAGE in .env = web link, or a file name inside public/images)
            $setting = trim((string) env('BANK_QR_IMAGE', ''));
            if (preg_match('#^https?://#i', $setting)) {
                $qrUrl = $setting;
            } elseif ($setting !== '' && is_file(public_path('images/' . ltrim($setting, '/')))) {
                $qrUrl = asset('images/' . ltrim($setting, '/'));
            }
        }

        return view('checkout.pay', compact('order', 'payway', 'qrUrl', 'error', 'usd'));
    }

    /** The QR page asks this every few seconds. The server asks PayWay, the browser is never trusted. */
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
            $code = PayWay::checkStatus($order->payment_ref);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['state' => 'pending']);
        }

        if ($code === 0) {
            $order->update([
                'paid_at' => now(),
                'status' => $order->status === 'pending' ? 'processing' : $order->status,
            ]);
            Cache::forget('payway_qr_' . $order->id);
            return response()->json(['state' => 'paid', 'redirect' => route('checkout.success', $order->order_number)]);
        }

        if ($code === 3) {
            Cache::forget('payway_qr_' . $order->id); // a refresh makes a new QR
            return response()->json(['state' => 'failed']);
        }

        return response()->json(['state' => 'pending']);
    }

    public function success(string $number)
    {
        $order = $this->ownedOrder($number, true);

        return view('checkout.success', compact('order'));
    }

    /** Only the person who just ordered, or the logged-in owner, can open an order page. */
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