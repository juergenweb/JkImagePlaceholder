<?php
declare(strict_types=1);

namespace ProcessWire;

/**
 * Tests for the output of render()
 */
final class RenderTest extends TestCase
{
    public function testRenderReturnsDataUri(): void
    {
        $image = $this->toImage($this->module->render());
        $this->assertSame([600, 400], [imagesx($image), imagesy($image)]);
    }

    public function testTextIsDrawnInsideSubdirectoryInstallation(): void
    {
        // bug fixed in 1.5.3: fonts were not found if ProcessWire is installed inside a subdirectory
        // (the test site is installed inside the subdirectory "sub")
        $this->assertFileExists($this->module->getFontFamily(true));
        $image = $this->toImage($this->module->setBackgroundColor('#ffffff')->setShadowColor()->setFontSize(60)->render());
        $this->assertGreaterThan(100, $this->countColor($image, 0x666666));
    }

    public function testTextIsCentered(): void
    {
        $image = $this->toImage($this->module->setBackgroundColor('#ffffff')->setShadowColor()->setFontSize(60)->render());
        $left = $this->countColor($image, 0x666666, [0, 0, 300, 400]);
        $right = $this->countColor($image, 0x666666, [300, 0, 600, 400]);
        $this->assertGreaterThan(0.7, $left / $right);
        $this->assertLessThan(1.3, $left / $right);
    }

    public function testImageTag(): void
    {
        $html = $this->module->setWidth(300)->setHeight(200)->setCSSClass('placeholder')->setAltText('No image')->render(true);
        $this->assertMatchesRegularExpression('#^<img class="placeholder" src="data:image/png;base64,[^"]+" width="300" height="200" alt="No image" />$#', $html);
    }

    public function testAltTextAndCssClassAreEscaped(): void
    {
        // bug fixed in 1.5.3: alt text and CSS class were not escaped
        $html = $this->module->setAltText('Tom\'s "image" <b>')->setCSSClass('a" onload="alert(1)')->render(true);
        $this->assertStringContainsString('alt="Tom&#039;s &quot;image&quot; &lt;b&gt;"', $html);
        $this->assertStringContainsString('class="a&quot; onload=&quot;alert(1)"', $html);
        $this->assertStringNotContainsString('onload="', $html);
    }

    public function testWidthAndHeightAttributesHaveNoUnit(): void
    {
        // bug fixed in 1.5.3: width="600px" is not valid HTML
        $html = $this->module->render(true);
        $this->assertStringContainsString('width="600" height="400"', $html);
    }

    public function testSetFontFamily(): void
    {
        $this->module->setFontFamily('Lobster-Regular');
        $this->assertStringEndsWith('fonts/lobster-regular.ttf', $this->module->getFontFamily());
        $this->assertFileExists($this->module->getFontFamily(true));
    }

    public function testUnknownFontFamilyThrowsException(): void
    {
        $this->expectException(\Exception::class);
        $this->module->setFontFamily('does-not-exist');
    }

    public function testFontsInsideDevelopmentFoldersOfTheModuleAreIgnored(): void
    {
        // the test fonts (tests/Fixtures) and Composer packages (vendor) must not be listed inside the module config
        $module = JKIP_TEST_ROOT . 'site/modules/JkImagePlaceholder/';
        $source = $this->sitePath('site/assets/files/JkImagePlaceholder/testicons.ttf');
        foreach (['tests/Fixtures/devfont.ttf', 'vendor/package/vendorfont.ttf'] as $file) {
            @mkdir(dirname($module . $file), 0777, true);
            copy($source, $module . $file);
        }
        try {
            $fonts = array_map('strtolower', $this->call($this->module, 'findAllFontfiles'));
            $this->assertNotContains('devfont.ttf', $fonts);
            $this->assertNotContains('vendorfont.ttf', $fonts);
            $this->assertContains('fjallaone-regular.ttf', $fonts);
        } finally {
            unlink($module . 'tests/Fixtures/devfont.ttf');
            unlink($module . 'vendor/package/vendorfont.ttf');
        }
    }

    public function testSetHeightUsesConfigHeightIfNotSet(): void
    {
        $image = $this->toImage($this->module->setWidth(200)->render());
        $this->assertSame([200, 400], [imagesx($image), imagesy($image)]);
    }
}
