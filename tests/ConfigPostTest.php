<?php
declare(strict_types=1);

namespace ProcessWire;

/**
 * Tests for saving the module configuration with the button "Update font files" (scanProject())
 * The POST values are taken over without the form processing of ProcessWire, so they must be sanitized by the module.
 */
final class ConfigPostTest extends TestCase
{
    private const TEST_ICONS = '/sub/site/assets/files/JkImagePlaceholder/testicons.ttf';

    private function post(array $values): array
    {
        wire('input')->postData = $values;
        return $this->call($this->module, 'getSanitizedConfigPost');
    }

    public function testIntegerValues(): void
    {
        $data = $this->post([
            'input_width' => '800',
            'input_height' => '0',      // must be at least 1
            'input_font_size' => '-5',  // must be at least 1
            'input_x_offset' => '-3',   // negative offsets are allowed
            'input_icon_spacing' => '-1', // must not be negative
            'input_icon_size' => 'abc',  // not a number -> 0 -> ignored
        ]);
        $this->assertSame(800, $data['input_width']);
        $this->assertSame(-3, $data['input_x_offset']);
        $this->assertArrayNotHasKey('input_height', $data);
        $this->assertArrayNotHasKey('input_font_size', $data);
        $this->assertArrayNotHasKey('input_icon_spacing', $data);
        $this->assertArrayNotHasKey('input_icon_size', $data);
    }

    public function testColorValues(): void
    {
        $data = $this->post([
            'input_background_color' => '',      // optional: no color
            'input_text_color' => 'ABC',
            'input_shadow_color' => 'not a color',
            'input_icon_color' => '#123456',
        ]);
        $this->assertSame('', $data['input_background_color']);
        $this->assertSame('#aabbcc', $data['input_text_color']);
        $this->assertSame('#123456', $data['input_icon_color']);
        $this->assertArrayNotHasKey('input_shadow_color', $data);
        $this->assertCount(1, TestWire::$notices, 'A warning for the invalid color is expected');
    }

    public function testTextColorIsRequired(): void
    {
        $data = $this->post(['input_text_color' => '']);
        $this->assertArrayNotHasKey('input_text_color', $data);
    }

    public function testUnknownValuesAreNotTakenOver(): void
    {
        // bug fixed in 1.5.3: all POST values (fe the CSRF token) were stored inside the module config
        $data = $this->post([
            'TOKEN1234567' => 'abcdef',
            'input_submit_refreshFonts_jkimageplaceholder' => 'refresh',
            'pathToFonts' => '/etc/',
            'input_width' => '500',
        ]);
        $this->assertSame(['input_width' => 500], $data);
    }

    public function testTextValuesAreSanitized(): void
    {
        $data = $this->post([
            'input_text' => '<script>alert(1)</script>No image',
            'input_css_class' => '<b>placeholder</b>',
        ]);
        $this->assertSame('alert(1)No image', $data['input_text']);
        $this->assertSame('placeholder', $data['input_css_class']);
    }

    public function testIconValues(): void
    {
        $data = $this->post([
            'input_icon_type' => 'font',
            'input_icon_position' => 'left',
            'input_icon' => 'camera',
            'input_icon_font' => '',
        ]);
        $this->assertSame('font', $data['input_icon_type']);
        $this->assertSame('left', $data['input_icon_position']);
        $this->assertSame('camera', $data['input_icon']);
        $this->assertSame('', $data['input_icon_font']);
        $this->assertSame(0, $data['input_icon_image_tint'], 'Unchecked checkbox means 0');
    }

    public function testInvalidIconValuesAreIgnored(): void
    {
        $data = $this->post([
            'input_icon_type' => 'video',
            'input_icon_position' => 'middle',
            'input_icon' => 'does-not-exist',
            'input_icon_font' => '/sub/site/assets/files/not-a-font.ttf',
            'input_icon_image' => '/sub/site/config.php',
        ]);
        $this->assertArrayNotHasKey('input_icon_type', $data);
        $this->assertArrayNotHasKey('input_icon_position', $data);
        $this->assertArrayNotHasKey('input_icon', $data);
        $this->assertArrayNotHasKey('input_icon_font', $data);
        $this->assertArrayNotHasKey('input_icon_image', $data);
    }

    public function testIconNameIsCheckedAgainstTheSentIconFont(): void
    {
        // "camera" exists in the test icon font, "picture-o" only in FontAwesome
        $data = $this->post(['input_icon_font' => self::TEST_ICONS, 'input_icon' => 'camera']);
        $this->assertSame('camera', $data['input_icon']);
        $data = $this->post(['input_icon_font' => self::TEST_ICONS, 'input_icon' => 'picture-o']);
        $this->assertArrayNotHasKey('input_icon', $data);
    }

    public function testIconImageMustBeAnUploadedImage(): void
    {
        $data = $this->post([
            'input_icon_type' => 'image',
            'input_icon_image' => '/sub/site/assets/files/JkImagePlaceholder/images/logo-red.png',
            'input_icon_image_tint' => '1',
        ]);
        $this->assertSame('/sub/site/assets/files/JkImagePlaceholder/images/logo-red.png', $data['input_icon_image']);
        $this->assertSame(1, $data['input_icon_image_tint']);
    }

    private function scan(array $post, bool $csrfValid = true): void
    {
        wire('input')->getData = ['name' => 'JkImagePlaceholder'];
        wire('input')->postData = array_merge(['input_submit_refreshFonts_jkimageplaceholder' => 'refresh'], $post);
        wire('session')->CSRF->valid = $csrfValid;
        $this->call($this->module, 'scanProject');
    }

    public function testScanProjectSavesSanitizedValues(): void
    {
        $this->scan([
            'TOKEN1234567' => 'abcdef',
            'input_width' => '321',
            'input_text_color' => 'f00',
            'input_font_family' => self::TEXT_FONT,
        ]);
        $this->assertSame(321, Modules::$config['input_width']);
        $this->assertSame('#ff0000', Modules::$config['input_text_color']);
        $this->assertArrayNotHasKey('TOKEN1234567', Modules::$config);
        $this->assertArrayNotHasKey('input_submit_refreshFonts_jkimageplaceholder', Modules::$config);
    }

    public function testScanProjectValidatesCsrfToken(): void
    {
        // bug fixed in 1.5.3: the scan button saved the config without CSRF protection
        $before = Modules::$config;
        try {
            $this->scan(['input_width' => '321'], false);
            $this->fail('A WireCSRFException was expected');
        } catch (WireCSRFException) {
            $this->assertSame($before, Modules::$config);
        }
    }

    public function testScanProjectOnlyForThisModule(): void
    {
        wire('input')->getData = ['name' => 'OtherModule'];
        wire('input')->postData = ['input_submit_refreshFonts_jkimageplaceholder' => 'refresh', 'input_width' => '321'];
        $this->call($this->module, 'scanProject');
        $this->assertSame(600, Modules::$config['input_width']);
    }

    public function testScanProjectResetsIconFontSelectedAsTextFont(): void
    {
        $this->scan(['input_font_family' => self::TEST_ICONS]);
        $this->assertStringEndsWith('fonts/fjallaone-regular.ttf', Modules::$config['input_font_family']);
    }
}
