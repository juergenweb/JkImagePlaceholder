<?php
declare(strict_types=1);

namespace ProcessWire;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for icon fonts: detection, icon names, icon picker list and rendering
 */
final class IconFontTest extends TestCase
{
    private const TEST_ICONS = 'site/assets/files/JkImagePlaceholder/testicons.ttf';
    private const PACKAGE_ICONS = 'site/templates/iconpackage/webfonts/pkg-solid-900.ttf';
    private const MATERIAL_ICONS = 'site/assets/files/JkImagePlaceholder/materialtest.ttf';
    private const TEXT_WITH_PUA = 'site/templates/fonts/textwithpua.ttf';

    public static function fontProvider(): array
    {
        return [
            'FontAwesome 4.7 (by name)' => ['wire/templates-admin/styles/font-awesome/fonts/fontawesome-webfont.ttf', true],
            'custom icon font (by characters)' => [self::TEST_ICONS, true],
            'icon font inside a package' => [self::PACKAGE_ICONS, true],
            'Material icon font' => [self::MATERIAL_ICONS, true],
            'text font Fjalla One' => ['site/modules/JkImagePlaceholder/fonts/fjallaone-regular.ttf', false],
            'text font Lobster' => ['site/modules/JkImagePlaceholder/fonts/lobster-regular.ttf', false],
            // like DejaVu Sans: some characters inside the Private Use Area, but only a small share
            'text font with private use characters' => [self::TEXT_WITH_PUA, false],
        ];
    }

    #[DataProvider('fontProvider')]
    public function testIconFontDetection(string $font, bool $isIconFont): void
    {
        $this->assertSame($isIconFont, $this->call($this->module, 'isIconFont', $this->sitePath($font)));
    }

    public function testIconFontsAreNotListedAsTextFonts(): void
    {
        $textFonts = array_map('strtolower', $this->module->getTextFontFiles());
        $this->assertContains('fjallaone-regular.ttf', $textFonts);
        $this->assertContains('textwithpua.ttf', $textFonts);
        $this->assertNotContains('testicons.ttf', $textFonts);
        $this->assertNotContains('fontawesome-webfont.ttf', $textFonts);
        $this->assertContains('testicons.ttf', array_map('strtolower', $this->module->getIconFontFiles()));
    }

    public function testIconFontCannotBeUsedAsTextFont(): void
    {
        $this->expectException(\Exception::class);
        $this->module->setFontFamily('testicons');
    }

    public function testFontAwesomeNames(): void
    {
        $names = $this->module->getIconNames('');
        $this->assertSame('f030', $names['camera']);
        $this->assertSame('f030', $names['fa-camera']);
        $this->assertSame('f03e', $names['picture-o']);
        $this->assertSame('f03e', $names['image']);
    }

    public function testNamesFromCssWithContentSyntax(): void
    {
        $names = $this->module->getIconNames($this->fontUrl(self::TEST_ICONS));
        $this->assertSame('e001', $names['camera']);
        $this->assertSame('e001', $names['ti-camera']);
        $this->assertSame('e002', $names['user']);
    }

    public function testNamesFromCssWithCustomPropertySyntaxInsidePackage(): void
    {
        // FontAwesome 6 syntax (--fa: "\f030") and CSS file inside ../css/
        $names = $this->module->getIconNames($this->fontUrl(self::PACKAGE_ICONS));
        $this->assertSame('e101', $names['camera']);
        $this->assertSame('e102', $names['house']);
    }

    public function testNamesFromCodepointsFile(): void
    {
        $names = $this->module->getIconNames($this->fontUrl(self::MATERIAL_ICONS));
        $this->assertSame(['photo_camera' => 'e201', 'person' => 'e202'], $names);
    }

    public function testCssOfAnotherFontInsideTheSameFolderIsNotUsed(): void
    {
        // bug fixed in 1.8.0: testicons.css must not be used for materialtest.ttf (same folder)
        $names = $this->module->getIconNames($this->fontUrl(self::MATERIAL_ICONS));
        $this->assertArrayNotHasKey('ti-camera', $names);
    }

    public function testIconListContainsOnlyIconsOfTheFont(): void
    {
        $list = $this->module->getIconList($this->fontUrl(self::TEST_ICONS));
        $names = array_column($list, 0);
        $this->assertSame(['camera', 'home', 'user'], $names);
        // .ti-missing::before is inside the CSS file, but not inside the font
        $this->assertNotContains('missing', $names);
    }

    public function testIconListWithoutNamesContainsAllPrivateUseCharacters(): void
    {
        $list = $this->module->getIconList($this->fontUrl('site/templates/fonts/textwithpua.ttf'));
        $this->assertCount(100, $list);
        $this->assertSame(['e000', 'e000'], $list[0]);
    }

    public static function iconProvider(): array
    {
        return [
            'name' => ['camera', "\u{f030}"],
            'name with prefix' => ['fa-camera', "\u{f030}"],
            'name that is a valid hex value' => ['feed', "\u{f09e}"],
            'plain unicode' => ['f007', "\u{f007}"],
            'unicode with backslash' => ['\\f007', "\u{f007}"],
            'unicode with U+' => ['U+F007', "\u{f007}"],
            'html entity' => ['&#xf007;', "\u{f007}"],
            'character' => ["\u{f007}", "\u{f007}"],
            'unknown name' => ['does-not-exist', null],
        ];
    }

    #[DataProvider('iconProvider')]
    public function testResolveIcon(string $icon, ?string $expected): void
    {
        $this->assertSame($expected, $this->call($this->module, 'resolveIcon', $icon, ''));
    }

    public function testUnknownIconThrowsException(): void
    {
        $this->expectException(\Exception::class);
        $this->module->setIcon('does-not-exist');
    }

    public function testSetIconSwitchesIconType(): void
    {
        $this->assertSame('font', $this->module->setIcon('camera')->getIconType());
        $this->assertSame('none', $this->module->setIcon()->getIconType());
    }

    public function testFontIconIsDrawnAboveText(): void
    {
        $image = $this->toImage($this->module->setBackgroundColor('#ffffff')->setShadowColor()
            ->setIcon('camera')->setIconColor('#ff0000')->setIconSize(80)->setIconPosition('top')->render());
        $icon = $this->boundingBox($image, 0xFF0000);
        $text = $this->boundingBox($image, 0x666666);
        $this->assertNotNull($icon);
        $this->assertNotNull($text);
        $this->assertLessThan($text[1], $icon[3], 'The icon must be above the text');
        // icon and text are centered horizontally
        // (imagettfbbox() of GD includes the right side bearing of a glyph, so the drawing can be shifted
        // to the left by half of it - the glyphs of the test font have a large side bearing of about 10 px)
        $this->assertEqualsWithDelta(300, ($icon[0] + $icon[2]) / 2, 6);
        $this->assertEqualsWithDelta(300, ($text[0] + $text[2]) / 2, 6);
    }

    public function testFontIconIsDrawnBelowText(): void
    {
        $image = $this->toImage($this->module->setBackgroundColor('#ffffff')->setShadowColor()
            ->setIcon('camera')->setIconColor('#ff0000')->setIconSize(80)->setIconPosition('bottom')->render());
        $icon = $this->boundingBox($image, 0xFF0000);
        $text = $this->boundingBox($image, 0x666666);
        $this->assertGreaterThan($text[3], $icon[1], 'The icon must be below the text');
    }

    public function testFontIconIsDrawnLeftOfText(): void
    {
        $image = $this->toImage($this->module->setBackgroundColor('#ffffff')->setShadowColor()
            ->setIcon('camera')->setIconColor('#ff0000')->setIconSize(60)->setIconPosition('left')->render());
        $icon = $this->boundingBox($image, 0xFF0000);
        $text = $this->boundingBox($image, 0x666666);
        $this->assertLessThan($text[0], $icon[2], 'The icon must be left of the text');
    }

    public function testFontIconIsDrawnRightOfText(): void
    {
        $image = $this->toImage($this->module->setBackgroundColor('#ffffff')->setShadowColor()
            ->setIcon('camera')->setIconColor('#ff0000')->setIconSize(60)->setIconPosition('right')->render());
        $icon = $this->boundingBox($image, 0xFF0000);
        $text = $this->boundingBox($image, 0x666666);
        $this->assertGreaterThan($text[2], $icon[0], 'The icon must be right of the text');
    }

    public function testCustomIconFontWithName(): void
    {
        $image = $this->toImage($this->module->setBackgroundColor('#ffffff')->setShadowColor()->setText()
            ->setIconFont('testicons')->setIcon('camera')->setIconColor('#0000ff')->setIconSize(100)->render());
        $this->assertGreaterThan(500, $this->countColor($image, 0x0000FF));
    }
}
