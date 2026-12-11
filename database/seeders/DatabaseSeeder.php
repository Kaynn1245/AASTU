<?php
namespace Database\Seeders;

use App\Models\{Category, Product, ProductImage, ProductSize, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::forceCreate(['name' => 'Administrator', 'email' => 'admin@aastu.test', 'password' => Hash::make('Admin@12345'), 'role' => 'admin', 'email_verified_at' => now()]);
        User::forceCreate(['name' => 'Demo Customer', 'email' => 'customer@aastu.test', 'password' => Hash::make('Customer@123'), 'role' => 'customer', 'email_verified_at' => now()]);

        $tree = [
            'New' => [],
            'Tops' => ['Tee', 'Tanktop', 'Long-Sleeve', 'Sweater', 'Polo', 'Shirts'],
            'Bottoms' => ['Shorts', 'Underwear', 'Pants'],
            'Outerwear' => ['Hoodie', 'Jacket', 'Blazer'],
            'Accessories' => ['Cap', 'Belt', 'Scarf', 'Necklace', 'Bag', 'Other'],
            'Footwear' => [],
            'Handcraft' => [],
        ];
        $cat = []; $n = 0;
        foreach ($tree as $parent => $kids) {
            $p = Category::create(['name' => $parent, 'slug' => Str::slug($parent), 'sort_order' => ++$n]);
            $cat[Str::slug($parent)] = $p;
            foreach ($kids as $k) $cat[Str::slug($k)] = Category::create(['name' => $k, 'slug' => Str::slug($k), 'parent_id' => $p->id, 'sort_order' => ++$n]);
        }

        $items = [
            ['BRAND GARMENT STAR SUNFADE // OFF-WHITE', 'tee', 450000, 24], ['OVERSIZED LOGO TEE // BLACK', 'tee', 390000, 40],
            ['WASHED HEAVY TEE // CHARCOAL', 'tee', 420000, 0], ['BOXY GRAPHIC TEE // CREAM', 'tee', 410000, 18],
            ['RIB TANKTOP // BLACK', 'tanktop', 290000, 30], ['STRIPED LONG-SLEEVE // NAVY', 'long-sleeve', 490000, 12],
            ['KNIT SWEATER // ASH GREY', 'sweater', 750000, 9], ['PIQUE POLO // WHITE', 'polo', 520000, 22],
            ['LINEN CAMP SHIRT // SAND', 'shirts', 590000, 14], ['OXFORD WORK SHIRT // SKY', 'shirts', 620000, 0],
            ['CANVAS SHORTS // OLIVE', 'shorts', 450000, 26], ['BAGGY DENIM PANTS // WASHED BLUE', 'pants', 850000, 16],
            ['CARGO PANTS // BLACK', 'pants', 790000, 20], ['ESSENTIAL HOODIE // HEATHER', 'hoodie', 790000, 35],
            ['ZIP HEAVY HOODIE // BLACK', 'hoodie', 890000, 11], ['UTILITY BOMBER JACKET // OLIVE', 'jacket', 1290000, 7],
            ['DENIM TRUCKER JACKET // INDIGO', 'jacket', 1190000, 10], ['TAILORED BLAZER // CHARCOAL', 'blazer', 1350000, 5],
            ['EMBROIDERED CAP // BLACK', 'cap', 290000, 50], ['WOVEN BELT // BLACK', 'belt', 250000, 28],
            ['WOOL SCARF // GREY', 'scarf', 330000, 0], ['SILVER CHAIN NECKLACE', 'necklace', 380000, 15],
            ['CANVAS TOTE BAG // ECRU', 'bag', 350000, 33], ['LEATHER SLIDES // BLACK', 'footwear', 690000, 13],
        ];
        $oneSize = ['cap', 'belt', 'scarf', 'necklace', 'bag', 'other', 'footwear'];
        $chart = ['S' => [52, 68, 21, 46], 'M' => [54, 70, 22, 48], 'L' => [56, 72, 23, 50], 'XL' => [58, 74, 24, 52]];

        foreach ($items as $i => [$name, $slug, $price, $stock]) {
            $p = Product::create([
                'category_id' => $cat[$slug]->id, 'name' => $name, 'slug' => Str::slug($name), 'price' => $price,
                'description' => "{$name}.\nHeavyweight cotton, relaxed Aastu fit, designed in Vietnam.\nMachine wash cold, do not tumble dry.",
                'stock_quantity' => $stock, 'is_sold_out' => $stock === 0, 'is_featured' => $i % 5 === 0,
            ]);
            foreach ([1, 2, 3, 4] as $k => $num)
                ProductImage::create(['product_id' => $p->id, 'image_path' => "images/products/product-0{$num}.jpg", 'is_primary' => $k === 0, 'sort_order' => $k]);
            if (in_array($slug, $oneSize, true)) { ProductSize::create(['product_id' => $p->id, 'size' => 'ONE SIZE']); continue; }
            foreach ($chart as $size => [$w, $l, $s, $sh]) {
                $d = $i % 3;
                ProductSize::create(['product_id' => $p->id, 'size' => $size, 'width' => $w + $d, 'length' => $l + $d, 'sleeve' => $s, 'shoulder' => $sh + ($d ? 1 : 0)]);
            }
        }
    }
}