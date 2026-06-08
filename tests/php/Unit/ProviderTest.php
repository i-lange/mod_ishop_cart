<?php
/**
 * Unit-тесты service provider модуля.
 */

declare(strict_types=1);

namespace IshopCart\Tests\Unit;

use Joomla\CMS\Extension\Service\Provider\Module;
use Joomla\CMS\Extension\Service\Provider\ModuleDispatcherFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use PHPUnit\Framework\TestCase;

final class ProviderTest extends TestCase
{
    public function testProviderFileReturnsServiceProvider(): void
    {
        $provider = require dirname(__DIR__, 3) . '/services/provider.php';

        $this->assertInstanceOf(ServiceProviderInterface::class, $provider);
    }

    public function testProviderRegistersDispatcherFactoryAndModuleInOrder(): void
    {
        $provider = require dirname(__DIR__, 3) . '/services/provider.php';
        $container = new Container();

        $provider->register($container);

        $this->assertCount(2, $container->registeredProviders);
        $this->assertInstanceOf(ModuleDispatcherFactory::class, $container->registeredProviders[0]);
        $this->assertSame('\\Ilange\\Module\\Ishopcart', $container->registeredProviders[0]->namespace);
        $this->assertInstanceOf(Module::class, $container->registeredProviders[1]);
    }
}
