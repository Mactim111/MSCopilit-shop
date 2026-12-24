<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['required', 'string', 'max:150'],
            'from' => ['nullable', 'string', 'max:2048'],
            'group' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'subcategory' => ['nullable', 'string', 'max:255'],
            'sort' => [
                'nullable',
                'string',
                'in:relevance,popular,price_asc,price_desc,discount,rating,new',
            ],
            'price_min' => ['nullable', 'numeric', 'min:0'],
            'price_max' => ['nullable', 'numeric', 'min:0'],
            'brand' => ['nullable', 'array'],
            'brand.*' => ['string', 'max:100'],
            'submitted' => ['nullable', 'boolean'],
        ];
    }

    public function searchFilters(): array
    {
        $filters = $this->validated();
        unset($filters['search'], $filters['submitted'], $filters['from']);

        $filters['brand'] = array_values(array_filter(
            $filters['brand'] ?? [],
            fn (mixed $slug): bool => is_string($slug) && $slug !== ''
        ));

        return $filters;
    }
}
