<?php
declare(strict_types=1);

namespace ProcessWire;

/**
 * Tests for deleting uploaded fonts and images inside the module configuration (hook before Modules::saveConfig)
 */
final class DeleteFilesTest extends TestCase
{
    private const FOLDER = 'site/assets/files/JkImagePlaceholder/';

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
     * Create a copy of a fixture file (so the fixtures are not deleted by the tests)
     */
    private function createFile(string $source, string $target): string
    {
        $path = $this->sitePath(self::FOLDER . $target);
        copy($this->sitePath(self::FOLDER . $source), $path);
        $this->created[] = $path;
        return $path;
    }

    /**
     * Run the hook like ProcessModule does when the module config is saved
     */
    private function save(array $data, array $post): array
    {
        wire('input')->postData = $post;
        $event = new HookEvent(wire('modules'), ['JkImagePlaceholder', $data]);
        $this->call($this->module, 'deleteFonts', $event);
        return $event->arguments(1);
    }

    public function testUploadedFontIsDeleted(): void
    {
        $font = $this->createFile('testicons.ttf', 'delete-me.ttf');
        $url = '/sub/' . self::FOLDER . 'delete-me.ttf';
        $data = array_merge(Modules::$config, ['input_delete_font_family' => [$font]]);
        $data['font_files'][$url] = 'Delete-me.ttf';

        $saved = $this->save($data, ['input_delete_font_family' => [$font]]);

        $this->assertFileDoesNotExist($font);
        $this->assertArrayNotHasKey($url, $saved['font_files']);
        $this->assertArrayNotHasKey('input_delete_font_family', $saved, 'The selection must not be stored');
        $this->assertStringContainsString('Delete-me.ttf', implode(' ', wire('session')->messages));
    }

    public function testDefaultTextFontIsNotDeleted(): void
    {
        $font = $this->createFile('testicons.ttf', 'default-font.ttf');
        $data = array_merge(Modules::$config, [
            'input_font_family' => '/sub/' . self::FOLDER . 'default-font.ttf',
            'input_delete_font_family' => [$font],
        ]);
        $this->save($data, ['input_delete_font_family' => [$font]]);
        $this->assertFileExists($font);
        $this->assertCount(1, wire('session')->warnings);
    }

    public function testSelectedIconFontIsNotDeleted(): void
    {
        $font = $this->createFile('testicons.ttf', 'icon-font.ttf');
        $data = array_merge(Modules::$config, [
            'input_icon_font' => '/sub/' . self::FOLDER . 'icon-font.ttf',
            'input_delete_font_family' => [$font],
        ]);
        $this->save($data, ['input_delete_font_family' => [$font]]);
        $this->assertFileExists($font);
    }

    public function testNewDefaultFontSelectedInTheSameRequestIsNotDeleted(): void
    {
        // bug fixed in 1.5.3: the old default font was checked instead of the one that will be saved now
        $font = $this->createFile('testicons.ttf', 'new-default.ttf');
        $data = array_merge(Modules::$config, [
            'input_font_family' => '/sub/' . self::FOLDER . 'new-default.ttf',
            'input_delete_font_family' => [$font],
        ]);
        $this->save($data, ['input_delete_font_family' => [$font]]);
        $this->assertFileExists($font);
    }

    public function testFilesOutsideTheUploadFolderAreNotDeleted(): void
    {
        // only fonts uploaded with this module may be deleted (defense in depth - the checkboxes are validated by ProcessWire too)
        $font = $this->sitePath('site/templates/fonts/copy-of-textfont.ttf');
        copy($this->sitePath('site/templates/fonts/textwithpua.ttf'), $font);
        $this->created[] = $font;
        $data = array_merge(Modules::$config, ['input_delete_font_family' => [$font]]);
        $this->save($data, ['input_delete_font_family' => [$font]]);
        $this->assertFileExists($font);
    }

    public function testUploadedImageIsDeleted(): void
    {
        $image = $this->createFile('images/logo-red.png', 'images/delete-me.png');
        $url = '/sub/' . self::FOLDER . 'images/delete-me.png';
        $saved = $this->save(array_merge(Modules::$config, ['input_delete_icon_image' => [$url]]),
            ['input_delete_icon_image' => [$url]]);
        $this->assertFileDoesNotExist($image);
        $this->assertArrayNotHasKey('input_delete_icon_image', $saved, 'The selection must not be stored');
    }

    public function testSelectedDefaultImageIsNotDeleted(): void
    {
        $image = $this->createFile('images/logo-red.png', 'images/default.png');
        $url = '/sub/' . self::FOLDER . 'images/default.png';
        $this->save(array_merge(Modules::$config, ['input_icon_image' => $url, 'input_delete_icon_image' => [$url]]),
            ['input_delete_icon_image' => [$url]]);
        $this->assertFileExists($image);
    }

    public function testOnlyUploadedImagesCanBeDeleted(): void
    {
        $url = '/sub/site/templates/fonts/textwithpua.ttf';
        $this->save(array_merge(Modules::$config, ['input_delete_icon_image' => [$url]]),
            ['input_delete_icon_image' => [$url]]);
        $this->assertFileExists($this->sitePath('site/templates/fonts/textwithpua.ttf'));
    }

    public function testHookIgnoresOtherModules(): void
    {
        $data = ['input_delete_font_family' => ['x']];
        $event = new HookEvent(wire('modules'), ['OtherModule', $data]);
        $this->call($this->module, 'deleteFonts', $event);
        $this->assertSame($data, $event->arguments(1));
    }
}
