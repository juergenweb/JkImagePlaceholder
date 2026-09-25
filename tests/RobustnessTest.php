<?php
declare(strict_types=1);

namespace ProcessWire;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for unusual values and missing or broken files: a placeholder image must always be rendered
 */
final class RobustnessTest extends TestCase
{
    private const TEMP = 'site/assets/files/robustness-tests/';

    protected function setUp(): void
    {
        parent::setUp();
        @mkdir($this->sitePath(self::TEMP), 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->sitePath(self::TEMP) . '*') ?: [] as $file) {
            unlink($file);
        }
        @rmdir($this->sitePath(self::TEMP));
        parent::tearDown();
    }

    /**
     * Render the image and check that a valid PNG with the expected size was created
     */
    private function renderImage(JkImagePlaceholder $module, int $width = 600, int $height = 400): \GdImage
    {
        $image = $this->toImage($module->render());
        $this->assertSame([$width, $height], [imagesx($image), imagesy($image)]);
        return $image;
    }

    // --- broken and missing files ---

    public function testBrokenImageFileIsRejected(): void
    {
        $file = $this->sitePath(self::TEMP . 'broken.png');
        file_put_contents($file, 'this is not an image');
        $this->expectException(\Exception::class);
        $this->module->setIconImage($file);
    }

    public function testTruncatedImageFromConfigDoesNotBreakRendering(): void
    {
        // valid PNG header (getimagesize() works), but the image data is missing
        $file = $this->sitePath(self::TEMP . 'truncated.png');
        file_put_contents($file, substr((string)file_get_contents($this->sitePath('site/assets/files/JkImagePlaceholder/images/logo-red.png')), 0, 40));
        $module = $this->useConfig(array_merge($this->defaultConfig(), [
            'input_icon_type' => 'image',
            'input_icon_image' => '/sub/' . self::TEMP . 'truncated.png',
        ]));
        $image = $this->renderImage($module->setBackgroundColor('#ffffff')->setShadowColor());
        // the text is still drawn
        $this->assertGreaterThan(100, $this->countColor($image, 0x666666));
    }

    public function testDeletedImageFromConfigDoesNotBreakRendering(): void
    {
        $module = $this->useConfig(array_merge($this->defaultConfig(), [
            'input_icon_type' => 'image',
            'input_icon_image' => '/sub/site/assets/files/JkImagePlaceholder/images/deleted.png',
        ]));
        $this->renderImage($module);
    }

    public function testDeletedTextFontDoesNotBreakRendering(): void
    {
        $module = $this->useConfig(array_merge($this->defaultConfig(), [
            'input_font_family' => '/sub/site/templates/fonts/deleted-font.ttf',
        ]));
        $image = $this->renderImage($module->setBackgroundColor('#ffffff')->setShadowColor());
        // no text, but a valid image with the background color
        $this->assertSame(0, $this->countColor($image, 0x666666));
        $this->assertSame([255, 255, 255, 0], $this->pixel($image, 300, 200));
    }

    public function testTextFontDeletedAfterTheLastScanDoesNotBreakRendering(): void
    {
        // the font is still inside the font list (no new scan), but the file was deleted
        $url = '/sub/' . self::TEMP . 'deleted-after-scan.ttf';
        $module = $this->useConfig(array_merge($this->defaultConfig(), ['input_font_family' => $url]));
        Modules::$config['font_files'][$url] = 'Deleted-after-scan.ttf';
        $module = new JkImagePlaceholder();
        $this->assertArrayHasKey($url, $module->getTextFontFiles());
        $image = $this->renderImage($module->setBackgroundColor('#ffffff')->setShadowColor());
        $this->assertSame(0, $this->countColor($image, 0x666666));
    }

    public function testIconFontAsTextFontIsNotUsed(): void
    {
        // an icon font must not be used for the text (fe after a manual change of the database)
        $module = $this->useConfig(array_merge($this->defaultConfig(), [
            'input_font_family' => '/sub/site/assets/files/JkImagePlaceholder/testicons.ttf',
        ]));
        // a character that exists inside the icon font - it would be visible, if the icon font was used for the text
        $image = $this->renderImage($module->setBackgroundColor('#ffffff')->setShadowColor()->setFontSize(60)->setText("\u{e001}"));
        $this->assertSame(0, $this->countColor($image, 0x666666));
    }

    public function testDeletedIconFontFallsBackToFontAwesome(): void
    {
        $module = $this->useConfig(array_merge($this->defaultConfig(), [
            'input_icon_type' => 'font',
            'input_icon' => 'camera',
            'input_icon_font' => '/sub/site/assets/files/JkImagePlaceholder/deleted-icons.ttf',
            'input_icon_color' => '#ff0000',
        ]));
        $image = $this->renderImage($module->setBackgroundColor('#ffffff')->setShadowColor()->setText());
        // the icon of FontAwesome is drawn
        $this->assertGreaterThan(100, $this->countColor($image, 0xFF0000));
    }

    public function testUnknownIconFromConfigIsIgnored(): void
    {
        $module = $this->useConfig(array_merge($this->defaultConfig(), [
            'input_icon_type' => 'font',
            'input_icon' => 'does-not-exist',
            'input_icon_color' => '#ff0000',
        ]));
        $image = $this->renderImage($module->setBackgroundColor('#ffffff')->setShadowColor());
        $this->assertSame(0, $this->countColor($image, 0xFF0000));
        $this->assertGreaterThan(100, $this->countColor($image, 0x666666), 'The text is still drawn');
    }

    // --- unusual values ---

    public function testInvalidSizesAreIgnored(): void
    {
        $this->module->setWidth(0)->setHeight(-10)->setFontSize(0)->setIconSize(-1);
        $this->assertSame(600, $this->module->getWidth());
        $this->assertSame(400, $this->module->getHeight());
        $this->assertSame(35.0, $this->module->getFontSize());
        $this->assertSame(80, $this->module->getIconSize());
        $this->renderImage($this->module);
    }

    public function testInvalidSizesFromConfigDoNotBreakRendering(): void
    {
        $module = $this->useConfig(array_merge($this->defaultConfig(), ['input_width' => 0, 'input_height' => -5]));
        $image = $this->toImage($module->render());
        $this->assertSame([1, 1], [imagesx($image), imagesy($image)]);
    }

    public function testVerySmallImage(): void
    {
        $this->renderImage($this->module->setWidth(1)->setHeight(1)->setIcon('camera'), 1, 1);
    }

    public function testIconLargerThanTheImage(): void
    {
        $this->renderImage($this->module->setWidth(100)->setHeight(100)->setIcon('camera')->setIconSize(500), 100, 100);
    }

    public function testImageLargerThanTheImage(): void
    {
        $this->renderImage($this->module->setWidth(100)->setHeight(100)
            ->setIconImage($this->sitePath('site/assets/files/JkImagePlaceholder/images/logo-red.png'))->setIconSize(500), 100, 100);
    }

    public function testTextWiderThanTheImage(): void
    {
        $image = $this->renderImage($this->module->setWidth(200)->setHeight(100)->setBackgroundColor('#ffffff')
            ->setShadowColor()->setText(str_repeat('Very long placeholder text ', 10)), 200, 100);
        // the text is cut at the edges of the image
        $this->assertGreaterThan(100, $this->countColor($image, 0x666666));
    }

    public static function textProvider(): array
    {
        return [
            'German umlauts' => ['Kein Bild verfügbar – ÄÖÜ äöü ß'],
            'special characters' => ['<script>&"\' 100 € §$%'],
            'emoji (not inside the font)' => ['No image 📷'],
            'right-to-left text' => ['لا توجد صورة'],
            'only spaces' => ['   '],
            'line break' => ["No\nimage"],
        ];
    }

    #[DataProvider('textProvider')]
    public function testUnusualTexts(string $text): void
    {
        $this->renderImage($this->module->setText($text));
    }

    public function testUmlautsAreDrawn(): void
    {
        $image = $this->renderImage($this->module->setBackgroundColor('#ffffff')->setShadowColor()->setFontSize(60)->setText('ÄÖÜ'));
        $this->assertGreaterThan(100, $this->countColor($image, 0x666666));
    }

    // --- image formats ---

    /**
     * Create a palette image (256 colors) with a transparent background and a black square
     */
    private function createPaletteImage(string $file, string $format): string
    {
        $image = imagecreate(100, 100);
        $transparent = imagecolorallocate($image, 255, 0, 255);
        imagecolortransparent($image, $transparent);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefilledrectangle($image, 25, 25, 74, 74, $black);
        $path = $this->sitePath(self::TEMP . $file);
        $format === 'gif' ? imagegif($image, $path) : imagepng($image, $path);
        return $path;
    }

    public static function paletteFormatProvider(): array
    {
        return [
            'GIF with transparent color' => ['logo.gif', 'gif'],
            '8-bit PNG with transparent color' => ['logo-8bit.png', 'png'],
        ];
    }

    #[DataProvider('paletteFormatProvider')]
    public function testPaletteImagesAreColorizedAndKeepTheirTransparency(string $file, string $format): void
    {
        $path = $this->createPaletteImage($file, $format);
        $image = $this->renderImage($this->module->setBackgroundColor('#ffffff')->setShadowColor()->setText()
            ->setIconImage($path)->setIconImageTint()->setIconColor('#0000ff')->setIconSize(100));
        // the black square is colorized
        $this->assertGreaterThan(300, $this->countColor($image, 0x0000FF));
        $this->assertSame(0, $this->countColor($image, 0x000000));
        // the transparent color of the image is not drawn (no magenta)
        $this->assertSame(0, $this->countColor($image, 0xFF00FF));
        $this->assertSame([255, 255, 255, 0], $this->pixel($image, 255, 155), 'The background is visible around the square');
    }

    public function testImageIconOnTransparentBackground(): void
    {
        $image = $this->renderImage($this->module->setBackgroundColor()->setShadowColor()->setText()
            ->setIconImage($this->sitePath('site/assets/files/JkImagePlaceholder/images/logo-red.png'))->setIconSize(100));
        [, , , $cornerAlpha] = $this->pixel($image, 0, 0);
        [$r, $g, $b, $centerAlpha] = $this->pixel($image, 300, 200);
        $this->assertSame(127, $cornerAlpha, 'The background stays transparent');
        // the image (100 x 100 px) is centered: its transparent corners (outside the circle) stay transparent
        [, , , $iconCornerAlpha] = $this->pixel($image, 252, 152);
        $this->assertSame(127, $iconCornerAlpha, 'The transparent parts of the image stay transparent');
        $this->assertSame([0xE6, 0x3C, 0x3C, 0], [$r, $g, $b, $centerAlpha], 'The image is drawn opaque');
    }
}
