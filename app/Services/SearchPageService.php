<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

class SearchPageService
{
    public function __construct(private SearchService $searchService)
    {
    }

    public function pageData(string $query, array $filters): array
    {
        $query = trim($query);
        $normalizedQuery = $this->searchService->normalizeQuery($query);
        $matchingVariants = $normalizedQuery === ''
            ? collect()
            : $this->searchService->matchingVariants($normalizedQuery);

        $categoryData = $this->buildCategoryData($matchingVariants, $query);
        $scope = $this->resolveScope($filters, $categoryData);
        $scopeVariants = $this->filterByScope($matchingVariants, $scope);
        $brandData = $this->buildBrandData($scopeVariants);
        $priceRange = $this->priceRange($scopeVariants);
        $filteredVariants = $this->applyFilters($scopeVariants, $filters);
        $sort = (string) ($filters['sort'] ?? 'relevance');
        $searchVariants = $this->sortVariants($filteredVariants, $sort);
        $hasMatches = $searchVariants->isNotEmpty();

        $selectedGroup = $scope['group'];
        $selectedCategory = $scope['category'];
        $selectedSubcategory = $scope['subcategory'];
        $title = 'Найдено в категориях';
        $scopeCount = $matchingVariants->count();

        if ($selectedSubcategory) {
            $title = $selectedSubcategory->title;
            $scopeCount = $scopeVariants->count();
        } elseif ($selectedCategory) {
            $title = $selectedCategory->title;
            $scopeCount = $scopeVariants->count();
        } elseif ($selectedGroup) {
            $title = $selectedGroup->title;
            $scopeCount = $scopeVariants->count();
        }

        $categoryItems = $selectedGroup
            ? $categoryData['categories']->where('group_id', $selectedGroup->id)->values()
            : collect();
        $subcategoryItems = $selectedCategory
            ? $categoryData['subcategories']->where('category_id', $selectedCategory->id)->values()
            : collect();

        $tagUrl = route('search.results', array_filter([
            'search' => $query,
            'sort' => $sort !== 'relevance' ? $sort : null,
            'group' => $selectedSubcategory
                ? $selectedGroup?->slug
                : ($selectedCategory ? $selectedGroup?->slug : null),
            'category' => $selectedSubcategory ? $selectedCategory?->slug : null,
        ]));

        return [
            'query' => $query,
            'title' => $title,
            'scopeCount' => $scopeCount,
            'searchVariants' => $searchVariants,
            'popularVariants' => $hasMatches ? collect() : $this->searchService->popularVariants(15),
            'hasMatches' => $hasMatches,
            'groupCards' => $categoryData['groups'],
            'sidebarGroups' => $categoryData['groups'],
            'sidebarCategories' => $categoryItems,
            'sidebarSubcategories' => $subcategoryItems,
            'selectedGroup' => $selectedGroup,
            'selectedCategory' => $selectedCategory,
            'selectedSubcategory' => $selectedSubcategory,
            'selectedTagUrl' => $tagUrl,
            'selectedTagLabel' => $selectedSubcategory?->title
                ?? $selectedCategory?->title
                ?? $selectedGroup?->title,
            'minPrice' => $priceRange['min'],
            'maxPrice' => $priceRange['max'],
            'brands' => $brandData,
            'activeBrands' => array_values(array_filter($filters['brand'] ?? [])),
            'sort' => $sort,
            'clearFiltersUrl' => route('search.results', array_filter([
                'search' => $query,
                'sort' => $sort !== 'relevance' ? $sort : null,
            ])),
        ];
    }

    private function buildCategoryData(Collection $variants, string $query): array
    {
        $groups = [];
        $categories = [];
        $subcategories = [];

        foreach ($variants as $variant) {
            foreach ($this->categoryPaths($variant) as $path) {
                $group = $path['group'];
                $category = $path['category'];
                $subcategory = $path['subcategory'];

                $groups[$group->id]['category'] ??= $group;
                $groups[$group->id]['variant_ids'][$variant->id] = true;

                $categories[$category->id]['category'] ??= $category;
                $categories[$category->id]['group_id'] = $group->id;
                $categories[$category->id]['variant_ids'][$variant->id] = true;

                $subcategories[$subcategory->id]['category'] ??= $subcategory;
                $subcategories[$subcategory->id]['category_id'] = $category->id;
                $subcategories[$subcategory->id]['variant_ids'][$variant->id] = true;
            }
        }

        $groupItems = collect($groups)
            ->map(fn (array $item): array => [
                'category' => $item['category'],
                'count' => count($item['variant_ids']),
                'url' => route('search.results', [
                    'search' => $query,
                    'group' => $item['category']->slug,
                ]),
            ])
            ->sortBy(fn (array $item): string => $item['category']->title)
            ->values();

        $categoryItems = collect($categories)
            ->map(fn (array $item): array => [
                'category' => $item['category'],
                'group_id' => $item['group_id'],
                'count' => count($item['variant_ids']),
                'url' => route('search.results', [
                    'search' => $query,
                    'group' => $item['category']->parent->slug,
                    'category' => $item['category']->slug,
                ]),
            ])
            ->sortBy(fn (array $item): string => $item['category']->title)
            ->values();

        $subcategoryItems = collect($subcategories)
            ->map(fn (array $item): array => [
                'category' => $item['category'],
                'category_id' => $item['category_id'],
                'count' => count($item['variant_ids']),
                'url' => route('search.results', [
                    'search' => $query,
                    'group' => $item['category']->parent->parent->slug,
                    'category' => $item['category']->parent->slug,
                    'subcategory' => $item['category']->slug,
                ]),
            ])
            ->sortBy(fn (array $item): string => $item['category']->title)
            ->values();

        return [
            'groups' => $groupItems,
            'categories' => $categoryItems,
            'subcategories' => $subcategoryItems,
        ];
    }

    private function categoryPaths(ProductVariant $variant): Collection
    {
        $categories = collect([$variant->product->category])
            ->concat($variant->product->categories)
            ->filter()
            ->unique('id');

        return $categories
            ->map(function (Category $subcategory): ?array {
                if (
                    !$subcategory->isActiveInCatalogPath()
                    || !$subcategory->parent
                    || !$subcategory->parent->parent
                ) {
                    return null;
                }

                $category = $subcategory->parent;
                $group = $category->parent;

                if ($group->parent_id !== null) {
                    return null;
                }

                return [
                    'group' => $group,
                    'category' => $category,
                    'subcategory' => $subcategory,
                ];
            })
            ->filter()
            ->values();
    }

    private function resolveScope(array $filters, array $categoryData): array
    {
        $selectedGroup = $this->findCategory($categoryData['groups'], $filters['group'] ?? null);
        $selectedCategory = $this->findCategory($categoryData['categories'], $filters['category'] ?? null);
        $selectedSubcategory = $this->findCategory(
            $categoryData['subcategories'],
            $filters['subcategory'] ?? null
        );

        if ($selectedCategory && $selectedGroup && $selectedCategory->parent_id !== $selectedGroup->id) {
            $selectedCategory = null;
        }

        if ($selectedSubcategory && $selectedCategory && $selectedSubcategory->parent_id !== $selectedCategory->id) {
            $selectedSubcategory = null;
        }

        if ($selectedSubcategory && !$selectedCategory) {
            $selectedCategory = $categoryData['categories']->first(
                fn (array $item): bool => $item['category']->id === $selectedSubcategory->parent_id
            )['category'] ?? null;
        }

        if ($selectedCategory && !$selectedGroup) {
            $selectedGroup = $categoryData['groups']->first(
                fn (array $item): bool => $item['category']->id === $selectedCategory->parent_id
            )['category'] ?? null;
        }

        return [
            'group' => $selectedGroup,
            'category' => $selectedCategory,
            'subcategory' => $selectedSubcategory,
        ];
    }

    private function findCategory(Collection $items, ?string $slug): ?Category
    {
        if ($slug === null || $slug === '') {
            return null;
        }

        return $items->first(
            fn (array $item): bool => $item['category']->slug === $slug
        )['category'] ?? null;
    }

    private function filterByScope(Collection $variants, array $scope): Collection
    {
        if (!$scope['group'] && !$scope['category'] && !$scope['subcategory']) {
            return $variants;
        }

        return $variants
            ->filter(function (ProductVariant $variant) use ($scope): bool {
                foreach ($this->categoryPaths($variant) as $path) {
                    if ($scope['subcategory']) {
                        if ($path['subcategory']->id === $scope['subcategory']->id) {
                            return true;
                        }

                        continue;
                    }

                    if ($scope['category']) {
                        if ($path['category']->id === $scope['category']->id) {
                            return true;
                        }

                        continue;
                    }

                    if ($scope['group'] && $path['group']->id === $scope['group']->id) {
                        return true;
                    }
                }

                return false;
            })
            ->values();
    }

    private function buildBrandData(Collection $variants): Collection
    {
        $brandCounts = [];

        foreach ($variants as $variant) {
            $brand = $variant->product->brand;
            if (!$brand) {
                continue;
            }

            $brandCounts[$brand->id]['brand'] ??= $brand;
            $brandCounts[$brand->id]['variant_ids'][$variant->id] = true;
        }

        return collect($brandCounts)
            ->map(fn (array $item): array => [
                'brand' => $item['brand'],
                'count' => count($item['variant_ids']),
            ])
            ->sortBy(fn (array $item): string => $item['brand']->title)
            ->values();
    }

    private function priceRange(Collection $variants): array
    {
        if ($variants->isEmpty()) {
            return ['min' => 0, 'max' => 0];
        }

        return [
            'min' => (float) $variants->min('price'),
            'max' => (float) $variants->max('price'),
        ];
    }

    private function applyFilters(Collection $variants, array $filters): Collection
    {
        $priceMin = isset($filters['price_min']) ? (float) $filters['price_min'] : null;
        $priceMax = isset($filters['price_max']) ? (float) $filters['price_max'] : null;
        $activeBrands = array_values(array_filter($filters['brand'] ?? []));

        return $variants
            ->filter(function (ProductVariant $variant) use ($priceMin, $priceMax, $activeBrands): bool {
                if ($priceMin !== null && (float) $variant->price < $priceMin) {
                    return false;
                }
                if ($priceMax !== null && (float) $variant->price > $priceMax) {
                    return false;
                }
                if (
                    $activeBrands !== []
                    && !in_array($variant->product->brand?->slug, $activeBrands, true)
                ) {
                    return false;
                }

                return true;
            })
            ->values();
    }

    private function sortVariants(Collection $variants, string $sort): Collection
    {
        return match ($sort) {
            'price_asc' => $variants->sortBy(fn (ProductVariant $variant): float => (float) $variant->price)->values(),
            'price_desc' => $variants->sortByDesc(fn (ProductVariant $variant): float => (float) $variant->price)->values(),
            'new' => $variants->sortByDesc(fn (ProductVariant $variant) => $variant->created_at)->values(),
            'discount' => $variants->sortByDesc(
                fn (ProductVariant $variant): int => (int) $variant->discount_percent
            )->values(),
            'rating' => $variants->sortByDesc(
                fn (ProductVariant $variant): float => (float) $variant->product->rating
            )->values(),
            'popular' => $this->sortByPopularity($variants),
            default => $variants
                ->sortByDesc(fn (ProductVariant $variant): int => (int) ($variant->search_relevance ?? 0))
                ->sortBy(fn (ProductVariant $variant): int => (int) $variant->position)
                ->values(),
        };
    }

    private function sortByPopularity(Collection $variants): Collection
    {
        if ($variants->isEmpty()) {
            return $variants;
        }

        $salesMap = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', Order::STATUS_COMPLETED)
            ->whereIn('order_items.product_variant_id', $variants->pluck('id'))
            ->selectRaw('order_items.product_variant_id, SUM(order_items.quantity) AS sold_quantity')
            ->groupBy('order_items.product_variant_id')
            ->pluck('sold_quantity', 'product_variant_id');

        return $variants
            ->sortBy(fn (ProductVariant $variant): array => [
                -((int) ($salesMap[$variant->id] ?? 0)),
                (int) $variant->position,
            ])
            ->values();
    }
}
