# AGENTS.md

## Назначение проекта

`mod_ishop_cart` - устанавливаемое site-расширение, модуль для CMS Joomla 6. Модуль показывает пользователю текущее состояние корзины интернет-магазина: ссылку на корзину, количество товаров и, при включенном параметре, кнопку очистки.

Это не самостоятельный магазин и не полный сайт Joomla. Модуль работает как часть набора расширений iShop и рассчитан на установку в Joomla application context.

## Связанные проекты и расширения

Данный модуль разрабатывается для интернет-магазина на Joomla. Собранный production-ready проект это `magazin-gefest-new.local`, он доступен:

- в окружении Windows: `C:\OSPanel\home\magazin-gefest-new.local\`
- в окружении WSL: `/mnt/c/OSPanel/home/magazin-gefest-new.local`
- панель администратора: https://magazin-gefest-new.local/administrator/
- фронтенд сайта: https://magazin-gefest-new.local

Расширения, которые работают вместе в рамках `magazin-gefest-new.local`:

- `com_ishop` (`C:\OSPanel\home\com_ishop\`) - основной компонент интернет-магазина. `mod_ishop_cart` напрямую зависит от него: в dispatcher модуль bootstraps `com_ishop`, создает site-модель `Cart` и получает количество товаров через `getCount()`, а шаблон строит ссылку на корзину через `Ilange\Component\Ishop\Site\Helper\RouteHelper::getCartRoute()`.
- `com_ishopintegro` (`C:\OSPanel\home\com_ishopintegro\`) - компонент интеграций `com_ishop` со сторонними сервисами и обменом данными.
- `mod_ishop_cart` (`C:\OSPanel\home\mod_ishop_cart\`) - текущий модуль состояния корзины.
- `mod_ishop_compare` (`C:\OSPanel\home\mod_ishop_compare\`) - модуль сравнения товаров. При изменении общих UX-паттернов, asset naming или подхода к AJAX/состоянию сверяйте поведение с cart-модулем.
- `mod_ishop_filter` (`C:\OSPanel\home\mod_ishop_filter\`) - модуль фильтрации товаров в категории.
- `mod_ishop_zone` (`C:\OSPanel\home\mod_ishop_zone\`) - модуль выбора зоны доставки или местоположения пользователя; может влиять на сценарии корзины, доставки и checkout.
- `plg_ishopfinder` (`C:\OSPanel\home\plg_ishopfinder\`) - плагин индексации товаров в штатный поиск Joomla.
- `plg_ishopintegrocron` (`C:\OSPanel\home\plg_ishopintegrocron\`) - плагин запуска методов `com_ishopintegro` из планировщика задач Joomla.
- `tpl_itheme` (`C:\OSPanel\home\tpl_itheme\`) - шаблон клиентской части сайта. Разметка, классы, состояния focus/hover и визуальная плотность модуля должны быть совместимы с этим шаблоном.
- `plg_ithemecsscompiler` (`C:\OSPanel\home\plg_ithemecsscompiler\`) - плагин, который добавляет в `tpl_itheme` компиляцию стилей из административной панели Joomla.

При внесении изменений учитывайте, что расширения дополняют друг друга. Особенно осторожно меняйте контракты с `com_ishop`: имя компонента, имя модели `Cart`, метод `getCount()`, helper `RouteHelper`, маршруты корзины, структуру данных корзины и AJAX/POST-сценарии. Если меняется один из этих контрактов, синхронно проверьте и при необходимости обновите связанный код в соседних расширениях.

## Текущее устройство модуля

- Joomla-манифест: `mod_ishop_cart.xml`, `type="module"`, `client="site"`, `method="upgrade"`.
- Namespace модуля: `Ilange\Module\Ishopcart`, исходники в `src`.
- Service provider: `services/provider.php`.
- Dispatcher: `src/Dispatcher/Dispatcher.php`.
- Layout по умолчанию: `tmpl/default.php`.
- Исходный JS entrypoint: `media/js/front.js`; собранные файлы: `media/js/front.min.js` и `media/js/front.min.js.gz`.
- Исходный SCSS entrypoint: `media/scss/front.scss`; собранные файлы: `media/css/front.css`, `media/css/front.min.css`, `media/css/front.min.css.gz`.
- Web Asset Manager declaration: `media/joomla.asset.json`; текущие asset names: `mod_ishop_cart.front` для style и script.
- Установочный архив формирует `pack.mjs` с именем `mod_ishop_cart-{version}.zip` из версии `package.json`.

## Официальный контекст Joomla 6

При изменениях сверяйтесь с официальной документацией Joomla, особенно:

- Getting Started: https://manual.joomla.org/docs/get-started/
- Technical Requirements: https://manual.joomla.org/docs/get-started/technical-requirements/
- Module Development Tutorial: https://manual.joomla.org/docs/building-extensions/modules/module-development-tutorial/
- Web Asset Manager: https://manual.joomla.org/docs/general-concepts/web-asset-manager/

## Стек и окружение

- Joomla CMS 6.x, install/upgrade через Joomla manifest `method="upgrade"`.
- PHP 8.3+; для Joomla 6.x ориентируйтесь на актуальные требования официальной документации.
- Bootstrap 5.3 для HTML-разметки на клиентской части.
- Фронтенд-ассеты собираются через Vite 8, Sass и Lightning CSS.
- Node.js `>=24.0.0`, npm `>=11.8.0`, pnpm `>=10.3.0` согласно `package.json`.

## Команды

- `pnpm install` - установить JS-зависимости по `pnpm-lock.yaml`.
- `pnpm build` - полная сборка CSS и JS через `build.mjs`.
- `pnpm build:css` - собрать `media/css/*.css`, `*.min.css`, `*.min.css.gz`.
- `pnpm build:js` - собрать `media/js/*.min.js`, `*.min.js.gz`.
- `pnpm watch:css` - наблюдать CSS-сборку через `vite.config.css.mts`.
- `pnpm watch:js` - наблюдать JS-сборку через `vite.config.js.mts`.
- `pnpm test` - сейчас заглушка `No automated tests yet`.
- `pnpm zip` - выполнить `pnpm build` и создать установочный архив `mod_ishop_cart-{version}.zip`.

## Правила внесения изменений

- Сначала меняйте исходники: SCSS в `media/scss`, обычные JS entrypoints в `media/js`, PHP layout в `tmpl`, dispatcher в `src`, сервисы в `services`. Не правьте вручную `.min.css`, `.min.js`, `.gz`, если изменение должно генерироваться сборкой.
- После изменения SCSS/JS запускайте соответствующую сборку и включайте сгенерированные assets, если проект ожидает готовый installable module.
- `vite.config.css.mts` использует `emptyOutDir: true` для `media/css`; не держите там ручные файлы, которые не должны удаляться сборкой.
- `vite.config.js.mts` использует `emptyOutDir: false` для `media/js`; исходные entrypoints и собранные `.min.js` лежат в одной директории.
- В PHP-файлах сохраняйте `defined('_JEXEC') or die;` или существующий эквивалент, namespaced Joomla API и текущий стиль модуля.
- Экранируйте вывод: `$this->escape()`, `htmlspecialchars()`, `HTMLHelper::cleanImageURL()`, `Text::_()` и явные приведения типов там, где данные приходят из params/input/model.
- Формы должны содержать Joomla CSRF token через `HTMLHelper::_('form.token')`; новые POST/AJAX сценарии должны учитывать Joomla token, права доступа и текущие API `com_ishop`.
- Новые assets регистрируйте в `media/joomla.asset.json` с понятными `name`, `type`, `uri`, `attributes` и `dependencies`.
- Если добавляете новый JS entrypoint, обновите `JS_ENTRY_FILES` в `vite.config.js.mts` и asset declaration в `media/joomla.asset.json`.
- Если добавляете новый SCSS entrypoint, обновите `SCSS_ENTRIES` в `vite.config.css.mts` и asset declaration в `media/joomla.asset.json`.
- Для Bootstrap-разметки используйте классы и data-атрибуты Bootstrap 5.3 (`data-bs-*`), а не устаревшие Bootstrap 4 подходы.
- Поддерживайте accessibility: `aria-label`, `visually-hidden`, корректные `button`/`a`, возврат фокуса в offcanvas/modal и видимые состояния focus.
- При добавлении языковых ключей обновляйте обе локали `en-GB` и `ru-RU`, включая `.ini` и при необходимости `.sys.ini`.
- Не редактируйте `node_modules`.

## Версии и релизы

После изменений, которые должны попасть в устанавливаемый релиз, синхронно обновляйте версию расширения в трех местах:

- `package.json` - источник версии для имени архива `mod_ishop_cart-{version}.zip` в `pack.mjs`.
- `mod_ishop_cart.xml` - Joomla manifest version, которую видит установщик и механизм обновлений Joomla.
- `media/joomla.asset.json` - version asset-деклараций для Web Asset Manager и контроля согласованности установленных assets.

В текущем репозитории Joomla-манифест называется `mod_ishop_cart.xml`. Если в задаче или внешней документации встречается имя `ishop.xml`, сначала проверьте фактическое имя файла в этом модуле и не оставляйте расхождение между package version, Joomla manifest version и asset version.

## Проверка перед сдачей

Минимальный набор:

- `pnpm build`
- `pnpm test`
- `pnpm zip`

Если Node.js или pnpm недоступны, явно сообщите, что команды не запускались из-за окружения.

Для функциональной проверки установите zip в Joomla 6 по адресу https://magazin-gefest-new.local/administrator/index.php?option=com_installer&view=install и проверьте как минимум главную, категорию, карточку товара, корзину, checkout, поиск, логин, 403/404 и offline page. Для изменений, связанных с корзиной, дополнительно проверьте: пустую корзину, корзину с одним товаром, корзину с несколькими товарами, ссылку на страницу корзины и работу модуля при отключенных параметрах `use_css`, `use_js`, `show_text`, `show_count`, `show_btn_clear`.

## Ограничения и известные состояния

- Это только модуль Joomla, устанавливаемый как расширение. Корневые PHP-файлы нельзя полноценно запускать вне Joomla application context.
- Модуль зависит от установленного и работоспособного `com_ishop`; без него dispatcher не сможет получить модель корзины и маршрут корзины.
- Автоматических тестов пока нет; `pnpm test` является заглушкой.
