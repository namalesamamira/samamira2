<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Post;
use App\Observers\CategoryObserver;
use App\Observers\MenuItemObserver;
use App\Observers\PostObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->usePublicPath($this->app->basePath('public_html'));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        MenuItem::observe(MenuItemObserver::class);
        Post::observe(PostObserver::class);
        Category::observe(CategoryObserver::class);

        $this->configureRateLimiting();
    }

    /**
     * Role-aware rate limits for the "api" middleware group.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            $user = $request->user();

            if ($user?->hasRole('admin')) {
                return Limit::perMinute(300)->by($user->id);
            }

            if ($user) {
                return Limit::perMinute(120)->by($user->id);
            }

            return Limit::perMinute(30)->by($request->ip());
        });
    }
}
