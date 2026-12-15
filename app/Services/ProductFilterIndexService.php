<?php

namespace App\Services;

use App\Models\ProductFilterIndex;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

class ProductFilterIndexService
{
    public function rebuildVariant(ProductVariant $variant): void
    {
        DB::transaction(function () use ($variant): void {
            $variant->load(['product', 'propertyOptions.property']);
            $product = $variant->product;

            ProductFilterIndex::where('product_variant_id', $variant->id)->delete();

            if (! $product) {
                return;
            }

            $options = $variant->propertyOptions
                ->filter(fn ($option) => $option->property !== null)
                ->values();

            if ($options->isEmpty()) {
                return;
            }

            $rows = $options->map(fn ($option) => [
                'category_id' => $product->category_id,
                'product_id' => $product->id,
                'product_variant_id' => $variant->id,
                'property_id' => $option->property_id,
                'value_slug' => $option->slug,
                'numeric_value' => $option->numeric_value,
                'price' => $variant->price,
            ])->all();

            DB::table('product_filter_index')->insert($rows);
        });
    }

    public function rebuildVariants(iterable $variants): void
    {
        foreach ($variants as $variant) {
            $this->rebuildVariant($variant);
        }
    }

    public function deleteVariantRows(ProductVariant $variant): void
    {
        ProductFilterIndex::where('product_variant_id', $variant->id)->delete();
    }
}
