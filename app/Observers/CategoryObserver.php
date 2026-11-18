<?php

namespace App\Observers;

use App\Models\Category;
use App\Services\MenuTreeService;

// Only busts cache here; a category's slug may be linked from any menu item.
class CategoryObserver
{
    public function __construct(private MenuTreeService $menuTree) {}

    public function saved(Category $category): void
    {
        if ($category->wasChanged('slug')) {
            $this->menuTree->bustAllCaches();
        }
    }
}
