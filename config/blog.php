<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Category nesting depth
    |--------------------------------------------------------------------------
    |
    | Root categories are depth 0. A category whose parent is at depth N
    | sits at depth N+1. Any attempt to nest beyond this value is rejected.
    |
    */
    'max_category_depth' => env('BLOG_MAX_CATEGORY_DEPTH', 3),

    /*
    |--------------------------------------------------------------------------
    | Menu nesting depth
    |--------------------------------------------------------------------------
    */
    'max_menu_depth' => env('BLOG_MAX_MENU_DEPTH', 3),

    /*
    |--------------------------------------------------------------------------
    | Posts per page
    |--------------------------------------------------------------------------
    */
    'posts_per_page' => env('BLOG_POSTS_PER_PAGE', 10),

    'editor' => env('BLOG_EDITOR', 'markdown'),

    'image_sizes' => env('BLOG_IMAGE_SIZES', '{"thumb":[120,120],"medium":[420,240],"large":[1100,720]}'),
    'image_rebuild_state' => storage_path('app/blog-image-rebuild.json'),
];
