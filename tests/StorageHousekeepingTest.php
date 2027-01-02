<?php

namespace Laravolt\Avatar\Test;

use Composer\Autoload\ClassLoader;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Laravolt\Avatar\HDAvatar;
use PHPUnit\Framework\TestCase;

class StorageHousekeepingTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/avatar-'.bin2hex(random_bytes(6));
        mkdir($this->root.'/avatars/7', 0777, true);

        // illuminate/filesystem is not a dependency, so this writes to a real temporary directory.
        Storage::swap(new class($this->root)
        {
            public function __construct(private string $root) {}

            public function disk($name = null): static
            {
                return $this;
            }

            public function path($path): string
            {
                return $this->root.'/'.$path;
            }

            public function exists($path): bool
            {
                return file_exists($this->path($path));
            }

            public function makeDirectory($path): bool
            {
                return is_dir($this->path($path)) || mkdir($this->path($path), 0777, true);
            }

            public function allFiles($directory): array
            {
                $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->path($directory), \FilesystemIterator::SKIP_DOTS));

                return array_map(fn ($file) => substr($file, strlen($this->root) + 1), array_keys(iterator_to_array($files)));
            }

            public function size($path): int
            {
                clearstatcache();

                return filesize($this->path($path));
            }

            public function lastModified($path): int
            {
                clearstatcache();

                return filemtime($this->path($path));
            }

            public function get($path): string
            {
                return file_get_contents($this->path($path));
            }

            public function delete($path): bool
            {
                return unlink($this->path($path));
            }

            public function url($path): string
            {
                return '/storage/'.$path;
            }
        });
        Cache::swap(new Repository(new ArrayStore));
    }

    protected function tearDown(): void
    {
        array_map('unlink', array_merge(glob($this->root.'/avatars/*.*'), glob($this->root.'/avatars/7/*')));
        rmdir($this->root.'/avatars/7');
        rmdir($this->root.'/avatars');
        rmdir($this->root);
        Storage::clearResolvedInstances();
        Cache::clearResolvedInstances();

        parent::tearDown();
    }

    private function avatar(array $config = []): HDAvatar
    {
        return new HDAvatar($config + ['driver' => 'gd', 'hd' => ['enabled' => false]]);
    }

    private function file(string $name, string $content, int $daysOld = 0): string
    {
        $path = $this->root.'/avatars/'.$name;
        file_put_contents($path, $content);
        touch($path, time() - $daysOld * 86400);

        return $path;
    }

    public function test_cleanup_keeps_files_it_did_not_generate(): void
    {
        $old = $this->file('k3Jd8sLqPz0VbN5xYt7RwQe1UoMiAh2GfCy6TnBv.jpg', 'photo', 40);
        $nested = $this->file('7/Zk8sLqPz0VbN5xYt7RwQe1UoMiAh2GfCy6TnBvXk.jpg', 'photo', 40);
        $big = $this->file('Aa8sLqPz0VbN5xYt7RwQe1UoMiAh2GfCy6TnBvXk.jpg', random_bytes(1200 * 1024));

        $avatar = $this->avatar(['storage' => ['max_storage_mb' => 1]]);
        $avatar->createAndExport('Jane');
        $avatar->performCleanup();
        $avatar->cleanup();

        $this->assertFileExists($old);
        $this->assertFileExists($nested);
        $this->assertFileExists($big);
    }

    public function test_cleanup_still_removes_generated_files(): void
    {
        $old = $this->file('Jane_Doe_0a1b2c3d_2026-01-01.png', 'avatar', 40);
        $big = $this->file('John_Doe_1a1b2c3d_2026-12-31.png', random_bytes(1200 * 1024));
        $small = $this->file('Budi_2a1b2c3d_2026-12-31.png', 'small');

        $cleaned = $this->avatar(['storage' => ['max_storage_mb' => 1]])->performCleanup();

        $this->assertSame(['avatars/'.basename($old)], $cleaned['old_files']);
        $this->assertSame(['avatars/'.basename($big)], $cleaned['large_files']);
        $this->assertFileExists($small);

        $exported = $this->file('0a1b2c3d_thumbnail_1767225600.png', 'avatar', 40);
        $stored = $this->file('Jane_Doe_0a1b2c3d_2026-01-01.png', 'avatar', 40);
        $this->avatar()->cleanup();

        $this->assertFileDoesNotExist($exported);
        $this->assertFileDoesNotExist($stored);
    }

    public function test_cached_files_are_reused_per_avatar_and_removed_when_they_are_old(): void
    {
        $url = fn (array $config): string => (new class($config + ['driver' => 'gd']) extends HDAvatar
        {
            protected function exportTo(string $filepath, string $format, int $quality = 95): string
            {
                file_put_contents(Storage::path($filepath), 'avatar');

                return $filepath;
            }
        })->createHD('jane')->getCachedUrl('jpg');
        $one = $url(['chars' => 1]);

        $this->assertSame($one, $url(['chars' => 1]));
        $this->assertCount(1, glob($this->root.'/avatars/*.jpg'));
        $this->assertCount(4, array_unique([$one, $url(['chars' => 2]), $url(['chars' => 2, 'uppercase' => true]), $url(['chars' => 2, 'rtl' => true])]));

        $photo = $this->file(md5('photo').'_thumb.png', 'photo', 40);
        $new = $this->root.'/'.substr($one, strlen('/storage/'));
        foreach (array_diff(glob($this->root.'/avatars/*.jpg'), [$new]) as $file) {
            touch($file, time() - 40 * 86400);
        }
        $this->avatar()->cleanup();

        $this->assertSame([$new], glob($this->root.'/avatars/*.jpg'));
        $this->assertFileExists($photo);
    }

    public function test_long_names_do_not_stop_a_batch(): void
    {
        $urls = $this->avatar()->batchStoreOptimized(['Ani', str_repeat('a', 255), str_repeat('李', 255), 'Budi']);

        $this->assertCount(4, array_unique($urls));
        $this->assertCount(4, glob($this->root.'/avatars/*.png'));
    }

    public function test_names_that_share_a_long_prefix_get_their_own_file(): void
    {
        $avatar = $this->avatar();
        $name = str_repeat('a', 120);

        $this->assertNotSame($avatar->create($name)->storeOptimized($name), $avatar->storeOptimized($name.'_sprite'));
    }

    public function test_file_names_do_not_contain_an_email_address(): void
    {
        $avatar = $this->avatar(['responsive_sizes' => ['small' => ['width' => 64, 'height' => 64, 'fontSize' => 24]]]);
        $result = $avatar->createAndExport('jane.doe@example.test');
        $urls = [$result['url'], ...array_values($result['responsive_urls'])];

        $this->assertCount(2, array_unique($urls));
        foreach ($urls as $url) {
            $this->assertStringNotContainsStringIgnoringCase('jane', $url);
            $this->assertStringNotContainsStringIgnoringCase('example', $url);
        }
    }

    public function test_an_empty_shape_is_rejected_like_any_unknown_shape(): void
    {
        $autoload = dirname((new \ReflectionClass(ClassLoader::class))->getFileName(), 2).'/autoload.php';
        $code = 'require '.var_export($autoload, true).';'
            .'try { (new Laravolt\Avatar\Avatar)->create("Ani")->setShape("")->toBase64(); }'
            .'catch (InvalidArgumentException $e) { echo "rejected"; }';

        exec(escapeshellarg(PHP_BINARY).' -d memory_limit=64M -d display_errors=1 -d log_errors=0 -r '.escapeshellarg($code).' 2>&1', $output);

        $this->assertSame('rejected', trim(implode("\n", $output)));
    }
}
