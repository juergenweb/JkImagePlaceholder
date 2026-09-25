<?php
declare(strict_types=1);

namespace ProcessWire;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the handling of hexadecimal colors
 */
final class ColorTest extends TestCase
{
    public static function colorProvider(): array
    {
        return [
            'long syntax' => ['#ff8800', '#ff8800'],
            'uppercase' => ['#FF8800', '#ff8800'],
            'without hash' => ['ff8800', '#ff8800'],
            'shorthand' => ['#f80', '#ff8800'],
            // bug fixed in 1.5.3: #abc was converted to #abcabc
            'shorthand without hash' => ['abc', '#aabbcc'],
            'whitespace' => ['  #ddd ', '#dddddd'],
            'empty' => ['', ''],
            'null' => [null, ''],
            'invalid letters' => ['#xyz', null],
            'wrong length' => ['#ff88', null],
        ];
    }

    #[DataProvider('colorProvider')]
    public function testNormalizeHexColor(?string $input, ?string $expected): void
    {
        $this->assertSame($expected, $this->call($this->module, 'normalizeHexColor', $input));
    }

    public function testInvalidTextColorThrowsException(): void
    {
        $this->expectException(\Exception::class);
        $this->module->setTextColor('not-a-color');
    }

    public function testShorthandTextColorIsUsedForRendering(): void
    {
        // red text on a white background without shadow
        $image = $this->toImage($this->module->setBackgroundColor('#fff')->setShadowColor()
            ->setTextColor('#f00')->setFontSize(60)->render());
        $this->assertGreaterThan(50, $this->countColor($image, 0xFF0000));
    }

    public function testBackgroundColorWithoutValueMeansTransparent(): void
    {
        // bug fixed in 1.5.3: setBackgroundColor() without value caused a TypeError
        $image = $this->toImage($this->module->setBackgroundColor()->render());
        [, , , $alpha] = $this->pixel($image, 0, 0);
        $this->assertSame(127, $alpha);
    }

    public function testBackgroundColorIsUsed(): void
    {
        $image = $this->toImage($this->module->setBackgroundColor('#123456')->render());
        $this->assertSame([0x12, 0x34, 0x56, 0], $this->pixel($image, 1, 1));
    }

    public function testShadowColorWithoutValueDisablesShadow(): void
    {
        // bug fixed in 1.5.3: setShadowColor() without value caused a TypeError
        $withShadow = $this->toImage($this->module->setShadowColor('#00ff00')->setFontSize(60)->render());
        $withoutShadow = $this->toImage($this->module->setShadowColor()->setFontSize(60)->render());
        $this->assertGreaterThan(0, $this->countColor($withShadow, 0x00FF00));
        $this->assertSame(0, $this->countColor($withoutShadow, 0x00FF00));
    }

    public function testShadowColorWithoutHashFromConfig(): void
    {
        // bug fixed in 1.5.3: a shadow color without # (FieldtypeColorPicker) caused a TypeError
        $module = $this->useConfig(array_merge($this->defaultConfig(), ['input_shadow_color' => '00ff00']));
        $image = $this->toImage($module->setFontSize(60)->render());
        $this->assertGreaterThan(0, $this->countColor($image, 0x00FF00));
    }

    public function testIconColorFallsBackToTextColor(): void
    {
        $this->module->setTextColor('#112233');
        $this->assertSame('#112233', $this->module->getIconColor());
        $this->module->setIconColor('#abcdef');
        $this->assertSame('#abcdef', $this->module->getIconColor());
    }
}
