<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\SearchQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class SearchService
{
    public function suggestions(string $query): array
    {
        $query = trim($query);
        $normalizedQuery = $this->normalizeQuery($query);
        $history = $this->history($normalizedQuery);
        $frequent = $this->frequentQueries();

        if ($normalizedQuery === '') {
            return [
                'query' => '',
                'history' => $history,
                'frequent' => $frequent,
                'categories' => [],
                'variants' => $this->popularVariants()->map(fn (ProductVariant $variant) => $this->variantPayload($variant))->values(),
                'has_more' => false,
                'is_search' => false,
            ];
        }

        $matchingVariants = $this->matchingVariants($normalizedQuery, 100);

        return [
            'query' => $query,
            'history' => $history,
            'frequent' => $frequent,
            'categories' => $this->matchingCategories($matchingVariants),
            'variants' => $matchingVariants
                ->take(3)
                ->map(fn (ProductVariant $variant) => $this->variantPayload($variant))
                ->values(),
            'has_more' => $matchingVariants->count() > 3,
            'is_search' => true,
        ];
    }

    public function recordQuery(string $query): void
    {
        $normalizedQuery = $this->normalizeQuery($query);
        if ($normalizedQuery === '') {
            return;
        }

        SearchQuery::create([
            'user_id' => Auth::id(),
            'query' => mb_substr(trim($query), 0, 150),
            'normalized_query' => mb_substr($normalizedQuery, 0, 150),
        ]);
    }

    public function clearHistory(): void
    {
        $userId = Auth::id();
        if ($userId === null) {
            return;
        }

        SearchQuery::query()->where('user_id', $userId)->delete();
    }

    public function normalizeQuery(string $query): string
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($query)) ?? '';

        return mb_strtolower($normalized);
    }

    private function history(string $normalizedQuery): array
    {
        $userId = Auth::id();
        if ($userId === null) {
            return [];
        }

        $baseQuery = SearchQuery::query()->where('user_id', $userId);
        if ($baseQuery->count() < 3) {
            return [];
        }

        $historyQuery = SearchQuery::query()
            ->where('user_id', $userId)
            ->selectRaw('MAX(id) AS id, normalized_query, MAX(query) AS query, MAX(created_at) AS last_searched_at')
            ->groupBy('normalized_query')
            ->orderByDesc('last_searched_at')
            ->orderByDesc('id');

        if ($normalizedQuery !== '') {
            $historyQuery->whereRaw(
                "normalized_query LIKE ? ESCAPE '\\\\'",
                ['%' . $this->escapeLike($normalizedQuery) . '%']
            );
        }

        return $historyQuery
            ->limit(3)
            ->get()
            ->map(fn (SearchQuery $searchQuery) => $this->queryPayload($searchQuery->query))
            ->values()
            ->all();
    }

    private function frequentQueries(): array
    {
        return SearchQuery::query()
            ->selectRaw('normalized_query, MAX(query) AS query, COUNT(*) AS query_count, MAX(created_at) AS last_searched_at')
            ->groupBy('normalized_query')
            ->orderByDesc('query_count')
            ->orderByDesc('last_searched_at')
            ->limit(4)
            ->get()
            ->map(fn (SearchQuery $searchQuery) => $this->queryPayload($searchQuery->query))
            ->all();
    }

    private function queryPayload(string $query): array
    {
        return [
            'query' => $query,
            'url' => route('search.results', ['search' => $query, 'submitted' => 1]),
        ];
    }

    public function matchingVariants(string $normalizedQuery, ?int $limit = null): Collection
    {
        $escapedQuery = $this->escapeLike($normalizedQuery);
        $titlePattern = '%' . $escapedQuery . '%';

        $query = ProductVariant::query()
            ->available()
            ->visibleInCatalog()
            ->with([
                'product.category.parent.parent',
                'product.categories.parent.parent',
                'product.brand',
                'images',
                'labels',
            ])
            ->withFavoriteState()
            ->select('product_variants.*')
            ->selectRaw(
                "CASE
                    WHEN LOWER(product_variants.title) = ? THEN 3
                    WHEN LOWER(product_variants.title) LIKE ? ESCAPE '\\\\' THEN 2
                    WHEN LOWER(product_variants.excerpt) LIKE ? ESCAPE '\\\\' THEN 1
                    ELSE 0
                END AS search_relevance",
                [$normalizedQuery, $titlePattern, $titlePattern]
            )
            ->where(function (Builder $query) use ($titlePattern) {
                $query->whereRaw("LOWER(product_variants.title) LIKE ? ESCAPE '\\\\'", [$titlePattern])
                    ->orWhereRaw("LOWER(product_variants.excerpt) LIKE ? ESCAPE '\\\\'", [$titlePattern]);
            })
            ->orderByDesc('search_relevance');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query
            ->orderBy('product_variants.position')
            ->orderBy('product_variants.id')
            ->get();
    }

    private function matchingCategories(Collection $variants): array
    {
        $categories = [];

        foreach ($variants as $variant) {
            $categoryCandidates = collect([$variant->product->category])
                ->concat($variant->product->categories);

            foreach ($categoryCandidates as $category) {
                if (
                    !$category
                    || !$category->parent
                    || !$category->parent->parent
                    || $category->parent->parent->parent_id !== null
                ) {
                    continue;
                }

                $categoryId = $category->id;
                if (!isset($categories[$categoryId])) {
                    $categories[$categoryId] = [
                        'category' => $category,
                        'match_count' => 0,
                        'relevance' => 0,
                    ];
                }

                $categories[$categoryId]['match_count']++;
                $categories[$categoryId]['relevance'] = max(
                    $categories[$categoryId]['relevance'],
                    (int) ($variant->search_relevance ?? 0)
                );
            }
        }

        usort($categories, function (array $left, array $right): int {
            if ($left['match_count'] !== $right['match_count']) {
                return $right['match_count'] <=> $left['match_count'];
            }

            if ($left['relevance'] !== $right['relevance']) {
                return $right['relevance'] <=> $left['relevance'];
            }

            return strcmp($left['category']->title, $right['category']->title);
        });

        return collect($categories)
            ->take(4)
            ->map(function (array $item): array {
                $category = $item['category'];

                return [
                    'title' => $category->title,
                    'url' => route('catalog.subcategory', [
                        $category->parent->parent->slug,
                        $category->parent->slug,
                        $category->slug,
                    ]),
                ];
            })
            ->values()
            ->all();
    }

    public function popularVariants(int $limit = 3): Collection
    {
        if ($limit <= 0) {
            return collect();
        }

        $soldVariants = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', Order::STATUS_COMPLETED)
            ->whereNotNull('order_items.product_variant_id')
            ->selectRaw('order_items.product_variant_id, SUM(order_items.quantity) AS sold_quantity')
            ->groupBy('order_items.product_variant_id')
            ->orderByDesc('sold_quantity')
            ->limit(3)
            ->get();

        $soldIds = $soldVariants->pluck('product_variant_id')->all();
        $soldMap = $soldVariants->pluck('sold_quantity', 'product_variant_id');

        $variants = ProductVariant::query()
            ->available()
            ->visibleInCatalog()
            ->with(['product', 'images', 'labels'])
            ->withFavoriteState()
            ->whereIn('product_variants.id', $soldIds)
            ->get();

        $variants = $variants->sortBy(fn (ProductVariant $variant) => -((int) ($soldMap[$variant->id] ?? 0)));

        if ($variants->count() < 3) {
            $fallback = ProductVariant::query()
                ->available()
                ->visibleInCatalog()
                ->with(['product', 'images', 'labels'])
                ->withFavoriteState()
                ->whereNotIn('product_variants.id', $soldIds)
                ->orderBy('product_variants.position')
                ->orderBy('product_variants.id')
                ->limit($limit - $variants->count())
                ->get();

            $variants = $variants->concat($fallback);
        }

        return $variants->take($limit)->values();
    }

    private function variantPayload(ProductVariant $variant): array
    {
        return [
            'title' => $variant->title,
            'article' => $variant->article,
            'image' => $variant->mainImage(),
            'rating' => (float) ($variant->product->rating ?? 0),
            'price' => (float) $variant->price,
            'old_price' => (float) $variant->old_price,
            'discount_percent' => $variant->discount_percent,
            'url' => route('catalog.variant', $variant),
            'reviews_url' => route('catalog.variant.reviews', $variant),
        ];
    }

    private function escapeLike(string $query): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
    }
}
