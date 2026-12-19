<?php

namespace App\Observers;

use App\Models\ProductFilterIndex;
use App\Models\PropertyOption;
use App\Services\ProductFilterIndexService;

class PropertyOptionObserver
{
    /**
     * Опция изменена. slug и numeric_value скопированы в индекс,
     * поэтому при их смене переписываем строки индекса, не пересобирая всё.
     * В событии updated getOriginal() ещё хранит старые значения.
     */
    public function updated(PropertyOption $option): void
    {
        // Защита: slug toggle-опции используется в коде (для фильтров), менять его нельзя.
        if ($option->isDirty('slug')
            && $option->property?->type === 'toggle'
            && in_array($option->getOriginal('slug'), ['yes', 'no'], true)) {
            throw new \DomainException('Slug опции toggle менять нельзя.');
        }
    
        if ($option->wasChanged(['slug', 'numeric_value', 'property_id'])) {
            $variantIds = $option->variants()
                ->withTrashed()
                ->pluck('product_variants.id');

            ProductFilterIndex::whereIn('product_variant_id', $variantIds)->delete();

            app(ProductFilterIndexService::class)
                ->rebuildVariants($option->variants()->with('product')->get());
        }
    }

    /** Опция удалена мягко: убираем её строки из индекса. */
    public function deleted(PropertyOption $option): void
    {
        ProductFilterIndex::where('property_id', $option->property_id)
            ->where('value_slug', $option->slug)
            ->delete();

        app(ProductFilterIndexService::class)->rebuildVariants(
            $option->variants()->withTrashed()->with('product')->get()
        );
    }

    /** Опция восстановлена: пересобираем индекс вариантов, у которых она есть. */
    public function restored(PropertyOption $option): void
    {
        $option->variants()->with('product')->get()->each(
            fn ($variant) => app(ProductVariantObserver::class)->saved($variant)
        );
    }
}