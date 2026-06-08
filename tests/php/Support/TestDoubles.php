<?php
/**
 * Test doubles для проверки модуля без загрузки реальной Joomla CMS.
 */

declare(strict_types=1);

namespace IshopCart\Tests\Support;

final class TestParams
{
    public function __construct(private array $values = [])
    {
    }

    public function get(string $name, mixed $default = null): mixed
    {
        return $this->values[$name] ?? $default;
    }
}

final class WebAssetRegistrySpy
{
    public array $registryFiles = [];

    public function addRegistryFile(string $file): void
    {
        $this->registryFiles[] = $file;
    }
}

final class WebAssetManagerSpy
{
    public array $scripts = [];
    public array $styles = [];
    public WebAssetRegistrySpy $registry;

    public function __construct()
    {
        $this->registry = new WebAssetRegistrySpy();
    }

    public function getRegistry(): WebAssetRegistrySpy
    {
        return $this->registry;
    }

    public function useScript(string $name): void
    {
        $this->scripts[] = $name;
    }

    public function useStyle(string $name): void
    {
        $this->styles[] = $name;
    }
}

final class DocumentSpy
{
    public int $webAssetManagerCalls = 0;

    public function __construct(private WebAssetManagerSpy $wa)
    {
    }

    public function getWebAssetManager(): WebAssetManagerSpy
    {
        $this->webAssetManagerCalls++;

        return $this->wa;
    }
}

final class CartModelSpy
{
    public function __construct(private int $count)
    {
    }

    public function getCount(): int
    {
        return $this->count;
    }
}

final class MvcFactorySpy
{
    public array $createModelCalls = [];

    public function __construct(private CartModelSpy $cart)
    {
    }

    public function createModel(string $name, string $client): CartModelSpy
    {
        $this->createModelCalls[] = [$name, $client];

        return $this->cart;
    }
}

final class ComponentSpy
{
    public int $mvcFactoryCalls = 0;

    public function __construct(private MvcFactorySpy $mvcFactory)
    {
    }

    public function getMVCFactory(): MvcFactorySpy
    {
        $this->mvcFactoryCalls++;

        return $this->mvcFactory;
    }
}

final class AppSpy
{
    public array $bootComponentCalls = [];
    public array $messages = [];
    public DocumentSpy $document;
    public ComponentSpy $component;

    public function __construct(DocumentSpy $document, ComponentSpy $component)
    {
        $this->document = $document;
        $this->component = $component;
    }

    public function getDocument(): DocumentSpy
    {
        return $this->document;
    }

    public function bootComponent(string $name): ComponentSpy
    {
        $this->bootComponentCalls[] = $name;

        return $this->component;
    }

    public function enqueueMessage(string $message, string $type): void
    {
        $this->messages[] = [$message, $type];
    }
}

final class LayoutResult
{
    public function __construct(
        public string $html,
        public WebAssetManagerSpy $wa,
    ) {
    }
}

final class LayoutRenderer
{
    public static function render(array $params = [], mixed $count = 0, ?WebAssetManagerSpy $wa = null): LayoutResult
    {
        $module = (object) ['id' => 42, 'params' => new TestParams($params)];
        $app = new \stdClass();
        $input = new \stdClass();
        $template = new \stdClass();
        $params = $module->params;
        $wa ??= new WebAssetManagerSpy();

        ob_start();
        include dirname(__DIR__, 3) . '/tmpl/default.php';
        $html = (string) ob_get_clean();

        return new LayoutResult($html, $wa);
    }
}

function makeDispatcherGraph(int $count): array
{
    // Граф doubles имитирует цепочку app -> document/asset manager и app -> com_ishop -> Cart model.
    $wa = new WebAssetManagerSpy();
    $document = new DocumentSpy($wa);
    $cart = new CartModelSpy($count);
    $mvcFactory = new MvcFactorySpy($cart);
    $component = new ComponentSpy($mvcFactory);
    $app = new AppSpy($document, $component);

    return [$app, $wa, $document, $component, $mvcFactory, $cart];
}
