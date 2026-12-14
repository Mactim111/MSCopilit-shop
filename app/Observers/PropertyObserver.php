<?php

namespace App\Observers;

use App\Models\ProductFilterIndex;
use App\Models\ProductVariant;
use App\Models\Property;

class PropertyObserver
{
    /**
     * Защита: slug свойства используется в URL фильтров (f[slug][], f_slug_min)
     * и жёстко прописан в сервисе. Менять его после создания нельзя.
     * Основная защита должна быть в админке (поле slug только для чтения).
     */
    public function updating(Property $property): void
    {
        if ($property->isDirty('slug')) {
            throw new \DomainException('Slug свойства менять нельзя: он используется в URL фильтров и в коде.');
        }
    }

    /** Свойство удалено мягко: убираем его строки из индекса. */
    public function deleted(Property $property): void
    {
        ProductFilterIndex::where('property_id', $property->id)->delete();
    }

    /** Свойство восстановлено: пересобираем индекс вариантов, у которых есть его опции. */
    public function restored(Property $property): void
    {
        ProductVariant::whereHas('propertyOptions', fn ($q) =>
                $q->where('property_options.property_id', $property->id))
            ->with('product')
            ->get()
            ->each(fn ($v) => app(ProductVariantObserver::class)->saved($v));
    }
}