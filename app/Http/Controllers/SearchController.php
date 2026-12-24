<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchRequest;
use App\Services\SearchService;
use App\Services\SearchPageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

class SearchController extends Controller
{
    public function index(
        SearchRequest $request,
        SearchPageService $searchPageService,
        SearchService $searchService
    ): View {
        $query = trim((string) ($request->validated()['search'] ?? ''));
        $searchFrom = $this->localSearchFrom($request);

        if ($request->boolean('submitted') && $query !== '') {
            $searchService->recordQuery($query);
        }

        return view('catalog.search-page', array_merge(
            $searchPageService->pageData($query, $request->searchFilters()),
            ['searchFrom' => $searchFrom]
        ));
    }

    public function suggestions(Request $request, SearchService $searchService): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
        ]);

        $payload = $searchService->suggestions((string) ($validated['q'] ?? ''));
        $payload['results_url'] = route('search.results', [
            'search' => $payload['query'],
            'submitted' => 1,
        ]);
        $payload['html'] = view('components.search-product-card', [
            'variants' => $payload['variants'],
            'query' => $payload['query'],
        ])->render();

        return response()->json($payload);
    }

    public function clearHistory(SearchService $searchService): JsonResponse
    {
        $searchService->clearHistory();

        return response()->json(['cleared' => true]);
    }

    private function localSearchFrom(SearchRequest $request): ?string
    {
        $from = trim((string) ($request->validated()['from'] ?? ''));
        if ($from === '') {
            return null;
        }

        $parts = parse_url($from);
        if (!is_array($parts) || !isset($parts['path']) || !str_starts_with($parts['path'], '/')) {
            return null;
        }

        $host = $parts['host'] ?? null;
        if ($host !== null && strcasecmp($host, $request->getHost()) !== 0) {
            return null;
        }

        return $from;
    }
}
