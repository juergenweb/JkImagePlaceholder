<?php
declare(strict_types=1);

namespace ProcessWire;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the hooks that validate the fields of the module configuration (Inputfield::processInput)
 */
final class ValidationHookTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        wire('input')->getData = ['name' => 'JkImagePlaceholder'];
    }

    private function field(string $name, string $value): Inputfield
    {
        $f = new Inputfield();
        $f->name = $name;
        $f->value = $value;
        return $f;
    }

    public static function colorProvider(): array
    {
        return [
            // bug fixed in 1.5.3: #abc was stored as #abcabc
            'shorthand' => ['#abc', '#aabbcc', false],
            'without hash' => ['FF8800', '#ff8800', false],
            'long syntax' => ['#123456', '#123456', false],
            'empty (no color)' => ['', '', false],
            'invalid' => ['#12345g', '#12345g', true],
        ];
    }

    #[DataProvider('colorProvider')]
    public function testColorField(string $value, string $expected, bool $error): void
    {
        $f = $this->field('input_background_color', $value);
        $this->module->sanitizeValidateColorField(new HookEvent($f));
        $this->assertSame($expected, $f->value);
        $this->assertSame($error, count($f->errors) > 0);
    }

    public function testColorHookIgnoresOtherFields(): void
    {
        $f = $this->field('title', '#abc');
        $this->module->sanitizeValidateColorField(new HookEvent($f));
        $this->assertSame('#abc', $f->value);
    }

    public function testColorHookIgnoresOtherModules(): void
    {
        wire('input')->getData = ['name' => 'OtherModule'];
        $f = $this->field('input_background_color', 'invalid');
        $this->module->sanitizeValidateColorField(new HookEvent($f));
        $this->assertSame([], $f->errors);
    }

    public function testIconField(): void
    {
        $valid = $this->field('input_icon', 'camera');
        $this->module->validateIconField(new HookEvent($valid));
        $this->assertSame([], $valid->errors);

        $invalid = $this->field('input_icon', 'does-not-exist');
        $this->module->validateIconField(new HookEvent($invalid));
        $this->assertCount(1, $invalid->errors);

        $empty = $this->field('input_icon', '');
        $this->module->validateIconField(new HookEvent($empty));
        $this->assertSame([], $empty->errors);
    }

    public function testIconFieldUsesTheSentIconFont(): void
    {
        // the icon font is changed in the same request: "picture-o" does not exist inside the test icon font
        wire('input')->postData = ['input_icon_font' => '/sub/site/assets/files/JkImagePlaceholder/testicons.ttf'];
        $f = $this->field('input_icon', 'picture-o');
        $this->module->validateIconField(new HookEvent($f));
        $this->assertCount(1, $f->errors);

        $f = $this->field('input_icon', 'camera');
        $this->module->validateIconField(new HookEvent($f));
        $this->assertSame([], $f->errors);
    }
}
