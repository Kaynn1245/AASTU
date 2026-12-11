<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $guarded = [];

    public function parent() { return $this->belongsTo(Category::class, 'parent_id'); }
    public function children() { return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order'); }
    public function products() { return $this->hasMany(Product::class); }

    public function familyIds(): array { return $this->children()->pluck('id')->push($this->id)->all(); }
}