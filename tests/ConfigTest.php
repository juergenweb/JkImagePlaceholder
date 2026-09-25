<?php
declare(strict_types=1);

namespace ProcessWire;

/**
 * Tests for the module configuration, the setter methods and the reset after rendering
 */
final class ConfigTest extends TestCase
{
    public function testDefaultValuesFromConfig(): void
    {
        $this->assertSame(600, $this->module->getWidth());
        $this->assertSame(400, $this->module->getHeight());
        $this->assertSame('Sorry, no pic', $this->module->getText());
        $this->assertSame('none', $this->module->getIconType());
    }

    public function testNumericStringsFromConfigDoNotBreakRendering(): void
    {
        // bug fixed in 1.5.3: string values (fe stored by the "Update font files" button) caused a TypeError
        $module = $this->useConfig(array_merge($this->defaultConfig(), [
            'input_width' => '300',
            'input_height' => '200',
            'input_x_offset' => '2',
            'input_y_offset' => '-3',
            'input_shadow_color' => '#ffffff',
        ]));
        $image = $this->toImage($module->render());
        $this->assertSame(300, imagesx($image));
        $this->assertSame(200, imagesy($image));
    }

    public function testSettingsAreResetAfterRender(): void
    {
        // bug fixed in 1.5.3: the module is singular - values of setters were taken over by the next image
        $first = $this->toImage($this->module->setWidth(200)->setHeight(100)->setText('First')->render());
        $second = $this->toImage($this->module->render());
        $this->assertSame([200, 100], [imagesx($first), imagesy($first)]);
        $this->assertSame([600, 400], [imagesx($second), imagesy($second)]);
        $this->assertSame('Sorry, no pic', $this->module->getText());
    }

    public function testSettingsAreResetEvenIfRenderingFails(): void
    {
        $this->module->setWidth(123)->setIcon('camera');
        $this->module->resetSettings();
        $this->assertSame(600, $this->module->getWidth());
        $this->assertSame('none', $this->module->getIconType());
    }

    public function testSetTextWithoutValueDisablesText(): void
    {
        $this->module->setText();
        $this->assertNull($this->module->getText());
        $image = $this->toImage($this->module->setBackgroundColor('#ffffff')->setShadowColor()->render());
        $this->assertSame(0, $this->countColor($image, 0x666666));
    }

    public function testConfigValuesDoNotOverwriteInternalProperties(): void
    {
        // bug fixed in 1.5.3: all POST values (fe CSRF token) were stored and assigned to properties
        $module = $this->useConfig(array_merge($this->defaultConfig(), [
            'pathToFonts' => '/somewhere/else/',
            'TOKEN12345' => 'abc',
        ]));
        $this->assertSame(JKIP_TEST_ROOT . 'site/modules/JkImagePlaceholder/fonts/',
            (new \ReflectionProperty($module, 'pathToFonts'))->getValue($module));
    }

    public function testOldConfigWithIconMeansFontIcon(): void
    {
        // configurations before 1.9.0 have no icon type
        $config = $this->defaultConfig();
        unset($config['input_icon_type']);
        $module = $this->useConfig(array_merge($config, ['input_icon' => 'camera']));
        $this->assertSame('font', $module->getIconType());

        unset($config['input_icon']);
        $module = $this->useConfig($config);
        $this->assertSame('none', $module->getIconType());
    }

    public function testUpgradeRemovesUnknownValuesAndSetsIconType(): void
    {
        $config = $this->defaultConfig();
        unset($config['input_icon_type']);
        $config['input_icon'] = 'user';
        $config['TOKEN12345'] = 'abc';
        $config['input_submit_refreshFonts_jkimageplaceholder'] = 'refresh';
        $config['input_module_color_inputfield'] = 'InputfieldText'; // removed in 1.11.0
        $config['input_background_color'] = 'DDD';
        $module = $this->useConfig($config);

        $module->___upgrade('1.5.2', '1.11.0');

        $saved = Modules::$config;
        $this->assertArrayNotHasKey('TOKEN12345', $saved);
        $this->assertArrayNotHasKey('input_submit_refreshFonts_jkimageplaceholder', $saved);
        $this->assertArrayNotHasKey('input_module_color_inputfield', $saved);
        $this->assertSame('font', $saved['input_icon_type']);
        $this->assertSame('#dddddd', $saved['input_background_color']);
        $this->assertIsInt($saved['input_width']);
    }

    public function testIconSpacing(): void
    {
        $this->assertSame(20, $this->module->getIconSpacing());
        $this->assertSame(0, $this->module->setIconSpacing(0)->getIconSpacing());
        // negative values are ignored
        $this->assertSame(0, $this->module->setIconSpacing(-5)->getIconSpacing());
        $this->assertSame(35, $this->module->setIconSpacing(35)->getIconSpacing());
    }

    public function testIconFontGetter(): void
    {
        $this->assertSame('', $this->module->getIconFont(), 'FontAwesome 4.7 of ProcessWire');
        $this->module->setIconFont('testicons');
        $this->assertSame('/sub/site/assets/files/JkImagePlaceholder/testicons.ttf', $this->module->getIconFont());
        $this->assertSame('', $this->module->setIconFont()->getIconFont());
    }

    public function testInvalidIconPositionThrowsException(): void
    {
        $this->expectException(\Exception::class);
        $this->module->setIconPosition('middle');
    }

    public function testInvalidIconTypeThrowsException(): void
    {
        $this->expectException(\Exception::class);
        $this->module->setIconType('picture');
    }
}
