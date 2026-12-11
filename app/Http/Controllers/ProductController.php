<?php

namespace App\Http\Controllers;

use App\Models\Product;

class ProductController extends Controller
{
    public function show(string $slug)
    {
        $product = Product::published()->with(['images', 'sizes', 'category'])->where('slug', $slug)->firstOrFail();

        $related = Product::published()->with('images')
            ->where('id', '!=', $product->id)
            ->orderByRaw('category_id = ? desc', [$product->category_id])
            ->inRandomOrder()
            ->take(4)
            ->get();

        $urls = collect(range(0, 3))->map(fn ($i) => $product->imageUrl($i))->all();

        return view('products.show', compact('product', 'related', 'urls'));
    }
}