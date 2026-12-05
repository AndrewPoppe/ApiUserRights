<?php

namespace YaleREDCap\ApiUserRights;

/**
 * Imports API user rights from a CSV file with a 'username' column and one column per method code.
 * Method columns that are left out keep each user's current value.
 */
class CsvImporter
{
    private string $csvString;
    private ApiUserRights $module;
    private int $projectId;
    private ?string $groupId;
    private array $methodNames;
    private array $methodCodes;
    private array $header = [];
    private int $usernameIndex = 0;
    private bool $valid = true;
    private bool $rowValid = true;
    public $csvContents = [];
    public $cleanContents = [];
    public $badMethods = [];
    public $goodUsers = [];
    public $goodMethods = [];
    public $badUsers = [];
    public $errorMessages = [];
    public $proposed = [];

    public function __construct(ApiUserRights $module, string $csvString, int $projectId, ?string $groupId = null)
    {
        $this->groupId     = $groupId;
        $this->module      = $module;
        $this->csvString   = $csvString;
        $this->projectId   = $projectId;
        $header            = $this->module->getTableHeader();
        $this->methodNames = $header['methodOrder'];
        $this->methodCodes = $header['methodCodes'];
    }

    /**
     * Parse the CSV text. Handles a UTF-8 byte order mark, CRLF/CR/LF line endings, quoted fields and blank lines.
     */
    public function parseCsvString() : void
    {
        $csv = $this->csvString;
        if ( strncmp($csv, "\xEF\xBB\xBF", 3) === 0 ) {
            $csv = substr($csv, 3);
        }
        $csv = str_replace([ "\r\n", "\r" ], "\n", $csv);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $csv);
        rewind($handle);
        $rows = [];
        while ( ($row = fgetcsv($handle, 0, ',', '"', '')) !== false ) {
            $row = array_map(function ($cell) {
                return trim((string) $cell);
            }, $row);
            if ( implode('', $row) === '' ) {
                continue;
            }
            $rows[] = $row;
        }
        fclose($handle);
        $this->csvContents = $rows;
    }

    private function methodNamesAreClean(array $row) : void
    {
        foreach ( $row as $index => $method ) {
            if ( $index === $this->usernameIndex ) {
                continue;
            }
            if ( !in_array($method, $this->methodCodes, true) ) {
                $this->badMethods[] = $this->module->framework->escape($method);
                $this->valid        = false;
            } elseif ( in_array($method, $this->goodMethods, true) ) {
                $this->errorMessages[] = $this->module->framework->tt('duplicate_method') . ' ' . $this->module->framework->escape($method);
                $this->valid           = false;
            } else {
                $this->goodMethods[] = $method;
            }
        }
    }

    private function checkUsername(string $username) : string
    {
        $username = strtolower(trim($username));
        if ( $username === '' ) {
            $this->rowValid   = false;
            $this->badUsers[] = '';
        } elseif ( in_array($username, $this->goodUsers, true) ) {
            $this->errorMessages[] = $this->module->framework->tt('duplicate_username') . ' ' . $this->module->framework->escape($username);
            $this->rowValid        = false;
        } elseif ( !$this->module->isProjectUser($username, $this->projectId, $this->groupId) ) {
            $this->badUsers[] = $this->module->framework->escape($username);
            $this->rowValid   = false;
        } else {
            $this->goodUsers[] = $username;
        }
        return $username;
    }

    public function contentsValid() : bool
    {
        $this->valid = true;
        if ( empty($this->csvContents) ) {
            $this->errorMessages[] = $this->module->framework->tt('no_valid_rows');
            return false;
        }

        $this->header  = $this->csvContents[0];
        $usernameIndex = false;
        foreach ( $this->header as $index => $column ) {
            if ( strtolower($column) === 'username' ) {
                $usernameIndex = $index;
                break;
            }
        }
        if ( $usernameIndex === false ) {
            $this->errorMessages[] = $this->module->framework->tt('missing_username_column');
            return false;
        }
        $this->usernameIndex = $usernameIndex;
        $this->methodNamesAreClean($this->header);

        $columnCount = count($this->header);
        foreach ( array_slice($this->csvContents, 1) as $index => $row ) {
            $this->rowValid = true;
            if ( count($row) !== $columnCount ) {
                // Row numbers as shown in a spreadsheet (the header is row 1)
                $this->errorMessages[] = $this->module->framework->tt('invalid_row_length', $index + 2);
                $this->valid           = false;
                continue;
            }

            $username    = $this->checkUsername($row[$this->usernameIndex]);
            $permissions = $this->parsePermissions($row, $username);
            if ( !$this->rowValid ) {
                $this->valid = false;
            } else {
                $this->cleanContents[] = [ 'user' => $username, 'permissions' => $permissions ];
            }
        }

        if ( !empty($this->badUsers) ) {
            $this->errorMessages[] = $this->module->framework->tt('invalid_usernames');
            $this->valid           = false;
        }

        if ( !empty($this->badMethods) ) {
            $this->errorMessages[] = $this->module->framework->tt('invalid_api_methods');
            $this->valid           = false;
        }

        if ( empty($this->cleanContents) ) {
            $this->errorMessages[] = $this->module->framework->tt('no_valid_rows');
            $this->valid           = false;
        }

        $this->errorMessages = array_values(array_unique($this->errorMessages));
        return $this->valid;
    }

    private function parsePermissions(array $row, string $username) : array
    {
        $result = [];
        foreach ( $row as $index => $value ) {
            $method = $this->header[$index] ?? '';
            if ( $index === $this->usernameIndex || !in_array($method, $this->methodCodes, true) ) {
                continue;
            }
            $intValue = filter_var($value, FILTER_VALIDATE_INT);
            if ( !in_array($intValue, [ 0, 1 ], true) ) {
                $this->errorMessages[] = $this->module->framework->tt('invalid_value', $method, $username) . ': ' . $this->module->framework->escape($value);
                $this->rowValid        = false;
                continue;
            }
            $result[$method] = $intValue;
        }
        return $result;
    }

    /**
     * Compare each imported row with the user's current rights.
     */
    private function getRights() : void
    {
        $result = [];
        foreach ( $this->cleanContents as $row ) {
            $username = $row['user'];
            $current  = $this->module->getEffectiveRights($username, $this->projectId);
            $proposed = array_merge($current, $row['permissions']);

            $thisResult = [
                'user'        => $username,
                'name'        => $this->module->getFullName($username) ?? '',
                'permissions' => [],
                'changes'     => false
            ];
            foreach ( $this->methodCodes as $method ) {
                $currentValue  = (int) ($current[$method] ?? 0);
                $proposedValue = (int) ($proposed[$method] ?? 0);
                if ( $currentValue === $proposedValue ) {
                    $thisResult['permissions'][$method] = $proposedValue;
                } else {
                    $thisResult['permissions'][$method] = [
                        'current'  => $currentValue,
                        'proposed' => $proposedValue
                    ];
                    $thisResult['changes']              = true;
                }
            }
            $result[] = $thisResult;
        }
        $this->proposed = $result;
    }

    private function formatCell($cellValue, $centerText = true) : string
    {
        if ( !is_array($cellValue) ) {
            return '<td class="' . ($centerText ? 'text-center' : '') . '">' . $this->module->framework->escape((string) $cellValue) . '</td>';
        }
        return '<td class="table-warning">' . $this->module->framework->tt('new') . ': <span class="text-primary font-weight-bold">' . (int) $cellValue['proposed'] .
            '</span><br>' . $this->module->framework->tt('current') . ': <span class="text-danger font-weight-bold">' .
            (int) $cellValue['current'] . '</span></td>';
    }

    public function getUpdateTable() : string
    {
        $this->getRights();
        $html = '<div class="modal fade aur-import-preview" tabindex="-1">
            <div class="modal-xl modal-dialog modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">' . $this->module->framework->tt('confirm_api_rights') . '</h5>
                        <button type="button" class="btn-close align-self-center" data-bs-dismiss="modal" aria-label="' . $this->module->framework->tt('close') . '"></button>
                    </div>
                    <div class="modal-body">
                    <div class="container mb-4 w-90" style="font-size:larger;">' . $this->module->framework->tt('confirm_api_rights_description') . '</div>
                    <table class="table table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>' . $this->module->framework->tt('user') . '</th>
                                <th>' . $this->module->framework->tt('name') . '</th>';
        foreach ( $this->methodNames as $index => $method ) {
            $html .= '<th>' . $method . ' (' . $this->module->framework->escape($this->methodCodes[$index]) . ')</th>';
        }
        $html .= '</tr>
                        </thead>
                        <tbody>';
        $nothingToDo = true;
        foreach ( $this->proposed as $row ) {
            $rowClass    = $row['changes'] ? 'bg-light' : 'table-secondary';
            $nothingToDo = $row['changes'] ? false : $nothingToDo;

            $html .= '<tr class="' . $rowClass . '">' .
                $this->formatCell($row['user'], false) .
                $this->formatCell($row['name'], false);
            foreach ( $this->methodCodes as $method ) {
                $html .= $this->formatCell($row['permissions'][$method]);
            }
            $html .= '</tr>';
        }

        $html .= '</tbody>
                    </table>
                </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">' . $this->module->framework->tt('cancel') . '</button>
                        <button type="button" class="btn btn-primary aur-confirm-import" ' .
            ($nothingToDo ? 'title="' . $this->module->framework->tt('no_changes_to_make') . '" disabled' : '') .
            '>' . $this->module->framework->tt('confirm') . '</button>
                    </div>
                </div>
            </div>
        </div>';
        return $html;
    }

    /**
     * Save the imported rights. Users whose rights would not change are left untouched.
     */
    public function import() : bool
    {
        try {
            foreach ( $this->cleanContents as $row ) {
                $current  = $this->module->getEffectiveRights($row['user'], $this->projectId);
                $proposed = array_merge($current, $row['permissions']);
                if ( $proposed === $current ) {
                    continue;
                }
                $this->module->saveRights($row['user'], $proposed, $this->projectId);
            }
            return true;
        } catch ( \Throwable $e ) {
            try {
                $this->module->framework->log('Error importing API rights', [ 'error' => $e->getMessage() ]);
            } catch ( \Throwable $logError ) {
                // Logging is best-effort
            }
            return false;
        }
    }
}
