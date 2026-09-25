<?php
declare(strict_types=1);

namespace ProcessWire;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the module configuration form (getModuleConfigInputfields())
 * An error inside the form makes the module configuration unusable - so it is built for all important cases.
 */
final class ConfigFormTest extends TestCase
{
    private const IMAGES = 'site/assets/files/JkImagePlaceholder/images/';

    /** @var string[] files created by a test */
    private array $created = [];

    protected function tearDown(): void
    {
        foreach ($this->created as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        parent::tearDown();
    }

    /**
     * Build the form and return all inputfields with their name as key
     * @return Inputfield[]
     */
    private function buildForm(?JkImagePlaceholder $module = null): array
    {
        $module = $module ?? $this->module;
        $wrapper = $module->getModuleConfigInputfields(new InputfieldWrapper('InputfieldWrapper'));
        $this->assertInstanceOf(InputfieldWrapper::class, $wrapper);
        return $wrapper->getAll();
    }

    public static function iconTypeProvider(): array
    {
        return [
            'no icon' => ['none'],
            'font icon' => ['font'],
            'image icon' => ['image'],
        ];
    }

    #[DataProvider('iconTypeProvider')]
    public function testFormIsBuiltForAllIconTypes(string $type): void
    {
        $module = $this->useConfig(array_merge($this->defaultConfig(), [
            'input_icon_type' => $type,
            'input_icon' => $type === 'font' ? 'camera' : '',
            'input_icon_image' => $type === 'image' ? '/sub/' . self::IMAGES . 'logo-red.png' : '',
        ]));
        $fields = $this->buildForm($module);
        foreach (['input_width', 'input_height', 'input_font_size', 'input_background_color', 'input_text_color',
                     'input_shadow_color', 'input_text', 'input_css_class', 'input_font_family', 'input_font_upload',
                     'input_icon_type', 'input_icon_font', 'input_icon', 'input_icon_position', 'input_icon_size',
                     'input_icon_spacing', 'input_icon_color', 'input_icon_image', 'input_icon_image_tint',
                     'input_icon_image_upload'] as $name) {
            $this->assertArrayHasKey($name, $fields, "Field $name is missing");
        }
        $this->assertSame($type, $fields['input_icon_type']->value);
    }

    public function testFieldsDependOnTheIconType(): void
    {
        $fields = $this->buildForm();
        $this->assertSame('input_icon_type=font', $fields['input_icon']->showIf);
        $this->assertSame('input_icon_type=font', $fields['input_icon']->requiredIf);
        $this->assertSame('input_icon_type=image', $fields['input_icon_image']->showIf);
        $this->assertSame('input_icon_type!=none', $fields['input_icon_size']->showIf);
    }

    public function testColorPickerOfTheBrowserWithoutColorModule(): void
    {
        $fields = $this->buildForm();
        foreach (['input_background_color', 'input_text_color', 'input_shadow_color', 'input_icon_color'] as $name) {
            $this->assertSame('InputfieldText', $fields[$name]->type);
            $this->assertSame('hidden', $fields[$name]->attr('type'));
            $this->assertStringContainsString('type="color"', $fields[$name]->prependedMarkup);
        }
        // the text color is required: no checkbox "No color"
        $this->assertStringNotContainsString('jkip-color-none', $fields['input_text_color']->prependedMarkup);
        $this->assertStringContainsString('jkip-color-none', $fields['input_shadow_color']->prependedMarkup);
    }

    public function testColorModuleIsUsedIfInstalled(): void
    {
        wire('modules')->installed = ['FieldtypeColor', 'InputfieldColor'];
        $fields = $this->buildForm();
        $this->assertSame('InputfieldColor', $fields['input_background_color']->type);
        $this->assertSame('', $fields['input_background_color']->prependedMarkup);
    }

    public function testStoredColorInputfieldOfUninstalledModuleDoesNotBreakTheForm(): void
    {
        // bug fixed in 1.5.3: the config page was not usable anymore, if the selected color module was uninstalled
        $module = $this->useConfig(array_merge($this->defaultConfig(), ['input_module_color_inputfield' => 'InputfieldColorPicker']));
        $fields = $this->buildForm($module);
        $this->assertSame('InputfieldText', $fields['input_background_color']->type);
    }

    public function testOnlyTextFontsCanBeSelectedAsTextFont(): void
    {
        $options = array_map('strtolower', array_keys($this->buildForm()['input_font_family']->options));
        $this->assertContains(strtolower(self::TEXT_FONT), $options);
        foreach ($options as $url) {
            $this->assertStringNotContainsString('testicons', $url);
            $this->assertStringNotContainsString('fontawesome', $url);
        }
    }

    public function testIconFontsCanBeSelectedAsIconFont(): void
    {
        $options = $this->buildForm()['input_icon_font']->options;
        $this->assertArrayHasKey('', $options, 'FontAwesome 4.7 of ProcessWire');
        $this->assertArrayHasKey('/sub/site/assets/files/JkImagePlaceholder/testicons.ttf', $options);
        $this->assertArrayNotHasKey(self::TEXT_FONT, $options);
    }

    public function testSelectedDefaultFontCannotBeDeleted(): void
    {
        $module = $this->useConfig(array_merge($this->defaultConfig(), [
            'input_icon_font' => '/sub/site/assets/files/JkImagePlaceholder/testicons.ttf',
        ]));
        $options = $this->buildForm($module)['input_delete_font_family']->options;
        $selected = JKIP_TEST_ROOT . 'site/assets/files/JkImagePlaceholder/testicons.ttf';
        $this->assertArrayHasKey($selected, $options);
        $this->assertSame('disabled', $options[$selected][1]['disabled'] ?? null);
    }

    public function testImageNamesAreEscaped(): void
    {
        // file name with characters that are allowed on Windows and Linux, but must be escaped inside HTML
        $file = $this->sitePath(self::IMAGES . "logo's & co.png");
        copy($this->sitePath(self::IMAGES . 'logo-red.png'), $file);
        $this->created[] = $file;

        $gallery = $this->buildForm()['input_icon_image']->appendedMarkup;
        $this->assertStringContainsString('logo&#039;s &amp; co.png', $gallery);
        $this->assertStringNotContainsString("logo's & co.png", $gallery);
    }

    public function testIconPickerDataAttributeIsValid(): void
    {
        $markup = $this->buildForm()['input_icon']->appendedMarkup;
        $this->assertMatchesRegularExpression('/data-jkip="([^"]*)"/', $markup);
        preg_match('/data-jkip="([^"]*)"/', $markup, $match);
        $data = json_decode(html_entity_decode($match[1], ENT_QUOTES), true);
        $this->assertIsArray($data);
        $this->assertStringContainsString('name=JkImagePlaceholder&jkip_icons=1', $data['url']);
        $this->assertStringEndsWith('fontawesome-webfont.ttf', $data['fontUrl']);
    }

    public function testIconPreviewIsEscaped(): void
    {
        // the icon character is inserted as text: "<" (U+003C) must not create an HTML tag
        $module = $this->useConfig(array_merge($this->defaultConfig(), ['input_icon_type' => 'font', 'input_icon' => '<']));
        $markup = $this->buildForm($module)['input_icon']->appendedMarkup;
        $this->assertStringContainsString('<div class="jkip-preview" aria-hidden="true">&lt;</div>', $markup);
    }

    public function testJavaScriptIsLoaded(): void
    {
        $this->buildForm();
        $scripts = implode(' ', wire('config')->scripts->items);
        $this->assertStringContainsString('JkImagePlaceholder/assets/jkimageplaceholder-iconpicker.js?v=', $scripts);
    }

    public function testMultiLanguageTextField(): void
    {
        TestWire::$api['languages'] = new Languages();
        wire('modules')->installed = ['LanguageSupport'];
        $module = $this->useConfig(array_merge($this->defaultConfig(), ['input_text__1010' => 'Kein Bild']));
        $field = $this->buildForm($module)['input_text'];
        $this->assertTrue($field->useLanguages);
        $this->assertSame('Sorry, no pic', $field->value);
        $this->assertSame('Kein Bild', $field->settings['value1010']);
    }
}
