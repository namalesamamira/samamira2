<?php

use App\Support\RouteFiles;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Sentry\Laravel\Integration;

$routeFiles = RouteFiles::discover(__DIR__.'/../routes');

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: $routeFiles['web'],
        api: $routeFiles['api'],
        health: '/up',
    )
    ->withCommands($routeFiles['commands'])
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);
    })->create();

$app->usePublicPath($app->basePath('public_html'));

if ($storagePath = getenv('LARAVEL_STORAGE_PATH')) {
    $app->useStoragePath($storagePath);
}

return $app;
