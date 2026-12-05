<?php

namespace YaleREDCap\ApiUserRights;

require_once __DIR__ . '/ApiUserRightsTestCase.php';

class RightsCheckerTest extends ApiUserRightsTestCase
{
    private int $pid;
    private string $user;

    public function setUp() : void
    {
        parent::setUp();
        [ $this->pid, $this->user ] = $this->findProjectUser();
    }

    public function testValidRightsAreNormalizedAndMergedWithCurrentRights() : void
    {
        $this->module->setProjectSetting('allowed-api-methods-' . $this->user, [ 'metadata_export' => 1 ] + $this->allRights(0), $this->pid);
        $checker = new RightsChecker($this->module, '  ' . strtoupper($this->user) . ' ', [ 'record_export' => '1', 'version_export' => 0 ], $this->pid);
        $this->assertTrue($checker->isValid(), implode('; ', $checker->getErrorMessages()));
        $this->assertSame($this->user, $checker->getUsername());
        $clean = $checker->getCleanRights();
        $this->assertSame(array_keys($this->allRights(0)), array_keys($clean));
        $this->assertSame(1, $clean['record_export']);
        $this->assertSame(1, $clean['metadata_export'], 'omitted methods keep their current value');
        $this->assertSame(0, $clean['version_export']);
    }

    public function testInvalidValuesAreRejected() : void
    {
        foreach ( [ 'abc', '1abc', '2', '1.5', [ 1 ], -1, null ] as $value ) {
            $checker = new RightsChecker($this->module, $this->user, [ 'record_export' => $value ], $this->pid);
            $this->assertFalse($checker->isValid(), 'value ' . json_encode($value) . ' must be rejected');
        }
    }

    public function testUnknownMethodsAreRejected() : void
    {
        $checker = new RightsChecker($this->module, $this->user, [ 'not_a_method' => 1 ], $this->pid);
        $this->assertFalse($checker->isValid());
        $this->assertContains('not_a_method', $checker->badMethods);
    }

    public function testUsersOutsideTheProjectOrDagAreRejected() : void
    {
        $this->assertFalse((new RightsChecker($this->module, 'aur_unit_no_such_user', [ 'record_export' => 1 ], $this->pid))->isValid());
        $this->assertFalse((new RightsChecker($this->module, '', [ 'record_export' => 1 ], $this->pid))->isValid());
        $this->assertFalse((new RightsChecker($this->module, $this->user, [ 'record_export' => 1 ], $this->pid, '-1'))->isValid());
    }
}
