<?php
/**
 * E2E environment helper for the API User Rights module (CLI only).
 *
 * Module directories are web-accessible, so this script refuses to run unless invoked from the command line.
 *
 * Usage:
 *   php e2e_env.php setup                         Create/refresh dedicated aur_e2e_* users, project, tokens; write env file
 *   php e2e_env.php teardown                      Suspend the test users, revoke their tokens, delete the test project
 *   php e2e_env.php set-rights <user> '<json>'    Store explicit API rights for a test-project user
 *   php e2e_env.php clear-rights <user>           Remove stored API rights for a test-project user
 *   php e2e_env.php get-rights <user>             Print stored API rights (JSON, or null)
 *   php e2e_env.php set-project-default '<json>'  Set the project-level default rights for the test project
 *   php e2e_env.php clear-project-default         Remove the project-level default rights
 *   php e2e_env.php get-project-setting <key>     Print a raw project setting (JSON)
 *   php e2e_env.php set-module-enabled <0|1>      Enable/disable the module in the test project only
 *
 * The env file (default: $HOME/.aur-e2e-env.json, override with AUR_E2E_ENV_FILE) holds the test users' passwords
 * and API tokens. It is written with mode 0600 and must stay OUTSIDE the web root.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if (stripos($_SERVER['argv'][0] ?? '', 'phpunit') !== false) {
    fwrite(STDERR, "Do not run this script under PHPUnit (settings would be stored in memory only).\n");
    exit(1);
}

require_once __DIR__ . '/../../../../../redcap_connect.php';

use ExternalModules\ExternalModules;

const AUR_PREFIX        = 'api_user_rights';
const AUR_PROJECT_TITLE = 'AUR E2E Test Project';
// Stored as the project note when the project is created; only projects with both title and note are touched
const AUR_PROJECT_MARKER = 'Created by the API User Rights e2e test setup';

// There is no logged-in user on the CLI, so let this script manage the module's settings directly.
ExternalModules::getModuleInstance(AUR_PREFIX)->disableUserBasedSettingPermissions();

$envFile = getenv('AUR_E2E_ENV_FILE') ?: (rtrim(getenv('HOME') ?: sys_get_temp_dir(), '/') . '/.aur-e2e-env.json');
// REDCap is usually served from a subdirectory of the web server's document root, so treat the REDCap directory's
// parent as web-accessible too.
$webRoot = realpath(dirname(__DIR__, 6));
if ($webRoot !== false && strpos((realpath(dirname($envFile)) ?: dirname($envFile)) . '/', $webRoot . '/') === 0) {
    fwrite(STDERR, "Refusing to write secrets inside the web root ($webRoot). Set AUR_E2E_ENV_FILE elsewhere.\n");
    exit(1);
}

/**
 * Test users. 'rights' are REDCap core project rights (redcap_user_rights columns).
 */
$testUsers = [
    'manager' => [
        'username' => 'aur_e2e_manager',
        'first'    => 'AUR',
        'last'     => 'Manager',
        'login'    => true,
        'rights'   => [ 'user_rights' => 1, 'design' => 1, 'api_export' => 1, 'api_import' => 1, 'data_export_tool' => 1, 'data_import_tool' => 1, 'record_create' => 1, 'record_delete' => 1, 'record_rename' => 1 ],
    ],
    'apiuser' => [
        'username' => 'aur_e2e_apiuser',
        'first'    => 'AUR',
        'last'     => 'API User',
        'login'    => false,
        // Enough core rights for every API method to reach the module's hook
        'rights'   => [ 'api_export' => 1, 'api_import' => 1, 'data_export_tool' => 1, 'data_import_tool' => 1, 'record_create' => 1, 'record_delete' => 1, 'record_rename' => 1, 'random_perform' => 1, 'participants' => 1, 'file_repository' => 1, 'data_logging' => 1, 'reports' => 1 ],
    ],
    'designer' => [
        'username' => 'aur_e2e_designer',
        'first'    => 'AUR',
        // Stored XSS probe: names are user-editable in REDCap profiles
        'last'     => 'Designer<img src=x onerror="window.__aurXss=1">',
        'login'    => true,
        'rights'   => [ 'user_rights' => 0, 'design' => 1, 'api_export' => 1, 'api_import' => 1 ],
    ],
    'emailuser' => [
        'username' => 'aur.e2e-user@example.invalid',
        'first'    => 'AUR',
        'last'     => 'Email User',
        'login'    => false,
        'rights'   => [ 'api_export' => 1 ],
    ],
];
// A project user without a redcap_user_information row (REDCap allows adding not-yet-existing users)
const AUR_GHOST_USER = 'aur_e2e_ghost';

function aur_query(string $sql, array $params = [])
{
    return ExternalModules::query($sql, $params);
}

function aur_load_env(string $envFile) : array
{
    if (is_file($envFile)) {
        $data = json_decode(file_get_contents($envFile), true);
        if (is_array($data)) {
            return $data;
        }
    }
    return [];
}

function aur_write_env(string $envFile, array $env) : void
{
    $old = umask(0077);
    file_put_contents($envFile, json_encode($env, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    umask($old);
    chmod($envFile, 0600);
}

function aur_require_pid(array $env) : int
{
    $pid = (int) ($env['pid'] ?? 0);
    if ($pid <= 0) {
        fwrite(STDERR, "No test project found. Run 'php e2e_env.php setup' first.\n");
        exit(1);
    }
    $row = aur_query('SELECT app_title, project_note FROM redcap_projects WHERE project_id = ? AND date_deleted IS NULL', [ $pid ])->fetch_assoc();
    if (($row['app_title'] ?? null) !== AUR_PROJECT_TITLE || ($row['project_note'] ?? null) !== AUR_PROJECT_MARKER) {
        fwrite(STDERR, "Project $pid is not the dedicated e2e project; refusing to modify it.\n");
        exit(1);
    }
    return $pid;
}

function aur_require_test_user(string $username) : string
{
    if (strpos($username, 'aur_e2e_') !== 0 && strpos($username, 'aur.e2e') !== 0) {
        fwrite(STDERR, "Refusing to touch non-test user '$username'.\n");
        exit(1);
    }
    return $username;
}

function aur_random_password() : string
{
    // Mixed classes to satisfy REDCap password complexity rules
    return 'Aur' . bin2hex(random_bytes(12)) . '!9';
}

function aur_ensure_user(array $u, string $password) : void
{
    $username = $u['username'];
    $exists   = aur_query('SELECT ui_id FROM redcap_user_information WHERE username = ?', [ $username ])->fetch_assoc();
    if (!$exists) {
        $db = new \RedCapDB();
        $db->saveUser(null, $username, $u['first'], $u['last'], $username . (strpos($username, '@') === false ? '@example.invalid' : ''), '', '', '', null, '', 'API User Rights e2e test account', 0, $password, 'M/D/Y_12', '.', ',', 0, '', '');
    }
    $hasAuth = aur_query('SELECT username FROM redcap_auth WHERE username = ?', [ $username ])->fetch_assoc();
    $salt    = \Authentication::generatePasswordSalt();
    $hash    = \Authentication::hashPassword($password, $salt);
    if (!$hasAuth) {
        aur_query('INSERT INTO redcap_auth (username, password, password_salt, temp_pwd) VALUES (?, ?, ?, 0)', [ $username, $hash, $salt ]);
    } else {
        \Authentication::setUserPasswordAndSalt($username, $hash, $salt);
        aur_query('UPDATE redcap_auth SET temp_pwd = 0 WHERE username = ?', [ $username ]);
    }
    $email = strpos($username, '@') === false ? $username . '@example.invalid' : $username;
    aur_query(
        'UPDATE redcap_user_information SET user_firstname = ?, user_lastname = ?, user_email = ?, email_verify_code = NULL, user_suspended_time = NULL, super_user = 0 WHERE username = ?',
        [ $u['first'], $u['last'], $email, $username ]
    );
}

function aur_ensure_project(array $env) : int
{
    $sql = 'SELECT project_id FROM redcap_projects WHERE app_title = ? AND project_note = ? AND date_deleted IS NULL';
    if (!empty($env['pid'])) {
        $row = aur_query($sql . ' AND project_id = ?', [ AUR_PROJECT_TITLE, AUR_PROJECT_MARKER, (int) $env['pid'] ])->fetch_assoc();
        if ($row) {
            return (int) $row['project_id'];
        }
    }
    $row = aur_query($sql . ' ORDER BY project_id DESC LIMIT 1', [ AUR_PROJECT_TITLE, AUR_PROJECT_MARKER ])->fetch_assoc();
    if ($row) {
        return (int) $row['project_id'];
    }
    return (int) ExternalModules::createProject(AUR_PROJECT_TITLE, 0, AUR_PROJECT_MARKER);
}

function aur_ensure_rights(int $pid, string $username, array $rights) : void
{
    // Start from no privileges at all: many redcap_user_rights columns default to 1 (e.g. user_rights)
    $privilegeColumns = aur_query(
        "SELECT column_name AS name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'redcap_user_rights'
         AND data_type IN ('int', 'tinyint') AND column_name NOT IN ('project_id', 'role_id', 'group_id')",
        []
    );
    $allRights = [];
    while ($column = $privilegeColumns->fetch_assoc()) {
        $allRights[$column['name']] = 0;
    }
    $rights  = array_merge($allRights, $rights);
    $columns = array_merge([ 'project_id', 'username' ], array_keys($rights));
    $values  = array_merge([ $pid, $username ], array_values($rights));
    $updates = implode(', ', array_map(fn($c) => "`$c` = VALUES(`$c`)", array_keys($rights)));
    $sql     = 'INSERT INTO redcap_user_rights (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')'
        . ($updates ? " ON DUPLICATE KEY UPDATE $updates" : ' ON DUPLICATE KEY UPDATE username = username');
    aur_query($sql, $values);
}

function aur_ensure_token(int $pid, string $username) : string
{
    $row = aur_query('SELECT api_token FROM redcap_user_rights WHERE project_id = ? AND username = ?', [ $pid, $username ])->fetch_assoc();
    if (empty($row['api_token'])) {
        (new \RedCapDB())->setAPIToken($username, $pid);
        $row = aur_query('SELECT api_token FROM redcap_user_rights WHERE project_id = ? AND username = ?', [ $pid, $username ])->fetch_assoc();
    }
    return (string) $row['api_token'];
}

function aur_set_module_enabled(int $pid, bool $enabled) : void
{
    // 'enabled' is a reserved key that always requires a logged-in user with permission, so write it directly
    // (this is exactly what ExternalModules::enableForProject() stores).
    $moduleId = ExternalModules::getIdForPrefix(AUR_PREFIX);
    aur_query('DELETE FROM redcap_external_module_settings WHERE external_module_id = ? AND project_id = ? AND `key` = ?', [ $moduleId, $pid, ExternalModules::KEY_ENABLED ]);
    aur_query('INSERT INTO redcap_external_module_settings (external_module_id, project_id, `key`, type, value) VALUES (?, ?, ?, ?, ?)', [ $moduleId, $pid, ExternalModules::KEY_ENABLED, 'boolean', $enabled ? 'true' : 'false' ]);
}

function aur_setup(string $envFile, array $testUsers) : void
{
    $env      = aur_load_env($envFile);
    $password = getenv('AUR_E2E_PASSWORD') ?: ($env['password'] ?? aur_random_password());

    $pid = aur_ensure_project($env);
    // Surveys on so survey-related API methods exist in the project
    aur_query('UPDATE redcap_projects SET surveys_enabled = 1 WHERE project_id = ?', [ $pid ]);

    $users = [];
    foreach ($testUsers as $key => $u) {
        // Accounts that never log in get a random password that is not recorded anywhere
        aur_ensure_user($u, $u['login'] ? $password : aur_random_password());
        aur_ensure_rights($pid, $u['username'], $u['rights']);
        $users[$key] = [
            'username' => $u['username'],
            'token'    => aur_ensure_token($pid, $u['username']),
            'login'    => $u['login'],
        ];
    }
    aur_ensure_rights($pid, AUR_GHOST_USER, [ 'api_export' => 0 ]);

    $version = ExternalModules::getEnabledVersion(AUR_PREFIX);
    if (empty($version)) {
        fwrite(STDERR, "The module is not enabled system-wide; enable it in the Control Center first.\n");
        exit(1);
    }
    aur_set_module_enabled($pid, true);

    global $redcap_version;
    $baseUrl = rtrim(APP_PATH_WEBROOT_FULL, '/');
    $env     = [
        'baseUrl'    => getenv('AUR_E2E_BASE_URL') ?: $baseUrl,
        'apiUrl'     => getenv('AUR_E2E_API_URL') ?: 'http://localhost' . APP_PATH_WEBROOT_PARENT . 'api/',
        'versionDir' => 'redcap_v' . $redcap_version,
        // Where the EM framework is served from (redcap_vX/ExternalModules/ or an external_modules/ override)
        'extModUrl'  => rtrim(getenv('AUR_E2E_BASE_URL') ?: $baseUrl, '/') . '/' . ltrim(substr(APP_URL_EXTMOD, strlen(APP_PATH_WEBROOT_FULL)), '/'),
        'pid'        => $pid,
        'password'   => $password,
        'users'      => $users,
        'ghostUser'  => AUR_GHOST_USER,
    ];
    aur_write_env($envFile, $env);
    echo json_encode([ 'pid' => $pid, 'envFile' => $envFile, 'users' => array_column($users, 'username') ]) . "\n";
}

function aur_teardown(string $envFile, array $testUsers) : void
{
    $env = aur_load_env($envFile);
    foreach ($testUsers as $u) {
        aur_query('UPDATE redcap_user_information SET user_suspended_time = NOW() WHERE username = ?', [ $u['username'] ]);
        aur_query('UPDATE redcap_user_rights SET api_token = NULL WHERE username = ?', [ $u['username'] ]);
    }
    if (!empty($env['pid'])) {
        $pid = aur_require_pid($env);
        aur_query('UPDATE redcap_projects SET date_deleted = NOW() WHERE project_id = ?', [ $pid ]);
    }
    echo "Test users suspended, tokens revoked, test project marked deleted.\n";
}

$cmd  = $argv[1] ?? '';
$env  = aur_load_env($envFile);
$json = function (?string $s) {
    $decoded = json_decode($s ?? '', true);
    if (!is_array($decoded)) {
        fwrite(STDERR, "Expected a JSON object argument.\n");
        exit(1);
    }
    return $decoded;
};

switch ($cmd) {
    case 'setup':
        aur_setup($envFile, $testUsers);
        break;
    case 'teardown':
        aur_teardown($envFile, $testUsers);
        break;
    case 'set-rights':
        $pid = aur_require_pid($env);
        ExternalModules::setProjectSetting(AUR_PREFIX, $pid, 'allowed-api-methods-' . aur_require_test_user($argv[2] ?? ''), $json($argv[3] ?? null));
        echo "ok\n";
        break;
    case 'clear-rights':
        $pid = aur_require_pid($env);
        ExternalModules::removeProjectSetting(AUR_PREFIX, $pid, 'allowed-api-methods-' . aur_require_test_user($argv[2] ?? ''));
        echo "ok\n";
        break;
    case 'get-rights':
        $pid = aur_require_pid($env);
        echo json_encode(ExternalModules::getProjectSetting(AUR_PREFIX, $pid, 'allowed-api-methods-' . aur_require_test_user($argv[2] ?? ''))) . "\n";
        break;
    case 'set-project-default':
        $pid = aur_require_pid($env);
        ExternalModules::setProjectSetting(AUR_PREFIX, $pid, 'default-rights-json-project', json_encode($json($argv[2] ?? null)));
        echo "ok\n";
        break;
    case 'clear-project-default':
        $pid = aur_require_pid($env);
        ExternalModules::removeProjectSetting(AUR_PREFIX, $pid, 'default-rights-json-project');
        echo "ok\n";
        break;
    case 'get-project-setting':
        $pid = aur_require_pid($env);
        echo json_encode(ExternalModules::getProjectSetting(AUR_PREFIX, $pid, (string) ($argv[2] ?? ''))) . "\n";
        break;
    case 'set-module-enabled':
        $pid = aur_require_pid($env);
        aur_set_module_enabled($pid, ($argv[2] ?? '') === '1');
        echo "ok\n";
        break;
    default:
        fwrite(STDERR, "Unknown command '$cmd'. See the header of " . basename(__FILE__) . " for usage.\n");
        exit(1);
}
