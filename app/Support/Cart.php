<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Str;

/** Session cart. An item is identified by product id + size. */
class Cart
{
    public static function key(int $productId, ?string $size): string
    {
        return $productId . '-' . Str::slug($size ?: 'none');
    }

    /** Shipping fee for a number of items: charged below FREE_SHIPPING_MIN_ITEMS, free from that number up. */
    public static function shippingFor(int $itemCount): int
    {
        $fee = (int) env('SHIPPING_FEE', 30000);
        $freeFrom = (int) env('FREE_SHIPPING_MIN_ITEMS', 3);

        if ($itemCount <= 0 || $itemCount >= $freeFrom) return 0;
        return $fee;
    }

    public static function lines(): array
    {
        $raw = session('cart', []);
        $products = Product::published()->with('images')->whereIn('id', collect($raw)->pluck('product_id'))->get()->keyBy('id');

        $lines = [];
        $total = 0;
        $count = 0;

        foreach ($raw as $key => $item) {
            $product = $products->get($item['product_id']);
            if (!$product) continue; // product was deleted or unpublished

            $subtotal = $product->price * $item['qty'];   // price always comes from the database
            $total += $subtotal;
            $count += $item['qty'];
            $lines[] = ['key' => $key, 'product' => $product, 'size' => $item['size'], 'qty' => $item['qty'], 'price' => $product->price, 'subtotal' => $subtotal];
        }

        $shipping = self::shippingFor($count);
        $freeFrom = (int) env('FREE_SHIPPING_MIN_ITEMS', 3);

        return [
            'lines' => $lines,
            'total' => $total,                       // items only
            'count' => $count,
            'shipping' => $shipping,
            'grand' => $total + $shipping,           // items + shipping
            'more_for_free' => ($count > 0 && $shipping > 0) ? max(0, $freeFrom - $count) : 0,
        ];
    }
}