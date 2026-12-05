// @ts-check
/**
 * UI e2e tests for the API User Rights project page and the module's configuration dialog.
 * Prerequisite: php setup/e2e_env.php setup
 */
const fs = require('fs');
const os = require('os');
const path = require('path');
const { test, expect } = require('@playwright/test');
const { env, helper, setRights, clearRights, getRights, METHODS, allRights, login, modulePageUrl } = require('../fixtures/env');

test.describe.configure({ mode: 'serial' });

const manager = env.users.manager;
const apiUser = env.users.apiuser;
const designer = env.users.designer;

/** @param {import('@playwright/test').Page} page */
function trackPageErrors(page) {
    const errors = [];
    page.on('pageerror', e => errors.push(String(e)));
    page.on('console', msg => {
        if (msg.type() === 'error' && !/favicon|Failed to load resource/i.test(msg.text())) {
            errors.push('console: ' + msg.text());
        }
    });
    return errors;
}

/** @param {import('@playwright/test').Page} page */
async function openModulePage(page) {
    await page.goto(modulePageUrl());
    await expect(page.locator('#api_user_rights tbody a.aur-edit-user').first()).toBeVisible();
}

/** @param {import('@playwright/test').Page} page */
async function readDownload(page, trigger) {
    const [ download ] = await Promise.all([ page.waitForEvent('download'), trigger() ]);
    const file = path.join(os.tmpdir(), `aur-e2e-${Date.now()}-${download.suggestedFilename()}`);
    await download.saveAs(file);
    const text = fs.readFileSync(file, 'utf8');
    fs.unlinkSync(file);
    return { name: download.suggestedFilename(), text };
}

function parseCsvLines(text) {
    return text.replace(/^﻿/, '').split(/\r?\n/).filter(line => line !== '').map(line => line.split(',').map(cell => cell.replace(/^"|"$/g, '')));
}

/** CSV header: 'username' followed by every method code (in the module's column order). */
function expectCsvHeader(header) {
    expect(header[0]).toBe('username');
    expect([ ...header.slice(1) ].sort()).toEqual(METHODS.map(m => m.code).sort());
}

test.beforeAll(() => {
    helper('set-module-enabled', '1');
    helper('clear-project-default');
    setRights(apiUser.username, allRights(0));
});

test.afterAll(() => {
    clearRights(apiUser.username);
    helper('clear-project-default');
});

test.describe('as a project user with User Rights', () => {
    test.beforeEach(async ({ page }) => {
        await login(page, manager.username);
    });

    test('the page lists every project user and renders names as text', async ({ page }) => {
        const errors = trackPageErrors(page);
        await openModulePage(page);
        const table = page.locator('#api_user_rights');
        for (const user of [ manager, apiUser, designer, env.users.emailuser ]) {
            await expect(table.locator(`a.aur-edit-user[data-username="${user.username}"]`)).toBeVisible();
        }
        // A project user who has no REDCap account yet must not break the page
        await expect(table.locator(`a.aur-edit-user[data-username="${env.ghostUser}"]`)).toBeVisible();
        // Stored XSS probe in the designer's last name is shown as text, not executed
        await expect(table.locator(`a.aur-edit-user[data-username="${designer.username}"]`)).toContainText('<img src=x');
        expect(await page.evaluate(() => /** @type {any} */ (window).__aurXss)).toBeUndefined();
        expect(errors).toEqual([]);
    });

    test('column labels are correct and unique', async ({ page }) => {
        await openModulePage(page);
        const labels = await page.locator('#api_user_rights thead tr').nth(1).locator('th').allInnerTexts();
        expect(labels).toHaveLength(METHODS.length);
        expect(new Set(labels).size).toBe(labels.length);
        expect(labels).toContain('Delete Arms');
        expect(labels).toContain('Export a Survey Access Code');
    });

    test('rights can be edited and saved in the editor', async ({ page }) => {
        setRights(apiUser.username, allRights(0));
        const errors = trackPageErrors(page);
        await openModulePage(page);
        await page.locator(`a.aur-edit-user[data-username="${apiUser.username}"]`).click();
        const editor = page.locator('#editor');
        await expect(editor).toBeVisible();
        await expect(editor.locator('.modal-title')).toContainText(apiUser.username);
        await expect(page.locator('#saveRightsButton')).toBeDisabled();
        await editor.locator('input[name="record_export"]').check();
        await editor.locator('input[name="arm_delete"]').check();
        await expect(page.locator('#changeInfo')).toContainText('2');
        await page.locator('#saveRightsButton').click();
        await expect(page.locator('.swal2-popup.swal2-icon-success')).toBeVisible();
        const rights = getRights(apiUser.username);
        expect(rights?.record_export).toBe(1);
        expect(rights?.arm_delete).toBe(1);
        expect(rights?.metadata_export).toBe(0);
        expect(errors).toEqual([]);
    });

    test('the editor filter narrows the method list and tolerates regex characters', async ({ page }) => {
        const errors = trackPageErrors(page);
        await openModulePage(page);
        await page.locator(`a.aur-edit-user[data-username="${apiUser.username}"]`).click();
        const filter = page.locator('#aur-filter-methods');
        await filter.fill('survey');
        const visibleCards = page.locator('#editorForm .card-container:visible');
        await expect(visibleCards).toHaveCount(1);
        await expect(visibleCards.first()).toContainText('Surveys');
        await filter.fill('export (');
        // Labels containing '&' must survive repeated highlighting (e.g. 'Users & User Privileges')
        const usersHeader = page.locator('#editorForm .card-header', { hasText: 'User Privileges' });
        const originalHeader = (await usersHeader.innerText()).trim();
        for (const value of [ 'a', 'am', 'amp', 'u', '' ]) {
            await filter.fill(value);
        }
        await expect(usersHeader).toHaveText(originalHeader);
        await expect(page.locator('#editorForm .card-container:visible')).toHaveCount(await page.locator('#editorForm .card-container').count());
        expect(errors).toEqual([]);
    });

    test('Export CSV downloads every user with every method code', async ({ page }) => {
        setRights(apiUser.username, { ...allRights(0), version_export: 1 });
        const errors = trackPageErrors(page);
        await openModulePage(page);
        const { name, text } = await readDownload(page, () => page.locator('#aur-export-csv-button').click());
        expect(name).toMatch(new RegExp(`^API_User_Rights_PID${env.pid}_\\d{4}-\\d{2}-\\d{2}\\.csv$`));
        const [ header, ...rows ] = parseCsvLines(text);
        expectCsvHeader(header);
        const apiRow = rows.find(row => row[0] === apiUser.username);
        expect(apiRow?.[header.indexOf('version_export')]).toBe('1');
        expect(apiRow?.[header.indexOf('record_export')]).toBe('0');
        expect(errors).toEqual([]);
    });

    test('CSV import previews and applies changes (Excel-style CSV with BOM, CRLF, trailing newline)', async ({ page }) => {
        setRights(apiUser.username, allRights(0));
        const errors = trackPageErrors(page);
        await openModulePage(page);
        const header = [ 'username', ...METHODS.map(m => m.code) ];
        const row = [ apiUser.username.toUpperCase(), ...METHODS.map(m => (m.code === 'metadata_export' ? '1' : '0')) ];
        const csv = '﻿' + header.join(',') + '\r\n' + row.join(',') + '\r\n\r\n';
        await page.locator('#importUsersFile').setInputFiles({ name: 'rights.csv', mimeType: 'text/csv', buffer: Buffer.from(csv, 'utf8') });
        const preview = page.locator('.modal.aur-import-preview');
        await expect(preview).toBeVisible();
        await expect(preview).toContainText(apiUser.username);
        await preview.locator('button.aur-confirm-import').click();
        await expect(page.locator('.swal2-popup.swal2-icon-success')).toBeVisible();
        expect(getRights(apiUser.username)?.metadata_export).toBe(1);
        expect(errors).toEqual([]);
    });

    test('CSV import reports unknown usernames and methods', async ({ page }) => {
        await openModulePage(page);
        const csv = 'username,record_export,not_a_method\naur_e2e_no_such_user,1,0\n';
        await page.locator('#importUsersFile').setInputFiles({ name: 'bad.csv', mimeType: 'text/csv', buffer: Buffer.from(csv, 'utf8') });
        const dialog = page.locator('.swal2-popup.swal2-icon-error');
        await expect(dialog).toBeVisible();
        await expect(dialog).toContainText('aur_e2e_no_such_user');
        await expect(dialog).toContainText('not_a_method');
    });

    test('snapshots can be saved, listed and downloaded', async ({ page }) => {
        const errors = trackPageErrors(page);
        await openModulePage(page);
        const link = page.locator('#snapshotModalLink');
        const saved = page.waitForResponse(response => response.request().postData()?.includes('saveApiUserRightsSnapshot') ?? false);
        await page.locator('#aur-save-snapshot-button').click();
        await saved;
        await expect(link).toHaveText(/^\d{4}\/\d{2}\/\d{2} \d{1,2}:\d{2}[ap]m$/);
        await link.click();
        const modal = page.locator('#snapshotsModal');
        await expect(modal).toBeVisible();
        // Newest first, taken by the current user
        await expect(modal.locator('tbody tr').first()).toContainText(manager.username);
        const download = modal.locator('a.aur-download-snapshot').first();
        await expect(download).toBeVisible();
        const { name, text } = await readDownload(page, () => download.click());
        expect(name).toMatch(/^API_User_Rights_Snapshot_.*\.csv$/);
        expectCsvHeader(parseCsvLines(text)[0]);
        expect(errors).toEqual([]);
    });

    test('project default rights can be saved from the module configuration dialog', async ({ page }) => {
        helper('clear-project-default');
        await page.goto(`${env.extModUrl}manager/project.php?pid=${env.pid}`);
        await page.locator('tr[data-module="api_user_rights"] button.external-modules-configure-button').click();
        const modal = page.locator('#external-modules-configure-modal');
        const checkbox = modal.locator('input.default-api-rights-input[data-method-code="record_export"]');
        await expect(checkbox).toBeVisible();
        await checkbox.check();
        const saveResponse = page.waitForResponse(response => response.url().includes('save-settings.php'));
        await modal.locator('.modal-footer button.save').click();
        // The framework reloads the page once the save completes, so check the status rather than the body
        expect((await saveResponse).status()).toBe(200);
        await page.waitForLoadState('load');
        const saved = JSON.parse(helper('get-project-setting', 'default-rights-json-project'));
        expect(JSON.parse(saved).record_export).toBe(1);
        expect(JSON.parse(saved).metadata_export).toBe(0);
        // Method checkboxes must not be persisted as stray settings (unnamed, or renamed by the framework)
        for (const key of [ 'record_export', 'undefined', 'null' ]) {
            expect(JSON.parse(helper('get-project-setting', key)), key).toBeNull();
        }
    });
});

test.describe('as a project designer without User Rights', () => {
    test.beforeEach(async ({ page }) => {
        await login(page, designer.username);
    });

    test('the page is not available', async ({ page }) => {
        await page.goto(`${env.baseUrl}/${env.versionDir}/index.php?pid=${env.pid}`);
        await expect(page.locator('a', { hasText: 'API User Rights' })).toHaveCount(0);
        await page.goto(modulePageUrl());
        await expect(page.locator('#api_user_rights')).toHaveCount(0);
    });

    test('API rights cannot be written through the generic module settings endpoint', async ({ page }) => {
        setRights(apiUser.username, allRights(0));
        await page.goto(`${env.extModUrl}manager/project.php?pid=${env.pid}`);
        const result = await page.evaluate(async ({ url, user }) => {
            const body = new URLSearchParams();
            body.set('settings', JSON.stringify({ [`allowed-api-methods-${user}`]: { record_export: 1 } }));
            body.set('redcap_csrf_token', /** @type {any} */ (window).redcap_csrf_token);
            const response = await fetch(url, { method: 'POST', body });
            return { status: response.status, text: await response.text() };
        }, { url: `${env.extModUrl}manager/ajax/save-settings.php?pid=${env.pid}&moduleDirectoryPrefix=api_user_rights`, user: apiUser.username });
        expect(result.text).toContain('API user rights can only be changed on the API User Rights page.');
        expect(getRights(apiUser.username)?.record_export).toBe(0);
    });

    test('project default rights cannot be changed without User Rights', async ({ page }) => {
        helper('clear-project-default');
        await page.goto(`${env.extModUrl}manager/project.php?pid=${env.pid}`);
        const result = await page.evaluate(async ({ url }) => {
            const body = new URLSearchParams();
            body.set('settings', JSON.stringify({ 'default-rights-json-project': JSON.stringify({ record_export: 1 }) }));
            body.set('redcap_csrf_token', /** @type {any} */ (window).redcap_csrf_token);
            const response = await fetch(url, { method: 'POST', body });
            return { status: response.status, text: await response.text() };
        }, { url: `${env.extModUrl}manager/ajax/save-settings.php?pid=${env.pid}&moduleDirectoryPrefix=api_user_rights` });
        expect(result.text).toContain('Only users with User Rights privileges can change the default API user rights');
        expect(JSON.parse(helper('get-project-setting', 'default-rights-json-project'))).toBeNull();
    });
});
