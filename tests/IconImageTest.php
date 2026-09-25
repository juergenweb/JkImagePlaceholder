<?php
declare(strict_types=1);

namespace ProcessWire;

/**
 * Tests for images as icon
 */
final class IconImageTest extends TestCase
{
    private const IMAGES = 'site/assets/files/JkImagePlaceholder/images/';

    public function testUploadedImagesAreListed(): void
    {
        $images = $this->module->getIconImages();
        $this->assertSame(['logo-black.png', 'logo-black.webp', 'logo-red.png'], array_values($images));
        // JPG has no transparency and is not supported
        $this->assertNotContains('photo.jpg', $images);
    }

    public function testImageFormats(): void
    {
        $this->module->setIconImage($this->sitePath(self::IMAGES . 'logo-black.png'));
        $this->assertSame('image', $this->module->getIconType());
        $this->module->setIconImage($this->sitePath(self::IMAGES . 'logo-black.webp'));
        $this->assertSame('image', $this->module->getIconType());
    }

    public function testJpgIsNotSupported(): void
    {
        $this->expectException(\Exception::class);
        $this->module->setIconImage($this->sitePath(self::IMAGES . 'photo.jpg'));
    }

    public function testMissingImageThrowsException(): void
    {
        $this->expectException(\Exception::class);
        $this->module->setIconImage('/sub/site/assets/files/does-not-exist.png');
    }

    public function testImageByUrlAndRelativePathAndPageimage(): void
    {
        $expected = $this->sitePath(self::IMAGES . 'logo-red.png');
        $this->assertSame($expected, $this->module->setIconImage('/sub/' . self::IMAGES . 'logo-red.png')->getIconImagePath());
        $this->assertSame($expected, $this->module->setIconImage(self::IMAGES . 'logo-red.png')->getIconImagePath());
        $this->assertSame($expected, $this->module->setIconImage(new Pagefile($expected))->getIconImagePath());
    }

    public function testSetIconImageWithoutValueRemovesIcon(): void
    {
        $this->module->setIconImage($this->sitePath(self::IMAGES . 'logo-red.png'))->setIconImage();
        $this->assertSame('none', $this->module->getIconType());
        $this->assertSame('', $this->module->getIconImagePath());
    }

    public function testImageIsDrawnWithIconSizeAsLongerSide(): void
    {
        // logo-black.png is 200 x 100 px - with an icon size of 100 it is drawn with 100 x 50 px
        $image = $this->toImage($this->module->setBackgroundColor('#ffffff')->setShadowColor()->setText()
            ->setIconImage($this->sitePath(self::IMAGES . 'logo-black.png'))->setIconSize(100)->render());
        $black = [];
        for ($x = 0; $x < 600; $x++) {
            for ($y = 0; $y < 400; $y++) {
                if ((imagecolorat($image, $x, $y) & 0xFFFFFF) === 0) {
                    $black[] = [$x, $y];
                }
            }
        }
        $xs = array_column($black, 0);
        $ys = array_column($black, 1);
        $this->assertEqualsWithDelta(100, max($xs) - min($xs), 12);
        $this->assertEqualsWithDelta(40, max($ys) - min($ys), 6);
        // centered
        $this->assertEqualsWithDelta(300, (max($xs) + min($xs)) / 2, 3);
        $this->assertEqualsWithDelta(200, (max($ys) + min($ys)) / 2, 3);
    }

    public function testImageIsColorized(): void
    {
        $image = $this->toImage($this->module->setBackgroundColor('#ffffff')->setShadowColor()->setText()
            ->setIconImage($this->sitePath(self::IMAGES . 'logo-black.png'))->setIconImageTint()
            ->setIconColor('#0000ff')->setIconSize(200)->render());
        $this->assertGreaterThan(1000, $this->countColor($image, 0x0000FF));
        $this->assertSame(0, $this->countColor($image, 0x000000));
    }

    public function testImageIsNotColorizedByDefault(): void
    {
        $image = $this->toImage($this->module->setBackgroundColor('#ffffff')->setShadowColor()->setText()
            ->setIconImage($this->sitePath(self::IMAGES . 'logo-red.png'))->setIconColor('#0000ff')->setIconSize(100)->render());
        $this->assertSame(0, $this->countColor($image, 0x0000FF));
        $this->assertGreaterThan(500, $this->countColor($image, 0xE63C3C));
    }

    public function testShadowIsCreatedFromTheShapeOfTheImage(): void
    {
        $image = $this->toImage($this->module->setBackgroundColor('#ffffff')->setText()
            ->setIconImage($this->sitePath(self::IMAGES . 'logo-black.png'))->setIconSize(200)
            ->setShadowColor('#00ff00')->setXOffset(5)->setYOffset(5)->render());
        $this->assertGreaterThan(100, $this->countColor($image, 0x00FF00));
    }

    public function testImageFromConfig(): void
    {
        $module = $this->useConfig(array_merge($this->defaultConfig(), [
            'input_icon_type' => 'image',
            'input_icon_image' => '/sub/' . self::IMAGES . 'logo-red.png',
            'input_icon_size' => 100,
        ]));
        $this->assertSame('image', $module->getIconType());
        $image = $this->toImage($module->setBackgroundColor('#ffffff')->setShadowColor()->render());
        $this->assertGreaterThan(500, $this->countColor($image, 0xE63C3C));
    }

    public function testImageIsResetAfterRender(): void
    {
        $this->module->setIconImage($this->sitePath(self::IMAGES . 'logo-red.png'))->render();
        $this->assertSame('none', $this->module->getIconType());
        $this->assertSame('', $this->module->getIconImagePath());
    }
}
