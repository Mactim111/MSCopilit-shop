<?php

namespace App\Observers;

use App\Models\ProductVariant;
use App\Services\ProductFilterIndexService;

class ProductVariantObserver
{
    public function __construct(private ProductFilterIndexService $filterIndex)
    {
    }

    public function saved(ProductVariant $variant): void
    {
        // Индекс не хранит stock и reserved, и это правильно: наличие меняется часто, и его лучше проверять в момент запроса. Но каждое сохранение варианта вызывает полную 
        // пересборку его строк в индексе, в том числе при каждом изменении reserved в заказе. Это работает, но зря нагружает базу. 
        // Наличие меняется часто и проверяется в момент запроса. Если изменились только они (и updated_at), индексу пересборка не нужна.
        // Безопасная оптимизация в начале saved():
        $changes = array_keys($variant->getChanges());
        if ($changes && !array_diff($changes, ['stock', 'reserved', 'updated_at'])) {
            return; // менялось только наличие — индексу это неважно
        }

        $this->filterIndex->rebuildVariant($variant);
    }

    public function deleted(ProductVariant $variant): void
    {
        $this->filterIndex->deleteVariantRows($variant);
    }
}
