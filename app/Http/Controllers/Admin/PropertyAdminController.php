<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PropertyAdminController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $properties = Property::withTrashed()
            ->withCount('options')
            ->when($search !== '', fn ($query) =>
                $query->where('title', 'like', '%' . $search . '%')
                    ->orWhere('slug', 'like', '%' . $search . '%')
            )
            ->orderBy('position_in_filters')
            ->orderBy('title')
            ->paginate(20)
            ->withQueryString();

        return view('admin.properties.index', compact('properties', 'search'));
    }

    public function create()
    {
        return view('admin.properties.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['checkbox', 'radio', 'range', 'toggle'])],
            'used_for_filters' => ['nullable', 'boolean'],
            'position_in_filters' => ['nullable', 'integer', 'min:0'],
            'step' => ['nullable', 'numeric', 'min:0.0001'],
            'digits' => ['nullable', 'integer', 'min:0', 'max:4'],
            'excerpt' => ['nullable', 'string'],
        ]);

        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['used_for_filters'] = $request->boolean('used_for_filters');
        $data['position_in_filters'] = (int) ($data['position_in_filters'] ?? 0);
        $data['step'] = (float) ($data['step'] ?? 1);
        $data['digits'] = (int) ($data['digits'] ?? 0);

        Property::create($data);

        return redirect()->route('admin.properties.index')
            ->with('success', 'Свойство создано.');
    }

    public function edit(Property $property)
    {
        $property->load(['options' => fn ($query) =>
            $query->withTrashed()->orderBy('value')->orderBy('id')
        ]);

        return view('admin.properties.edit', compact('property'));
    }

    public function update(Request $request, Property $property)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['checkbox', 'radio', 'range', 'toggle'])],
            'used_for_filters' => ['nullable', 'boolean'],
            'position_in_filters' => ['nullable', 'integer', 'min:0'],
            'step' => ['nullable', 'numeric', 'min:0.0001'],
            'digits' => ['nullable', 'integer', 'min:0', 'max:4'],
            'excerpt' => ['nullable', 'string'],
        ]);

        $data['used_for_filters'] = $request->boolean('used_for_filters');
        $data['position_in_filters'] = (int) ($data['position_in_filters'] ?? 0);
        $data['step'] = (float) ($data['step'] ?? 1);
        $data['digits'] = (int) ($data['digits'] ?? 0);

        $property->update($data);

        return redirect()->back()->with('success', 'Изменения сохранены');
    }

    public function destroy(Property $property)
    {
        $property->delete();

        return back()->with('success', 'Свойство удалено.');
    }

    public function restore(int $property)
    {
        $model = Property::withTrashed()->findOrFail($property);
        $model->restore();

        return back()->with('success', 'Свойство восстановлено.');
    }

    private function uniqueSlug(string $title): string
    {
        $baseSlug = Str::slug($title) ?: 'property';
        $slug = $baseSlug;
        $suffix = 2;

        while (Property::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $suffix++;
        }

        return $slug;
    }
}
