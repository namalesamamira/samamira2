<?php

namespace Tests\Unit;

use App\Support\RouteFiles;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Exception\DirectoryNotFoundException;

class RouteFilesTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/route-files-'.bin2hex(random_bytes(8));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_it_groups_root_and_deeply_nested_php_files_in_sorted_order(): void
    {
        foreach ([
            'web/z.php',
            'web/admin/settings.php',
            'web.php',
            'api/users.php',
            'api/v1/items.php',
            'api.php',
            'console/tasks/daily.php',
            'console.php',
            'account/profile.php',
            'apiary.php',
            'console-settings.php',
            'notes.txt',
        ] as $file) {
            $directory = dirname($this->directory.'/'.$file);
            if (! is_dir($directory)) {
                mkdir($directory, 0777, true);
            }
            file_put_contents($this->directory.'/'.$file, '');
        }

        $this->assertSame([
            'web' => $this->paths([
                'account/profile.php',
                'apiary.php',
                'console-settings.php',
                'web.php',
                'web/admin/settings.php',
                'web/z.php',
            ]),
            'api' => $this->paths(['api.php', 'api/users.php', 'api/v1/items.php']),
            'commands' => $this->paths(['console.php', 'console/tasks/daily.php']),
        ], RouteFiles::discover($this->directory));
    }

    public function test_an_empty_directory_has_no_routes(): void
    {
        $this->assertSame(
            ['web' => [], 'api' => [], 'commands' => []],
            RouteFiles::discover($this->directory),
        );
    }

    public function test_a_missing_directory_is_reported_instead_of_silently_skipped(): void
    {
        $this->expectException(DirectoryNotFoundException::class);

        RouteFiles::discover($this->directory.'/missing');
    }

    /**
     * @param  list<string>  $files
     * @return list<string>
     */
    private function paths(array $files): array
    {
        return array_map(fn (string $file): string => $this->directory.'/'.$file, $files);
    }
}
