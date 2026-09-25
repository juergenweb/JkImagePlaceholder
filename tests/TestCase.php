<?php
declare(strict_types=1);

namespace ProcessWire;

/**
 * Base class for all tests: creates a fresh module instance with a default configuration
 */
abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected const TEXT_FONT = '/sub/site/modules/JkImagePlaceholder/fonts/fjallaone-regular.ttf';

    /** @var array|null font list of the test site (scanned once) */
    private static ?array $fontFiles = null;

    protected JkImagePlaceholder $module;

    protected function setUp(): void
    {
        TestWire::setup(JKIP_TEST_ROOT);
        Modules::$config = $this->defaultConfig();
        if (self::$fontFiles === null) {
            $module = new JkImagePlaceholder();
            $this->call($module, 'searchAndSave');
            self::$fontFiles = Modules::$config['font_files'];
        }
        Modules::$config['font_files'] = self::$fontFiles;
        $this->module = new JkImagePlaceholder();
    }

    /**
     * Module configuration like after the installation (with a placeholder text)
     */
    protected function defaultConfig(): array
    {
        return array_merge(JkImagePlaceholder::getDefaultData(), [
            'input_font_family' => self::TEXT_FONT,
            'input_text' => 'Sorry, no pic',
        ]);
    }

    /**
     * Replace the module configuration and create a new module instance
     */
    protected function useConfig(array $config): JkImagePlaceholder
    {
        Modules::$config = array_merge($config, ['font_files' => self::$fontFiles]);
        $this->module = new JkImagePlaceholder();
        return $this->module;
    }

    /**
     * Call a protected method of the module
     */
    protected function call(object $object, string $method, mixed ...$args): mixed
    {
        return (new \ReflectionMethod($object, $method))->invoke($object, ...$args);
    }

    /**
     * Create a GD image out of the data uri returned by render()
     */
    protected function toImage(string $dataUri): \GdImage
    {
        $this->assertStringStartsWith('data:image/png;base64,', $dataUri);
        $image = imagecreatefromstring(base64_decode(substr($dataUri, strlen('data:image/png;base64,'))));
        $this->assertInstanceOf(\GdImage::class, $image);
        return $image;
    }

    /**
     * Get the RGBA values of a pixel
     */
    protected function pixel(\GdImage $image, int $x, int $y): array
    {
        $color = imagecolorat($image, $x, $y);
        return [($color >> 16) & 0xFF, ($color >> 8) & 0xFF, $color & 0xFF, ($color >> 24) & 0x7F];
    }

    /**
     * Count the pixels with a specific color (every 2nd pixel is checked)
     */
    protected function countColor(\GdImage $image, int $rgb, ?array $area = null): int
    {
        [$x1, $y1, $x2, $y2] = $area ?? [0, 0, imagesx($image), imagesy($image)];
        $count = 0;
        for ($x = $x1; $x < $x2; $x += 2) {
            for ($y = $y1; $y < $y2; $y += 2) {
                if ((imagecolorat($image, $x, $y) & 0xFFFFFF) === $rgb) {
                    $count++;
                }
            }
        }
        return $count;
    }

    /**
     * Get the bounding box [minX, minY, maxX, maxY] of all pixels with a specific color (null if not found)
     */
    protected function boundingBox(\GdImage $image, int $rgb): ?array
    {
        $box = null;
        for ($x = 0; $x < imagesx($image); $x++) {
            for ($y = 0; $y < imagesy($image); $y++) {
                if ((imagecolorat($image, $x, $y) & 0xFFFFFF) === $rgb) {
                    $box = $box === null ? [$x, $y, $x, $y]
                        : [min($box[0], $x), min($box[1], $y), max($box[2], $x), max($box[3], $y)];
                }
            }
        }
        return $box;
    }

    /**
     * Absolute path of a file inside the test site
     */
    protected function sitePath(string $relative): string
    {
        return JKIP_TEST_ROOT . ltrim($relative, '/');
    }

    /**
     * Url (as stored inside the database) of a font inside the test site
     */
    protected function fontUrl(string $relative): string
    {
        return '/sub/' . ltrim($relative, '/');
    }
}
