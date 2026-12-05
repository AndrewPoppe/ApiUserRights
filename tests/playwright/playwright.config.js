// @ts-check
const os = require('os');
const path = require('path');
const { defineConfig, devices } = require('@playwright/test');
const { env } = require('./fixtures/env');

/*
 * Artifacts (traces, screenshots, reports) can contain passwords and API tokens, and module directories are
 * web-accessible, so everything is written outside the module directory by default.
 */
const fs = require('fs');
const outputRoot = process.env.AUR_E2E_OUTPUT_DIR || path.join(os.homedir(), '.cache', 'aur-e2e-results');
fs.mkdirSync(outputRoot, { recursive: true, mode: 0o700 });
fs.chmodSync(outputRoot, 0o700);

/*
 * REDCap forces the browser onto redcap_base_url (https). When that host resolves to a public address, map it to
 * this machine so browser tests exercise the local server. Set AUR_E2E_HOST_RESOLVER_RULES='' to disable.
 */
const baseHost = new URL(env.baseUrl).hostname;
const hostRules = process.env.AUR_E2E_HOST_RESOLVER_RULES ?? (baseHost === 'localhost' ? '' : `MAP ${baseHost} 127.0.0.1`);

module.exports = defineConfig({
    testDir: './e2e',
    fullyParallel: false,
    forbidOnly: !!process.env.CI,
    retries: 0,
    workers: 1,
    timeout: 120_000,
    expect: { timeout: 15_000 },
    outputDir: path.join(outputRoot, 'test-results'),
    reporter: [
        [ 'list' ],
        [ 'html', { open: 'never', outputFolder: path.join(outputRoot, 'report') } ]
    ],
    use: {
        baseURL: env.baseUrl + '/',
        viewport: { width: 1600, height: 900 },
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        video: 'off',
        launchOptions: {
            args: hostRules ? [ `--host-resolver-rules=${hostRules}` ] : []
        }
    },
    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'], viewport: { width: 1600, height: 900 } },
        }
    ]
});
