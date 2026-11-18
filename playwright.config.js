const { defineConfig } = require("@playwright/test");

const baseURL = process.env.PLAYWRIGHT_BASE_URL || "http://127.0.0.1:8765";

module.exports = defineConfig({
    testDir: "./tests/e2e",
    fullyParallel: true,
    workers: 2,
    retries: 0,
    reporter: "list",
    use: {
        headless: true,
        baseURL,
        ...(process.env.PLAYWRIGHT_CHROME_PATH
            ? {
                  launchOptions: {
                      executablePath: process.env.PLAYWRIGHT_CHROME_PATH,
                  },
              }
            : {}),
    },
    webServer: {
        command: "node tests/e2e/server.js",
        url: `${baseURL}/up`,
        env: { PLAYWRIGHT_BASE_URL: baseURL },
        reuseExistingServer: false,
        gracefulShutdown: { signal: "SIGTERM", timeout: 10000 },
        timeout: 120000,
    },
});
