<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $products = null;

        if ($term !== '') {
            $products = Product::published()->with('images')
                ->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                      ->orWhere('description', 'like', "%{$term}%")
                      ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$term}%"));
                })
                ->orderByDesc('id')
                ->paginate(12)
                ->withQueryString();
        }

        return view('search.index', compact('term', 'products'));
    }
}