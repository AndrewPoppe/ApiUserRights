<?php

namespace YaleREDCap\ApiUserRights;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../../../redcap_connect.php';

use ExternalModules\ExternalModules;

/**
 * Framework stand-in that records log() calls instead of writing them to the database
 * (Framework::log() always writes, even in test mode).
 */
class SpyFramework extends \ExternalModules\Framework
{
    public array $logged = [];
    public bool $throwOnLog = false;

    public function log($message, $parameters = [])
    {
        if ($this->throwOnLog) {
            throw new \Exception('Simulated logging failure');
        }
        $this->logged[] = [ $message, $parameters ];
        return 0;
    }
}

/**
 * Base class for the module's PHPUnit tests.
 *
 * Concrete test classes must live directly in tests/ (ModuleBaseTest derives the module directory from them).
 * Settings are kept in memory by the framework while testing; log() calls are captured by SpyFramework.
 * PHP warnings/notices/deprecations raised by module code are turned into test failures.
 */
abstract class ApiUserRightsTestCase extends \ExternalModules\ModuleBaseTest
{
    protected const PREFIX = 'api_user_rights';

    /** @var ApiUserRights */
    public $module;
    protected SpyFramework $spy;
    protected int $exitCount = 0;
    private $realFramework;
    private int $previousErrorReporting;

    public function setUp() : void
    {
        parent::setUp();
        $this->previousErrorReporting = error_reporting(E_ALL);
        $moduleDir = realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR;
        $testsDir  = realpath(__DIR__) . DIRECTORY_SEPARATOR;
        set_error_handler(function ($errno, $errstr, $errfile, $errline) use ($moduleDir, $testsDir) {
            $inModuleCode = strpos($errfile, $moduleDir) === 0 && strpos($errfile, $testsDir) !== 0;
            if (!$inModuleCode || !(error_reporting() & $errno)) {
                return false;
            }
            throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
        });

        $this->realFramework = $this->module->framework;
        $this->spy           = new SpyFramework($this->module);
        $this->exitCount     = 0;
        ExternalModules::$exitAfterHookAction = function () {
            $this->exitCount++;
        };
        http_response_code(200);
    }

    public function tearDown() : void
    {
        $this->module->framework = $this->realFramework;
        restore_error_handler();
        error_reporting($this->previousErrorReporting);
        ExternalModules::setUsername(null);
        ExternalModules::setSuperUser(null);
        unset($_GET['pid']);
        parent::tearDown();
    }

    /**
     * Call redcap_module_api_before the same way REDCap's API/index.php does.
     * @return mixed the hook result REDCap would see (null = allowed, string = rejection message)
     */
    protected function callApiBefore($projectId, array $post)
    {
        return ExternalModules::callHook('redcap_module_api_before', [ $projectId, $post ], self::PREFIX);
    }

    /** The framework instance the module had before the spy was installed. */
    protected function realFramework()
    {
        return $this->realFramework;
    }

    protected function expectedRejection(string $message) : string
    {
        return ExternalModules::tt('em_errors_178', self::PREFIX, $message);
    }

    protected function allRights(int $value) : array
    {
        $rights = [];
        foreach ( ApiUserRights::$methods as $method ) {
            $rights[$method['methodCode']] = $value;
        }
        return $rights;
    }

    /**
     * Find an existing project user (with a REDCap account) to use for read-only lookups.
     * @return array{0:int,1:string}
     */
    protected function findProjectUser() : array
    {
        $row = $this->realFramework->query(
            'SELECT r.project_id, r.username FROM redcap_user_rights r
             JOIN redcap_user_information i ON i.username = r.username
             JOIN redcap_projects p ON p.project_id = r.project_id
             WHERE p.date_deleted IS NULL AND r.username REGEXP ? ORDER BY r.project_id LIMIT 1',
            [ '^[a-z0-9_]+$' ]
        )->fetch_assoc();
        if (!$row) {
            $this->markTestSkipped('No project user found in this REDCap database.');
        }
        return [ (int) $row['project_id'], $row['username'] ];
    }
}
