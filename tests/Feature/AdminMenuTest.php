<?php

namespace Tests\Feature;

use App\Models\Menu;
use Tests\BlogTestCase;

class AdminMenuTest extends BlogTestCase
{
    public function test_editor_can_create_a_menu_and_manage_its_items(): void
    {
        $this->signInAs('editor');
        $this->get(route('admin.menus.index'))->assertOk();
        $this->get(route('admin.menus.create'))->assertOk();
        $this->post(route('admin.menus.store'), ['name' => 'Main', 'handle' => 'main'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $menu = Menu::where('handle', 'main')->firstOrFail();
        $this->get(route('admin.menus.edit', $menu))->assertOk()->assertSee('Main');
        $this->post(route('admin.menus.items.store', $menu), ['label' => 'Blog', 'type' => 'page_blog_index'])
            ->assertRedirect(route('admin.menus.edit', $menu));
        $item = $menu->items()->firstOrFail();
        $this->put(route('admin.menus.items.update', [$menu, $item]), [
            'label' => 'Renamed', 'url' => '/blog', 'open_in_new_tab' => true,
        ])->assertRedirect(route('admin.menus.edit', $menu));
        $this->assertSame('Renamed', $item->fresh()->label);
        $this->assertTrue($item->fresh()->open_in_new_tab);
        $this->delete(route('admin.menus.items.destroy', [$menu, $item]))->assertRedirect(route('admin.menus.edit', $menu));
        $this->assertModelMissing($item);
    }

    public function test_menu_and_item_validation_reject_invalid_values(): void
    {
        $this->signInAs();
        $menu = Menu::factory()->create();
        $this->post(route('admin.menus.store'), ['name' => '', 'handle' => $menu->handle])
            ->assertSessionHasErrors(['name', 'handle']);
        $this->post(route('admin.menus.items.store', $menu), ['label' => '', 'type' => 'invalid'])
            ->assertSessionHasErrors(['label', 'type']);
        $this->postJson(route('admin.menus.tree.save', $menu), [])->assertUnprocessable()->assertJsonValidationErrors('nodes');
        $this->assertDatabaseCount('menu_items', 0);
    }

    public function test_tree_endpoint_saves_order_and_parentage(): void
    {
        $this->signInAs();
        $menu = Menu::factory()->create();
        $parent = $menu->items()->create(['label' => 'Parent', 'type' => 'url', 'url' => '/parent']);
        $child = $menu->items()->create(['label' => 'Child', 'type' => 'url', 'url' => '/child']);
        $this->postJson(route('admin.menus.tree.save', $menu), [
            'nodes' => [['id' => $parent->id, 'children' => [['id' => $child->id, 'children' => []]]]],
        ])->assertOk()->assertExactJson(['status' => 'saved']);
        $this->assertSame($parent->id, $child->fresh()->parent_id);
    }

    public function test_menu_management_requires_a_management_role(): void
    {
        $this->get(route('admin.menus.index'))->assertRedirect(route('login'));
        $this->signInAs('api-client');
        $this->post(route('admin.menus.store'), [])->assertForbidden();
    }
}
