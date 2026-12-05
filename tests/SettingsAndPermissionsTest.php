<?php

namespace YaleREDCap\ApiUserRights;

require_once __DIR__ . '/ApiUserRightsTestCase.php';

use ExternalModules\ExternalModules;

/**
 * Who may manage API user rights, and protection of the module's settings from the generic
 * module-configuration endpoints. Uses existing users for read-only permission lookups.
 */
class SettingsAndPermissionsTest extends ApiUserRightsTestCase
{
    private function findUser(string $where) : array
    {
        $row = $this->realFramework()->query(
            "SELECT r.project_id, r.username FROM redcap_user_rights r
             JOIN redcap_user_information i ON i.username = r.username
             JOIN redcap_projects p ON p.project_id = r.project_id
             WHERE p.date_deleted IS NULL AND i.user_suspended_time IS NULL AND r.role_id IS NULL AND $where
             ORDER BY r.project_id LIMIT 1",
            []
        )->fetch_assoc();
        if ( !$row ) {
            $this->markTestSkipped("No user matching: $where");
        }
        return [ (int) $row['project_id'], $row['username'] ];
    }

    private function findSuperUser() : string
    {
        $row = $this->realFramework()->query('SELECT username FROM redcap_user_information WHERE super_user = 1 AND user_suspended_time IS NULL ORDER BY username LIMIT 1', [])->fetch_assoc();
        if ( !$row ) {
            $this->markTestSkipped('No super user found');
        }
        return $row['username'];
    }

    /** A project the given user has no user rights entry in. */
    private function findProjectWithoutUser(string $username) : int
    {
        $row = $this->realFramework()->query(
            'SELECT p.project_id FROM redcap_projects p WHERE p.date_deleted IS NULL
             AND EXISTS (SELECT 1 FROM redcap_user_rights r WHERE r.project_id = p.project_id)
             AND NOT EXISTS (SELECT 1 FROM redcap_user_rights r WHERE r.project_id = p.project_id AND r.username = ?)
             ORDER BY p.project_id LIMIT 1',
            [ $username ]
        )->fetch_assoc();
        if ( !$row ) {
            $this->markTestSkipped("No project without $username");
        }
        return (int) $row['project_id'];
    }

    private function actAs(string $username, $pid) : void
    {
        ExternalModules::setUsername($username);
        $_GET['pid'] = $pid;
    }

    private function ajax(string $action, $pid, array $payload = [])
    {
        return $this->module->redcap_module_ajax($action, $payload, $pid, null, null, null, null, null, null, null, null, null, null, null);
    }

    public function testRightsSettingsCannotBeWrittenThroughModuleConfiguration() : void
    {
        $this->assertIsString($this->module->validateSettings([ 'allowed-api-methods-someone' => [ 'record_export' => 1 ] ]));
        $this->assertIsString($this->module->validateSettings([ 'enabled' => true, 'allowed-api-methods-' => '1' ]));
        // The settings table matches keys case-, accent- and trailing-space-insensitively
        foreach ( [ 'Allowed-api-methods-someone', 'ALLOWED-API-METHODS-SOMEONE', "\u{00C1}llowed-api-methods-someone", 'allowed-api-methods-someone ',
                    'Default-rights-json-project', 'DEFAULT-RIGHTS-JSON-SYSTEM', 'default-rights-json-project ', 'undefined' ] as $key ) {
            $this->assertIsString($this->module->validateSettings([ $key => json_encode([ 'record_export' => 1 ]) ]), $key);
        }
    }

    public function testFrameworkSettingsInTheDialogCanStillBeSaved() : void
    {
        $this->assertNull($this->module->validateSettings([
            'enabled'                    => true,
            'discoverable-in-project'    => false,
            'reserved-language-system'   => '',
            'reserved-language-project'  => '',
            'default-rights-json-system' => json_encode([ 'record_export' => 1 ]),
        ]));
    }

    public function testDefaultRightsMustBeValidJson() : void
    {
        foreach ( [ 'not json', '[1,2]', json_encode([ 'not_a_method' => 1 ]), json_encode([ 'record_export' => 2 ]), [ 'record_export' => 1 ] ] as $bad ) {
            $this->assertIsString($this->module->validateSettings([ 'default-rights-json-system' => $bad ]), json_encode($bad));
        }
        $this->assertNull($this->module->validateSettings([ 'default-rights-json-system' => json_encode([ 'record_export' => 1, 'version_export' => '0' ]) ]));
        $this->assertNull($this->module->validateSettings([ 'default-rights-json-system' => null ]));
    }

    public function testProjectDefaultsRequireUserRightsPrivileges() : void
    {
        [ $pid, $username ] = $this->findUser("r.user_rights = '0' AND i.super_user = 0");
        $this->actAs($username, $pid);
        $this->assertFalse($this->module->canManageApiRights($pid));

        $changed = json_encode([ 'record_export' => 1 ]);
        $this->assertSame($this->module->framework->tt('error_default_rights_permission'), $this->module->validateSettings([ 'default-rights-json-project' => $changed ]));
        // Saving the dialog without changing the defaults (e.g. to change another setting) is allowed
        $this->assertNull($this->module->validateSettings([ 'default-rights-json-project' => null ]));
        $this->assertNull($this->module->validateSettings([ 'default-rights-json-project' => json_encode($this->allRights(0)) ]));
    }

    public function testRemovingProjectDefaultsCountsAsAChangeWhenSystemDefaultsDiffer() : void
    {
        [ $pid, $username ] = $this->findUser("r.user_rights = '0' AND i.super_user = 0");
        $this->actAs($username, $pid);
        $this->module->setSystemSetting('default-rights-json-system', json_encode([ 'record_export' => 1 ]));
        $this->module->setProjectSetting('default-rights-json-project', json_encode($this->allRights(0)), $pid);

        // Each of these would make record_export fall back to the system default (allowed)
        $withoutRecordExport = $this->allRights(0);
        unset($withoutRecordExport['record_export']);
        foreach ( [ null, '{}', '[]', json_encode($withoutRecordExport) ] as $value ) {
            $this->assertSame($this->module->framework->tt('error_default_rights_permission'), $this->module->validateSettings([ 'default-rights-json-project' => $value ]), json_encode($value));
        }
        // A real no-op is still fine
        $this->assertNull($this->module->validateSettings([ 'default-rights-json-project' => json_encode($this->allRights(0)) ]));
    }

    public function testUnchangedSaveIsAllowedWhenOnlySystemDefaultsExist() : void
    {
        [ $pid, $username ] = $this->findUser("r.user_rights = '0' AND i.super_user = 0");
        $this->actAs($username, $pid);
        $this->module->setSystemSetting('default-rights-json-system', json_encode([ 'record_export' => 1 ]));
        $this->assertNull($this->module->validateSettings([ 'default-rights-json-project' => null ]));
    }

    public function testDagRestrictedManagersCannotChangeProjectDefaults() : void
    {
        [ $pid, $username ] = $this->findUser("r.user_rights = '1' AND i.super_user = 0 AND r.group_id IS NOT NULL");
        $this->actAs($username, $pid);
        $this->assertTrue($this->module->canManageApiRights($pid));
        $this->assertNotNull($this->module->getManagerGroupId($pid));
        $this->assertFalse($this->module->canManageProjectDefaults($pid));
        $this->assertSame($this->module->framework->tt('error_default_rights_permission'), $this->module->validateSettings([ 'default-rights-json-project' => json_encode([ 'record_export' => 1 ]) ]));
    }

    public function testUsersWithoutUserRightsCannotUseThePageOrAjax() : void
    {
        [ $pid, $username ] = $this->findUser("r.user_rights = '0' AND i.super_user = 0");
        $this->actAs($username, $pid);
        $this->assertNull($this->module->redcap_module_link_check_display($pid, [ 'url' => 'x' ]));
        foreach ( [ 'getApiUserRights', 'saveApiUserRights', 'importRightsCsv', 'saveApiUserRightsSnapshot', 'getSnapshotsInfo', 'downloadSnapshot' ] as $action ) {
            $this->assertSame('error', $this->ajax($action, $pid)['status'] ?? null, $action);
        }
    }

    public function testProjectUsersWithUserRightsCanManage() : void
    {
        [ $pid, $username ] = $this->findUser("r.user_rights = '1' AND i.super_user = 0");
        $this->actAs($username, $pid);
        $this->assertTrue($this->module->canManageApiRights($pid));
        $this->assertSame([ 'url' => 'x' ], $this->module->redcap_module_link_check_display($pid, [ 'url' => 'x' ]));
    }

    public function testSuperUsersCanManageEvenWhenNotProjectUsers() : void
    {
        $superUser = $this->findSuperUser();
        $pid       = $this->findProjectWithoutUser($superUser);
        $this->actAs($superUser, $pid);
        $this->assertNull($this->module->framework->getUser()->getRights($pid), 'precondition: not a project user');
        $this->assertTrue($this->module->canManageApiRights($pid));
        $this->assertNull($this->module->getManagerGroupId($pid));

        $response = $this->ajax('getApiUserRights', $pid);
        $this->assertSame('ok', $response['status'] ?? null, json_encode($response));
        $this->assertSame(array_column(ApiUserRights::$methods, 'methodCode'), $response['methodCodes']);
        $this->assertSame($this->module->getProjectUsernames($pid), array_column($response['users'], 'username'));
        foreach ( $response['users'] as $user ) {
            $this->assertIsString($user['name']);
        }
        $this->assertSame([], $this->spy->logged, 'reading rights must not log or persist anything');
    }

    public function testSavingRightsRejectsInvalidInputWithMessages() : void
    {
        // A project id with no project, so nothing real could be written if validation ever regressed
        $pid = 2147483000;
        $this->actAs($this->findSuperUser(), $pid);
        $response = $this->ajax('saveApiUserRights', $pid, [ 'user' => 'aur_unit_no_such_user', 'rights' => [ 'record_export' => 1 ] ]);
        $this->assertSame('error', $response['status']);
        $this->assertNotEmpty($response['errors']);
    }

    public function testNoProjectContextMeansNoAccess() : void
    {
        $this->assertFalse($this->module->canManageApiRights(null));
        $this->assertSame('error', $this->ajax('getApiUserRights', null)['status'] ?? null);
    }
}
