<?php

namespace App\Observers;

use App\Models\Post;
use App\Services\MenuTreeService;

// Only busts cache here; a post's slug may be linked from any menu item.
class PostObserver
{
    public function __construct(private MenuTreeService $menuTree) {}

    public function saved(Post $post): void
    {
        if ($post->wasChanged('slug')) {
            $this->menuTree->bustAllCaches();
        }
    }

    public function deleted(Post $post): void
    {
        $this->menuTree->bustAllCaches();
    }
}
