<?php
declare(strict_types=1);

namespace ProcessWire;

/**
 * Tests for multi-language sites (placeholder text in the language of the user)
 */
final class MultiLanguageTest extends TestCase
{
    private const GERMAN = 1010;

    protected function setUp(): void
    {
        parent::setUp();
        TestWire::$api['languages'] = new Languages();
        wire('modules')->installed = ['LanguageSupport'];
        $this->useLanguage(self::GERMAN);
        $this->useConfig(array_merge($this->defaultConfig(), [
            'input_text__' . self::GERMAN => 'Kein Bild vorhanden',
        ]));
    }

    private function useLanguage(int $id): void
    {
        TestWire::$api['user'] = new User(wire('languages')->get($id));
    }

    public function testTextInLanguageOfTheUser(): void
    {
        $this->assertSame('Kein Bild vorhanden', $this->module->getText());
    }

    public function testTextInDefaultLanguage(): void
    {
        $this->useLanguage(1);
        $this->assertSame('Sorry, no pic', $this->module->getText());
    }

    public function testFallbackToDefaultLanguageIfNoTranslationExists(): void
    {
        // bug fixed in 1.5.3: an empty translation resulted in an image without text
        $module = $this->useConfig(array_merge($this->defaultConfig(), ['input_text__' . self::GERMAN => '']));
        $this->assertSame('Sorry, no pic', $module->getText());
    }

    public function testSetTextIsUsedInAllLanguages(): void
    {
        // bug fixed in 1.5.3: setText() was ignored for non-default languages
        $this->assertSame('Mein Text', $this->module->setText('Mein Text')->getText());
    }

    public function testSetTextWithoutValueDisablesTextInAllLanguages(): void
    {
        $this->assertNull($this->module->setText()->getText());
    }

    public function testTranslationIsUsedAgainAfterRender(): void
    {
        $this->module->setText('Only once')->render();
        $this->assertSame('Kein Bild vorhanden', $this->module->getText());
    }

    public function testTranslationIsTakenOverFromPost(): void
    {
        wire('input')->postData = [
            'input_text' => 'Sorry, no pic',
            'input_text__' . self::GERMAN => '<b>Kein Bild</b>',
        ];
        $data = $this->call($this->module, 'getSanitizedConfigPost');
        $this->assertSame('Sorry, no pic', $data['input_text']);
        $this->assertSame('Kein Bild', $data['input_text__' . self::GERMAN]);
    }
}
