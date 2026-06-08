<?php
/**
 * Layout-тесты default.php без реального Joomla application context.
 */

declare(strict_types=1);

namespace IshopCart\Tests\Layout;

use Ilange\Component\Ishop\Site\Helper\RouteHelper;
use IshopCart\Tests\Support\LayoutRenderer;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use PHPUnit\Framework\TestCase;

final class DefaultLayoutTest extends TestCase
{
    protected function setUp(): void
    {
        Text::reset();
        Route::reset();
        RouteHelper::reset();
    }

    public function testJsAssetCanBeToggled(): void
    {
        $enabled = LayoutRenderer::render(['use_js' => 1]);
        $disabled = LayoutRenderer::render(['use_js' => 0]);

        $this->assertSame(['mod_ishop_cart.front'], $enabled->wa->scripts);
        $this->assertSame([], $disabled->wa->scripts);
    }

    public function testCssAssetCanBeToggled(): void
    {
        $enabled = LayoutRenderer::render(['use_css' => 1]);
        $disabled = LayoutRenderer::render(['use_css' => 0]);

        $this->assertSame(['mod_ishop_cart.front'], $enabled->wa->styles);
        $this->assertSame([], $disabled->wa->styles);
    }

    public function testModuleTextCanBeToggled(): void
    {
        $enabled = LayoutRenderer::render(['show_text' => 1]);
        $disabled = LayoutRenderer::render(['show_text' => 0]);

        $this->assertStringContainsString('data-ishop-cart-text', $enabled->html);
        $this->assertStringNotContainsString('data-ishop-cart-text', $disabled->html);
    }

    public function testCountCanBeToggled(): void
    {
        $enabled = LayoutRenderer::render(['show_count' => 1], 5);
        $disabled = LayoutRenderer::render(['show_count' => 0], 5);

        $this->assertStringContainsString('<small class="count"', $enabled->html);
        $this->assertStringNotContainsString('<small class="count"', $disabled->html);
    }

    public function testEmptyCartText(): void
    {
        $result = LayoutRenderer::render(['show_count' => 1], 0);

        $this->assertStringContainsString('MOD_ISHOP_CART_EMPTY', $result->html);
        $this->assertSame([['method' => '_', 'key' => 'MOD_ISHOP_CART_EMPTY']], array_slice(Text::$calls, 0, 1));
    }

    public function testNonEmptyCartTextUsesPlural(): void
    {
        $one = LayoutRenderer::render(['show_count' => 1], 1);
        $five = LayoutRenderer::render(['show_count' => 1], 5);

        $this->assertStringContainsString('1 MOD_ISHOP_CART_COUNT_1', $one->html);
        $this->assertStringContainsString('5 MOD_ISHOP_CART_COUNT_5', $five->html);
        $this->assertContains(['method' => 'plural', 'key' => 'MOD_ISHOP_CART_COUNT', 'count' => 1], Text::$calls);
        $this->assertContains(['method' => 'plural', 'key' => 'MOD_ISHOP_CART_COUNT', 'count' => 5], Text::$calls);
    }

    public function testClearButtonCanBeToggled(): void
    {
        $enabled = LayoutRenderer::render(['show_btn_clear' => 1]);
        $disabled = LayoutRenderer::render(['show_btn_clear' => 0]);

        $this->assertStringContainsString('<button class="btn"', $enabled->html);
        $this->assertStringContainsString('type="button"', $enabled->html);
        $this->assertStringNotContainsString('<button class="btn"', $disabled->html);
    }

    public function testCartLinkUsesRouteHelperAndRoute(): void
    {
        RouteHelper::$cartRoute = '/custom-cart';
        $result = LayoutRenderer::render();

        $this->assertStringContainsString('href="routed:/custom-cart"', $result->html);
        $this->assertSame(['getCartRoute'], RouteHelper::$calls);
        $this->assertSame(['/custom-cart'], Route::$calls);
    }

    public function testStableCssAndDataHooks(): void
    {
        $result = LayoutRenderer::render(['show_btn_clear' => 1], 3);

        $this->assertStringContainsString('class="mod_ishop_cart"', $result->html);
        $this->assertStringContainsString('data-ishop-cart', $result->html);
        $this->assertStringContainsString('data-ishop-cart-clear', $result->html);
        $this->assertStringContainsString('data-ishop-cart-target="mod-ishop-cart-42"', $result->html);
    }

    public function testDynamicCountIsCastToInteger(): void
    {
        $result = LayoutRenderer::render(['show_count' => 1], '10<script>alert(1)</script>');

        $this->assertStringContainsString('>10</small>', $result->html);
        $this->assertStringNotContainsString('<script>', $result->html);
    }
}
