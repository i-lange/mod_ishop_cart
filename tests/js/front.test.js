import { beforeEach, describe, expect, test, vi } from 'vitest'

// Импорт с query string сбрасывает ESM-кэш для smoke-проверок без сайд-эффектов.
async function importFront(caseName) {
  return import('../../media/js/front.js')
}

function setupCartDom(id = 'cart-a', count = 5) {
  // Разметка повторяет hooks, которые PHP layout отдает на страницу.
  document.body.innerHTML = `
    <a id="${id}" class="mod_ishop_cart" data-ishop-cart data-ishop-cart-empty-text="Пусто">
      <span data-ishop-cart-text>Корзина</span>
      <small class="count" data-ishop-cart-count>${count}</small>
      <span data-ishop-cart-count-text>${count} товаров</span>
    </a>
    <button class="btn" type="button" data-ishop-cart-clear data-ishop-cart-target="${id}">Очистить</button>
  `
}

function createJoomlaApi(requestImpl = vi.fn()) {
  // Joomla double возвращает имя CSRF token и перехватывает request без сети.
  return {
    getOptions: vi.fn((key) => (key === 'csrf.token' ? 'csrf.token.name' : undefined)),
    request: requestImpl,
  }
}

describe('front.js smoke contract', () => {
  beforeEach(() => {
    vi.restoreAllMocks()
    vi.unstubAllGlobals()
    document.body.innerHTML = ''
  })

  test('imports entrypoint without throwing', async () => {
    await expect(importFront('smoke')).resolves.toHaveProperty('initIshopCart')
  })

  test('does not call network APIs during import', async () => {
    const fetchSpy = vi.fn()
    const xhrSpy = vi.fn()
    const joomlaApi = createJoomlaApi(vi.fn())
    vi.stubGlobal('fetch', fetchSpy)
    vi.stubGlobal('XMLHttpRequest', xhrSpy)
    vi.stubGlobal('Joomla', joomlaApi)

    await importFront('network')

    expect(fetchSpy).not.toHaveBeenCalled()
    expect(xhrSpy).not.toHaveBeenCalled()
    expect(joomlaApi.request).not.toHaveBeenCalled()
  })

  test('does not mutate DOM during import', async () => {
    document.body.innerHTML = '<div id="probe">before</div>'
    const before = document.body.innerHTML

    await importFront('dom')

    expect(document.body.innerHTML).toBe(before)
  })

  test('exports future initIshopCart API', async () => {
    const module = await importFront('api')

    expect(module.initIshopCart).toBeTypeOf('function')
  })
})

describe('initIshopCart DOM behavior', () => {
  beforeEach(() => {
    vi.restoreAllMocks()
    document.body.innerHTML = ''
  })

  test('does not fail when module is absent', async () => {
    const { initIshopCart } = await importFront('absent')
    const joomlaApi = createJoomlaApi()

    expect(() => initIshopCart(document, joomlaApi)).not.toThrow()
    expect(initIshopCart(document, joomlaApi)).toEqual([])
  })

  test('returns empty bindings without Joomla request API', async () => {
    setupCartDom('cart-a')
    const { initIshopCart } = await importFront('no-request-api')

    expect(initIshopCart(document, {})).toEqual([])
  })

  test('binds one module without touching unrelated nodes', async () => {
    setupCartDom('cart-a')
    document.body.insertAdjacentHTML('beforeend', '<button id="other">Other</button>')
    const { initIshopCart } = await importFront('one')
    const joomlaApi = createJoomlaApi()

    const bindings = initIshopCart(document, joomlaApi)

    expect(bindings).toHaveLength(1)
    expect(bindings[0].cart.id).toBe('cart-a')
    expect(document.querySelector('#other').textContent).toBe('Other')
  })

  test('binds next sibling clear button when target id is absent', async () => {
    document.body.innerHTML = `
      <a class="mod_ishop_cart" data-ishop-cart>
        <small class="count" data-ishop-cart-count>2</small>
      </a>
      <button class="btn" type="button" data-ishop-cart-clear>Очистить</button>
    `
    const request = vi.fn((options) => options.onComplete())
    const { initIshopCart } = await importFront('next-button')

    const bindings = initIshopCart(document, createJoomlaApi(request))
    document.querySelector('[data-ishop-cart-clear]').click()

    expect(bindings[0].clearButton).toBe(document.querySelector('[data-ishop-cart-clear]'))
    expect(request).toHaveBeenCalledTimes(1)
  })

  test('returns binding without button when clear button is absent', async () => {
    document.body.innerHTML = '<a id="cart-a" class="mod_ishop_cart" data-ishop-cart></a>'
    const { initIshopCart } = await importFront('no-button')

    const bindings = initIshopCart(document, createJoomlaApi())

    expect(bindings).toHaveLength(1)
    expect(bindings[0].clearButton).toBeNull()
  })

  test('updates only clicked module when several modules exist', async () => {
    setupCartDom('cart-a', 5)
    document.body.insertAdjacentHTML('beforeend', `
      <a id="cart-b" class="mod_ishop_cart" data-ishop-cart data-ishop-cart-empty-text="Пусто">
        <small class="count" data-ishop-cart-count>9</small>
        <span data-ishop-cart-count-text>9 товаров</span>
      </a>
      <button class="btn" type="button" data-ishop-cart-clear data-ishop-cart-target="cart-b">Очистить</button>
    `)
    const request = vi.fn((options) => {
      options.onSuccess(JSON.stringify({ data: { count: 0, text: 'Пусто' } }))
      options.onComplete()
    })
    const { initIshopCart } = await importFront('several')

    initIshopCart(document, createJoomlaApi(request))
    document.querySelector('[data-ishop-cart-target="cart-b"]').click()

    expect(document.querySelector('#cart-a [data-ishop-cart-count]').textContent).toBe('5')
    expect(document.querySelector('#cart-b [data-ishop-cart-count]').textContent).toBe('0')
  })

  test('sends expected Joomla.request on clear click', async () => {
    setupCartDom('cart-a')
    const request = vi.fn((options) => options.onComplete())
    const { initIshopCart } = await importFront('click')

    initIshopCart(document, createJoomlaApi(request))
    document.querySelector('[data-ishop-cart-clear]').click()

    expect(request).toHaveBeenCalledTimes(1)
    expect(request.mock.calls[0][0]).toMatchObject({
      url: '?option=com_ajax&module=ishop_cart&method=clear&format=json',
      method: 'POST',
      headers: {
        'Cache-Control': 'no-cache',
        'Content-Type': 'application/json',
      },
    })
    expect(JSON.parse(request.mock.calls[0][0].data)).toEqual({
      action: 'clear',
      'csrf.token.name': '1',
    })
  })

  test('sends payload without CSRF token when Joomla options are absent', async () => {
    setupCartDom('cart-a')
    const request = vi.fn((options) => options.onComplete())
    const { initIshopCart } = await importFront('no-csrf')

    initIshopCart(document, { request })
    document.querySelector('[data-ishop-cart-clear]').click()

    expect(JSON.parse(request.mock.calls[0][0].data)).toEqual({ action: 'clear' })
  })

  test('prevents duplicate clicks while request is pending', async () => {
    setupCartDom('cart-a')
    let pendingOptions
    const request = vi.fn((options) => {
      pendingOptions = options
    })
    const { initIshopCart } = await importFront('pending')
    const button = document.querySelector('[data-ishop-cart-clear]')

    initIshopCart(document, createJoomlaApi(request))
    button.click()
    button.dispatchEvent(new MouseEvent('click', { bubbles: true }))

    expect(request).toHaveBeenCalledTimes(1)
    expect(button.disabled).toBe(true)
    expect(button.dataset.ishopCartLoading).toBe('1')

    pendingOptions.onError()
    pendingOptions.onComplete()

    expect(button.disabled).toBe(false)
    expect(button.dataset.ishopCartLoading).toBeUndefined()
  })

  test('updates count and text on successful response', async () => {
    setupCartDom('cart-a', 3)
    const request = vi.fn((options) => {
      options.onSuccess({ data: { count: 1, text: '1 товар' } })
      options.onComplete()
    })
    const { initIshopCart } = await importFront('success')

    initIshopCart(document, createJoomlaApi(request))
    document.querySelector('[data-ishop-cart-clear]').click()

    expect(document.querySelector('[data-ishop-cart-count]').textContent).toBe('1')
    expect(document.querySelector('[data-ishop-cart-count-text]').textContent).toBe('1 товар')
    expect(document.querySelector('[data-ishop-cart]').dataset.ishopCartEmpty).toBe('0')
  })

  test('handles empty Joomla array response as empty cart', async () => {
    setupCartDom('cart-a', 3)
    const request = vi.fn((options) => {
      options.onSuccess({ data: [] })
      options.onComplete()
    })
    const { initIshopCart } = await importFront('empty-array-response')

    initIshopCart(document, createJoomlaApi(request))
    document.querySelector('[data-ishop-cart-clear]').click()

    expect(document.querySelector('[data-ishop-cart-count]').textContent).toBe('0')
    expect(document.querySelector('[data-ishop-cart-count-text]').textContent).toBe('Пусто')
    expect(document.querySelector('[data-ishop-cart]').dataset.ishopCartEmpty).toBe('1')
  })

  test('keeps DOM stable after error response', async () => {
    setupCartDom('cart-a', 3)
    const before = document.body.innerHTML
    const request = vi.fn((options) => {
      options.onError()
      options.onComplete()
    })
    const { initIshopCart } = await importFront('error')

    initIshopCart(document, createJoomlaApi(request))
    document.querySelector('[data-ishop-cart-clear]').click()

    expect(document.querySelector('[data-ishop-cart-count]').textContent).toBe('3')
    expect(document.body.innerHTML).toContain('data-ishop-cart-error="1"')
    expect(before).toContain('3 товаров')
  })

  test('handles malformed JSON safely', async () => {
    setupCartDom('cart-a', 3)
    const request = vi.fn((options) => {
      options.onSuccess('{broken json')
      options.onComplete()
    })
    const { initIshopCart } = await importFront('malformed')

    initIshopCart(document, createJoomlaApi(request))
    expect(() => document.querySelector('[data-ishop-cart-clear]').click()).not.toThrow()
    expect(document.querySelector('[data-ishop-cart-count]').textContent).toBe('3')
    expect(document.querySelector('[data-ishop-cart]').dataset.ishopCartError).toBe('1')
  })
})
