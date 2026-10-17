<?php

namespace App\Support;

use Symfony\Component\Finder\Finder;

class RouteFiles
{
    /**
     * @return array{web: list<string>, api: list<string>, commands: list<string>}
     */
    public static function discover(string $directory): array
    {
        $routes = ['web' => [], 'api' => [], 'commands' => []];
        $files = Finder::create()->files()->in($directory)->name('*.php')->sortByName();

        foreach ($files as $file) {
            $relativePath = $file->getRelativePathname();
            $group = match (true) {
                $relativePath === 'api.php', str_starts_with($relativePath, 'api/') => 'api',
                $relativePath === 'console.php', str_starts_with($relativePath, 'console/') => 'commands',
                default => 'web',
            };

            $routes[$group][] = $file->getPathname();
        }

        return $routes;
    }
}
