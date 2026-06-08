<?php
/**
 * Unit-тесты Dispatcher.php через публичный тестовый subclass.
 */

declare(strict_types=1);

namespace IshopCart\Tests\Unit;

use Ilange\Module\Ishopcart\Site\Dispatcher\Dispatcher;
use IshopCart\Tests\Support\TestParams;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function IshopCart\Tests\Support\makeDispatcherGraph;

final class DispatcherTest extends TestCase
{
    #[DataProvider('countProvider')]
    public function testLayoutDataIncludesJoomlaAndCartData(int $count): void
    {
        [$app, $wa, $document, $component, $mvcFactory] = makeDispatcherGraph($count);
        $module = (object) ['params' => new TestParams()];
        $input = new \stdClass();
        $template = new \stdClass();
        $dispatcher = new ExposedDispatcher($module, $app, $input, $template);

        $data = $dispatcher->exposedLayoutData();

        $this->assertSame($module, $data['module']);
        $this->assertSame($app, $data['app']);
        $this->assertSame($input, $data['input']);
        $this->assertSame($module->params, $data['params']);
        $this->assertSame($template, $data['template']);
        $this->assertSame($wa, $data['wa']);
        $this->assertSame($count, $data['count']);
        $this->assertSame(1, $document->webAssetManagerCalls);
        $this->assertSame(['media/mod_ishop_cart/joomla.asset.json'], $wa->registry->registryFiles);
        $this->assertSame(['com_ishop'], $app->bootComponentCalls);
        $this->assertSame(1, $component->mvcFactoryCalls);
        $this->assertSame([['Cart', 'Site']], $mvcFactory->createModelCalls);
    }

    public static function countProvider(): array
    {
        return [
            'empty cart' => [0],
            'single item' => [1],
            'several items' => [5],
        ];
    }
}

final class ExposedDispatcher extends Dispatcher
{
    public function exposedLayoutData(): array
    {
        // Тестовый мост вызывает protected метод без изменения production-кода.
        return $this->getLayoutData();
    }
}
