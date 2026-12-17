<?php

namespace App\Models;

use App\Services\ProductFilterIndexService;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ProductVariantPropertyOption extends Pivot
{
    protected $table = 'product_variant_property_options';
    public $incrementing = false;

    protected $fillable = [
        'product_variant_id',
        'property_option_id',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $pivot): void {
            $variant = ProductVariant::find($pivot->product_variant_id);
            if ($variant) {
                app(ProductFilterIndexService::class)->rebuildVariant($variant);
            }
        });

        static::deleted(function (self $pivot): void {
            $variant = ProductVariant::find($pivot->product_variant_id);
            if ($variant) {
                app(ProductFilterIndexService::class)->rebuildVariant($variant);
            }
        });
    }
}
