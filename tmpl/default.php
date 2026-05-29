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

if ($params->get('use_js')) {
    $wa->useScript('mod_ishop_cart.front');
}

if ($params->get('use_css')) {
    $wa->useStyle('mod_ishop_cart.front');
}

$text = Text::_('MOD_ISHOP_CART_EMPTY');
if ($count > 0) {
	$text = $count . ' ' . Text::plural('MOD_ISHOP_CART_COUNT', $count);
}
?>
<a href="<?php echo Route::_(RouteHelper::getCartRoute()); ?>"
   class="mod_ishop_cart"
   data-ishop-cart>
    <div class="wrap">
        <?php if ($params->get('show_text', 0)) : ?>
            <span class="text"><?php echo Text::_('MOD_ISHOP_CART_TEXT'); ?></span>
        <?php endif; ?>
        <?php if ($params->get('show_count', 0)) : ?>
            <small class="count"><?php echo $count; ?></small>
            <span><?php echo $text; ?></span>
        <?php endif; ?>
    </div>
</a>
<?php if ($params->get('show_btn_clear', 0)) : ?>
    <button class="btn" type="button">
        <?php echo Text::_('MOD_ISHOP_CART_CLEAR'); ?>
    </button>
<?php endif; ?>