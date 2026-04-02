<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BundleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'bundle_product_id',
        'item_product_id',
        'item_variant_id',
        'quantity',
    ];

    public function bundleProduct()
    {
        return $this->belongsTo(Product::class, 'bundle_product_id');
    }

    public function itemProduct()
    {
        return $this->belongsTo(Product::class, 'item_product_id');
    }

    public function itemVariant()
    {
        return $this->belongsTo(ProductVariant::class, 'item_variant_id');
    }
}
