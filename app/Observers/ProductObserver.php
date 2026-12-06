<?php

namespace App\Observers;

use App\Models\Product;
use App\Models\ProductFilterIndex;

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
            ProductFilterIndex::where('product_id', $product->id)
                ->update(['category_id' => $product->category_id]);
        }
    }
}