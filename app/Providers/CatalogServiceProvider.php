<?php

namespace App\Providers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Observers\ProductObserver;
use App\Observers\ProductVariantObserver;
use App\Observers\ReviewObserver;
use Illuminate\Support\ServiceProvider;

class CatalogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        ProductVariant::observe(ProductVariantObserver::class);
        Product::observe(ProductObserver::class);   // НОВОЕ
        Review::observe(ReviewObserver::class);
    }
}


