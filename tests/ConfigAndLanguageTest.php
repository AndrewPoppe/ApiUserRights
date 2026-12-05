<?php

namespace YaleREDCap\ApiUserRights;

require_once __DIR__ . '/ApiUserRightsTestCase.php';

/**
 * Static consistency checks of config.json, the language file and the JavaScript.
 */
class ConfigAndLanguageTest extends ApiUserRightsTestCase
{
    private const MODULE_DIR = __DIR__ . '/..';

    private function config() : array
    {
        return json_decode(file_get_contents(self::MODULE_DIR . '/config.json'), true);
    }

    private function langKeys() : array
    {
        $ini = parse_ini_file(self::MODULE_DIR . '/lang/English.ini');
        $this->assertIsArray($ini, 'lang/English.ini must parse');
        return array_keys($ini);
    }

    public function testConfigDeclaresSupportedVersions() : void
    {
        $config = $this->config();
        $this->assertIsInt($config['framework-version']);
        $this->assertGreaterThanOrEqual(16, $config['framework-version']);
        // Framework version 16 requires REDCap 14.6.4 (redcap_module_api_before needs 14.1.5)
        $this->assertTrue(version_compare($config['compatibility']['redcap-version-min'], '14.6.4', '>='));
        $this->assertTrue(version_compare(PHP_VERSION, $config['compatibility']['php-version-min'], '>='));
    }

    public function testEveryAjaxActionIsDeclaredAndHandled() : void
    {
        $declared = $this->config()['auth-ajax-actions'];
        $php      = file_get_contents(self::MODULE_DIR . '/ApiUserRights.php');
        $js       = file_get_contents(self::MODULE_DIR . '/api_user_rights.js');
        preg_match_all("/API_USER_RIGHTS\.ajax\('([A-Za-z]+)'/", $js, $matches);
        foreach ( array_unique($matches[1]) as $action ) {
            $this->assertContains($action, $declared, "JS calls undeclared ajax action $action");
        }
        foreach ( $declared as $action ) {
            $this->assertStringContainsString("case '$action':", $php, "Ajax action $action is not handled");
        }
    }

    public function testEveryLanguageKeyUsedExists() : void
    {
        $keys = $this->langKeys();
        $used = [];
        foreach ( glob(self::MODULE_DIR . '/*.php') as $file ) {
            preg_match_all("/->tt\(\s*'([A-Za-z0-9_]+)'/", file_get_contents($file), $m);
            $used = array_merge($used, $m[1]);
        }
        preg_match_all("/API_USER_RIGHTS\.tt\(\s*'([A-Za-z0-9_]+)'/", file_get_contents(self::MODULE_DIR . '/api_user_rights.js'), $m);
        $used = array_merge($used, $m[1]);
        foreach ( ApiUserRights::$methods as $method ) {
            if ( !empty($method['ttCode']) ) {
                $used[] = $method['ttCode'];
            }
        }
        $config = $this->config();
        $used[] = $config['tt_name'];
        $used[] = $config['tt_description'];

        $missing = array_values(array_diff(array_unique($used), $keys));
        $this->assertSame([], $missing, 'Language keys used but not defined in lang/English.ini (keys are case-sensitive)');
    }

    public function testJavascriptAvoidsApisMissingFromCurrentBrowsersAndLibraries() : void
    {
        $js = file_get_contents(self::MODULE_DIR . '/api_user_rights.js');
        $this->assertStringNotContainsString('Array.concat(', $js, 'Array.concat does not exist in modern browsers');
        $this->assertStringNotContainsString('onOpen', $js, 'SweetAlert2 v11 uses didOpen');
        $this->assertStringNotContainsString("position: 'middle'", $js);
        $this->assertStringNotContainsString('fileSave', $js, 'REDCap does not bundle the DataTables Buttons extension');
        $this->assertStringNotContainsString('console.log', $js);
    }

    public function testPageDoesNotLoadASecondCopyOfDataTables() : void
    {
        $page = file_get_contents(self::MODULE_DIR . '/api_user_rights.php');
        $this->assertStringNotContainsString('cdn.datatables.net', $page);
        $this->assertStringNotContainsString('onclick=', $page);
    }
}
