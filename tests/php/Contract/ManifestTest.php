<?php
/**
 * Contract-тесты manifest и Web Asset Manager декларации.
 */

declare(strict_types=1);

namespace IshopCart\Tests\Contract;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class ManifestTest extends TestCase
{
    private string $root;
    private \SimpleXMLElement $manifest;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 3);
        $xml = file_get_contents($this->root . '/mod_ishop_cart.xml');

        $this->assertNotFalse($xml);

        // XML парсится в setUp, чтобы каждый тест работал с валидным manifest.
        $this->manifest = new \SimpleXMLElement($xml);
    }

    public function testManifestIsValidXml(): void
    {
        $this->assertSame('extension', $this->manifest->getName());
    }

    public function testExtensionAttributes(): void
    {
        $attributes = $this->manifest->attributes();

        $this->assertSame('module', (string) $attributes['type']);
        $this->assertSame('site', (string) $attributes['client']);
        $this->assertSame('upgrade', (string) $attributes['method']);
    }

    public function testNameAndNamespace(): void
    {
        $this->assertSame('mod_ishop_cart', (string) $this->manifest->name);
        $this->assertSame('Ilange\Module\Ishopcart', (string) $this->manifest->namespace);
        $this->assertSame('src', (string) $this->manifest->namespace->attributes()['path']);
    }

    public function testManifestFilesExist(): void
    {
        $this->assertFileExists($this->root . '/script.php');

        foreach ($this->manifest->files->folder as $folder) {
            $this->assertDirectoryExists($this->root . '/' . (string) $folder);
        }

        foreach ($this->manifest->languages->language as $language) {
            $this->assertFileExists($this->root . '/' . (string) $language);
        }

        foreach ($this->manifest->media->filename as $filename) {
            $this->assertFileExists($this->root . '/media/' . (string) $filename);
        }

        foreach ($this->manifest->media->folder as $folder) {
            $this->assertDirectoryExists($this->root . '/media/' . (string) $folder);
        }
    }

    public function testManifestParameters(): void
    {
        $expected = [
            'show_text' => ['type' => 'radio', 'default' => '1', 'label' => 'MOD_ISHOP_CART_XML_SHOW_TEXT'],
            'show_count' => ['type' => 'radio', 'default' => '1', 'label' => 'MOD_ISHOP_CART_XML_SHOW_COUNT'],
            'show_btn_clear' => ['type' => 'radio', 'default' => '1', 'label' => 'MOD_ISHOP_CART_XML_SHOW_BTN_CLEAR'],
            'use_css' => ['type' => 'radio', 'default' => '1', 'label' => 'MOD_ISHOP_CART_XML_USE_CSS'],
            'use_js' => ['type' => 'radio', 'default' => '1', 'label' => 'MOD_ISHOP_CART_XML_USE_JS'],
            'layout' => ['type' => 'modulelayout', 'label' => 'JFIELD_ALT_LAYOUT_LABEL'],
        ];

        $fields = [];

        foreach ($this->manifest->xpath('//field') ?: [] as $field) {
            $attributes = $field->attributes();
            $fields[(string) $attributes['name']] = $attributes;
        }

        foreach ($expected as $name => $attributes) {
            $this->assertArrayHasKey($name, $fields);

            foreach ($attributes as $attribute => $value) {
                $this->assertSame($value, (string) $fields[$name][$attribute]);
            }
        }
    }

    public function testVersionsAreSynchronized(): void
    {
        $package = json_decode((string) file_get_contents($this->root . '/package.json'), true, 512, JSON_THROW_ON_ERROR);
        $assets = json_decode((string) file_get_contents($this->root . '/media/joomla.asset.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame($package['version'], (string) $this->manifest->version);
        $this->assertSame($package['version'], $assets['version']);
    }

    public function testAssetJsonIsValid(): void
    {
        $assets = json_decode((string) file_get_contents($this->root . '/media/joomla.asset.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('https://developer.joomla.org/schemas/json-schema/web_assets.json', $assets['$schema']);
        $this->assertSame('mod_ishop_cart', $assets['name']);
        $this->assertSame('1.0.0', $assets['version']);
        $this->assertIsArray($assets['assets']);
    }

    public function testAssetDeclaration(): void
    {
        $assets = $this->assetMap();

        $this->assertSame('mod_ishop_cart/front.css', $assets['style:mod_ishop_cart.front']['uri']);
        $this->assertSame('mod_ishop_cart/front.js', $assets['script:mod_ishop_cart.front']['uri']);
    }

    public function testScriptAssetOptions(): void
    {
        $script = $this->assetMap()['script:mod_ishop_cart.front'];

        $this->assertContains('core', $script['dependencies']);
        $this->assertTrue($script['attributes']['defer']);
    }

    public function testAssetUrisPointToExistingFiles(): void
    {
        foreach ($this->assetMap() as $asset) {
            $uri = (string) $asset['uri'];
            $filename = basename($uri);
            $directory = $asset['type'] === 'style' ? 'css' : 'js';

            // Joomla media destination убирается, потому что файлы лежат внутри local media/{css,js}.
            $this->assertFileExists($this->root . '/media/' . $directory . '/' . $filename);
        }
    }

    private function assetMap(): array
    {
        $assets = json_decode((string) file_get_contents($this->root . '/media/joomla.asset.json'), true, 512, JSON_THROW_ON_ERROR);
        $map = [];

        foreach ($assets['assets'] as $asset) {
            $map[$asset['type'] . ':' . $asset['name']] = $asset;
        }

        return $map;
    }
}
