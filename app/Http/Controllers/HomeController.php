<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        // ---- Hero picture: HERO_IMAGE in .env (link or file name in public/images), or public/images/hero.jpg
        $setting = trim((string) env('HERO_IMAGE', ''));
        $heroUrl = null;

        if (preg_match('#^https?://#i', $setting)) {
            $heroUrl = $setting;
        } elseif ($setting !== '' && is_file(public_path('images/' . ltrim($setting, '/')))) {
            $heroUrl = asset('images/' . ltrim($setting, '/'));
        } else {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                if (is_file(public_path("images/hero.$ext"))) {
                    $heroUrl = asset("images/hero.$ext");
                    break;
                }
            }
        }
        $heroUrl ??= Product::placeholder(config('app.name'), 0);

        // ---- Shop by category tiles (picture = first product of that category)
        $tiles = [];
        foreach (['tops', 'bottoms', 'outerwear', 'accessories'] as $slug) {
            $cat = Category::where('slug', $slug)->first();
            if (!$cat) continue;
            $sample = Product::published()->whereIn('category_id', $cat->familyIds())->orderBy('id')->first();
            $tiles[] = [
                'name' => strtoupper($cat->name),
                'slug' => $cat->slug,
                'image' => $sample ? $sample->imageUrl(0) : Product::placeholder($cat->name, 1),
            ];
        }

        // ---- Product sections
        $newArrivals = Product::published()->orderByDesc('id')->take(8)->get();

        $featured = Product::published()->where('is_featured', true)->inRandomOrder()->take(8)->get();
        if ($featured->count() < 4) {
            $featured = Product::published()->inRandomOrder()->take(8)->get();
        }

        // ---- Two big banners (picture = a product from that category)
        $banners = [];
        foreach ([['outerwear', 'OUTERWEAR'], ['accessories', 'ACCESSORIES']] as [$slug, $label]) {
            $cat = Category::where('slug', $slug)->first();
            if (!$cat) continue;
            $sample = Product::published()->whereIn('category_id', $cat->familyIds())->orderByDesc('id')->first();
            $banners[] = [
                'label' => $label,
                'slug' => $slug,
                'image' => $sample ? $sample->imageUrl(0) : Product::placeholder($label, 2),
            ];
        }

        return view('home', compact('heroUrl', 'tiles', 'newArrivals', 'featured', 'banners'));
    }
}