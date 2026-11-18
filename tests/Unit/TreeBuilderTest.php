<?php

namespace Tests\Unit;

use App\Services\TreeBuilder;
use PHPUnit\Framework\TestCase;

class TreeBuilderTest extends TestCase
{
    public function test_empty_input_builds_an_empty_tree(): void
    {
        $this->assertTrue(TreeBuilder::build(collect())->isEmpty());
    }

    public function test_tree_is_nested_sorted_and_reindexed_without_changing_input(): void
    {
        $items = collect([
            (object) ['id' => 1, 'parent_id' => null, 'sort_order' => 2],
            (object) ['id' => 2, 'parent_id' => 1, 'sort_order' => 1],
            (object) ['id' => 3, 'parent_id' => null, 'sort_order' => 0],
            (object) ['id' => 4, 'parent_id' => 2, 'sort_order' => 0],
        ]);
        $tree = TreeBuilder::build($items);
        $this->assertSame([0, 1], $tree->keys()->all());
        $this->assertSame([3, 1], $tree->pluck('item.id')->all());
        $this->assertSame(2, $tree[1]['children'][0]['item']->id);
        $this->assertSame(4, $tree[1]['children'][0]['children'][0]['item']->id);
        $this->assertCount(4, $items);
    }

    public function test_tree_can_be_built_from_a_specific_parent(): void
    {
        $items = collect([(object) ['id' => 2, 'parent_id' => 1, 'sort_order' => 0]]);
        $this->assertSame(2, TreeBuilder::build($items, 1)[0]['item']->id);
    }
}
