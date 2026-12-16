import { defineConfig } from '@playwright/test'

export default defineConfig({
    testDir: './tests/Browser',
    use: { baseURL: 'http://127.0.0.1:8197', reducedMotion: 'reduce' },
    webServer: {
        command: 'vendor/bin/testbench filament:assets && vendor/bin/testbench serve --host=127.0.0.1 --port=8197 --no-reload',
        url: 'http://127.0.0.1:8197/inventory',
    },
})
