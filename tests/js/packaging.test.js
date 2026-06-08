import fs from 'node:fs'
import yauzl from 'yauzl'
import pkg from '../../package.json' with { type: 'json' }
import { describe, expect, test } from 'vitest'

function readZipEntries(zipPath) {
  // Yauzl читает центральный каталог zip без распаковки архива в рабочую папку.
  return new Promise((resolve, reject) => {
    const entries = []

    yauzl.open(zipPath, { lazyEntries: true }, (openError, zipFile) => {
      if (openError) {
        reject(openError)
        return
      }

      zipFile.readEntry()
      zipFile.on('entry', (entry) => {
        entries.push(entry.fileName)
        zipFile.readEntry()
      })
      zipFile.on('end', () => resolve(entries))
      zipFile.on('error', reject)
    })
  })
}

// Эти проверки запускаются после pnpm zip и валидируют installable archive.
describe('packaging archive', () => {
  test('zip exists and contains required extension files', async () => {
    const zipPath = `mod_ishop_cart-${pkg.version}.zip`
    expect(fs.existsSync(zipPath)).toBe(true)
    const entries = await readZipEntries(zipPath)

    for (const requiredFile of [
      'mod_ishop_cart.xml',
      'README.md',
      'script.php',
    ]) {
      expect(entries).toContain(requiredFile)
    }

    for (const requiredDirectory of [
      'language/',
      'media/',
      'services/',
      'src/',
      'tmpl/',
    ]) {
      // Каталог считается включенным, если в архиве есть хотя бы один файл внутри него.
      expect(entries.some((entry) => entry.startsWith(requiredDirectory))).toBe(true)
    }
  })

  test('zip excludes development and generated test files', async () => {
    const entries = await readZipEntries(`mod_ishop_cart-${pkg.version}.zip`)
    const forbidden = ['.git/', '.idea/', 'node_modules/', 'vendor/', 'tests/', 'build/']

    for (const entry of entries) {
      expect(forbidden.some((prefix) => entry.startsWith(prefix))).toBe(false)
      expect(entry.endsWith('.zip')).toBe(false)
    }
  })

  test('zip intentionally includes source SCSS', async () => {
    const entries = await readZipEntries(`mod_ishop_cart-${pkg.version}.zip`)

    expect(entries).toContain('media/scss/front.scss')
  })
})
