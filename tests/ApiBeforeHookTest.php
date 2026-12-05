<?php

namespace YaleREDCap\ApiUserRights;

require_once __DIR__ . '/ApiUserRightsTestCase.php';

/**
 * Enforcement through redcap_module_api_before, called the way REDCap's API/index.php calls it.
 * Settings are in memory (framework test mode), so these tests do not touch the database.
 */
class ApiBeforeHookTest extends ApiUserRightsTestCase
{
    private const PID  = 987654321;
    private const USER = 'aur_unit_user';

    private function post(string $content, string $action, array $extra = []) : array
    {
        // REDCap passes its normalized request with the computed action merged in
        return array_merge([ 'content' => $content, 'action' => $action, 'username' => self::USER, 'projectid' => (string) self::PID ], $extra);
    }

    private function storeRights(array $rights, string $user = self::USER) : void
    {
        $this->module->setProjectSetting('allowed-api-methods-' . $user, $rights, self::PID);
    }

    public function testEveryMethodResolvesToItself() : void
    {
        foreach ( ApiUserRights::$methods as $method ) {
            $resolved = $this->module->determineApiMethod([ 'content' => $method['content'], 'action' => $method['action'] ]);
            $this->assertSame($method['methodCode'], $resolved['methodCode'] ?? null);
        }
        $this->assertSame('file_import', $this->module->determineApiMethod([ 'content' => 'file', 'action' => 'import_app' ])['methodCode']);
        $this->assertFalse($this->module->determineApiMethod([ 'content' => 'arm', 'action' => 'switch' ]));
        $this->assertFalse($this->module->determineApiMethod([ 'content' => 'record', 'action' => 'Export' ]));
        $this->assertFalse($this->module->determineApiMethod([]));
    }

    public function testAllowedMethodPassesThrough() : void
    {
        $this->storeRights([ 'record_export' => 1 ] + $this->allRights(0));
        $this->assertNull($this->callApiBefore(self::PID, $this->post('record', 'export')));
        $this->assertSame(0, $this->exitCount);
        $this->assertSame([], $this->spy->logged);
    }

    public function testDeniedMethodIsRejectedThroughTheHookReturnValue() : void
    {
        $this->expectOutputString('');
        $this->storeRights([ 'record_export' => 1 ] + $this->allRights(0));
        $result = $this->callApiBefore(self::PID, $this->post('record', 'import', [ 'data' => '[]' ]));
        $this->assertSame($this->expectedRejection($this->module->framework->tt('permission_denied')), $result);
        $this->assertSame(0, $this->exitCount, 'Denials must not rely on exitAfterHook()');
        $this->assertSame('API Method Not Allowed', $this->spy->logged[0][0] ?? null);
        $this->assertSame('record_import', $this->spy->logged[0][1]['methodCode'] ?? null);
    }

    public function testDenialStillHappensWhenLoggingFails() : void
    {
        $this->storeRights($this->allRights(0));
        $this->spy->throwOnLog = true;
        $result = $this->callApiBefore(self::PID, $this->post('version', 'export'));
        $this->assertIsString($result, 'Enforcement must fail closed when logging throws (e.g. ?NOAUTH requests)');
    }

    public function testDenialStillHappensForNoAuthRequests() : void
    {
        // Any API caller can add ?NOAUTH. The real framework's log() then throws (this module does not enable
        // no-auth logging), which must not turn a denial into an allow. log() throws before writing anything.
        $config = json_decode(file_get_contents(__DIR__ . '/../config.json'), true);
        $this->assertEmpty($config['enable-no-auth-logging'] ?? false);
        $this->storeRights($this->allRights(0));
        $this->module->framework = $this->realFramework();
        $_GET['NOAUTH'] = '';
        try {
            $result = $this->callApiBefore(self::PID, $this->post('version', 'export'));
        } finally {
            unset($_GET['NOAUTH']);
        }
        $this->assertSame($this->expectedRejection($this->module->framework->tt('permission_denied')), $result);
    }

    public function testRequestsWithoutAProjectAreIgnored() : void
    {
        $this->assertNull($this->callApiBefore(null, [ 'content' => 'version', 'action' => 'export' ]));
        $this->assertNull($this->callApiBefore(null, [ 'content' => 'project', 'action' => 'import', 'data' => '<xml/>', 'username' => 'x', 'projectid' => '1' ]));
    }

    public function testTheHookProjectIdIsAuthoritative() : void
    {
        // Rights in PID allow version export; a spoofed projectid must not change which project's rights apply
        $this->storeRights([ 'version_export' => 1 ] + $this->allRights(0));
        $post = $this->post('version', 'export', [ 'projectid' => '1' ]);
        $this->assertNull($this->callApiBefore(self::PID, $post));
    }

    public function testExemptRequestsAreNotGated() : void
    {
        $this->storeRights($this->allRights(0));
        foreach ( ApiUserRights::$exemptRequests as $content => $actions ) {
            foreach ( $actions as $action ) {
                $this->assertNull($this->callApiBefore(self::PID, $this->post($content, $action)), "$content/$action");
            }
        }
        // Only the listed actions are exempt (e.g. a future tableau/export endpoint would be rejected)
        $this->assertIsString($this->callApiBefore(self::PID, $this->post('tableau', 'export')));
        $this->assertIsString($this->callApiBefore(self::PID, $this->post('fieldValidation', 'import', [ 'data' => '[]' ])));
    }

    public function testUnrecognizedRequestsAreRejected() : void
    {
        $this->storeRights($this->allRights(1));
        $expected = $this->expectedRejection($this->module->framework->tt('invalid_request'));
        $this->assertSame($expected, $this->callApiBefore(self::PID, $this->post('someFutureContent', 'export')));
        $this->assertSame($expected, $this->callApiBefore(self::PID, $this->post('arm', 'switch')));
    }

    public function testNewSurveyAccessCodeMethodIsGated() : void
    {
        $this->storeRights($this->allRights(0));
        $this->assertIsString($this->callApiBefore(self::PID, $this->post('surveyAccessCode', 'export')));
        $this->storeRights([ 'surveyAccessCode_export' => 1 ] + $this->allRights(0));
        $this->assertNull($this->callApiBefore(self::PID, $this->post('surveyAccessCode', 'export')));
    }

    public function testUsersWithoutStoredRightsGetDefaultsAndNothingIsPersisted() : void
    {
        $this->module->setSystemSetting('default-rights-json-system', json_encode([ 'version_export' => 1, 'metadata_export' => 1 ]));
        $this->module->setProjectSetting('default-rights-json-project', json_encode([ 'metadata_export' => 0 ]), self::PID);

        $this->assertNull($this->callApiBefore(self::PID, $this->post('version', 'export')), 'system default applies');
        $this->assertIsString($this->callApiBefore(self::PID, $this->post('metadata', 'export')), 'project default overrides system');
        $this->assertIsString($this->callApiBefore(self::PID, $this->post('record', 'export')), 'base default is deny');
        $this->assertNull($this->module->getProjectSetting('allowed-api-methods-' . self::USER, self::PID), 'enforcement must not write settings');
    }

    public function testNoDefaultsMeansDenyEverything() : void
    {
        foreach ( ApiUserRights::$methods as $method ) {
            $this->assertIsString($this->callApiBefore(self::PID, $this->post($method['content'], $method['action'])), $method['methodCode']);
        }
    }

    public function testStoredRightsMissingANewerMethodFallBackToTheDefault() : void
    {
        $this->module->setProjectSetting('default-rights-json-project', json_encode([ 'record_randomize' => 1, 'version_export' => 1 ]), self::PID);
        $this->storeRights([ 'version_export' => 0 ]); // saved before record_randomize existed
        $this->assertNull($this->callApiBefore(self::PID, $this->post('record', 'randomize')));
        $this->assertIsString($this->callApiBefore(self::PID, $this->post('version', 'export')), 'stored values win over defaults');
    }

    public function testLegacyRightsKeyedByMethodNameAreUnderstood() : void
    {
        $this->storeRights([ 'Export Records' => 1, 'Import Records' => 0 ]);
        $this->assertNull($this->callApiBefore(self::PID, $this->post('record', 'export')));
        $this->assertIsString($this->callApiBefore(self::PID, $this->post('record', 'import')));
    }

    public function testNonNumericStoredValuesAreTreatedAsDenied() : void
    {
        $this->storeRights([ 'version_export' => 'yes', 'metadata_export' => '1' ] + $this->allRights(0));
        $this->assertIsString($this->callApiBefore(self::PID, $this->post('version', 'export')));
        $this->assertNull($this->callApiBefore(self::PID, $this->post('metadata', 'export')));
    }

    public function testUsernamesAreMatchedCaseInsensitively() : void
    {
        $this->storeRights([ 'version_export' => 1 ] + $this->allRights(0), 'aur_unit_user');
        $this->assertNull($this->callApiBefore(self::PID, $this->post('version', 'export', [ 'username' => 'AUR_Unit_User' ])));
    }

}
