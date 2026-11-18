<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Services\MenuTreeService;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class MenuTreeTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_a_tree_reorders_and_reparents_items(): void
    {
        $menu = Menu::factory()->create();
        $a = MenuItem::factory()->create(['menu_id' => $menu->id]);
        $b = MenuItem::factory()->create(['menu_id' => $menu->id]);

        // Reparent b under a, as the drag-and-drop editor would post.
        app(MenuTreeService::class)->save($menu, [
            ['id' => $a->id, 'children' => [
                ['id' => $b->id, 'children' => []],
            ]],
        ]);

        $this->assertNull($a->fresh()->parent_id);
        $this->assertSame($a->id, $b->fresh()->parent_id);
    }

    public function test_saving_a_tree_rejects_items_from_another_menu(): void
    {
        $menu = Menu::factory()->create();
        $otherMenu = Menu::factory()->create();
        $foreignItem = MenuItem::factory()->create(['menu_id' => $otherMenu->id]);

        $this->expectException(\InvalidArgumentException::class);

        app(MenuTreeService::class)->save($menu, [
            ['id' => $foreignItem->id, 'children' => []],
        ]);
    }

    public function test_saving_a_tree_rejects_exceeding_max_depth(): void
    {
        config(['blog.max_menu_depth' => 1]);

        $menu = Menu::factory()->create();
        $a = MenuItem::factory()->create(['menu_id' => $menu->id]);
        $b = MenuItem::factory()->create(['menu_id' => $menu->id]);

        $this->expectException(\InvalidArgumentException::class);

        app(MenuTreeService::class)->save($menu, [
            ['id' => $a->id, 'children' => [
                ['id' => $b->id, 'children' => []],
            ]],
        ]);
    }
}
