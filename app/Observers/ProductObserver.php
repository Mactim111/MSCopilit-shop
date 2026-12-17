<?php

namespace App\Observers;

use App\Models\Product;
use App\Models\ProductFilterIndex;
use App\Services\ProductFilterIndexService;

class ProductObserver
{
    /**
     * Срабатывает автоматически после каждого сохранения товара через Eloquent.
     * В индексе category_id берётся из товара, поэтому при смене категории
     * его нужно обновить во всех строках индекса этого товара.
     */
    public function updated(Product $product): void
    {
        if ($product->wasChanged('category_id')) {
            $variants = $product->variants()->get();
            app(ProductFilterIndexService::class)->rebuildVariants($variants);
        }
    }

    public function deleted(Product $product): void
    {
        ProductFilterIndex::where('product_id', $product->id)->delete();
    }

    public function restored(Product $product): void
    {
        app(ProductFilterIndexService::class)
            ->rebuildVariants($product->variants()->get());
    }
}