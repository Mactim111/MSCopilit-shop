<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryAdminWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_create_a_three_level_category_tree_as_inactive_drafts(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.categories.store'), [
                'title' => 'Новая группа',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $group = Category::where('title', 'Новая группа')->firstOrFail();
        $this->assertNull($group->parent_id);
        $this->assertNotEmpty($group->slug);
        $this->assertFalse($group->is_active);

        $this->post(route('admin.categories.store'), [
            'title' => 'Новая категория',
            'parent_id' => $group->id,
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::where('title', 'Новая категория')->firstOrFail();

        $this->post(route('admin.categories.store'), [
            'title' => 'Новая подкатегория',
            'parent_id' => $category->id,
        ])->assertRedirect(route('admin.categories.index'));

        $subcategory = Category::where('title', 'Новая подкатегория')->firstOrFail();
        $this->assertSame($category->id, $subcategory->parent_id);
        $this->assertFalse($category->is_active);
        $this->assertFalse($subcategory->is_active);

        $this->post(route('admin.categories.store'), [
            'title' => 'Лишний уровень',
            'parent_id' => $subcategory->id,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_admin_category_index_renders_the_category_table(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Добавить группу категорий')
            ->assertSee('Действия');
    }

    public function test_admin_can_create_category_with_220x141_image(): void
    {
        Storage::fake('public');
        $suffix = uniqid();

        $this->actingAs($this->admin())
            ->post(route('admin.categories.store'), [
                'title' => 'Категория с фото ' . $suffix,
                'image' => UploadedFile::fake()->image('category.jpg', 220, 141),
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $category = Category::where('title', 'Категория с фото ' . $suffix)->firstOrFail();
        $relativePath = 'images/category-images/' . $category->slug . '/' . $category->slug . '.jpg';

        Storage::disk('public')->assertExists($relativePath);
        $this->assertSame('storage/' . $relativePath, $category->fresh()->image);
    }

    public function test_category_update_can_replace_and_remove_image(): void
    {
        Storage::fake('public');
        $suffix = uniqid();
        $category = Category::create([
            'title' => 'Категория картинки',
            'slug' => 'category-image-' . $suffix,
            'is_active' => false,
            'image' => 'storage/images/category-images/category-image-' . $suffix . '/category-image-' . $suffix . '.jpg',
        ]);
        $oldRelativePath = 'images/category-images/' . $category->slug . '/' . $category->slug . '.jpg';
        Storage::disk('public')->put($oldRelativePath, 'old-image');

        $this->actingAs($this->admin())
            ->put(route('admin.categories.update', $category), [
                'title' => 'Категория картинки обновлена',
                'image' => UploadedFile::fake()->image('category.png', 220, 141),
                'remove_image' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $category = $category->fresh();
        $relativePath = 'images/category-images/' . $category->slug . '/' . $category->slug . '.png';
        Storage::disk('public')->assertMissing($oldRelativePath);
        Storage::disk('public')->assertExists($relativePath);
        $this->assertSame('storage/' . $relativePath, $category->image);

        $this->put(route('admin.categories.update', $category), [
            'title' => $category->title,
            'remove_image' => '1',
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        Storage::disk('public')->assertMissing($relativePath);
        $this->assertNull($category->fresh()->image);
    }

    public function test_category_update_can_replace_jpg_with_jpg(): void
    {
        Storage::fake('public');
        $suffix = uniqid();
        $category = Category::create([
            'title' => 'Категория замены JPG',
            'slug' => 'category-replace-jpg-' . $suffix,
            'is_active' => false,
            'image' => 'storage/images/category-images/category-replace-jpg-' . $suffix . '/category-replace-jpg-' . $suffix . '.jpg',
        ]);
        $relativePath = 'images/category-images/' . $category->slug . '/' . $category->slug . '.jpg';
        Storage::disk('public')->put($relativePath, 'old-jpg-content');
        $oldUrl = $category->imageUrl();

        $this->actingAs($this->admin())
            ->put(route('admin.categories.update', $category), [
                'title' => $category->title,
                'image' => UploadedFile::fake()->image('new-category.jpg', 220, 141),
                'remove_image' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        Storage::disk('public')->assertExists($relativePath);
        $this->assertSame('storage/' . $relativePath, $category->fresh()->image);
        $this->assertNotSame('old-jpg-content', Storage::disk('public')->get($relativePath));
        $this->assertNotSame($oldUrl, $category->fresh()->imageUrl());
    }

    public function test_category_image_must_have_exact_dimensions(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.categories.store'), [
                'title' => 'Категория с неверным размером',
                'image' => UploadedFile::fake()->image('wrong.jpg', 100, 100),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('categories', ['title' => 'Категория с неверным размером']);
    }

    public function test_admin_cannot_activate_an_empty_subcategory(): void
    {
        $admin = $this->admin();
        $suffix = uniqid();
        $group = Category::create(['title' => 'Группа', 'slug' => 'group-' . $suffix, 'is_active' => true]);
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
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.categories.toggle-active', $subcategory))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertFalse($subcategory->fresh()->is_active);
    }

    public function test_activating_a_ready_subcategory_activates_its_parent_chain(): void
    {
        $admin = $this->admin();
        $suffix = uniqid();
        $group = Category::create([
            'title' => 'Черновая группа',
            'slug' => 'draft-group-' . $suffix,
            'is_active' => false,
        ]);
        $category = Category::create([
            'title' => 'Черновая категория',
            'slug' => 'draft-category-' . $suffix,
            'parent_id' => $group->id,
            'is_active' => false,
        ]);
        $subcategory = Category::create([
            'title' => 'Готовая подкатегория',
            'slug' => 'ready-subcategory-' . $suffix,
            'parent_id' => $category->id,
            'is_active' => false,
        ]);
        $this->createActiveProductVariant($subcategory, $suffix);

        $this->actingAs($admin)
            ->patch(route('admin.categories.toggle-active', $subcategory))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($subcategory->fresh()->is_active);
        $this->assertTrue($category->fresh()->is_active);
        $this->assertTrue($group->fresh()->is_active);
    }

    public function test_group_activation_publishes_ready_branches_and_leaves_empty_branches_as_drafts(): void
    {
        $admin = $this->admin();
        $suffix = uniqid();
        $group = Category::create([
            'title' => 'Группа готовых товаров',
            'slug' => 'ready-group-' . $suffix,
            'is_active' => false,
        ]);
        $readyCategory = Category::create([
            'title' => 'Готовая категория',
            'slug' => 'ready-category-' . $suffix,
            'parent_id' => $group->id,
            'is_active' => false,
        ]);
        $readySubcategory = Category::create([
            'title' => 'Готовая подкатегория',
            'slug' => 'ready-subcategory-' . $suffix,
            'parent_id' => $readyCategory->id,
            'is_active' => false,
        ]);
        $emptyCategory = Category::create([
            'title' => 'Пустая категория',
            'slug' => 'empty-category-' . $suffix,
            'parent_id' => $group->id,
            'is_active' => false,
        ]);
        $emptySubcategory = Category::create([
            'title' => 'Пустая подкатегория',
            'slug' => 'empty-subcategory-' . $suffix,
            'parent_id' => $emptyCategory->id,
            'is_active' => false,
        ]);
        $this->createActiveProductVariant($readySubcategory, $suffix);

        $this->actingAs($admin)
            ->patch(route('admin.categories.toggle-active', $group))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($group->fresh()->is_active);
        $this->assertTrue($readyCategory->fresh()->is_active);
        $this->assertTrue($readySubcategory->fresh()->is_active);
        $this->assertFalse($emptyCategory->fresh()->is_active);
        $this->assertFalse($emptySubcategory->fresh()->is_active);
    }

    public function test_group_activation_is_rejected_when_no_subcategory_has_an_active_product_variant(): void
    {
        $admin = $this->admin();
        $suffix = uniqid();
        $group = Category::create([
            'title' => 'Пустая группа',
            'slug' => 'empty-group-' . $suffix,
            'is_active' => false,
        ]);
        $category = Category::create([
            'title' => 'Пустая категория',
            'slug' => 'empty-category-' . $suffix,
            'parent_id' => $group->id,
            'is_active' => false,
        ]);
        $subcategory = Category::create([
            'title' => 'Пустая подкатегория',
            'slug' => 'empty-subcategory-' . $suffix,
            'parent_id' => $category->id,
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.categories.toggle-active', $group))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertFalse($group->fresh()->is_active);
        $this->assertFalse($category->fresh()->is_active);
        $this->assertFalse($subcategory->fresh()->is_active);
    }

    public function test_deactivating_a_category_hides_its_subcategory_without_changing_product_flags(): void
    {
        $admin = $this->admin();
        $suffix = uniqid();
        $group = Category::create([
            'title' => 'Активная группа',
            'slug' => 'active-group-' . $suffix,
            'is_active' => true,
        ]);
        $category = Category::create([
            'title' => 'Активная категория',
            'slug' => 'active-category-' . $suffix,
            'parent_id' => $group->id,
            'is_active' => true,
        ]);
        $subcategory = Category::create([
            'title' => 'Активная подкатегория',
            'slug' => 'active-subcategory-' . $suffix,
            'parent_id' => $category->id,
            'is_active' => true,
        ]);
        [$product, $variant] = $this->createActiveProductVariant($subcategory, $suffix);

        $this->actingAs($admin)
            ->patch(route('admin.categories.toggle-active', $category))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($category->fresh()->is_active);
        $this->assertFalse($subcategory->fresh()->is_active);
        $this->assertFalse($group->fresh()->is_active);
        $this->assertTrue($product->fresh()->is_active);
        $this->assertTrue($variant->fresh()->is_active);
        $this->assertFalse($variant->fresh()->isActiveForSale());
        $this->assertFalse($variant->fresh()->isSellable());
        $this->assertFalse(app(CartService::class)->add($variant->id));

        $this->patch(route('admin.categories.toggle-active', $group->fresh()))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($group->fresh()->is_active);
        $this->assertTrue($category->fresh()->is_active);
        $this->assertTrue($subcategory->fresh()->is_active);
        $this->assertTrue($variant->fresh()->isSellable());
    }

    public function test_deactivating_a_group_hides_all_descendants_and_keeps_product_flags(): void
    {
        $admin = $this->admin();
        $suffix = uniqid();
        $group = Category::create([
            'title' => 'Группа для снятия',
            'slug' => 'group-to-hide-' . $suffix,
            'is_active' => true,
        ]);
        $category = Category::create([
            'title' => 'Категория для снятия',
            'slug' => 'category-to-hide-' . $suffix,
            'parent_id' => $group->id,
            'is_active' => true,
        ]);
        $subcategory = Category::create([
            'title' => 'Подкатегория для снятия',
            'slug' => 'subcategory-to-hide-' . $suffix,
            'parent_id' => $category->id,
            'is_active' => true,
        ]);
        [$product, $variant] = $this->createActiveProductVariant($subcategory, $suffix);

        $this->actingAs($admin)
            ->patch(route('admin.categories.toggle-active', $group))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($group->fresh()->is_active);
        $this->assertFalse($category->fresh()->is_active);
        $this->assertFalse($subcategory->fresh()->is_active);
        $this->assertTrue($product->fresh()->is_active);
        $this->assertTrue($variant->fresh()->is_active);
        $this->assertFalse($variant->fresh()->isSellable());
    }

    public function test_inactive_group_is_not_reachable_from_the_public_catalog(): void
    {
        $group = Category::create([
            'title' => 'Черновая группа',
            'slug' => 'draft-group-' . uniqid(),
            'is_active' => false,
        ]);

        $this->get(route('catalog.group', $group))
            ->assertNotFound();
    }

    public function test_active_empty_group_appears_in_catalog_and_mega_menu_and_has_an_empty_page(): void
    {
        $group = Category::create([
            'title' => 'Пустая активная группа',
            'slug' => 'active-empty-group-' . uniqid(),
            'is_active' => true,
        ]);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee($group->title)
            ->assertSee('data-group="group-' . $group->id . '"', false);

        $this->get(route('catalog.group', $group))
            ->assertOk()
            ->assertSee('В этой группе пока нет категорий.');
    }

    public function test_active_category_without_subcategories_is_visible_and_has_an_empty_page(): void
    {
        $suffix = uniqid();
        $group = Category::create([
            'title' => 'Группа для пустой категории',
            'slug' => 'group-for-empty-category-' . $suffix,
            'is_active' => true,
        ]);
        $category = Category::create([
            'title' => 'Пустая активная категория',
            'slug' => 'active-empty-category-' . $suffix,
            'parent_id' => $group->id,
            'is_active' => true,
        ]);

        $this->get(route('catalog.group', $group))
            ->assertOk()
            ->assertSee($category->title);

        $this->get(route('catalog.category', [$group, $category]))
            ->assertOk()
            ->assertSee('В этой категории пока нет подкатегорий.');
    }

    public function test_empty_subcategory_shows_empty_state_without_rendering_filters(): void
    {
        $suffix = uniqid();
        $group = Category::create([
            'title' => 'Группа для пустой подкатегории',
            'slug' => 'empty-leaf-group-' . $suffix,
            'is_active' => true,
        ]);
        $category = Category::create([
            'title' => 'Категория для пустой подкатегории',
            'slug' => 'empty-leaf-category-' . $suffix,
            'parent_id' => $group->id,
            'is_active' => true,
        ]);
        $subcategory = Category::create([
            'title' => 'Пустая подкатегория каталога',
            'slug' => 'empty-leaf-' . $suffix,
            'parent_id' => $category->id,
            'is_active' => true,
        ]);

        $this->get(route('catalog.subcategory', [$group, $category, $subcategory]))
            ->assertOk()
            ->assertSee('Пустая подкатегория каталога')
            ->assertSee('Товаров пока нет.')
            ->assertDontSee('filters-form');
    }

    public function test_subcategory_with_sellable_variants_but_no_filter_properties_renders_normally(): void
    {
        $suffix = uniqid();
        $group = Category::create([
            'title' => 'Группа товара без свойств фильтра',
            'slug' => 'no-filter-group-' . $suffix,
            'is_active' => true,
        ]);
        $category = Category::create([
            'title' => 'Категория товара без свойств фильтра',
            'slug' => 'no-filter-category-' . $suffix,
            'parent_id' => $group->id,
            'is_active' => true,
        ]);
        $subcategory = Category::create([
            'title' => 'Подкатегория товара без свойств фильтра',
            'slug' => 'no-filter-subcategory-' . $suffix,
            'parent_id' => $category->id,
            'is_active' => true,
        ]);
        $this->createActiveProductVariant($subcategory, $suffix);

        $this->get(route('catalog.subcategory', [$group, $category, $subcategory]))
            ->assertOk()
            ->assertSee('id="filters-form"', false)
            ->assertSee('step="0.01"', false)
            ->assertDontSee('Товаров пока нет.');
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function createActiveProductVariant(Category $subcategory, string $suffix): array
    {
        $product = Product::create([
            'category_id' => $subcategory->id,
            'title' => 'Активный товар ' . $suffix,
            'slug' => 'active-product-' . $suffix,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'title' => 'Активный вариант ' . $suffix,
            'article' => 'ARTICLE-' . $suffix,
            'slug' => 'active-variant-' . $suffix,
            'price' => 10,
            'stock' => 5,
            'is_active' => true,
        ]);

        return [$product, $variant];
    }
}
