// @ts-check
/**
 * Shared environment + helpers for the API User Rights e2e tests.
 *
 * Run `php setup/e2e_env.php setup` first. It creates dedicated aur_e2e_* users and an "AUR E2E Test Project",
 * and writes their credentials to $HOME/.aur-e2e-env.json (override with AUR_E2E_ENV_FILE).
 */
const fs = require('fs');
const os = require('os');
const path = require('path');
const { execFileSync } = require('child_process');

const ENV_FILE = process.env.AUR_E2E_ENV_FILE || path.join(os.homedir(), '.aur-e2e-env.json');
const HELPER = path.join(__dirname, '..', 'setup', 'e2e_env.php');

if (!fs.existsSync(ENV_FILE)) {
    throw new Error(`E2E env file not found at ${ENV_FILE}. Run: php ${HELPER} setup`);
}

/**
 * @type {{
 *   baseUrl: string, apiUrl: string, versionDir: string, extModUrl: string, pid: number, password: string, ghostUser: string,
 *   users: Record<'manager'|'apiuser'|'designer'|'emailuser', {username: string, token: string, login: boolean}>
 * }}
 */
const env = JSON.parse(fs.readFileSync(ENV_FILE, 'utf8'));
env.baseUrl = (process.env.AUR_E2E_BASE_URL || env.baseUrl).replace(/\/$/, '');
env.apiUrl = process.env.AUR_E2E_API_URL || env.apiUrl;

/** Text of the module's permission-denied message (lang/English.ini: permission_denied). */
const DENIED_TEXT = 'You do not have permissions to use this API method.';
/** Text of the module's message for API requests it does not recognize (lang/English.ini: invalid_request). */
const UNRECOGNIZED_TEXT = 'This API method is not recognized by the API User Rights module';

/**
 * Run the PHP helper (CLI) with the given arguments.
 * @param {string[]} args
 * @returns {string}
 */
function helper(...args) {
    return execFileSync('php', [ HELPER, ...args ], { encoding: 'utf8', env: { ...process.env, AUR_E2E_ENV_FILE: ENV_FILE } }).trim();
}

/** Store explicit API rights for a test user (object of methodCode => 0|1). */
function setRights(username, rights) {
    helper('set-rights', username, JSON.stringify(rights));
}

/** Remove stored API rights for a test user. */
function clearRights(username) {
    helper('clear-rights', username);
}

/** @returns {Record<string, number>|null} */
function getRights(username) {
    return JSON.parse(helper('get-rights', username));
}

/*
 * REDCap permanently bans an IP that exceeds page_hit_threshold_per_minute (600 by default), and API calls count.
 * Keep API traffic well under that.
 */
const MIN_API_INTERVAL_MS = Number(process.env.AUR_E2E_API_INTERVAL_MS || 200);
let lastApiCall = 0;

/**
 * POST to the REDCap API.
 * @param {import('@playwright/test').APIRequestContext} request
 * @param {string} token
 * @param {Record<string, string>} form
 * @param {{query?: string}} [options]
 */
async function api(request, token, form, options = {}) {
    const wait = lastApiCall + MIN_API_INTERVAL_MS - Date.now();
    if (wait > 0) {
        await new Promise(resolve => setTimeout(resolve, wait));
    }
    lastApiCall = Date.now();
    const response = await request.post(env.apiUrl + (options.query || ''), {
        form: { token, format: 'json', returnFormat: 'json', ...form },
        failOnStatusCode: false,
        maxRedirects: 0,
    });
    const body = await response.text();
    return { status: response.status(), body, headers: response.headers() };
}

/** True when the response is this module's permission denial. */
function isDenied(result) {
    return result.status === 403 && result.body.includes(DENIED_TEXT);
}

/** True when the response came from this module (any rejection). */
function isModuleRejection(result) {
    return result.status === 403 && (result.body.includes(DENIED_TEXT) || result.body.includes(UNRECOGNIZED_TEXT));
}

/**
 * Every API method gated by the module, with request parameters that reach REDCap's
 * redcap_module_api_before hook but cannot change project data if the method is allowed:
 * imports send an empty JSON array (REDCap rejects malformed JSON before the hook runs, and the test API user
 * lacks Design/User Rights/DAG privileges, which those imports require), and deletes/renames target records
 * that do not exist.
 * @type {Array<{code: string, form: Record<string, string>}>}
 */
const METHODS = [
    { code: 'arm_export', form: { content: 'arm' } },
    { code: 'arm_import', form: { content: 'arm', action: 'import', data: '[]' } },
    { code: 'arm_delete', form: { content: 'arm', action: 'delete', 'arms[0]': '999' } },
    { code: 'dag_export', form: { content: 'dag' } },
    { code: 'dag_import', form: { content: 'dag', action: 'import', data: '[]' } },
    { code: 'dag_delete', form: { content: 'dag', action: 'delete', 'dags[0]': 'aur_e2e_no_such_dag' } },
    { code: 'dag_switch', form: { content: 'dag', action: 'switch', dag: 'aur_e2e_no_such_dag' } },
    { code: 'userDagMapping_export', form: { content: 'userDagMapping' } },
    { code: 'userDagMapping_import', form: { content: 'userDagMapping', data: '[]' } },
    { code: 'event_export', form: { content: 'event' } },
    { code: 'event_import', form: { content: 'event', action: 'import', data: '[]' } },
    { code: 'event_delete', form: { content: 'event', action: 'delete', 'events[0]': 'no_such_event' } },
    { code: 'exportFieldNames_export', form: { content: 'exportFieldNames' } },
    { code: 'file_export', form: { content: 'file', action: 'export', record: 'aur-no-such-record', field: 'no_such_field' } },
    { code: 'file_import', form: { content: 'file', action: 'import', record: 'aur-no-such-record', field: 'no_such_field' } },
    { code: 'file_delete', form: { content: 'file', action: 'delete', record: 'aur-no-such-record', field: 'no_such_field' } },
    { code: 'fileRepository_createFolder', form: { content: 'fileRepository', action: 'createFolder', name: '', folder_id: '999999999' } },
    { code: 'fileRepository_list', form: { content: 'fileRepository', action: 'list', folder_id: '999999999' } },
    { code: 'fileRepository_export', form: { content: 'fileRepository', action: 'export', doc_id: '999999999' } },
    { code: 'fileRepository_import', form: { content: 'fileRepository', action: 'import', folder_id: '999999999' } },
    { code: 'fileRepository_delete', form: { content: 'fileRepository', action: 'delete', doc_id: '999999999' } },
    { code: 'instrument_export', form: { content: 'instrument' } },
    { code: 'pdf_export', form: { content: 'pdf', record: 'aur-no-such-record' } },
    { code: 'formEventMapping_export', form: { content: 'formEventMapping' } },
    { code: 'formEventMapping_import', form: { content: 'formEventMapping', data: '[]' } },
    { code: 'log_export', form: { content: 'log', beginTime: '2000-01-01 00:00', endTime: '2000-01-02 00:00' } },
    { code: 'metadata_export', form: { content: 'metadata' } },
    { code: 'metadata_import', form: { content: 'metadata', data: '[]' } },
    { code: 'project_settings_import', form: { content: 'project_settings', data: '[]' } },
    { code: 'project_export', form: { content: 'project' } },
    { code: 'project_xml_export', form: { content: 'project_xml', returnMetadataOnly: 'true' } },
    { code: 'record_export', form: { content: 'record', 'records[0]': 'aur-no-such-record' } },
    { code: 'record_import', form: { content: 'record', data: '[]' } },
    { code: 'record_delete', form: { content: 'record', action: 'delete', 'records[0]': 'aur-no-such-record' } },
    { code: 'record_rename', form: { content: 'record', action: 'rename', record: 'aur-no-such-record', new_record_name: 'aur-no-such-record-2' } },
    { code: 'generateNextRecordName_export', form: { content: 'generateNextRecordName' } },
    { code: 'record_randomize', form: { content: 'record', action: 'randomize', record: 'aur-no-such-record', randomization_id: '999999999' } },
    { code: 'repeatingFormsEvents_export', form: { content: 'repeatingFormsEvents' } },
    { code: 'repeatingFormsEvents_import', form: { content: 'repeatingFormsEvents', action: 'import', data: '[]' } },
    { code: 'report_export', form: { content: 'report', report_id: '999999999' } },
    { code: 'version_export', form: { content: 'version' } },
    { code: 'surveyLink_export', form: { content: 'surveyLink', record: 'aur-no-such-record', instrument: 'no_such_form' } },
    { code: 'surveyAccessCode_export', form: { content: 'surveyAccessCode', record: 'aur-no-such-record', instrument: 'no_such_form' } },
    { code: 'participantList_export', form: { content: 'participantList', instrument: 'no_such_form' } },
    { code: 'surveyQueueLink_export', form: { content: 'surveyQueueLink', record: 'aur-no-such-record' } },
    { code: 'surveyReturnCode_export', form: { content: 'surveyReturnCode', record: 'aur-no-such-record', instrument: 'no_such_form' } },
    { code: 'user_export', form: { content: 'user' } },
    { code: 'user_import', form: { content: 'user', data: '[]' } },
    { code: 'user_delete', form: { content: 'user', action: 'delete', 'users[0]': 'aur_e2e_no_such_user' } },
    { code: 'userRole_export', form: { content: 'userRole' } },
    { code: 'userRole_import', form: { content: 'userRole', data: '[]' } },
    { code: 'userRole_delete', form: { content: 'userRole', action: 'delete', 'roles[0]': 'aur_e2e_no_such_role' } },
    { code: 'userRoleMapping_export', form: { content: 'userRoleMapping' } },
    { code: 'userRoleMapping_import', form: { content: 'userRoleMapping', data: '[]' } },
    { code: 'attachment_export', form: { content: 'attachment', field: 'no_such_field' } },
    { code: 'projectMigration_export', form: { content: 'projectMigration', category: 'aur-no-such-category', signature: 'invalid' } },
];

/** @param {number} value */
function allRights(value) {
    return Object.fromEntries(METHODS.map(m => [ m.code, value ]));
}

/** URL of the module's project page. */
function modulePageUrl() {
    return `${env.extModUrl}?prefix=api_user_rights&page=api_user_rights&pid=${env.pid}`;
}

/**
 * Log in through REDCap's table-based login form.
 * @param {import('@playwright/test').Page} page
 * @param {string} username
 */
async function login(page, username) {
    await page.goto(`${env.baseUrl}/${env.versionDir}/index.php?pid=${env.pid}`);
    await page.locator('input#username').fill(username);
    await page.locator('input#password').fill(env.password);
    await page.locator('button#login_btn').click();
    await page.waitForLoadState('domcontentloaded');
    await page.locator('#username').waitFor({ state: 'detached', timeout: 15_000 });
}

module.exports = {
    env, helper, setRights, clearRights, getRights, api, isDenied, isModuleRejection, METHODS, allRights,
    modulePageUrl, login, DENIED_TEXT, UNRECOGNIZED_TEXT,
};
