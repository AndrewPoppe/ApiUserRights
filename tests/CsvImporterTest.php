<?php

namespace YaleREDCap\ApiUserRights;

require_once __DIR__ . '/ApiUserRightsTestCase.php';

/**
 * CSV parsing and validation. Uses an existing project user for read-only membership lookups; module settings
 * are in memory. import() is not called here because it writes to REDCap's log (covered by the e2e tests).
 */
class CsvImporterTest extends ApiUserRightsTestCase
{
    private int $pid;
    private string $user;

    public function setUp() : void
    {
        parent::setUp();
        [ $this->pid, $this->user ] = $this->findProjectUser();
    }

    private function importer(string $csv, ?string $groupId = null) : CsvImporter
    {
        $importer = new CsvImporter($this->module, $csv, $this->pid, $groupId);
        $importer->parseCsvString();
        return $importer;
    }

    public function testExcelStyleCsvWithBomCrlfAndTrailingBlankLines() : void
    {
        $importer = $this->importer("\xEF\xBB\xBFusername,record_export,metadata_export\r\n" . strtoupper($this->user) . ",1,0\r\n\r\n");
        $this->assertTrue($importer->contentsValid(), implode('; ', $importer->errorMessages));
        $this->assertSame([ [ 'user' => $this->user, 'permissions' => [ 'record_export' => 1, 'metadata_export' => 0 ] ] ], $importer->cleanContents);
    }

    public function testCarriageReturnOnlyLineEndingsAndQuotedFields() : void
    {
        $importer = $this->importer("\"username\",\"record_export\"\r\"{$this->user}\",\"1\"\r");
        $this->assertTrue($importer->contentsValid(), implode('; ', $importer->errorMessages));
        $this->assertSame(1, $importer->cleanContents[0]['permissions']['record_export']);
    }

    public function testMissingUsernameColumnIsReported() : void
    {
        $importer = $this->importer("user,record_export\n{$this->user},1\n");
        $this->assertFalse($importer->contentsValid());
        $this->assertContains($this->module->framework->tt('missing_username_column'), $importer->errorMessages);
    }

    public function testUnknownUsersAreReportedNotThrown() : void
    {
        $importer = $this->importer("username,record_export\naur_unit_no_such_user,1\n");
        $this->assertFalse($importer->contentsValid());
        $this->assertContains('aur_unit_no_such_user', $importer->badUsers);
        $this->assertContains($this->module->framework->tt('invalid_usernames'), $importer->errorMessages);
    }

    public function testUsersOutsideTheManagersDagAreRejected() : void
    {
        $importer = $this->importer("username,record_export\n{$this->user},1\n", '-1');
        $this->assertFalse($importer->contentsValid());
        $this->assertContains($this->user, $importer->badUsers);
    }

    public function testUnknownAndDuplicateMethodsAreReported() : void
    {
        $importer = $this->importer("username,not_a_method,record_export,record_export\n{$this->user},1,1,1\n");
        $this->assertFalse($importer->contentsValid());
        $this->assertContains('not_a_method', $importer->badMethods);
        $this->assertContains($this->module->framework->tt('duplicate_method') . ' record_export', $importer->errorMessages);
    }

    public function testInvalidValuesAreReported() : void
    {
        foreach ( [ '2', 'yes', '', '1.0', '-1' ] as $value ) {
            $importer = $this->importer("username,record_export\n{$this->user},$value\n");
            $this->assertFalse($importer->contentsValid(), "value '$value' must be rejected");
        }
    }

    public function testDuplicateUsersAreReported() : void
    {
        $importer = $this->importer("username,record_export\n{$this->user},1\n{$this->user},0\n");
        $this->assertFalse($importer->contentsValid());
        $this->assertContains($this->module->framework->tt('duplicate_username') . ' ' . $this->user, $importer->errorMessages);
    }

    public function testRowsWithTheWrongNumberOfColumnsAreReported() : void
    {
        $importer = $this->importer("username,record_export,metadata_export\n{$this->user},1\n");
        $this->assertFalse($importer->contentsValid());
        $this->assertContains($this->module->framework->tt('invalid_row_length', 2), $importer->errorMessages);
    }

    public function testEmptyFileIsReported() : void
    {
        foreach ( [ '', "\r\n\r\n", "\xEF\xBB\xBF" ] as $csv ) {
            $importer = $this->importer($csv);
            $this->assertFalse($importer->contentsValid());
            $this->assertContains($this->module->framework->tt('no_valid_rows'), $importer->errorMessages);
        }
    }

    public function testOmittedColumnsKeepCurrentRightsInThePreview() : void
    {
        $this->module->setProjectSetting('allowed-api-methods-' . $this->user, [ 'metadata_export' => 1 ] + $this->allRights(0), $this->pid);
        $importer = $this->importer("username,record_export\n{$this->user},1\n");
        $this->assertTrue($importer->contentsValid(), implode('; ', $importer->errorMessages));
        $html = $importer->getUpdateTable();
        $this->assertStringContainsString('aur-confirm-import', $html);
        $row = $importer->proposed[0];
        $this->assertTrue($row['changes']);
        $this->assertSame([ 'current' => 0, 'proposed' => 1 ], $row['permissions']['record_export']);
        $this->assertSame(1, $row['permissions']['metadata_export']);
    }

    public function testPreviewWithNoChangesDisablesConfirm() : void
    {
        $importer = $this->importer("username,record_export\n{$this->user},0\n");
        $this->assertTrue($importer->contentsValid());
        $html = $importer->getUpdateTable();
        $this->assertFalse($importer->proposed[0]['changes']);
        $this->assertMatchesRegularExpression('/aur-confirm-import"[^>]*disabled/', $html);
    }
}
