# AGENTS.md

## Проект

`mod_ishop_cart` - site-модуль корзины для Joomla 6 и набора расширений iShop. Он показывает ссылку на корзину, количество товаров и, если включено, кнопку очистки. Это не самостоятельный магазин: код рассчитан на Joomla application context и установленный `com_ishop`.

Production-сайт для ручной проверки: `C:\OSPanel\home\magazin-gefest-new.local\`, фронтенд https://magazin-gefest-new.local, админка https://magazin-gefest-new.local/administrator/.

## Внешние Контракты

- Главная зависимость: `com_ishop` (`C:\OSPanel\home\com_ishop\`). Dispatcher bootstraps компонент, создает site-модель `Cart`, получает количество через `getCount()`, layout строит ссылку через `Ilange\Component\Ishop\Site\Helper\RouteHelper::getCartRoute()`.
- Не меняйте без синхронной проверки соседних расширений: имя `com_ishop`, модель `Cart`, `getCount()`, `RouteHelper`, маршруты корзины, структуру данных корзины, AJAX/POST-сценарии.
- Связанные расширения: `com_ishopintegro`, `mod_ishop_compare`, `mod_ishop_filter`, `mod_ishop_zone`, `plg_ishopfinder`, `plg_ishopintegrocron`, `tpl_itheme`, `plg_ithemecsscompiler`.
- UX, Bootstrap-разметка, asset naming и состояния должны быть совместимы с `tpl_itheme`; при общих паттернах сверяйтесь с соседними модулями.

## Структура

- Manifest: `mod_ishop_cart.xml`, `type="module"`, `client="site"`, `method="upgrade"`.
- Namespace: `Ilange\Module\Ishopcart`; provider `services/provider.php`; dispatcher `src/Dispatcher/Dispatcher.php`; layout `tmpl/default.php`; install script `script.php`.
- JS source: `media/js/front.js`; build artifacts: `front.min.js`, `front.min.js.gz`.
- JS contract: экспорт `initIshopCart(root = globalThis.document, JoomlaApi = globalThis.Joomla)`, публикация `globalThis.IshopCart`, без автоинициализации и DOM/сетевых сайд-эффектов при импорте.
- JS hooks: `data-ishop-cart`, `data-ishop-cart-clear`, `data-ishop-cart-target`, `data-ishop-cart-count`, `data-ishop-cart-count-text`.
- SCSS source: `media/scss/front.scss`; build artifacts: `media/css/front.css`, `front.min.css`, `front.min.css.gz`.
- Web Asset Manager: `media/joomla.asset.json`, asset name `mod_ishop_cart.front` для style и script; script `type="module"`, `defer`, dependency `core`.
- Package zip: `pack.mjs` создает `build/mod_ishop_cart-{package.json version}.zip`; packaging-тест ожидает исходные SCSS в `media/scss`.
- Tests: PHP `phpunit.xml`, `tests/php/{Unit,Layout,Contract}`, stubs/support в `tests/php`; JS `vitest.config.mts`, `tests/js/*.test.js`; helpers `tests/tools/*.mjs`.

## Стек

- Joomla CMS 6.x, PHP 8.3+, Bootstrap 5.3.
- Composer dev-зависимость: PHPUnit 12.5; держите `composer.json` и `composer.lock` синхронными.
- Frontend build: Node.js `>=24.0.0`, npm `>=11.8.0`, pnpm `>=10.3.0`, Vite 8, Sass, Lightning CSS.
- JS tests: Vitest 4.x, `happy-dom`, coverage provider `v8`.
- Для вопросов по Joomla, Bootstrap, Vite, Vitest, PHPUnit и другим библиотекам/CLI/API используйте Context7 MCP, начиная с `resolve-library-id`, затем `query-docs`.

## Команды

- `pnpm install` - JS-зависимости.
- `php C:\OSPanel\data\PHP-8.3\default\composer\composer.phar install` - PHP dev-зависимости в OSPanel.
- `$env:PHP_BIN='C:\OSPanel\modules\PHP-8.3\PHP\php.exe'; pnpm test:php` - явный PHP binary.
- `pnpm build`, `pnpm build:css`, `pnpm build:js` - сборка assets.
- `pnpm watch:css`, `pnpm watch:js` - watch-сборка.
- `pnpm test` - PHP, JS, build и zip checks.
- `pnpm test:php`, `pnpm test:js`, `pnpm test:build`, `pnpm test:zip` - отдельные suites.
- `pnpm test:coverage` - PHP и JS coverage gates.
- `pnpm zip` - build и установочный архив.

## Правила Изменений

- Меняйте source-файлы, а не generated artifacts: SCSS в `media/scss`, JS entrypoints в `media/js`, PHP в `src`, `services`, `tmpl`, `script.php`.
- После изменений SCSS/JS запускайте соответствующую сборку и включайте generated `.css`, `.min.css`, `.min.js`, `.gz`, если нужен installable module.
- `vite.config.css.mts`: `emptyOutDir: true` для `media/css`; не храните там ручные файлы. `vite.config.js.mts`: `emptyOutDir: false`; source и build JS лежат вместе.
- Новые JS entrypoints добавляйте в `JS_ENTRY_FILES` и `media/joomla.asset.json`; новые SCSS entrypoints - в `SCSS_ENTRIES` и asset declaration.
- В PHP сохраняйте `defined('_JEXEC') or die;`, namespaced Joomla API и текущий стиль. Экранируйте вывод через `$this->escape()`, `htmlspecialchars()`, `HTMLHelper::cleanImageURL()`, `Text::_()` и явные приведения типов.
- Формы и новые POST/AJAX сценарии должны учитывать Joomla CSRF token (`HTMLHelper::_('form.token')`), права доступа и API `com_ishop`.
- Bootstrap-разметка должна быть Bootstrap 5.3 (`data-bs-*`, не Bootstrap 4). Поддерживайте accessibility: `aria-label`, `visually-hidden`, корректные `button`/`a`, focus states.
- При добавлении языковых ключей обновляйте обе локали `en-GB` и `ru-RU`, `.ini` и при необходимости `.sys.ini`.
- При изменении manifest, языков, `media/joomla.asset.json`, `script.php`, dispatcher, provider или layout обновляйте PHP-тесты.
- Не ослабляйте coverage thresholds без явной причины. Не редактируйте `node_modules`.
- Комментарии в новом коде пишите кратко на русском только там, где поведение не очевидно.

## Версии И Релиз

Для релизных изменений синхронно обновляйте версию в `package.json`, `mod_ishop_cart.xml`, `media/joomla.asset.json`.

Минимальная автоматическая проверка перед сдачей: `pnpm test`, `pnpm build`, `pnpm zip`. Перед релизом дополнительно: `pnpm test:coverage`. Если PHP, Composer, Node.js или pnpm недоступны, явно укажите, какие команды не запускались.

Ручная проверка: установить zip в Joomla 6 через https://magazin-gefest-new.local/administrator/index.php?option=com_installer&view=install и проверить главную, категорию, карточку товара, корзину, checkout, поиск, логин, 403/404 и offline page. Для корзины дополнительно: пустая корзина, один товар, несколько товаров, ссылка на корзину, параметры `use_css`, `use_js`, `show_text`, `show_count`, `show_btn_clear`.

## Ограничения

- Корневые PHP-файлы нельзя полноценно запускать вне Joomla application context.
- Без установленного и работоспособного `com_ishop` dispatcher не получит модель корзины и маршрут.
- Автотесты используют stubs/test doubles и не поднимают реальный Joomla installer, Web Asset Manager CMS, БД, `magazin-gefest-new.local` или `com_ishop`.
