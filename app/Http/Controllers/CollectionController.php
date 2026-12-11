<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CollectionController extends Controller
{
    public function index(Request $request)
    {
        return $this->render($request, null);
    }

    public function show(Request $request, string $slug)
    {
        $category = Category::where('slug', $slug)->firstOrFail();
        return $this->render($request, $category);
    }

    private function render(Request $request, ?Category $category)
    {
        $query = Product::published()->with('images');

        // "NEW" shows everything, newest first. Other categories include their sub-categories.
        if ($category && $category->slug !== 'new') {
            $query->whereIn('category_id', $category->familyIds());
        }

        $sort = $request->query('sort', 'newest');
        if ($sort === 'price_asc') $query->orderBy('price');
        elseif ($sort === 'price_desc') $query->orderByDesc('price');
        else $query->orderByDesc('id');

        if (!$category) {
            $filters = Category::whereNull('parent_id')->where('slug', '!=', 'new')->orderBy('sort_order')->get();
        } else {
            $kids = $category->children;
            $filters = $kids->isNotEmpty() ? $kids : ($category->parent ? $category->parent->children : collect());
        }

        return view('collections.show', [
            'category' => $category,
            'title' => $category ? strtoupper($category->name) : 'ALL PRODUCTS',
            'products' => $query->paginate(12)->withQueryString(),
            'filters' => $filters,
            'sort' => $sort,
        ]);
    }
}