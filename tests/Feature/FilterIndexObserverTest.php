<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductFilterIndex;
use App\Models\ProductVariant;
use App\Models\Property;
use App\Models\PropertyOption;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FilterIndexObserverTest extends TestCase
{
    use DatabaseTransactions;

    public function test_variant_property_option_sync_rebuilds_filter_index(): void
    {
        [$product, $variant] = $this->createProductAndVariant();
        $property = Property::create([
            'title' => 'Цвет',
            'slug' => 'case-color-' . uniqid(),
            'used_for_filters' => true,
            'position_in_filters' => 1,
            'type' => 'checkbox',
            'step' => 1,
            'digits' => 0,
        ]);
        $option = PropertyOption::create([
            'property_id' => $property->id,
            'value' => 'Чёрный',
            'slug' => 'chernyy-' . uniqid(),
            'numeric_value' => null,
        ]);

        $variant->propertyOptions()->sync([$option->id]);

        $this->assertDatabaseHas('product_filter_index', [
            'product_variant_id' => $variant->id,
            'product_id' => $product->id,
            'property_id' => $property->id,
            'value_slug' => $option->slug,
        ]);

        $variant->propertyOptions()->sync([]);

        $this->assertDatabaseMissing('product_filter_index', [
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_product_category_change_rebuilds_variant_category_id(): void
    {
        [$product, $variant] = $this->createProductAndVariant();
        $otherSubcategory = Category::create([
            'title' => 'Другая подкатегория',
            'slug' => 'other-subcategory-' . uniqid(),
            'parent_id' => $product->category->parent->id,
            'is_active' => true,
        ]);
        $property = Property::create([
            'title' => 'Цвет',
            'slug' => 'case-color-' . uniqid(),
            'used_for_filters' => true,
            'position_in_filters' => 1,
            'type' => 'checkbox',
            'step' => 1,
            'digits' => 0,
        ]);
        $option = PropertyOption::create([
            'property_id' => $property->id,
            'value' => 'Белый',
            'slug' => 'belyy-' . uniqid(),
        ]);
        $variant->propertyOptions()->sync([$option->id]);

        $product->update(['category_id' => $otherSubcategory->id]);

        $this->assertDatabaseHas('product_filter_index', [
            'product_variant_id' => $variant->id,
            'category_id' => $otherSubcategory->id,
        ]);
    }

    public function test_property_option_slug_update_rebuilds_index_value_slug(): void
    {
        [$product, $variant] = $this->createProductAndVariant();
        $property = Property::create([
            'title' => 'Цвет',
            'slug' => 'case-color-' . uniqid(),
            'used_for_filters' => true,
            'position_in_filters' => 1,
            'type' => 'checkbox',
            'step' => 1,
            'digits' => 0,
        ]);
        $option = PropertyOption::create([
            'property_id' => $property->id,
            'value' => 'Чёрный',
            'slug' => 'old-option-' . uniqid(),
        ]);
        $variant->propertyOptions()->sync([$option->id]);

        $oldSlug = $option->slug;
        $option->update(['slug' => 'new-option-' . uniqid()]);

        $this->assertDatabaseMissing('product_filter_index', [
            'product_variant_id' => $variant->id,
            'value_slug' => $oldSlug,
        ]);
        $this->assertDatabaseHas('product_filter_index', [
            'product_variant_id' => $variant->id,
            'value_slug' => $option->slug,
        ]);
    }

    public function test_property_option_property_change_rebuilds_index_property_id(): void
    {
        [$product, $variant] = $this->createProductAndVariant();
        $oldProperty = Property::create([
            'title' => 'Старое свойство',
            'slug' => 'old-property-' . uniqid(),
            'used_for_filters' => true,
            'position_in_filters' => 1,
            'type' => 'checkbox',
            'step' => 1,
            'digits' => 0,
        ]);
        $newProperty = Property::create([
            'title' => 'Новое свойство',
            'slug' => 'new-property-' . uniqid(),
            'used_for_filters' => true,
            'position_in_filters' => 2,
            'type' => 'checkbox',
            'step' => 1,
            'digits' => 0,
        ]);
        $option = PropertyOption::create([
            'property_id' => $oldProperty->id,
            'value' => 'Опция',
            'slug' => 'option-' . uniqid(),
        ]);
        $variant->propertyOptions()->sync([$option->id]);

        $option->update(['property_id' => $newProperty->id]);

        $this->assertDatabaseMissing('product_filter_index', [
            'product_variant_id' => $variant->id,
            'property_id' => $oldProperty->id,
        ]);
        $this->assertDatabaseHas('product_filter_index', [
            'product_variant_id' => $variant->id,
            'property_id' => $newProperty->id,
        ]);
    }

    public function test_product_soft_delete_and_restore_rebuilds_filter_index(): void
    {
        [$product, $variant] = $this->createProductAndVariant();
        $property = Property::create([
            'title' => 'Цвет',
            'slug' => 'case-color-' . uniqid(),
            'used_for_filters' => true,
            'position_in_filters' => 1,
            'type' => 'checkbox',
            'step' => 1,
            'digits' => 0,
        ]);
        $option = PropertyOption::create([
            'property_id' => $property->id,
            'value' => 'Чёрный',
            'slug' => 'chernyy-' . uniqid(),
        ]);
        $variant->propertyOptions()->sync([$option->id]);

        $product->delete();

        $this->assertDatabaseMissing('product_filter_index', [
            'product_variant_id' => $variant->id,
        ]);

        $product->restore();

        $this->assertDatabaseHas('product_filter_index', [
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_property_soft_delete_and_restore_rebuilds_filter_index(): void
    {
        [$product, $variant] = $this->createProductAndVariant();
        $property = Property::create([
            'title' => 'Цвет',
            'slug' => 'case-color-' . uniqid(),
            'used_for_filters' => true,
            'position_in_filters' => 1,
            'type' => 'checkbox',
            'step' => 1,
            'digits' => 0,
        ]);
        $option = PropertyOption::create([
            'property_id' => $property->id,
            'value' => 'Чёрный',
            'slug' => 'chernyy-' . uniqid(),
        ]);
        $variant->propertyOptions()->sync([$option->id]);

        $property->delete();

        $this->assertDatabaseMissing('product_filter_index', [
            'product_variant_id' => $variant->id,
            'property_id' => $property->id,
        ]);

        $property->restore();

        $this->assertDatabaseHas('product_filter_index', [
            'product_variant_id' => $variant->id,
            'property_id' => $property->id,
        ]);
    }

    private function createProductAndVariant(): array
    {
        $suffix = uniqid();
        $group = Category::create([
            'title' => 'Группа',
            'slug' => 'filter-group-' . $suffix,
            'is_active' => true,
        ]);
        $category = Category::create([
            'title' => 'Категория',
            'slug' => 'filter-category-' . $suffix,
            'parent_id' => $group->id,
            'is_active' => true,
        ]);
        $subcategory = Category::create([
            'title' => 'Подкатегория',
            'slug' => 'filter-subcategory-' . $suffix,
            'parent_id' => $category->id,
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $subcategory->id,
            'title' => 'Товар',
            'slug' => 'filter-product-' . $suffix,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'title' => 'Вариант',
            'article' => 'filter-article-' . $suffix,
            'slug' => 'filter-variant-' . $suffix,
            'price' => 100,
            'stock' => 5,
            'is_active' => true,
        ]);

        return [$product, $variant];
    }
}
