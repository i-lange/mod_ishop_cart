<?php
/**
 * Bootstrap подключает Joomla stubs и реальные файлы модуля без запуска CMS.
 */

declare(strict_types=1);

define('_JEXEC', 1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once __DIR__ . '/stubs/JoomlaStubs.php';
require_once __DIR__ . '/stubs/IshopStubs.php';
require_once __DIR__ . '/Support/TestDoubles.php';

// Автозагрузка нужна только для production namespace текущего модуля.
spl_autoload_register(static function (string $class): void {
    $prefix = 'Ilange\\Module\\Ishopcart\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));

    // Joomla namespace содержит сегмент Site, а файлы модуля лежат прямо в src.
    if (str_starts_with($relative, 'Site\\')) {
        $relative = substr($relative, strlen('Site\\'));
    }

    $relative = str_replace('\\', DIRECTORY_SEPARATOR, $relative);
    $path = dirname(__DIR__, 2) . '/src/' . $relative . '.php';

    if (is_file($path)) {
        require_once $path;
    }
});
