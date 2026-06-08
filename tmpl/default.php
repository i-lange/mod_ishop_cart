<?php
/**
 * @package    mod_ishop_cart
 * @author     Pavel Lange <pavel@ilange.ru>
 * @link       https://github.com/i-lange/mod_ishop_cart
 * @copyright  (C) 2025 Pavel Lange <https://ilange.ru>
 * @license    GNU General Public License version 2 or later
 */

use Ilange\Component\Ishop\Site\Helper\RouteHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

defined('_JEXEC') or die;

/**
 * Список доступных переменных
 * @var stdClass $module
 * @var Joomla\CMS\Application\CMSApplicationInterface $app
 * @var Joomla\Input\Input $input
 * @var Joomla\Registry\Registry $params
 * @var stdClass $template
 * @var Joomla\CMS\WebAsset\WebAssetManager $wa
 * @var string $captcha
 * @var int $count
 */

if ($params->get('use_css')) {
    $wa->useStyle('mod_ishop_cart.front');
}

if ($params->get('use_js')) {
    $wa->useScript('mod_ishop_cart.front');
}

// Приводим значение счетчика к int, чтобы шаблон не выводил произвольные данные из модели.
$count = max(0, (int) ($count ?? 0));

// Идентификатор связывает кнопку очистки с конкретным экземпляром модуля на странице.
$cartId = 'mod-ishop-cart-' . (int) ($module->id ?? 0);

// Текст пустой корзины переиспользуется в видимом блоке и безопасном data-атрибуте.
$emptyText = Text::_('MOD_ISHOP_CART_EMPTY');
$text = $emptyText;
if ($count > 0) {
	$text = $count . ' ' . Text::plural('MOD_ISHOP_CART_COUNT', $count);
}
?>
<a href="<?php echo Route::_(RouteHelper::getCartRoute()); ?>"
   id="<?php echo $cartId; ?>"
   class="mod_ishop_cart"
   data-ishop-cart
   data-ishop-cart-empty-text="<?php echo htmlspecialchars($emptyText, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="wrap">
        <?php if ($params->get('show_text', 0)) : ?>
            <span class="text" data-ishop-cart-text><?php echo Text::_('MOD_ISHOP_CART_TEXT'); ?></span>
        <?php endif; ?>
        <?php if ($params->get('show_count', 0)) : ?>
            <small class="count" data-ishop-cart-count><?php echo $count; ?></small>
            <span data-ishop-cart-count-text><?php echo $text; ?></span>
        <?php endif; ?>
    </div>
</a>
<?php if ($params->get('show_btn_clear', 0)) : ?>
    <button class="btn"
            type="button"
            data-ishop-cart-clear
            data-ishop-cart-target="<?php echo $cartId; ?>">
        <?php echo Text::_('MOD_ISHOP_CART_CLEAR'); ?>
    </button>
<?php endif; ?>
