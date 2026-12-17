<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyOption;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PropertyAdminWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_property_pages_render_and_search_works(): void
    {
        Property::create([
            'title' => 'Цвет корпуса',
            'slug' => 'case-color-' . uniqid(),
            'type' => 'checkbox',
            'used_for_filters' => true,
            'position_in_filters' => 1,
            'step' => 1,
            'digits' => 0,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.properties.index', ['search' => 'Цвет']))
            ->assertOk()
            ->assertSee('Цвет корпуса');

        $this->actingAs($this->admin())
            ->get(route('admin.properties.create'))
            ->assertOk()
            ->assertSee('Создать свойство');
    }

    public function test_admin_can_create_edit_and_soft_delete_property(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.properties.store'), [
                'title' => 'Емкость аккумулятора',
                'type' => 'range',
                'used_for_filters' => '1',
                'position_in_filters' => '7',
                'step' => '1',
                'digits' => '0',
            ])
            ->assertRedirect(route('admin.properties.index'))
            ->assertSessionHas('success');

        $property = Property::where('title', 'Емкость аккумулятора')->firstOrFail();
        $this->assertSame('emkost-akkumuliatora', $property->slug);
        $this->assertTrue($property->used_for_filters);

        $this->actingAs($admin)
            ->get(route('admin.properties.edit', $property))
            ->assertOk()
            ->assertSee('Редактировать свойство');

        $this->actingAs($admin)
            ->put(route('admin.properties.update', $property), [
                'title' => 'Ёмкость аккумулятора',
                'type' => 'range',
                'used_for_filters' => '1',
                'position_in_filters' => '8',
                'step' => '10',
                'digits' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $property = $property->fresh();
        $this->assertSame('Ёмкость аккумулятора', $property->title);
        $this->assertSame('emkost-akkumuliatora', $property->slug);
        $this->assertSame(8, $property->position_in_filters);

        $this->delete(route('admin.properties.destroy', $property))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSoftDeleted('properties', ['id' => $property->id]);

        $this->post(route('admin.properties.restore', $property->id))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNull($property->fresh()->deleted_at);
    }

    public function test_admin_can_create_edit_delete_and_restore_property_option(): void
    {
        $property = Property::create([
            'title' => 'Цвет корпуса',
            'slug' => 'case-color-' . uniqid(),
            'type' => 'checkbox',
            'used_for_filters' => true,
            'position_in_filters' => 1,
            'step' => 1,
            'digits' => 0,
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.properties.options.store', $property), [
                'value' => 'Чёрный',
                'slug' => 'chernyy',
                'color_hex' => '#1a1a1a',
            ])
            ->assertRedirect(route('admin.properties.edit', $property))
            ->assertSessionHas('success');

        $option = PropertyOption::where('property_id', $property->id)
            ->where('slug', 'chernyy')
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.properties.options.edit', [$property, $option]))
            ->assertOk()
            ->assertSee('Редактировать опцию свойства');

        $this->actingAs($admin)
            ->put(route('admin.properties.options.update', [$property, $option]), [
                'value' => 'Тёмно-чёрный',
                'slug' => 'temno-chernyy',
                'numeric_value' => null,
                'color_hex' => '#101010',
            ])
            ->assertRedirect(route('admin.properties.edit', $property))
            ->assertSessionHas('success');

        $option = $option->fresh();
        $this->assertSame('Тёмно-чёрный', $option->value);
        $this->assertSame('temno-chernyy', $option->slug);

        $this->actingAs($admin)
            ->delete(route('admin.properties.options.destroy', [$property, $option]))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSoftDeleted('property_options', ['id' => $option->id]);

        $this->actingAs($admin)
            ->post(route('admin.properties.options.restore', [$property, $option->id]))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNull($option->fresh()->deleted_at);
    }

    public function test_property_option_slug_is_unique_inside_property(): void
    {
        $property = Property::create([
            'title' => 'Цвет корпуса',
            'slug' => 'case-color-' . uniqid(),
            'type' => 'checkbox',
            'used_for_filters' => true,
            'position_in_filters' => 1,
            'step' => 1,
            'digits' => 0,
        ]);
        PropertyOption::create([
            'property_id' => $property->id,
            'value' => 'Чёрный',
            'slug' => 'chernyy',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.properties.options.store', $property), [
                'value' => 'Другой чёрный',
                'slug' => 'chernyy',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('slug');
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }
}
