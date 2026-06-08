<?php
/**
 * Contract-тесты языковых файлов модуля.
 */

declare(strict_types=1);

namespace IshopCart\Tests\Contract;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class LanguageFilesTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 3);
    }

    public function testLayoutLanguageKeysExistInFrontendLocales(): void
    {
        $required = [
            'MOD_ISHOP_CART_EMPTY',
            'MOD_ISHOP_CART_COUNT',
            'MOD_ISHOP_CART_TEXT',
            'MOD_ISHOP_CART_CLEAR',
        ];

        foreach (['en-GB', 'ru-RU'] as $locale) {
            $keys = $this->readIniKeys("language/{$locale}/mod_ishop_cart.ini");

            foreach ($required as $key) {
                $this->assertContains($key, $keys, "{$locale} должен содержать {$key}");
            }
        }
    }

    public function testManifestLanguageKeysExist(): void
    {
        $manifest = new \SimpleXMLElement((string) file_get_contents($this->root . '/mod_ishop_cart.xml'));
        $keys = [];

        foreach ($manifest->xpath('//@label | //@description') ?: [] as $attribute) {
            $key = (string) $attribute;

            if (str_starts_with($key, 'MOD_ISHOP_CART_')) {
                $keys[] = $key;
            }
        }

        foreach (['en-GB', 'ru-RU'] as $locale) {
            $localeKeys = array_unique([
                ...$this->readIniKeys("language/{$locale}/mod_ishop_cart.ini"),
                ...$this->readIniKeys("language/{$locale}/mod_ishop_cart.sys.ini"),
            ]);

            foreach (array_unique($keys) as $key) {
                $this->assertContains($key, $localeKeys, "{$locale} должен содержать {$key}");
            }
        }
    }

    public function testScriptLanguageKeysExist(): void
    {
        $required = [
            'MOD_ISHOP_CART_XML_UNINSTALL_OK',
            'MOD_ISHOP_CART_VERSION',
            'MOD_ISHOP_CART_AUTHOR',
            'MOD_ISHOP_CART_DONATE',
            'MOD_ISHOP_CART_DONATE_URL',
            'MOD_ISHOP_CART_DONATE_BTN',
        ];

        foreach (['en-GB', 'ru-RU'] as $locale) {
            $keys = $this->readIniKeys("language/{$locale}/mod_ishop_cart.sys.ini");

            foreach ($required as $key) {
                $this->assertContains($key, $keys, "{$locale} должен содержать {$key}");
            }
        }
    }

    public function testKnownFrontendLocaleDriftIsDocumented(): void
    {
        $required = [
            'MOD_ISHOP_CART_EMPTY',
            'MOD_ISHOP_CART_COUNT',
            'MOD_ISHOP_CART_TEXT',
            'MOD_ISHOP_CART_CLEAR',
        ];
        $englishKeys = $this->readIniKeys('language/en-GB/mod_ishop_cart.ini');
        $missing = array_values(array_diff($required, $englishKeys));

        if ($missing !== []) {
            // Skipped-тест явно показывает список текущих рассинхронов en-GB frontend-локали.
            $this->markTestSkipped('В en-GB не хватает frontend-ключей: ' . implode(', ', $missing));
        }

        $this->assertSame([], $missing);
    }

    private function readIniKeys(string $path): array
    {
        $fullPath = $this->root . '/' . $path;
        $lines = file($fullPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        $this->assertNotFalse($lines, "Не удалось прочитать {$path}");

        $keys = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, ';') || str_starts_with($line, '#')) {
                continue;
            }

            if (preg_match('/^([A-Z0-9_]+)\s*=/', $line, $matches) === 1) {
                $keys[] = $matches[1];
            }
        }

        return array_values(array_unique($keys));
    }
}
