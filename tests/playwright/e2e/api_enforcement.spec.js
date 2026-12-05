// @ts-check
/**
 * API enforcement e2e tests: real HTTP requests to REDCap's API with a dedicated test user's token.
 * Prerequisite: php setup/e2e_env.php setup
 */
const { test, expect } = require('@playwright/test');
const {
    env, helper, setRights, clearRights, getRights, api, isDenied, isModuleRejection, METHODS, allRights, DENIED_TEXT,
    UNRECOGNIZED_TEXT,
} = require('../fixtures/env');

test.describe.configure({ mode: 'serial' });

const apiUser = env.users.apiuser;

/** REDCap rejects projectMigration before the module hook runs when the migration tool is disabled. */
function coreRejectedBeforeHook(code, result) {
    return code === 'projectMigration_export' && result.body.includes('Project Migration is not available');
}

test.beforeAll(() => {
    helper('set-module-enabled', '1');
    helper('clear-project-default');
});

test.afterAll(() => {
    clearRights(apiUser.username);
    clearRights(env.users.emailuser.username);
    helper('clear-project-default');
    helper('set-module-enabled', '1');
});

test('every gated method is denied when the user has no API rights', async ({ request }) => {
    setRights(apiUser.username, allRights(0));
    for (const method of METHODS) {
        const result = await api(request, apiUser.token, method.form);
        if (coreRejectedBeforeHook(method.code, result)) {
            test.info().annotations.push({ type: 'skipped-method', description: `${method.code}: rejected by REDCap before the hook` });
            continue;
        }
        expect.soft(isDenied(result), `${method.code} should be denied, got ${result.status}: ${result.body.slice(0, 200)}`).toBe(true);
    }
});

test('each method is allowed only when its own right is granted', async ({ request }) => {
    test.setTimeout(300_000);
    for (const [ index, method ] of METHODS.entries()) {
        setRights(apiUser.username, { ...allRights(0), [method.code]: 1 });

        const allowed = await api(request, apiUser.token, method.form);
        expect.soft(isModuleRejection(allowed), `${method.code} should be allowed, got ${allowed.status}: ${allowed.body.slice(0, 200)}`).toBe(false);

        const other = METHODS[(index + 1) % METHODS.length];
        const denied = await api(request, apiUser.token, other.form);
        if (!coreRejectedBeforeHook(other.code, denied)) {
            expect.soft(isDenied(denied), `${other.code} should stay denied while only ${method.code} is granted`).toBe(true);
        }
    }
});

test('nothing is blocked when the module is disabled in the project', async ({ request }) => {
    setRights(apiUser.username, allRights(0));
    helper('set-module-enabled', '0');
    try {
        for (const method of METHODS) {
            const result = await api(request, apiUser.token, method.form);
            expect.soft(isModuleRejection(result), `${method.code} should not be blocked when the module is disabled`).toBe(false);
        }
    } finally {
        helper('set-module-enabled', '1');
    }
});

test('denials use the response format the client asked for', async ({ request }) => {
    setRights(apiUser.username, allRights(0));

    const json = await api(request, apiUser.token, { content: 'version', format: 'json', returnFormat: 'json' });
    expect(json.status).toBe(403);
    expect(JSON.parse(json.body).error).toContain(DENIED_TEXT);

    const xml = await api(request, apiUser.token, { content: 'version', format: 'xml', returnFormat: 'xml' });
    expect(xml.status).toBe(403);
    expect(xml.body).toContain('<error>');
    expect(xml.body).toContain(DENIED_TEXT);

    const csv = await api(request, apiUser.token, { content: 'record', format: 'csv', returnFormat: 'csv' });
    expect(csv.status).toBe(403);
    expect(csv.headers['content-type']).toContain('text/csv');
    expect(csv.body).toContain(DENIED_TEXT);
    expect(csv.body.trim().startsWith('{')).toBe(false);
});

test('query-string tricks do not bypass enforcement', async ({ request }) => {
    setRights(apiUser.username, allRights(0));
    const version = env.versionDir.replace('redcap_v', '');
    for (const query of [ '?NOAUTH', '?NOAUTH=1', `?pid=${env.pid}&NOAUTH` ]) {
        const result = await api(request, apiUser.token, { content: 'version' }, { query });
        expect.soft(isDenied(result), `version export with ${query}: ${result.status} ${result.body.slice(0, 200)}`).toBe(true);
    }
    const passthru = await api(request, apiUser.token, { content: 'version' }, { query: '?type=module' });
    expect.soft(passthru.body.trim(), 'module passthru must not run the API method').not.toBe(version);
    // Case variants and array-valued parameters must not reach an API method ungated
    for (const form of [ { content: 'Version' }, { content: 'VERSION' }, { 'content[]': 'version' }, { content: 'record', action: 'Delete', 'records[0]': 'aur-no-such-record' } ]) {
        const result = await api(request, apiUser.token, form);
        expect.soft(result.status, `${JSON.stringify(form)} -> ${result.body.slice(0, 200)}`).not.toBe(200);
    }
});

test('disable-external-module-hooks does not bypass enforcement', async ({ request }) => {
    // Older External Module framework versions skipped all module hooks for any request with this query parameter.
    // The framework now honors it only when POSTed to manager/ajax/disable-module.php by an admin.
    setRights(apiUser.username, allRights(0));
    const viaQuery = await api(request, apiUser.token, { content: 'version' }, { query: '?disable-external-module-hooks' });
    expect.soft(isDenied(viaQuery), viaQuery.body).toBe(true);
    const viaPost = await api(request, apiUser.token, { content: 'version', 'disable-external-module-hooks': '1' });
    expect.soft(isDenied(viaPost), viaPost.body).toBe(true);
});

test('users without stored rights get the defaults, and API calls do not persist anything', async ({ request }) => {
    clearRights(apiUser.username);
    helper('set-project-default', JSON.stringify({ version_export: 1 }));

    expect(isDenied(await api(request, apiUser.token, { content: 'version' }))).toBe(false);
    expect(isDenied(await api(request, apiUser.token, { content: 'metadata' }))).toBe(true);
    expect(getRights(apiUser.username), 'enforcement must not write settings').toBeNull();

    // Stored rights that predate a method fall back to the defaults for that method
    setRights(apiUser.username, { version_export: 0 });
    helper('set-project-default', JSON.stringify({ metadata_export: 1, version_export: 1 }));
    expect(isDenied(await api(request, apiUser.token, { content: 'version' })), 'stored 0 wins over default 1').toBe(true);
    expect(isDenied(await api(request, apiUser.token, { content: 'metadata' })), 'missing code uses default').toBe(false);
});

test('Mobile App file upload (file/import_app) follows the Import File right', async ({ request }) => {
    const form = { content: 'file', action: 'import_app', record: 'aur-no-such-record', field: 'no_such_field' };
    setRights(apiUser.username, { ...allRights(0), file_import: 0 });
    expect(isDenied(await api(request, apiUser.token, form))).toBe(true);
    setRights(apiUser.username, { ...allRights(0), file_import: 1 });
    expect(isModuleRejection(await api(request, apiUser.token, form))).toBe(false);
});

test('exempt and unrecognized content', async ({ request }) => {
    setRights(apiUser.username, allRights(0));
    // Field validation rules: no project data, used by the Mobile App
    const validation = await api(request, apiUser.token, { content: 'fieldValidation' });
    expect(isModuleRejection(validation), validation.body.slice(0, 200)).toBe(false);
    // Content REDCap does not know is rejected by REDCap itself
    const unknown = await api(request, apiUser.token, { content: 'aurNoSuchContent' });
    expect(unknown.status).toBe(400);
    expect(unknown.body).not.toContain(UNRECOGNIZED_TEXT);
});

test('usernames that are email addresses are enforced', async ({ request }) => {
    const emailUser = env.users.emailuser;
    setRights(emailUser.username, { ...allRights(0), version_export: 1 });
    expect(isDenied(await api(request, emailUser.token, { content: 'version' }))).toBe(false);
    expect(isDenied(await api(request, emailUser.token, { content: 'metadata' }))).toBe(true);
});
