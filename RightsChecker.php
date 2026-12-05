<?php

namespace YaleREDCap\ApiUserRights;

/**
 * Validates API rights submitted from the rights editor for one project user.
 */
class RightsChecker
{
    private ApiUserRights $module;
    private string $username;
    private array $rightsToCheck;
    private int $projectId;
    private array $methodCodes;
    private ?string $groupId;
    private array $cleanRights = [];
    public $badMethods = [];
    public $badUsers = [];
    public $errorMessages = [];

    public function __construct(ApiUserRights $module, string $username, array $rightsToCheck, int $projectId, ?string $groupId = null)
    {
        $this->groupId       = $groupId;
        $this->module        = $module;
        $this->username      = strtolower(trim($username));
        $this->rightsToCheck = $rightsToCheck;
        $this->projectId     = $projectId;
        $this->methodCodes   = array_column(ApiUserRights::$methods, 'methodCode');
    }

    public function isValid() : bool
    {
        $this->badMethods    = [];
        $this->badUsers      = [];
        $this->errorMessages = [];
        $this->cleanRights   = [];

        if ( !$this->module->isProjectUser($this->username, $this->projectId, $this->groupId) ) {
            $this->badUsers[]      = $this->module->framework->escape($this->username);
            $this->errorMessages[] = $this->module->framework->tt('invalid_usernames');
        }

        $submitted = [];
        foreach ( $this->rightsToCheck as $method => $value ) {
            if ( !in_array($method, $this->methodCodes, true) ) {
                $this->badMethods[] = $this->module->framework->escape((string) $method);
                continue;
            }
            $intValue = (is_array($value) || is_object($value)) ? false : filter_var($value, FILTER_VALIDATE_INT);
            if ( !in_array($intValue, [ 0, 1 ], true) ) {
                $shownValue            = is_scalar($value) ? (string) $value : gettype($value);
                $this->errorMessages[] = $this->module->framework->tt('invalid_value', $method, $this->username) . ': ' . $this->module->framework->escape($shownValue);
                continue;
            }
            $submitted[$method] = $intValue;
        }

        if ( !empty($this->badMethods) ) {
            $this->errorMessages[] = $this->module->framework->tt('invalid_api_methods');
        }

        $this->errorMessages = array_values(array_unique($this->errorMessages));
        if ( !empty($this->errorMessages) ) {
            return false;
        }

        // Methods not included in the request keep their current value
        $this->cleanRights = array_merge($this->module->getEffectiveRights($this->username, $this->projectId), $submitted);
        return true;
    }

    public function getErrorMessages() : array
    {
        return $this->errorMessages;
    }

    /** @return array<string, int> every method code mapped to 0|1 (valid only after isValid() returned true) */
    public function getCleanRights() : array
    {
        return $this->cleanRights;
    }

    public function getUsername() : string
    {
        return $this->username;
    }
}
