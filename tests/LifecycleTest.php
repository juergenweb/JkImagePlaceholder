<?php
declare(strict_types=1);

namespace ProcessWire;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for install, uninstall, upgrade, the hooks and the upload of fonts
 */
final class LifecycleTest extends TestCase
{
    private const MODULE = 'site/modules/JkImagePlaceholder/';
    private const UPLOADS = 'site/assets/files/JkImagePlaceholder/';

    /** @var string[] files created by a test */
    private array $created = [];

    protected function tearDown(): void
    {
        $css = $this->sitePath(self::MODULE . 'assets/jkimageplaceholderfont.css');
        foreach (array_merge($this->created, [$css]) as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        parent::tearDown();
    }

    public function testInstall(): void
    {
        Modules::$config = [];
        $module = new JkImagePlaceholder();
        $module->___install();

        $config = Modules::$config;
        // default values are stored
        foreach (JkImagePlaceholder::getDefaultData() as $key => $value) {
            $this->assertArrayHasKey($key, $config, "Default value $key is missing");
        }
        $this->assertSame('/sub/' . self::MODULE . 'fonts/fjallaone-regular.ttf', $config['input_font_family']);
        $this->assertSame('none', $config['input_icon_type']);
        // all fonts of the site are found, but not the fonts inside the development folders of the module
        $this->assertContains('Fjallaone-regular.ttf', $config['font_files']);
        $this->assertContains('Testicons.ttf', $config['font_files']);
        // folders and CSS file are created
        $this->assertContains(JKIP_TEST_ROOT . self::UPLOADS . 'images/', wire('files')->createdDirs);
        $this->assertContains(JKIP_TEST_ROOT . self::MODULE . 'assets/', wire('files')->createdDirs);
        $this->assertFileExists($this->sitePath(self::MODULE . 'assets/jkimageplaceholderfont.css'));
    }

    public function testUninstallDeletesOnlyTheGeneratedFiles(): void
    {
        // bug fixed in 1.8.2: the whole assets folder was deleted - including the JavaScript of the module
        $css = $this->sitePath(self::MODULE . 'assets/jkimageplaceholderfont.css');
        file_put_contents($css, '/* test */');
        $js = $this->sitePath(self::MODULE . 'assets/jkimageplaceholder-iconpicker.js');
        $this->assertFileExists($js);

        $this->module->___uninstall();

        $this->assertFileDoesNotExist($css);
        $this->assertFileExists($js);
        // the folder with the uploaded fonts and images is removed, the module folder is not
        $removed = wire('files')->removedDirs;
        $this->assertSame([JKIP_TEST_ROOT . self::UPLOADS], $removed);
    }

    public static function oldConfigProvider(): array
    {
        return [
            'version 1.5.2 (raw POST values, colors without hash)' => [
                [
                    'input_width' => '600',
                    'input_background_color' => 'DDD',
                    'input_text_color' => '666666',
                    'TOKEN123456' => 'abc',
                    'input_submit_refreshFonts_jkimageplaceholder' => 'refresh',
                    'input_module_color_inputfield' => 'InputfieldText',
                ],
                ['input_width' => 600, 'input_background_color' => '#dddddd', 'input_text_color' => '#666666', 'input_icon_type' => 'none'],
            ],
            'version 1.8 (icon without icon type)' => [
                ['input_icon' => 'camera', 'input_icon_size' => '90'],
                ['input_icon' => 'camera', 'input_icon_size' => 90, 'input_icon_type' => 'font'],
            ],
            'version 1.10 (color inputfield setting)' => [
                ['input_icon_type' => 'image', 'input_module_color_inputfield' => 'html5'],
                ['input_icon_type' => 'image'],
            ],
            'invalid values' => [
                ['input_icon_type' => 'video', 'input_shadow_color' => 'not a color'],
                ['input_icon_type' => 'none', 'input_shadow_color' => '#ffffff'],
            ],
        ];
    }

    #[DataProvider('oldConfigProvider')]
    public function testUpgradeFromOlderVersions(array $oldConfig, array $expected): void
    {
        $module = $this->useConfig(array_merge(['input_font_family' => self::TEXT_FONT], $oldConfig));
        $module->___upgrade('1.5.2', '1.11.3');

        $config = Modules::$config;
        foreach ($expected as $key => $value) {
            $this->assertSame($value, $config[$key], "Wrong value for $key");
        }
        foreach (array_keys($config) as $key) {
            $this->assertTrue(
                array_key_exists($key, JkImagePlaceholder::getDefaultData()) || str_starts_with($key, 'input_text__'),
                "Unknown config value $key was not removed"
            );
        }
        $this->assertContains(JKIP_TEST_ROOT . self::UPLOADS . 'images/', wire('files')->createdDirs);
    }

    public function testInitAddsTheHooks(): void
    {
        $this->module->init();
        $hooks = array_map(fn($hook) => $hook[0] . ' ' . $hook[1] . ' ' . $hook[3], TestWire::$hooks);
        $this->assertSame([
            'before InputfieldColorPicker::render removeHashtag',
            'after Inputfield::processInput sanitizeValidateColorField',
            'after Inputfield::processInput validateIconField',
            'after InputfieldFile::fileAdded addFont',
            'before Modules::saveConfig deleteFonts',
            'before ProcessModule::executeEdit iconPickerAjax',
            'before ProcessModule::executeEdit scanProject',
        ], $hooks);
        // the hook methods must exist
        foreach (TestWire::$hooks as $hook) {
            $this->assertTrue(method_exists($this->module, $hook[3]), "Hook method $hook[3] does not exist");
        }
    }

    public function testReadyAddsTheCssFileOnlyInsideTheBackend(): void
    {
        $css = $this->sitePath(self::MODULE . 'assets/jkimageplaceholderfont.css');
        file_put_contents($css, '/* test */');

        TestWire::$api['page'] = new Page('basic-page');
        $this->module->ready();
        $this->assertSame([], wire('config')->styles->items, 'No CSS on the frontend');

        TestWire::$api['page'] = new Page('admin');
        $this->module->ready();
        $this->assertCount(1, wire('config')->styles->items);
        $this->assertStringContainsString('/sub/' . self::MODULE . 'assets/jkimageplaceholderfont.css?v=', wire('config')->styles->items[0]);
    }

    public function testReadyWithoutCssFile(): void
    {
        TestWire::$api['page'] = new Page('admin');
        $this->module->ready();
        $this->assertSame([], wire('config')->styles->items);
    }

    public function testUploadedFontIsAddedToTheFontList(): void
    {
        $font = $this->sitePath(self::UPLOADS . 'uploaded-font.ttf');
        copy($this->sitePath(self::UPLOADS . 'testicons.ttf'), $font);
        $this->created[] = $font;

        // 1) hook after the upload (InputfieldFile::fileAdded)
        $upload = new Inputfield('InputfieldFile');
        $upload->name = 'input_font_upload';
        $this->call($this->module, 'addFont', new HookEvent($upload));
        $fonts = wire('session')->get('addfonts');
        $this->assertSame('Uploaded-font.ttf', $fonts['/sub/' . self::UPLOADS . 'uploaded-font.ttf']);

        // 2) hook before saving the config: the new font list is saved
        $event = new HookEvent(wire('modules'), ['JkImagePlaceholder', Modules::$config]);
        $this->call($this->module, 'deleteFonts', $event);
        $this->assertArrayHasKey('/sub/' . self::UPLOADS . 'uploaded-font.ttf', $event->arguments(1)['font_files']);
        $this->assertNull(wire('session')->get('addfonts'), 'The session value must be removed');
    }

    public function testOtherUploadsAreIgnored(): void
    {
        $upload = new Inputfield('InputfieldFile');
        $upload->name = 'images';
        $this->call($this->module, 'addFont', new HookEvent($upload));
        $this->assertNull(wire('session')->get('addfonts'));
    }

    public function testRemoveHashtagForColorPicker(): void
    {
        wire('input')->getData = ['name' => 'JkImagePlaceholder'];
        $field = new Inputfield('InputfieldColorPicker');
        $field->attr('id+name', 'input_background_color');
        $field->attr('value', '#dddddd');
        $this->module->removeHashtag(new HookEvent($field));
        $this->assertSame('dddddd', $field->value);
        $this->assertSame('dddddd', $field->swatch);
    }

    public function testRemoveHashtagIgnoresOtherModules(): void
    {
        wire('input')->getData = ['name' => 'OtherModule'];
        $field = new Inputfield('InputfieldColorPicker');
        $field->attr('id+name', 'input_background_color');
        $field->attr('value', '#dddddd');
        $this->module->removeHashtag(new HookEvent($field));
        $this->assertSame('#dddddd', $field->value);
    }

    public function testModuleInfo(): void
    {
        $info = JkImagePlaceholder::getModuleInfo();
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $info['version']);
        $this->assertTrue($info['autoload']);
        $this->assertTrue($info['singular']);
        $this->assertStringContainsString('PHP>=8.1', $info['requires']);
    }
}
