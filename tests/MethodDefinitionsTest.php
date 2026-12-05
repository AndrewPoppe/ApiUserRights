<?php

namespace YaleREDCap\ApiUserRights;

require_once __DIR__ . '/ApiUserRightsTestCase.php';

/**
 * Keeps ApiUserRights::$methods in sync with the REDCap version the module is running on.
 */
class MethodDefinitionsTest extends ApiUserRightsTestCase
{
    public function testMethodCodesAreUniqueAndDerivedFromContentAndAction() : void
    {
        $codes = array_column(ApiUserRights::$methods, 'methodCode');
        $this->assertSame(count($codes), count(array_unique($codes)), 'methodCode values must be unique');
        foreach ( ApiUserRights::$methods as $method ) {
            $this->assertSame($method['content'] . '_' . $method['action'], $method['methodCode']);
            $this->assertNotEmpty($method['method']);
            $this->assertNotEmpty($method['area']);
        }
    }

    public function testEveryLabelExistsAndIsUnique() : void
    {
        global $lang;
        $labels = [];
        $moduleLang = parse_ini_file(__DIR__ . '/../lang/English.ini');
        foreach ( ApiUserRights::$methods as $method ) {
            if ( !empty($method['ttCode']) ) {
                $this->assertArrayHasKey($method['ttCode'], $moduleLang, $method['methodCode'] . ' ttCode');
            } else {
                $this->assertArrayHasKey($method['langCode'], $lang, $method['methodCode'] . ' langCode');
            }
            $this->assertArrayHasKey($method['langCodeArea'], $lang, $method['methodCode'] . ' langCodeArea');
            $labels[] = $this->module->getMethodLabel($method);
        }
        $this->assertSame([], array_keys(array_filter(array_count_values($labels), fn($n) => $n > 1)), 'Duplicate method labels');
    }

    public function testLabelsFallBackToEnglishNamesWhenALanguageKeyIsMissing() : void
    {
        $method = [ 'langCode' => 'aur_no_such_key', 'method' => 'Some Method', 'langCodeArea' => 'aur_no_such_area', 'area' => 'Some Area' ];
        $this->assertSame('Some Method', $this->module->getMethodLabel($method));
        $this->assertSame('Some Area', $this->module->getAreaLabel($method));
    }

    public function testLabelsMatchTheApiPlaygroundDefinitions() : void
    {
        global $lang;
        $byRcCode = [];
        foreach ( \APIPlayground::getAPIsArray() as $area => $methods ) {
            foreach ( $methods as $rcCode => $label ) {
                $byRcCode[$rcCode] = [ 'area' => $area, 'label' => $label ];
            }
        }
        foreach ( ApiUserRights::$methods as $method ) {
            $rcCode = $method['methodCodeRC'];
            if (!isset($byRcCode[$rcCode])) {
                continue; // Not a playground method (e.g. attachment, projectMigration)
            }
            $this->assertSame($byRcCode[$rcCode]['label'], $lang[$method['langCode']], "Label for {$method['methodCode']}");
            $this->assertSame($byRcCode[$rcCode]['area'], $lang[$method['langCodeArea']], "Area for {$method['methodCode']}");
        }
    }

    public function testEveryApiPlaygroundMethodIsGated() : void
    {
        $gated = array_column(ApiUserRights::$methods, 'methodCodeRC');
        foreach ( \APIPlayground::getAPIsArray() as $methods ) {
            foreach ( array_keys($methods) as $rcCode ) {
                if ($rcCode === 'imp_proj') {
                    continue; // Create Project needs a super API token and has no project context
                }
                $this->assertContains($rcCode, $gated, "REDCap API method '$rcCode' is not gated by the module");
            }
        }
    }

    /**
     * Every API endpoint REDCap can dispatch to must be gated or explicitly exempt.
     * This test fails when a REDCap upgrade adds a new API endpoint, so the module can be updated.
     */
    public function testEveryRedcapApiEndpointIsGatedOrExempt() : void
    {
        $apiDir = APP_PATH_DOCROOT . 'API';
        $files  = glob($apiDir . '/*/*.php');
        $this->assertNotEmpty($files);
        foreach ( $files as $file ) {
            $content = basename(dirname($file));
            $action  = basename($file, '.php');
            if (in_array($content, [ 'examples' ], true)) {
                continue;
            }
            if ($content === 'project' && $action === 'import') {
                continue; // Create Project: super API token only, so the hook gets no project and does not apply
            }
            $request = [ 'content' => $content, 'action' => $action ];
            if ($this->module->isExemptRequest($request)) {
                continue;
            }
            $method = $this->module->determineApiMethod($request);
            $this->assertIsArray($method, "API endpoint $content/$action.php is neither gated nor exempt");
        }
    }

    public function testExemptRequestsDoNotOverlapGatedContentAndExistInRedcap() : void
    {
        $gatedContent = array_unique(array_column(ApiUserRights::$methods, 'content'));
        $this->assertSame([], array_values(array_intersect($gatedContent, array_keys(ApiUserRights::$exemptRequests))));
        foreach ( ApiUserRights::$exemptRequests as $content => $actions ) {
            foreach ( $actions as $action ) {
                $this->assertFileExists(APP_PATH_DOCROOT . "API/$content/$action.php");
            }
        }
    }

    public function testTableHeaderListsEveryMethodOnce() : void
    {
        $header = $this->module->getTableHeader();
        $this->assertSame(array_column(ApiUserRights::$methods, 'methodCode'), $header['methodCodes']);
        $this->assertCount(count(ApiUserRights::$methods), $header['methodOrder']);
        $this->assertSame(count(ApiUserRights::$methods), array_sum(array_map('count', $header['sections'])));
    }
}
