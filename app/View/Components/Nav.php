<?php

namespace App\View\Components;

use App\Services\MenuTreeService;
use Illuminate\View\Component;
use Illuminate\View\View;

// Thin wrapper: all tree-building/caching lives in MenuTreeService, this just renders it.
class Nav extends Component
{
    public array $tree;

    public function __construct(MenuTreeService $menuTree, public string $handle)
    {
        $this->tree = $menuTree->tree($handle);
    }

    public function render(): View
    {
        return view('components.nav');
    }
}
