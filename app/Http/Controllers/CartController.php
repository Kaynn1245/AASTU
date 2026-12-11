<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        return view('cart.index', Cart::lines());
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'size' => 'nullable|string|max:20',
            'quantity' => 'required|integer|min:1|max:20',
        ]);

        $product = Product::published()->with('sizes')->findOrFail($data['product_id']);
        $size = $data['size'] ?? null;

        if ($product->sold_out) {
            return back()->withErrors(['cart' => 'This product is sold out.']);
        }
        if ($product->sizes->isNotEmpty() && !$product->sizes->contains('size', $size)) {
            return back()->withErrors(['cart' => 'Please select a size.']);
        }

        $cart = session('cart', []);
        $key = Cart::key($product->id, $size);
        $newQty = ($cart[$key]['qty'] ?? 0) + $data['quantity'];

        if ($newQty > $product->stock_quantity) {
            return back()->withErrors(['cart' => "Only {$product->stock_quantity} left in stock."]);
        }

        $cart[$key] = ['product_id' => $product->id, 'size' => $size, 'qty' => $newQty];
        session(['cart' => $cart]);

        return redirect()->route('cart.index');
    }

    public function update(Request $request, string $key)
    {
        $cart = session('cart', []);
        if (!isset($cart[$key])) return redirect()->route('cart.index');

        $qty = (int) $request->input('quantity');

        if ($qty < 1) {
            unset($cart[$key]);
        } else {
            $product = Product::published()->find($cart[$key]['product_id']);
            if (!$product || $qty > $product->stock_quantity) {
                return back()->withErrors(['cart' => 'That quantity is not available.']);
            }
            $cart[$key]['qty'] = min($qty, 20);
        }

        session(['cart' => $cart]);
        return redirect()->route('cart.index');
    }

    public function remove(string $key)
    {
        $cart = session('cart', []);
        unset($cart[$key]);
        session(['cart' => $cart]);
        return redirect()->route('cart.index');
    }
}