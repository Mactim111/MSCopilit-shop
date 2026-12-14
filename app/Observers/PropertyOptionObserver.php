<?php

namespace App\Observers;

use App\Models\ProductFilterIndex;
use App\Models\PropertyOption;

class PropertyOptionObserver
{
    /**
     * Опция изменена. slug и numeric_value скопированы в индекс,
     * поэтому при их смене переписываем строки индекса, не пересобирая всё.
     * В событии updated getOriginal() ещё хранит старые значения.
     */
    public function updated(PropertyOption $option): void
    {
        if ($option->wasChanged('slug')) {
            ProductFilterIndex::where('property_id', $option->property_id)
                ->where('value_slug', $option->getOriginal('slug'))
                ->update(['value_slug' => $option->slug]);
        }

        // Идёт после смены slug, поэтому ищем уже по новому значению.
        if ($option->wasChanged('numeric_value')) {
            ProductFilterIndex::where('property_id', $option->property_id)
                ->where('value_slug', $option->slug)
                ->update(['numeric_value' => $option->numeric_value]);
        }
    }

    /** Опция удалена мягко: убираем её строки из индекса. */
    public function deleted(PropertyOption $option): void
    {
        ProductFilterIndex::where('property_id', $option->property_id)
            ->where('value_slug', $option->slug)
            ->delete();
    }

    /** Опция восстановлена: пересобираем индекс вариантов, у которых она есть. */
    public function restored(PropertyOption $option): void
    {
        $option->variants()->with('product')->get()->each(
            fn ($variant) => app(ProductVariantObserver::class)->saved($variant)
        );
    }
}