<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'outlet_id',
        'category_id',
        'name',
        'slug',
        'sku',
        'description',
        'image',
        'base_price',
        'cost_price',
        'is_bundle',
        'track_inventory',
        'is_active',
        'sort_order',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function bundleItems()
    {
        return $this->hasMany(BundleItem::class, 'bundle_product_id');
    }
}
