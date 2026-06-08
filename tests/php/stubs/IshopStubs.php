<?php
/**
 * Stubs зависимостей com_ishop, которые нужны шаблону модуля корзины.
 */

declare(strict_types=1);

namespace Ilange\Component\Ishop\Site\Helper {
    final class RouteHelper
    {
        public static array $calls = [];
        public static string $cartRoute = '/cart';

        public static function reset(): void
        {
            self::$calls = [];
            self::$cartRoute = '/cart';
        }

        public static function getCartRoute(): string
        {
            self::$calls[] = 'getCartRoute';

            return self::$cartRoute;
        }
    }
}
