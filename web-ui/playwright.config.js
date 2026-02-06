import { defineConfig } from '@playwright/test';

export default defineConfig({
  testDir: './tests/Browser',
  timeout: 30000,
  retries: 0,
  use: {
    baseURL: 'http://127.0.0.1:8001',
    headless: true,
    screenshot: 'only-on-failure',
  },
  projects: [
    {
      name: 'chromium',
      use: { browserName: 'chromium' },
    },
  ],
  webServer: {
    command: 'php artisan serve --port=8001',
    port: 8001,
    reuseExistingServer: true,
    timeout: 10000,
  },
});
