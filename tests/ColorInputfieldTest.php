<?php
declare(strict_types=1);

namespace ProcessWire;

/**
 * Tests for the color fields of the module configuration
 */
final class ColorInputfieldTest extends TestCase
{
    public function testColorPickerOfTheBrowserIsUsedWithoutColorModule(): void
    {
        $this->assertSame('html5', $this->call($this->module, 'getColorInputfieldType'));
    }

    public function testColorModulesAreUsedIfInstalled(): void
    {
        wire('modules')->installed = ['FieldtypeColor', 'InputfieldColor'];
        $this->assertSame('InputfieldColor', $this->call($this->module, 'getColorInputfieldType'));

        wire('modules')->installed = ['FieldtypeColor', 'InputfieldColor', 'FieldtypeColorPicker', 'InputfieldColorPicker'];
        $this->assertSame('InputfieldColorPicker', $this->call($this->module, 'getColorInputfieldType'));
    }

    private function createField(string $name, string $value): Inputfield
    {
        $f = new Inputfield();
        $f->label = 'Color';
        $f->attr('id', $name);
        $f->attr('name', $name);
        $f->attr('type', 'text');
        $f->attr('value', $value);
        return $f;
    }

    public function testOptionalColorField(): void
    {
        $f = $this->createField('input_background_color', '#DDD');
        $this->call($this->module, 'prepareColorInputfield', $f, 'html5', true);

        $this->assertSame('hidden', $f->attr('type'));
        $this->assertSame('#dddddd', $f->attr('value'));
        $this->assertStringContainsString('data-target="input_background_color"', $f->prependedMarkup);
        $this->assertStringContainsString('<input type="color" class="jkip-color-input" value="#dddddd"', $f->prependedMarkup);
        $this->assertStringContainsString('class="jkip-color-hex uk-input" value="#dddddd"', $f->prependedMarkup);
        $this->assertStringContainsString('jkip-color-none', $f->prependedMarkup);
        $this->assertStringNotContainsString(' checked', $f->prependedMarkup);
    }

    public function testEmptyOptionalColorFieldIsChecked(): void
    {
        $f = $this->createField('input_shadow_color', '');
        $this->call($this->module, 'prepareColorInputfield', $f, 'html5', true);
        $this->assertStringContainsString(' checked', $f->prependedMarkup);
    }

    public function testRequiredColorFieldHasNoCheckbox(): void
    {
        $f = $this->createField('input_text_color', '#666666');
        $this->call($this->module, 'prepareColorInputfield', $f, 'html5', false);
        $this->assertStringNotContainsString('jkip-color-none', $f->prependedMarkup);
    }

    public function testOtherColorModulesAreNotChanged(): void
    {
        $f = $this->createField('input_background_color', '#abc');
        $this->call($this->module, 'prepareColorInputfield', $f, 'InputfieldColor', true);
        $this->assertSame('text', $f->attr('type'));
        $this->assertSame('#abc', $f->attr('value'));
        $this->assertSame('', $f->prependedMarkup);
    }
}
