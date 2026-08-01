// @ts-check
const { defineConfig, devices } = require('@playwright/test');

// The site is PHP and has to be served. The previous baseURL pointed at a
// file:// index.html that no longer exists, so every spec failed before it ran.
// `webServer` starts PHP's built-in server for the run, and reuses one you
// already have open locally instead of fighting it for the port.
module.exports = defineConfig({
  testDir: './tests',
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  workers: process.env.CI ? 1 : undefined,
  reporter: 'html',
  use: {
    baseURL: 'http://localhost:8000',
    trace: 'on-first-retry',
  },

  webServer: {
    command: 'php -S localhost:8000',
    url: 'http://localhost:8000/index.php',
    reuseExistingServer: !process.env.CI,
    timeout: 30_000,
  },

  projects: [
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'] },
    },
    {
      name: 'firefox',
      use: { ...devices['Desktop Firefox'] },
    },
    {
      name: 'webkit',
      use: { ...devices['Desktop Safari'] },
    },
  ],
});