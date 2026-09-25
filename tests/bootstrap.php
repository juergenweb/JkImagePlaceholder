<?php
declare(strict_types=1);

/**
 * Bootstrap for the unit tests of JkImagePlaceholder
 *
 * Creates a temporary test site (ProcessWire inside the subdirectory "sub"), copies the fixtures and the fonts
 * of the module into it and loads the ProcessWire replacement and the module.
 */

namespace ProcessWire;

require dirname(__DIR__) . '/vendor/autoload.php';

if (!extension_loaded('gd') || !function_exists('imagettftext')) {
    fwrite(STDERR, "The PHP GD library with FreeType support is required to run the tests.\n");
    exit(1);
}

$moduleRoot = dirname(__DIR__);
// ProcessWire always uses forward slashes inside $config->paths (also on Windows)
$testRoot = rtrim(str_replace('\\', '/', sys_get_temp_dir()), '/') . '/jkimageplaceholder-tests-' . getmypid() . '/sub/';

/**
 * Copy a directory recursively
 */
$copy = function (string $from, string $to) use (&$copy): void {
    if (!is_dir($to)) {
        mkdir($to, 0777, true);
    }
    foreach (new \FilesystemIterator($from, \FilesystemIterator::SKIP_DOTS) as $item) {
        $target = $to . '/' . $item->getFilename();
        if ($item->isDir()) {
            $copy($item->getPathname(), $target);
        } else if (!str_ends_with($item->getFilename(), '.py')) {
            copy($item->getPathname(), $target);
        }
    }
};

// test site: fixtures + fonts of the module
$copy(__DIR__ . '/Fixtures', rtrim($testRoot, '/'));
$copy($moduleRoot . '/fonts', $testRoot . 'site/modules/JkImagePlaceholder/fonts');
$copy($moduleRoot . '/assets', $testRoot . 'site/modules/JkImagePlaceholder/assets');

/**
 * Delete a directory recursively (silently - on Windows font files used by GD stay locked until the end of the process)
 */
$remove = function (string $dir): void {
    if (!is_dir($dir)) {
        return;
    }
    // ignore all warnings (fe "Permission denied" for font files locked by GD on Windows)
    set_error_handler(fn(): bool => true);
    try {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($dir);
    } catch (\Throwable) {
        // the rest will be removed by the next test run
    } finally {
        restore_error_handler();
    }
};

// remove test sites of previous test runs, which could not be deleted completely (locked files on Windows)
$tempDir = rtrim(str_replace('\\', '/', sys_get_temp_dir()), '/');
foreach (glob($tempDir . '/jkimageplaceholder-tests-*', GLOB_ONLYDIR) ?: [] as $oldTestSite) {
    if ($oldTestSite !== dirname(rtrim($testRoot, '/'))) {
        $remove($oldTestSite);
    }
}

// remove the temporary test site at the end
register_shutdown_function(function () use ($testRoot, $remove): void {
    $remove(dirname(rtrim($testRoot, '/')));
});

define('JKIP_TEST_ROOT', $testRoot);

require __DIR__ . '/Stubs/ProcessWire.php';
TestWire::setup($testRoot);
require $moduleRoot . '/JkImagePlaceholder.module';
require __DIR__ . '/TestCase.php';
