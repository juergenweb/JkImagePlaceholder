<?php
declare(strict_types=1);

namespace ProcessWire;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the AJAX request of the icon picker (list of all icons of an icon font)
 */
final class IconPickerAjaxTest extends TestCase
{
    private const TEST_ICONS = '/sub/site/assets/files/JkImagePlaceholder/testicons.ttf';

    public function testRequestIsOnlyAnsweredForThisModule(): void
    {
        wire('input')->getData = ['jkip_icons' => '1', 'name' => 'JkImagePlaceholder'];
        $this->assertTrue($this->call($this->module, 'isIconPickerRequest'));

        wire('input')->getData = ['jkip_icons' => '1', 'name' => 'OtherModule'];
        $this->assertFalse($this->call($this->module, 'isIconPickerRequest'));

        wire('input')->getData = ['name' => 'JkImagePlaceholder'];
        $this->assertFalse($this->call($this->module, 'isIconPickerRequest'));
    }

    public function testDataOfFontAwesome(): void
    {
        $data = $this->call($this->module, 'getIconPickerData', '');
        $this->assertSame('', $data['font']);
        $this->assertStringEndsWith('font-awesome/fonts/fontawesome-webfont.ttf', $data['url']);
        $this->assertContains(['camera', 'f030'], $data['icons']);
    }

    public function testDataOfCustomIconFont(): void
    {
        $data = $this->call($this->module, 'getIconPickerData', self::TEST_ICONS);
        $this->assertSame(self::TEST_ICONS, $data['font']);
        $this->assertSame(self::TEST_ICONS, $data['url']);
        $this->assertSame([['camera', 'e001'], ['home', 'e003'], ['user', 'e002']], $data['icons']);
    }

    public static function manipulatedFontProvider(): array
    {
        return [
            'php file of the site' => ['/sub/site/config.php'],
            'path traversal' => ['/sub/site/assets/files/JkImagePlaceholder/../../../config.php'],
            'absolute system path' => ['/etc/passwd'],
            'windows path' => ['C:\\Windows\\win.ini'],
            'font that is not inside the font list' => ['/sub/site/assets/files/JkImagePlaceholder/unknown.ttf'],
            'url' => ['https://example.com/font.ttf'],
        ];
    }

    #[DataProvider('manipulatedFontProvider')]
    public function testOnlyFontsOfTheFontListCanBeRead(string $font): void
    {
        // a manipulated font parameter must not read another file - FontAwesome is used instead
        $data = $this->call($this->module, 'getIconPickerData', $font);
        $this->assertSame('', $data['font']);
        $this->assertStringEndsWith('font-awesome/fonts/fontawesome-webfont.ttf', $data['url']);
    }

    public function testDataCanBeEncodedAsJson(): void
    {
        $json = json_encode($this->call($this->module, 'getIconPickerData', self::TEST_ICONS));
        $this->assertIsString($json);
        $this->assertSame('camera', json_decode($json, true)['icons'][0][0]);
    }
}
