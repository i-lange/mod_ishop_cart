/*
 * @package    mod_ishop_cart
 * @author     Pavel Lange <pavel@ilange.ru>
 * @link       https://github.com/i-lange/mod_ishop_cart
 * @copyright  (C) 2025 Pavel Lange <https://ilange.ru>
 * @license    GNU General Public License version 2 or later
 */

const DEFAULT_CLEAR_URL = '?option=com_ajax&module=ishop_cart&method=clear&format=json'

// Возвращаем document только в браузере, чтобы импорт в тестах и сборке не имел сайд-эффектов.
function resolveRoot(root) {
  return root ?? globalThis.document
}

// Ищем кнопку очистки, связанную с конкретным экземпляром модуля.
function findClearButton(root, cart) {
  const cartId = cart.getAttribute('id')

  if (cartId) {
    const byTarget = root.querySelector(`[data-ishop-cart-clear][data-ishop-cart-target="${cartId}"]`)

    if (byTarget) {
      return byTarget
    }
  }

  const next = cart.nextElementSibling

  return next?.matches?.('[data-ishop-cart-clear]') ? next : null
}

// Получаем имя CSRF token из Joomla options, если Joomla API доступен на странице.
function getCsrfTokenName(JoomlaApi) {
  if (!JoomlaApi?.getOptions) {
    return ''
  }

  return JoomlaApi.getOptions('csrf.token') || ''
}

// Приводим ответ Joomla.request к объекту с данными корзины.
function parseCartResponse(response) {
  const parsed = typeof response === 'string' ? JSON.parse(response) : response

  if (Array.isArray(parsed?.data)) {
    return parsed.data[0] ?? {}
  }

  return parsed?.data ?? parsed ?? {}
}

// Обновляем только DOM-узлы текущего экземпляра модуля корзины.
function updateCartDom(cart, data) {
  const nextCount = Number.parseInt(data.count, 10)
  const count = Number.isFinite(nextCount) && nextCount >= 0 ? nextCount : 0
  const emptyText = cart.dataset.ishopCartEmptyText || 'MOD_ISHOP_CART_EMPTY'
  const text = data.text || (count > 0 ? String(count) : emptyText)
  const countNode = cart.querySelector('[data-ishop-cart-count], .count')
  const countTextNode = cart.querySelector('[data-ishop-cart-count-text]')

  if (countNode) {
    countNode.textContent = String(count)
  }

  if (countTextNode) {
    countTextNode.textContent = text
  }

  cart.dataset.ishopCartEmpty = count === 0 ? '1' : '0'
}

// Подготавливаем JSON payload с CSRF token для Joomla.request.
function buildClearPayload(JoomlaApi) {
  const tokenName = getCsrfTokenName(JoomlaApi)
  const payload = { action: 'clear' }

  if (tokenName) {
    payload[tokenName] = '1'
  }

  return payload
}

// Инициализирует интерактивную логику корзины без автоматического запуска при импорте файла.
export function initIshopCart(root = globalThis.document, JoomlaApi = globalThis.Joomla) {
  const scope = resolveRoot(root)

  if (!scope?.querySelectorAll || !JoomlaApi?.request) {
    return []
  }

  const carts = Array.from(scope.querySelectorAll('[data-ishop-cart]'))

  return carts.map((cart) => {
    const clearButton = findClearButton(scope, cart)

    if (!clearButton) {
      return { cart, clearButton: null }
    }

    let pending = false

    clearButton.addEventListener('click', () => {
      if (pending) {
        return
      }

      pending = true
      clearButton.disabled = true
      clearButton.dataset.ishopCartLoading = '1'

      const payload = buildClearPayload(JoomlaApi)

      JoomlaApi.request({
        url: clearButton.dataset.ishopCartClearUrl || cart.dataset.ishopCartClearUrl || DEFAULT_CLEAR_URL,
        method: 'POST',
        headers: {
          'Cache-Control': 'no-cache',
          'Content-Type': 'application/json',
        },
        data: JSON.stringify(payload),
        onSuccess(response) {
          try {
            updateCartDom(cart, parseCartResponse(response))
          } catch (error) {
            cart.dataset.ishopCartError = '1'
          }
        },
        onError() {
          cart.dataset.ishopCartError = '1'
        },
        onComplete() {
          pending = false
          clearButton.disabled = false
          delete clearButton.dataset.ishopCartLoading
        },
      })
    })

    return { cart, clearButton }
  })
}

// Публикуем API для браузерной загрузки Joomla asset, но не запускаем обработчики автоматически.
globalThis.IshopCart = {
  ...(globalThis.IshopCart ?? {}),
  initIshopCart,
}
