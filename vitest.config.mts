import { defineConfig } from 'vitest/config'

export default defineConfig({
  test: {
    // DOM-среда нужна для проверки entrypoint без браузера и Joomla application context.
    environment: 'happy-dom',
    include: ['tests/js/**/*.test.js'],
    restoreMocks: true,
    coverage: {
      // V8 provider не требует дополнительной транспиляции ESM-кода проекта.
      provider: 'v8',
      reporter: ['text', 'html', 'lcov'],
      include: ['media/js/front.js'],
      exclude: [
        'media/js/*.min.js',
        'media/js/**/*.gz',
        'node_modules/**',
        'tests/**',
      ],
      thresholds: {
        lines: 80,
        functions: 80,
        branches: 70,
        statements: 80,
      },
    },
  },
})
