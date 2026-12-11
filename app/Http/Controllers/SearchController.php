<?php

namespace App\Http\Controllers;

use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function suggestions(Request $request, SearchService $searchService): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
        ]);

        $payload = $searchService->suggestions((string) ($validated['q'] ?? ''));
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
}
