# Модуль iShop_cart
## _Расширение для CMS_ ![Расширение для Joomla!](https://cdn.joomla.org/images/Joomla_logo.png) _Joomla! v6_
[![N|iLange.ru](https://lange.ru/templates/ilange/images/logo.svg)](https://lange.ru)

## Модуль отображения корзины товаров
- Отображение количества товаров в корзине
- Отображение ссылки на страницу корзины

## Установка
- Скачать архив из репозитория
- В панели администратора открыть Установка -> Расширения
```sh
(https://ваш_сайт/administrator/index.php?option=com_installer&view=install)
```
- Загрузить архив с модулем и дождаться окончания установки
- **Подробнее в [документации](https://help.joomla.org/proxy?keyref=Help42:Extensions:_Install#Install_from_Web_Tab) Joomla!**

## Автоматические тесты

Автоматические тесты запускаются без установки модуля в реальный Joomla-проект. Они проверяют PHP-контракты модуля, шаблон, stubs Joomla API, JS entrypoint, сборочные артефакты и упаковку архива.

В unit/contract suite не поднимаются реальные `com_installer`, Joomla application context, Web Asset Manager CMS, база данных и компонент `com_ishop`. Интеграционные проверки на сайте `magazin-gefest-new.local`, включая установку архива через Joomla administrator, остаются ручной проверкой релиза.

Команды для разработки:

```sh
php C:\OSPanel\data\PHP-8.3\default\composer\composer.phar install
pnpm install
pnpm test
pnpm test:php
pnpm test:js
pnpm test:build
pnpm test:zip
pnpm test:coverage
```

Для PHP-тестов используется локальный PHP 8.3 из OSPanel, если он найден. В другом окружении можно задать путь явно через переменную `PHP_BIN`.

## Лицензия

GNU General Public License версия 2 или более поздняя
