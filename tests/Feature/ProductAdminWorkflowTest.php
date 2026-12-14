<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductAdminWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_product_create_and_edit_pages_render(): void
    {
        [$subcategory] = $this->createSubcategories();
        $product = Product::create([
            'category_id' => $subcategory->id,
            'title' => 'Тестовый товар',
            'slug' => 'test-product-' . uniqid(),
            'is_active' => false,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Создать товар');

        $this->actingAs($this->admin())
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Редактировать товар');
    }

    public function test_admin_product_index_supports_search_and_subcategory_filter(): void
    {
        [$subcategory, $otherSubcategory] = $this->createSubcategories();
        $matched = Product::create([
            'category_id' => $subcategory->id,
            'title' => 'Apple iPhone 16',
            'slug' => 'apple-iphone-16-' . uniqid(),
            'is_active' => false,
        ]);
        Product::create([
            'category_id' => $otherSubcategory->id,
            'title' => 'Samsung Galaxy',
            'slug' => 'samsung-galaxy-' . uniqid(),
            'is_active' => false,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.index', [
                'search' => 'iPhone',
                'subcategory' => $subcategory->id,
            ]))
            ->assertOk()
            ->assertSee($matched->title)
            ->assertDontSee('Samsung Galaxy');
    }

    public function test_admin_can_create_product_from_final_subcategory(): void
    {
        [$subcategory] = $this->createSubcategories();

        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), [
                'title' => 'Новый смартфон',
                'category_id' => $subcategory->id,
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success');

        $product = Product::where('title', 'Новый смартфон')->firstOrFail();
        $this->assertSame($subcategory->id, $product->category_id);
        $this->assertFalse($product->is_active);
        $this->assertNotEmpty($product->slug);
    }

    public function test_admin_can_edit_product_title_and_subcategory(): void
    {
        [$subcategory, $otherSubcategory] = $this->createSubcategories();
        $product = Product::create([
            'category_id' => $subcategory->id,
            'title' => 'Старое название',
            'slug' => 'old-product-' . uniqid(),
            'is_active' => false,
        ]);
        $oldSlug = $product->slug;

        $this->actingAs($this->admin())
            ->put(route('admin.products.update', $product), [
                'title' => 'Новое название',
                'category_id' => $otherSubcategory->id,
            ])
            ->assertRedirect(route('admin.products.edit', $product->fresh()))
            ->assertSessionHas('success');

        $product = $product->fresh();
        $this->assertSame('Новое название', $product->title);
        $this->assertSame($otherSubcategory->id, $product->category_id);
        $this->assertSame('novoe-nazvanie', $product->slug);
        $this->assertDatabaseMissing('products', ['slug' => $oldSlug]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Новое название');
    }

    public function test_product_cannot_be_activated_without_active_variant_and_can_be_hidden(): void
    {
        [$subcategory] = $this->createSubcategories();
        $product = Product::create([
            'category_id' => $subcategory->id,
            'title' => 'Товар без варианта',
            'slug' => 'product-without-variant-' . uniqid(),
            'is_active' => false,
        ]);

        $this->actingAs($this->admin())
            ->patch(route('admin.products.toggle-active', $product))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertFalse($product->fresh()->is_active);

        ProductVariant::create([
            'product_id' => $product->id,
            'title' => 'Активный вариант',
            'article' => 'article-' . uniqid(),
            'slug' => 'active-variant-' . uniqid(),
            'price' => 100,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->patch(route('admin.products.toggle-active', $product))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertTrue($product->fresh()->is_active);

        $this->patch(route('admin.products.toggle-active', $product->fresh()))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertFalse($product->fresh()->is_active);
    }

    public function test_admin_can_soft_delete_and_restore_product(): void
    {
        [$subcategory] = $this->createSubcategories();
        $product = Product::create([
            'category_id' => $subcategory->id,
            'title' => 'Удаляемый товар',
            'slug' => 'deletable-product-' . uniqid(),
            'is_active' => false,
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $this->post(route('admin.products.restore', $product->slug))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNull($product->fresh()->deleted_at);
    }

    private function createSubcategories(): array
    {
        $suffix = uniqid();
        $group = Category::create([
            'title' => 'Группа',
            'slug' => 'group-' . $suffix,
            'is_active' => true,
        ]);
        $category = Category::create([
            'title' => 'Категория',
            'slug' => 'category-' . $suffix,
            'parent_id' => $group->id,
            'is_active' => true,
        ]);
        $subcategory = Category::create([
            'title' => 'Подкатегория',
            'slug' => 'subcategory-' . $suffix,
            'parent_id' => $category->id,
            'is_active' => true,
        ]);
        $otherSubcategory = Category::create([
            'title' => 'Другая подкатегория',
            'slug' => 'other-subcategory-' . $suffix,
            'parent_id' => $category->id,
            'is_active' => true,
        ]);

        return [$subcategory, $otherSubcategory];
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }
}
