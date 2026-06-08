import fs from 'node:fs'
import zlib from 'node:zlib'
import { describe, expect, test } from 'vitest'

// Эти проверки запускаются после pnpm build и фиксируют ожидаемые build artifacts.
describe('build artifacts', () => {
  test('CSS artifacts exist', () => {
    expect(fs.existsSync('media/css/front.css')).toBe(true)
    expect(fs.existsSync('media/css/front.min.css')).toBe(true)
    expect(fs.existsSync('media/css/front.min.css.gz')).toBe(true)
  })

  test('JS artifacts exist', () => {
    expect(fs.existsSync('media/js/front.min.js')).toBe(true)
    expect(fs.existsSync('media/js/front.min.js.gz')).toBe(true)
  })

  test('gzip artifacts can be decompressed', () => {
    const css = zlib.gunzipSync(fs.readFileSync('media/css/front.min.css.gz')).toString('utf8')
    const js = zlib.gunzipSync(fs.readFileSync('media/js/front.min.js.gz')).toString('utf8')

    expect(css).toContain('.mod_ishop_cart')
    expect(js).toContain('initIshopCart')
  })
})
