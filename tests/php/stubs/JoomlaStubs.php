<?php
/**
 * Набор минимальных Joomla stubs для unit/contract-тестов модуля.
 */

declare(strict_types=1);

namespace Joomla\CMS\Dispatcher {
    abstract class AbstractModuleDispatcher
    {
        protected object $module;
        protected object $app;
        protected mixed $input;
        protected object $template;

        public function __construct(object $module, object $app, mixed $input = null, ?object $template = null)
        {
            $this->module = $module;
            $this->app = $app;
            $this->input = $input ?? new \stdClass();
            $this->template = $template ?? new \stdClass();
        }

        protected function getLayoutData()
        {
            return [
                'module' => $this->module,
                'app' => $this->app,
                'input' => $this->input,
                'params' => $this->module->params,
                'template' => $this->template,
            ];
        }
    }
}

namespace Joomla\CMS\Language {
    final class Text
    {
        public static array $calls = [];
        public static array $strings = [];

        public static function reset(): void
        {
            self::$calls = [];
            self::$strings = [];
        }

        public static function _(string $key): string
        {
            self::$calls[] = ['method' => '_', 'key' => $key];

            return self::$strings[$key] ?? $key;
        }

        public static function plural(string $key, int $count): string
        {
            self::$calls[] = ['method' => 'plural', 'key' => $key, 'count' => $count];

            return self::$strings[$key . '_' . $count] ?? self::$strings[$key] ?? $key . '_' . $count;
        }
    }
}

namespace Joomla\CMS\Router {
    final class Route
    {
        public static array $calls = [];

        public static function reset(): void
        {
            self::$calls = [];
        }

        public static function _(string $url): string
        {
            self::$calls[] = $url;

            return 'routed:' . $url;
        }
    }
}

namespace Joomla\CMS {
    final class Factory
    {
        private static ?object $application = null;

        public static function setApplication(?object $application): void
        {
            self::$application = $application;
        }

        public static function getApplication(): object
        {
            return self::$application ??= new \stdClass();
        }
    }
}

namespace Joomla\CMS\Installer {
    class InstallerAdapter
    {
        public function __construct(private object $manifest)
        {
        }

        public function getManifest(): object
        {
            return $this->manifest;
        }
    }

    class InstallerScript
    {
        public static bool $preflightResult = true;
        public static int $removeFilesCalls = 0;

        public static function reset(): void
        {
            self::$preflightResult = true;
            self::$removeFilesCalls = 0;
        }

        public function preflight($type, $parent): bool
        {
            return self::$preflightResult;
        }

        protected function removeFiles(): void
        {
            self::$removeFilesCalls++;
        }
    }
}

namespace Joomla\DI {
    interface ServiceProviderInterface
    {
        public function register(Container $container);
    }

    class Container
    {
        public array $registeredProviders = [];

        public function registerServiceProvider(object $provider): void
        {
            $this->registeredProviders[] = $provider;
        }
    }
}

namespace Joomla\CMS\Extension\Service\Provider {
    class ModuleDispatcherFactory
    {
        public function __construct(public string $namespace)
        {
        }
    }

    class Module
    {
    }
}
