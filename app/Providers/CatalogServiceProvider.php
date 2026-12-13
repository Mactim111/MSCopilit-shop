<?php

namespace App\Providers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Property;
use App\Models\PropertyOption;
use App\Models\Review;
use App\Observers\ProductObserver;
use App\Observers\ProductVariantObserver;
use App\Observers\PropertyObserver;
use App\Observers\PropertyOptionObserver;
use App\Observers\ReviewObserver;
use Illuminate\Support\ServiceProvider;

class CatalogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        ProductVariant::observe(ProductVariantObserver::class);
        Product::observe(ProductObserver::class);   // НОВОЕ
        Property::observe(PropertyObserver::class);
        PropertyOption::observe(PropertyOptionObserver::class);
        Review::observe(ReviewObserver::class);
    }
}


