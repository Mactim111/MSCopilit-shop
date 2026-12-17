<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyOption;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PropertyOptionAdminController extends Controller
{
    public function create(Property $property)
    {
        return view('admin.property-options.create', compact('property'));
    }

    public function store(Request $request, Property $property)
    {
        $data = $request->validate([
            'value' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('property_options', 'slug')->where(fn ($query) =>
                    $query->where('property_id', $property->id)->whereNull('deleted_at')
                ),
            ],
            'numeric_value' => ['nullable', 'numeric'],
            'color_hex' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'excerpt' => ['nullable', 'string'],
        ]);

        $data['slug'] = $this->uniqueSlug(
            $data['slug'] ?? $data['value'],
            $property->id
        );
        $data['property_id'] = $property->id;
        $data['numeric_value'] = $data['numeric_value'] ?? null;

        PropertyOption::create($data);

        return redirect()->route('admin.properties.edit', $property)
            ->with('success', 'Опция свойства создана.');
    }

    public function edit(Property $property, PropertyOption $option)
    {
        abort_unless($option->property_id === $property->id, 404);

        return view('admin.property-options.edit', compact('property', 'option'));
    }

    public function update(Request $request, Property $property, PropertyOption $option)
    {
        abort_unless($option->property_id === $property->id, 404);

        $data = $request->validate([
            'value' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('property_options', 'slug')
                    ->ignore($option->id)
                    ->where(fn ($query) =>
                        $query->where('property_id', $property->id)->whereNull('deleted_at')
                    ),
            ],
            'numeric_value' => ['nullable', 'numeric'],
            'color_hex' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'excerpt' => ['nullable', 'string'],
        ]);

        $data['numeric_value'] = $data['numeric_value'] ?? null;
        $option->update($data);

        return redirect()->route('admin.properties.edit', $property)
            ->with('success', 'Опция свойства сохранена.');
    }

    public function destroy(Property $property, PropertyOption $option)
    {
        abort_unless($option->property_id === $property->id, 404);
        $option->delete();

        return back()->with('success', 'Опция свойства удалена.');
    }

    public function restore(Property $property, int $option)
    {
        $model = PropertyOption::withTrashed()->findOrFail($option);
        abort_unless($model->property_id === $property->id, 404);
        $model->restore();

        return back()->with('success', 'Опция свойства восстановлена.');
    }

    private function uniqueSlug(string $slug, int $propertyId): string
    {
        $baseSlug = Str::slug($slug) ?: 'option';
        $slug = $baseSlug;
        $suffix = 2;

        while (PropertyOption::withTrashed()
            ->where('property_id', $propertyId)
            ->where('slug', $slug)
            ->exists()) {
            $slug = $baseSlug . '-' . $suffix++;
        }

        return $slug;
    }
}
