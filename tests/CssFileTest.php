<?php
declare(strict_types=1);

namespace ProcessWire;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the CSS file with the font preview of the module configuration
 */
final class CssFileTest extends TestCase
{
    private function cssFile(): string
    {
        return JKIP_TEST_ROOT . 'site/modules/JkImagePlaceholder/assets/jkimageplaceholderfont.css';
    }

    protected function tearDown(): void
    {
        if (is_file($this->cssFile())) {
            unlink($this->cssFile());
        }
        parent::tearDown();
    }

    public static function nameProvider(): array
    {
        return [
            'simple' => ['Lobster-regular.ttf', 'jkfont-lobster-regular'],
            'with spaces' => ['Open Sans.ttf', 'jkfont-open-sans'],
            'special characters' => ['My "Font" (Bold)!.ttf', 'jkfont-my-font-bold'],
            'starting with a digit' => ['3D-Font.ttf', 'jkfont-3d-font'],
            'url' => ['/sub/site/assets/files/JkImagePlaceholder/testicons.ttf', 'jkfont-testicons'],
        ];
    }

    #[DataProvider('nameProvider')]
    public function testCssNameIsValid(string $font, string $expected): void
    {
        $name = $this->call($this->module, 'fontCssName', $font);
        $this->assertSame($expected, $name);
        // valid CSS class name: must not start with a digit, only letters, digits, - and _
        $this->assertMatchesRegularExpression('/^[a-z_][a-z0-9_-]*$/', $name);
    }

    public function testCssFileIsCreated(): void
    {
        $this->call($this->module, 'createCSSFile', [
            '/sub/site/fonts/Open Sans.ttf' => 'Open Sans.ttf',
            '/sub/site/fonts/it"s.ttf' => 'Its.ttf',
            '/sub/site/assets/files/JkImagePlaceholder/testicons.ttf' => 'Testicons.ttf',
        ]);
        $this->assertFileExists($this->cssFile());
        $css = file_get_contents($this->cssFile());

        // font family names and urls are quoted
        $this->assertStringContainsString('@font-face{font-family:"jkfont-open-sans";src:url("/sub/site/fonts/Open Sans.ttf")}', $css);
        $this->assertStringContainsString('.css-jkfont-open-sans{font-family:"jkfont-open-sans"}', $css);
        // a quote inside the url is encoded
        $this->assertStringContainsString('url("/sub/site/fonts/it%22s.ttf")', $css);
        // icon fonts are included (needed for the icon preview)
        $this->assertStringContainsString('.css-jkfont-testicons', $css);
        // balanced braces
        $this->assertSame(substr_count($css, '{'), substr_count($css, '}'));
        $this->assertNotEmpty(wire('session')->messages);
    }

    public function testNoCssFileWithoutFonts(): void
    {
        $this->call($this->module, 'createCSSFile', []);
        $this->assertFileDoesNotExist($this->cssFile());
    }
}
