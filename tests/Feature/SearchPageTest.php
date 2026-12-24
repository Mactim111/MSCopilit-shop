<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SearchPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_search_page_lists_all_matching_variants_and_group_cards(): void
    {
        [$groupOne, $categoryOne, $subcategoryOne] = $this->createCategoryHierarchy('one');
        [$groupTwo, $categoryTwo, $subcategoryTwo] = $this->createCategoryHierarchy('two');
        $brandOne = $this->createBrand('brand-one');
        $brandTwo = $this->createBrand('brand-two');
        $this->createVariant(
            $this->createProduct($subcategoryOne, $brandOne),
            'UniqueSearch Alpha',
            'unique-search-alpha',
            100
        );
        $this->createVariant(
            $this->createProduct($subcategoryTwo, $brandTwo),
            'UniqueSearch Beta',
            'unique-search-beta',
            200
        );

        $this->get(route('search.results', ['search' => 'uniquesearch']))
            ->assertOk()
            ->assertViewHas('title', 'Найдено в категориях')
            ->assertViewHas('searchVariants', fn ($variants) => $variants->count() === 2)
            ->assertViewHas('groupCards', fn ($groups) => $groups->count() === 2)
            ->assertSee('UniqueSearch Alpha')
            ->assertSee('UniqueSearch Beta');
    }

    public function test_search_page_changes_scope_for_group_category_and_subcategory(): void
    {
        [$group, $category, $subcategory] = $this->createCategoryHierarchy('scope');
        $secondCategory = $this->createCategory($group, 'second-category');
        $secondSubcategory = $this->createCategory($secondCategory, 'second-subcategory');
        $brand = $this->createBrand('scope-brand');
        $this->createVariant(
            $this->createProduct($subcategory, $brand),
            'Scope Search First',
            'scope-search-first',
            100
        );
        $this->createVariant(
            $this->createProduct($secondSubcategory, $brand),
            'Scope Search Second',
            'scope-search-second',
            200
        );

        $this->get(route('search.results', [
            'search' => 'scope search',
            'group' => $group->slug,
        ]))
            ->assertOk()
            ->assertViewHas('title', $group->title)
            ->assertViewHas('searchVariants', fn ($variants) => $variants->count() === 2);

        $this->get(route('search.results', [
            'search' => 'scope search',
            'group' => $group->slug,
            'category' => $category->slug,
        ]))
            ->assertOk()
            ->assertViewHas('title', $category->title)
            ->assertViewHas('searchVariants', fn ($variants) => $variants->count() === 1)
            ->assertSee('Scope Search First')
            ->assertDontSee('Scope Search Second');

        $this->get(route('search.results', [
            'search' => 'scope search',
            'group' => $group->slug,
            'category' => $category->slug,
            'subcategory' => $subcategory->slug,
        ]))
            ->assertOk()
            ->assertViewHas('title', $subcategory->title)
            ->assertViewHas('searchVariants', fn ($variants) => $variants->count() === 1);
    }

    public function test_search_page_applies_price_and_brand_filters(): void
    {
        [$group, $category, $subcategory] = $this->createCategoryHierarchy('filters');
        $brandOne = $this->createBrand('filter-brand-one');
        $brandTwo = $this->createBrand('filter-brand-two');
        $this->createVariant(
            $this->createProduct($subcategory, $brandOne),
            'Filter Search Cheap',
            'filter-search-cheap',
            100
        );
        $this->createVariant(
            $this->createProduct($subcategory, $brandTwo),
            'Filter Search Expensive',
            'filter-search-expensive',
            300
        );

        $this->get(route('search.results', [
            'search' => 'filter search',
            'group' => $group->slug,
            'category' => $category->slug,
            'subcategory' => $subcategory->slug,
            'price_min' => 250,
            'brand' => [$brandTwo->slug],
        ]))
            ->assertOk()
            ->assertViewHas('searchVariants', fn ($variants) =>
                $variants->count() === 1
                && $variants->first()->title === 'Filter Search Expensive'
            );
    }

    public function test_search_page_returns_every_matching_variant_without_pagination(): void
    {
        [, , $subcategory] = $this->createCategoryHierarchy('all');
        $brand = $this->createBrand('all-brand');

        for ($index = 1; $index <= 25; $index++) {
            $this->createVariant(
                $this->createProduct($subcategory, $brand),
                'All Search ' . $index,
                'all-search-' . $index,
                100 + $index
            );
        }

        $this->get(route('search.results', ['search' => 'all search']))
            ->assertOk()
            ->assertViewHas('searchVariants', fn ($variants) => $variants->count() === 25);
    }

    public function test_search_page_shows_fifteen_popular_variants_when_no_results_are_found(): void
    {
        [, , $subcategory] = $this->createCategoryHierarchy('no-results');
        $brand = $this->createBrand('no-results-brand');

        for ($index = 1; $index <= 15; $index++) {
            $this->createVariant(
                $this->createProduct($subcategory, $brand),
                'Popular fallback ' . $index,
                'popular-fallback-' . $index,
                100 + $index
            );
        }

        $this->get(route('search.results', ['search' => 'no-such-query-unique']))
            ->assertOk()
            ->assertViewHas('hasMatches', false)
            ->assertViewHas('popularVariants', fn ($variants) => $variants->count() === 15)
            ->assertSee('Популярные товары');
    }

    public function test_search_page_sorts_variants_by_price(): void
    {
        [, , $subcategory] = $this->createCategoryHierarchy('sort');
        $brand = $this->createBrand('sort-brand');
        $this->createVariant(
            $this->createProduct($subcategory, $brand),
            'Sort Search Expensive',
            'sort-search-expensive',
            300
        );
        $this->createVariant(
            $this->createProduct($subcategory, $brand),
            'Sort Search Cheap',
            'sort-search-cheap',
            100
        );
        $this->createVariant(
            $this->createProduct($subcategory, $brand),
            'Sort Search Medium',
            'sort-search-medium',
            200
        );

        $this->get(route('search.results', [
            'search' => 'sort search',
            'sort' => 'price_asc',
        ]))
            ->assertOk()
            ->assertViewHas('searchVariants', fn ($variants) =>
                $variants->pluck('title')->all() === [
                    'Sort Search Cheap',
                    'Sort Search Medium',
                    'Sort Search Expensive',
                ]
            );
    }

    public function test_search_page_keeps_only_a_local_source_url(): void
    {
        $this->get(route('search.results', [
            'search' => 'apple',
            'from' => 'https://mscopilit-shop/catalog',
        ]))
            ->assertOk()
            ->assertViewHas('searchFrom', 'https://mscopilit-shop/catalog');

        $this->get(route('search.results', [
            'search' => 'apple',
            'from' => 'https://example.com/catalog',
        ]))
            ->assertOk()
            ->assertViewHas('searchFrom', null);
    }

    public function test_empty_search_request_is_rejected_by_the_server(): void
    {
        $this->get(route('search.results', ['search' => '']))
            ->assertRedirect()
            ->assertSessionHasErrors('search');
    }

    private function createCategoryHierarchy(string $suffix): array
    {
        $group = Category::create([
            'title' => 'Group ' . $suffix,
            'slug' => 'group-' . $suffix,
            'is_active' => true,
        ]);
        $category = $this->createCategory($group, 'category-' . $suffix);
        $subcategory = $this->createCategory($category, 'subcategory-' . $suffix);

        return [$group, $category, $subcategory];
    }

    private function createCategory(Category $parent, string $slug): Category
    {
        return Category::create([
            'parent_id' => $parent->id,
            'title' => ucfirst($slug),
            'slug' => $slug,
            'is_active' => true,
        ]);
    }

    private function createBrand(string $slug): Brand
    {
        return Brand::create([
            'title' => ucfirst($slug),
            'slug' => $slug,
        ]);
    }

    private function createProduct(Category $subcategory, Brand $brand): Product
    {
        return Product::create([
            'category_id' => $subcategory->id,
            'brand_id' => $brand->id,
            'title' => 'Product ' . uniqid(),
            'slug' => 'product-' . uniqid(),
            'rating' => 4,
            'reviews_count' => 0,
            'is_active' => true,
        ]);
    }

    private function createVariant(
        Product $product,
        string $title,
        string $slug,
        float $price
    ): ProductVariant {
        return ProductVariant::create([
            'product_id' => $product->id,
            'title' => $title,
            'article' => 'article-' . uniqid(),
            'slug' => $slug . '-' . uniqid(),
            'excerpt' => $title,
            'price' => $price,
            'old_price' => $price + 50,
            'stock' => 10,
            'reserved' => 0,
            'is_active' => true,
            'position' => 1,
        ]);
    }
}
