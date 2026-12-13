<?php

namespace App\Observers;

use App\Models\ProductFilterIndex;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

class ProductVariantObserver
{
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

        $this->rebuildIndex($variant);
    }

    public function deleted(ProductVariant $variant): void
    {
        ProductFilterIndex::where('product_variant_id', $variant->id)->delete();
    }

    private function rebuildIndex(ProductVariant $variant): void
    {
        // Загружаем недостающие связи — вариант мог быть сохранён до их загрузки.
        $variant->loadMissing(['product', 'propertyOptions.property']);

        $product = $variant->product;

        if (!$product) {
            return;
        }

        // Удаляем старые записи индекса для этого варианта.
        ProductFilterIndex::where('product_variant_id', $variant->id)->delete();

        // НОВОЕ: пропускаем опции, свойство которых удалено мягко.
        // Для такого свойства $option->property равно null (связь отсекает удалённые
        // записи), и без этого фильтра строки удалённого свойства возвращались бы
        // в индекс при каждом следующем сохранении варианта.
        $options = $variant->propertyOptions->filter(fn ($o) => $o->property !== null);

        // ИЗМЕНЕНО: проверяем $options, а не $variant->propertyOptions.
        // Старые строки уже удалены выше, поэтому вариант без годных опций
        // остаётся без строк в индексе.
        if ($options->isEmpty()) {
            return;
        }

        // ИЗМЕНЕНО: строки собираем из $options. values() даёт ключи 0, 1, 2...
        // после filter(), чтобы массив был последовательным.
        $rows = $options->values()->map(fn ($option) => [
            'category_id'        => $product->category_id,
            'product_id'         => $product->id,
            'product_variant_id' => $variant->id,
            'property_id'        => $option->property_id,
            'value_slug'         => $option->slug,
            // Копируем numeric_value для range-фильтров без JOIN.
            'numeric_value'      => $option->numeric_value,
            'price'              => $variant->price,
        ])->all();

        // Один INSERT вместо N запросов.
        DB::table('product_filter_index')->insert($rows);
    }
}
