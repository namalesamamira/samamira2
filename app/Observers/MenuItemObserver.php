<?php

namespace App\Observers;

use App\Models\MenuItem;
use App\Services\MenuTreeService;

// Only busts cache here; tree-building/resolving logic stays in MenuTreeService.
class MenuItemObserver
{
    public function __construct(private MenuTreeService $menuTree) {}

    public function saved(MenuItem $menuItem): void
    {
        $this->menuTree->bustCache($menuItem->menu->handle);
    }

    public function deleted(MenuItem $menuItem): void
    {
        $this->menuTree->bustCache($menuItem->menu->handle);
    }
}
