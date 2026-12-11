<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];
    protected $casts = ['is_sold_out' => 'boolean', 'is_featured' => 'boolean', 'is_published' => 'boolean'];

    public function category() { return $this->belongsTo(Category::class); }
    public function images() { return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order'); }
    public function sizes() { return $this->hasMany(ProductSize::class); }

    public function scopePublished($q) { return $q->where('is_published', true); }

    public function getSoldOutAttribute(): bool { return $this->is_sold_out || $this->stock_quantity < 1; }
    public function getPriceFormattedAttribute(): string { return number_format($this->price, 0, ',', '.') . '₫'; }

    /**
     * Picture number $i (0 = card picture, 0-3 = product page gallery).
     * The value in the products table (image, image2, image3, image4) can be:
     *  - a web link:  https://example.com/photo.jpg
     *  - a file name: hoodie.jpg   (file stored in public/images/products)
     * If it is empty or broken, it falls back to product-01.jpg ... or a grey placeholder.
     */
    public function imageUrl(int $i = 0): string
    {
        $columns = ['image', 'image2', 'image3', 'image4'];
        $n = $i + 1;
        $typed = trim((string) ($this->{$columns[$i] ?? 'image'} ?? ''));

        // 1. A web link pasted in phpMyAdmin (only http/https is allowed)
        if (preg_match('#^https?://#i', $typed)) {
            return $typed;
        }

        // 2. A file name or path
        $candidates = [];
        if ($typed !== '') {
            $typed = ltrim(str_replace('\\', '/', $typed), '/');
            $candidates[] = str_starts_with($typed, 'images/') ? $typed : 'images/products/' . $typed;
        }
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $candidates[] = "images/products/{$this->id}-{$n}.{$ext}";
            $candidates[] = "images/products/product-0{$n}.{$ext}";
        }
        foreach ($candidates as $path) {
            if (is_file(public_path($path))) return asset($path);
        }

        return self::placeholder($this->name, $i);
    }

    /** Real pictures of this product (placeholders are skipped), used by the card slider. */
    public function galleryUrls(): array
    {
        $urls = [];
        foreach (range(0, 3) as $i) {
            $u = $this->imageUrl($i);
            if (!str_starts_with($u, 'data:')) $urls[] = $u;
        }
        $urls = array_values(array_unique($urls));

        return $urls ?: [self::placeholder($this->name, 0)];
    }

    public static function placeholder(string $text, int $i = 0): string
    {
        $bg = ['#f0eeea', '#e8e5df', '#dedad2', '#d4cfc5'][$i % 4];
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="800"><rect width="100%" height="100%" fill="' . $bg . '"/><text x="50%" y="50%" fill="#777" font-family="monospace" font-size="22" text-anchor="middle">' . e(mb_strtoupper(mb_substr($text, 0, 28))) . '</text></svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}