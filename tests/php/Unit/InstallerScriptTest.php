<?php
/**
 * Unit-тесты script.php и Joomla installer hooks.
 */

declare(strict_types=1);

namespace IshopCart\Tests\Unit;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\CMS\Language\Text;
use PHPUnit\Framework\TestCase;

final class InstallerScriptTest extends TestCase
{
    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/script.php';
        InstallerScript::reset();
        Text::reset();
    }

    public function testConstructorGetsApplicationFromFactory(): void
    {
        $app = new InstallerAppSpy();
        Factory::setApplication($app);

        $script = new \Mod_Ishop_cartInstallerScript();
        $property = new \ReflectionProperty($script, 'app');

        $this->assertSame($app, $property->getValue($script));
    }

    public function testPreflightReturnsFalseWhenParentFails(): void
    {
        InstallerScript::$preflightResult = false;
        $script = new \Mod_Ishop_cartInstallerScript();

        $this->assertFalse($script->preflight('update', $this->adapter()));
    }

    public function testPreflightReturnsTrueWhenParentPasses(): void
    {
        InstallerScript::$preflightResult = true;
        $script = new \Mod_Ishop_cartInstallerScript();

        $this->assertTrue($script->preflight('update', $this->adapter()));
    }

    public function testPostflightUpdateOutputsReleaseMessageAndRemovesFiles(): void
    {
        Text::$strings['MOD_ISHOP_CART_DONATE_URL'] = 'https://ilange.ru/avtor/podderzhat';
        $script = new \Mod_Ishop_cartInstallerScript();

        ob_start();
        $result = $script->postflight('update', $this->adapter());
        $output = (string) ob_get_clean();

        $this->assertTrue($result);
        $this->assertSame(1, InstallerScript::$removeFilesCalls);
        $this->assertStringContainsString('MOD_ISHOP_CART [mod_ishop_cart]', $output);
        $this->assertStringContainsString('1.0.0', $output);
        $this->assertStringContainsString('Pavel Lange', $output);
        $this->assertStringContainsString('https://github.com/i-lange/mod_ishop_cart', $output);
        $this->assertStringContainsString('https://ilange.ru/avtor/podderzhat', $output);
    }

    public function testPostflightUninstallEnqueuesWarning(): void
    {
        $app = new InstallerAppSpy();
        Factory::setApplication($app);
        $script = new \Mod_Ishop_cartInstallerScript();

        ob_start();
        $result = $script->postflight('uninstall', $this->adapter());
        ob_end_clean();

        $this->assertTrue($result);
        $this->assertSame(1, InstallerScript::$removeFilesCalls);
        $this->assertSame([['MOD_ISHOP_CART_XML_UNINSTALL_OK', 'warning']], $app->messages);
    }

    public function testOtherPostflightTypesDoNotOutputUpdateHtmlOrUninstallWarning(): void
    {
        foreach (['install', 'discover_install'] as $type) {
            $app = new InstallerAppSpy();
            Factory::setApplication($app);
            $script = new \Mod_Ishop_cartInstallerScript();

            ob_start();
            $result = $script->postflight($type, $this->adapter());
            $output = (string) ob_get_clean();

            $this->assertTrue($result);
            $this->assertSame('', $output);
            $this->assertSame([], $app->messages);
        }
    }

    public function testMinimumVersionsMatchJoomlaSixPolicy(): void
    {
        $script = new \Mod_Ishop_cartInstallerScript();
        $php = new \ReflectionProperty($script, 'minimumPhp');
        $joomla = new \ReflectionProperty($script, 'minimumJoomla');

        $this->assertSame('8.3', $php->getValue($script));
        $this->assertSame('6.0.0', $joomla->getValue($script));
    }

    private function adapter(): InstallerAdapter
    {
        // Manifest double содержит поля, которые script.php выводит в update-сообщении.
        return new InstallerAdapter((object) [
            'name' => 'mod_ishop_cart',
            'version' => '1.0.0',
            'author' => 'Pavel Lange',
        ]);
    }
}

final class InstallerAppSpy
{
    public array $messages = [];

    public function enqueueMessage(string $message, string $type): void
    {
        $this->messages[] = [$message, $type];
    }
}
