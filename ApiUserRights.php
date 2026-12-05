<?php
namespace YaleREDCap\ApiUserRights;

/**
 * @property \ExternalModules\Framework $framework
 * @see Framework
 */

require_once 'CsvImporter.php';
require_once 'RightsChecker.php';
class ApiUserRights extends \ExternalModules\AbstractExternalModule
{

    /**
     * All API methods
     * @var array<int, array{
     * area: string,
     * langCodeArea: string,
     * method: string,
     * content: string,
     * action: string,
     * data: string|bool
     * methodCode: string,
     * methodCodeRC: string,
     * langCode: string,
     * langCodeInternal: string,
     * ttCode?: string
     * }>
     *
     * Labels come from REDCap's language file ($lang[langCode]), or from this module's language file (ttCode)
     * for methods REDCap has no label for. The English "method"/"area" values are fallbacks and are also used to
     * convert rights stored by versions before 2.0.0 (keyed by method name), so do not change them.
     */
    static array $methods = [
        // Arms
        [
            "area"             => "Arms",
            "langCodeArea"     => "api_97",
            "method"           => "Export Arms",
            "content"          => "arm",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "arm_export",
            "methodCodeRC"     => "exp_arms",
            "langCode"         => "api_63",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Arms",
            "langCodeArea"     => "api_97",
            "method"           => "Import Arms",
            "content"          => "arm",
            "action"           => "import",
            "data"             => "",
            "methodCode"       => "arm_import",
            "methodCodeRC"     => "imp_arms",
            "langCode"         => "api_82",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Arms",
            "langCodeArea"     => "api_97",
            "method"           => "Delete Arms",
            "content"          => "arm",
            "action"           => "delete",
            "data"             => "",
            "methodCode"       => "arm_delete",
            "methodCodeRC"     => "del_arms",
            "langCode"         => "api_83",
            "langCodeInternal" => ""
        ],
        // Data Access Groups
        [
            "area"             => "Data Access Groups",
            "langCodeArea"     => "global_22",
            "method"           => "Export DAGs",
            "content"          => "dag",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "dag_export",
            "methodCodeRC"     => "exp_dags",
            "langCode"         => "api_152",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Data Access Groups",
            "langCodeArea"     => "global_22",
            "method"           => "Import DAGs",
            "content"          => "dag",
            "action"           => "import",
            "data"             => "",
            "methodCode"       => "dag_import",
            "methodCodeRC"     => "imp_dags",
            "langCode"         => "api_153",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Data Access Groups",
            "langCodeArea"     => "global_22",
            "method"           => "Delete DAGs",
            "content"          => "dag",
            "action"           => "delete",
            "data"             => "",
            "methodCode"       => "dag_delete",
            "methodCodeRC"     => "del_dags",
            "langCode"         => "api_154",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Data Access Groups",
            "langCodeArea"     => "global_22",
            "method"           => "Switch DAGs",
            "content"          => "dag",
            "action"           => "switch",
            "data"             => "",
            "methodCode"       => "dag_switch",
            "methodCodeRC"     => "switch_dag",
            "langCode"         => "api_186",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Data Access Groups",
            "langCodeArea"     => "global_22",
            "method"           => "Export User-DAG Assignment",
            "content"          => "userDagMapping",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "userDagMapping_export",
            "methodCodeRC"     => "exp_user_dag_maps",
            "langCode"         => "api_155",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Data Access Groups",
            "langCodeArea"     => "global_22",
            "method"           => "Import User-DAG Assignment",
            "content"          => "userDagMapping",
            "action"           => "import",
            "data"             => true,
            "methodCode"       => "userDagMapping_import",
            "methodCodeRC"     => "imp_user_dag_maps",
            "langCode"         => "api_156",
            "langCodeInternal" => ""
        ],
        // Events
        [
            "area"             => "Events",
            "langCodeArea"     => "global_45",
            "method"           => "Export Events",
            "content"          => "event",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "event_export",
            "methodCodeRC"     => "exp_events",
            "langCode"         => "api_62",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Events",
            "langCodeArea"     => "global_45",
            "method"           => "Import Events",
            "content"          => "event",
            "action"           => "import",
            "data"             => "",
            "methodCode"       => "event_import",
            "methodCodeRC"     => "imp_events",
            "langCode"         => "api_84",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Events",
            "langCodeArea"     => "global_45",
            "method"           => "Delete Events",
            "content"          => "event",
            "action"           => "delete",
            "data"             => "",
            "methodCode"       => "event_delete",
            "methodCodeRC"     => "del_events",
            "langCode"         => "api_85",
            "langCodeInternal" => ""
        ],
        // Field Names
        [
            "area"             => "Field Names",
            "langCodeArea"     => "api_98",
            "method"           => "Export List of Export Field Names",
            "content"          => "exportFieldNames",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "exportFieldNames_export",
            "methodCodeRC"     => "exp_field_names",
            "langCode"         => "api_52",
            "langCodeInternal" => ""
        ],
        // Files
        [
            "area"             => "Files",
            "langCodeArea"     => "api_99",
            "method"           => "Export a File",
            "content"          => "file",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "file_export",
            "methodCodeRC"     => "exp_file",
            "langCode"         => "api_53",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Files",
            "langCodeArea"     => "api_99",
            "method"           => "Import a File",
            "content"          => "file",
            "action"           => "import",
            "data"             => "",
            "methodCode"       => "file_import",
            "methodCodeRC"     => "imp_file",
            "langCode"         => "api_54",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Files",
            "langCodeArea"     => "api_99",
            "method"           => "Delete a File",
            "content"          => "file",
            "action"           => "delete",
            "data"             => "",
            "methodCode"       => "file_delete",
            "methodCodeRC"     => "del_file",
            "langCode"         => "api_55",
            "langCodeInternal" => ""
        ],
        // File Repository
        [
            "area"             => "File Repository",
            "langCodeArea"     => "app_04",
            "method"           => "Create a New Folder in the File Repository",
            "content"          => "fileRepository",
            "action"           => "createFolder",
            "data"             => "",
            "methodCode"       => "fileRepository_createFolder",
            "methodCodeRC"     => "create_folder_file_repo",
            "langCode"         => "api_209",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "File Repository",
            "langCodeArea"     => "app_04",
            "method"           => "Export a List of Files/Folders from the File Repository",
            "content"          => "fileRepository",
            "action"           => "list",
            "data"             => "",
            "methodCode"       => "fileRepository_list",
            "methodCodeRC"     => "exp_list_file_repo",
            "langCode"         => "api_204",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "File Repository",
            "langCodeArea"     => "app_04",
            "method"           => "Export a File from the File Repository",
            "content"          => "fileRepository",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "fileRepository_export",
            "methodCodeRC"     => "exp_file_repo",
            "langCode"         => "api_193",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "File Repository",
            "langCodeArea"     => "app_04",
            "method"           => "Import a File into the File Repository",
            "content"          => "fileRepository",
            "action"           => "import",
            "data"             => "",
            "methodCode"       => "fileRepository_import",
            "methodCodeRC"     => "imp_file_repo",
            "langCode"         => "api_194",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "File Repository",
            "langCodeArea"     => "app_04",
            "method"           => "Delete a File from the File Repository",
            "content"          => "fileRepository",
            "action"           => "delete",
            "data"             => "",
            "methodCode"       => "fileRepository_delete",
            "methodCodeRC"     => "del_file_repo",
            "langCode"         => "api_195",
            "langCodeInternal" => ""
        ],
        // Instruments
        [
            "area"             => "Instruments",
            "langCodeArea"     => "global_110",
            "method"           => "Export Instruments (Data Entry Forms)",
            "content"          => "instrument",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "instrument_export",
            "methodCodeRC"     => "exp_instr",
            "langCode"         => "api_56",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Instruments",
            "langCodeArea"     => "global_110",
            "method"           => "Export PDF file of Instruments",
            "content"          => "pdf",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "pdf_export",
            "methodCodeRC"     => "exp_instr_pdf",
            "langCode"         => "api_57",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Instruments",
            "langCodeArea"     => "global_110",
            "method"           => "Export Instrument-Event Mappings",
            "content"          => "formEventMapping",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "formEventMapping_export",
            "methodCodeRC"     => "exp_inst_event_maps",
            "langCode"         => "api_64",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Instruments",
            "langCodeArea"     => "global_110",
            "method"           => "Import Instrument-Event Mappings",
            "content"          => "formEventMapping",
            "action"           => "import",
            "data"             => true,
            "methodCode"       => "formEventMapping_import",
            "methodCodeRC"     => "imp_inst_event_maps",
            "langCode"         => "api_81",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Instruments",
            "langCodeArea"     => "global_110",
            "method"           => "Export Field Attachments",
            "content"          => "attachment",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "attachment_export",
            "methodCodeRC"     => "",
            "langCode"         => "",
            "langCodeInternal" => "",
            "ttCode"           => "method_attachment_export"
        ],
        // Logging
        [
            "area"             => "Logging",
            "langCodeArea"     => "app_07",
            "method"           => "Export Logging",
            "content"          => "log",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "log_export",
            "methodCodeRC"     => "exp_logging",
            "langCode"         => "api_158",
            "langCodeInternal" => ""
        ],
        // Metadata
        [
            "area"             => "Metadata",
            "langCodeArea"     => "api_100",
            "method"           => "Export Metadata (Data Dictionary)",
            "content"          => "metadata",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "metadata_export",
            "methodCodeRC"     => "exp_metadata",
            "langCode"         => "api_51",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Metadata",
            "langCodeArea"     => "api_100",
            "method"           => "Import Metadata (Data Dictionary)",
            "content"          => "metadata",
            "action"           => "import",
            "data"             => true,
            "methodCode"       => "metadata_import",
            "methodCodeRC"     => "imp_metadata",
            "langCode"         => "api_79",
            "langCodeInternal" => ""
        ],
        // Projects
        /**[
            "area"    => "Projects",
            "method"  => "Create Project",
            "content" => "project",
            "action"  => "import",
            "data"    => true
        ],*/
        [
            "area"             => "Projects",
            "langCodeArea"     => "control_center_134",
            "method"           => "Import Project Info",
            "content"          => "project_settings",
            "action"           => "import",
            "data"             => "",
            "methodCode"       => "project_settings_import",
            "methodCodeRC"     => "imp_proj_sett",
            "langCode"         => "api_133",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Projects",
            "langCodeArea"     => "control_center_134",
            "method"           => "Export Project Info",
            "content"          => "project",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "project_export",
            "methodCodeRC"     => "exp_proj",
            "langCode"         => "api_66",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Projects",
            "langCodeArea"     => "control_center_134",
            "method"           => "Export Project XML",
            "content"          => "project_xml",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "project_xml_export",
            "methodCodeRC"     => "exp_proj_xml",
            "langCode"         => "api_docs_252",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Projects",
            "langCodeArea"     => "control_center_134",
            "method"           => "Export Project Migration Data",
            "content"          => "projectMigration",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "projectMigration_export",
            "methodCodeRC"     => "",
            "langCode"         => "",
            "langCodeInternal" => "",
            "ttCode"           => "method_projectMigration_export"
        ],
        // Records
        [
            "area"             => "Records",
            "langCodeArea"     => "dashboard_38",
            "method"           => "Export Records",
            "content"          => "record",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "record_export",
            "methodCodeRC"     => "exp_records",
            "langCode"         => "api_48",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Records",
            "langCodeArea"     => "dashboard_38",
            "method"           => "Import Records",
            "content"          => "record",
            "action"           => "import",
            "data"             => true,
            "methodCode"       => "record_import",
            "methodCodeRC"     => "imp_records",
            "langCode"         => "api_50",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Records",
            "langCodeArea"     => "dashboard_38",
            "method"           => "Delete Records",
            "content"          => "record",
            "action"           => "delete",
            "data"             => "",
            "methodCode"       => "record_delete",
            "methodCodeRC"     => "del_records",
            "langCode"         => "api_130",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Records",
            "langCodeArea"     => "dashboard_38",
            "method"           => "Rename Record",
            "content"          => "record",
            "action"           => "rename",
            "data"             => "",
            "methodCode"       => "record_rename",
            "methodCodeRC"     => "rename_record",
            "langCode"         => "api_190",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Records",
            "langCodeArea"     => "dashboard_38",
            "method"           => "Generate Next Record Name",
            "content"          => "generateNextRecordName",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "generateNextRecordName_export",
            "methodCodeRC"     => "exp_next_id",
            "langCode"         => "api_134",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Records",
            "langCodeArea"     => "dashboard_38",
            "method"           => "Randomize Record",
            "content"          => "record",
            "action"           => "randomize",
            "data"             => "",
            "methodCode"       => "record_randomize",
            "methodCodeRC"     => "randomize",
            "langCode"         => "api_220",
            "langCodeInternal" => ""
        ],
        // Repeating Instruments and Events
        [
            "area"             => "Repeating Instruments and Events",
            "langCodeArea"     => "rep_forms_events_01",
            "method"           => "Export Repeating Instruments and Events",
            "content"          => "repeatingFormsEvents",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "repeatingFormsEvents_export",
            "methodCodeRC"     => "exp_repeating_forms_events",
            "langCode"         => "rep_forms_events_02",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Repeating Instruments and Events",
            "langCodeArea"     => "rep_forms_events_01",
            "method"           => "Import Repeating Instruments and Events",
            "content"          => "repeatingFormsEvents",
            "action"           => "import",
            "data"             => true,
            "methodCode"       => "repeatingFormsEvents_import",
            "methodCodeRC"     => "imp_repeating_forms_events",
            "langCode"         => "rep_forms_events_05",
            "langCodeInternal" => ""
        ],
        // Reports
        [
            "area"             => "Reports",
            "langCodeArea"     => "app_06",
            "method"           => "Export Reports",
            "content"          => "report",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "report_export",
            "methodCodeRC"     => "exp_reports",
            "langCode"         => "api_49",
            "langCodeInternal" => ""
        ],
        // REDCap
        [
            "area"             => "REDCap",
            "langCodeArea"     => "api_101",
            "method"           => "Export REDCap Version",
            "content"          => "version",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "version_export",
            "methodCodeRC"     => "exp_rc_v",
            "langCode"         => "api_67",
            "langCodeInternal" => ""
        ],
        // Surveys
        [
            "area"             => "Surveys",
            "langCodeArea"     => "dashboard_69",
            "method"           => "Export a Survey Link",
            "content"          => "surveyLink",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "surveyLink_export",
            "methodCodeRC"     => "exp_surv_link",
            "langCode"         => "api_58",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Surveys",
            "langCodeArea"     => "dashboard_69",
            "method"           => "Export a Survey Access Code",
            "content"          => "surveyAccessCode",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "surveyAccessCode_export",
            "methodCodeRC"     => "exp_surv_access_code",
            "langCode"         => "api_231",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Surveys",
            "langCodeArea"     => "dashboard_69",
            "method"           => "Export Survey Participants",
            "content"          => "participantList",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "participantList_export",
            "methodCodeRC"     => "exp_surv_parts",
            "langCode"         => "api_61",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Surveys",
            "langCodeArea"     => "dashboard_69",
            "method"           => "Export a Survey Queue Link",
            "content"          => "surveyQueueLink",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "surveyQueueLink_export",
            "methodCodeRC"     => "exp_surv_queue_link",
            "langCode"         => "api_59",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Surveys",
            "langCodeArea"     => "dashboard_69",
            "method"           => "Export a Survey Return Code",
            "content"          => "surveyReturnCode",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "surveyReturnCode_export",
            "methodCodeRC"     => "exp_surv_ret_code",
            "langCode"         => "api_60",
            "langCodeInternal" => ""
        ],
        // Users & User Privileges
        [
            "area"             => "Users & User Privileges",
            "langCodeArea"     => "api_docs_228",
            "method"           => "Export Users",
            "content"          => "user",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "user_export",
            "methodCodeRC"     => "exp_users",
            "langCode"         => "api_65",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Users & User Privileges",
            "langCodeArea"     => "api_docs_228",
            "method"           => "Import Users",
            "content"          => "user",
            "action"           => "import",
            "data"             => true,
            "methodCode"       => "user_import",
            "methodCodeRC"     => "imp_users",
            "langCode"         => "api_80",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "Users & User Privileges",
            "langCodeArea"     => "api_docs_228",
            "method"           => "Delete Users",
            "content"          => "user",
            "action"           => "delete",
            "data"             => "",
            "methodCode"       => "user_delete",
            "methodCodeRC"     => "del_users",
            "langCode"         => "api_159",
            "langCodeInternal" => ""
        ],
        // User Roles
        [
            "area"             => "User Roles",
            "langCodeArea"     => "api_162",
            "method"           => "Export User Roles",
            "content"          => "userRole",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "userRole_export",
            "methodCodeRC"     => "exp_user_roles",
            "langCode"         => "api_163",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "User Roles",
            "langCodeArea"     => "api_162",
            "method"           => "Import User Roles",
            "content"          => "userRole",
            "action"           => "import",
            "data"             => true,
            "methodCode"       => "userRole_import",
            "methodCodeRC"     => "imp_user_roles",
            "langCode"         => "api_164",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "User Roles",
            "langCodeArea"     => "api_162",
            "method"           => "Delete User Roles",
            "content"          => "userRole",
            "action"           => "delete",
            "data"             => "",
            "methodCode"       => "userRole_delete",
            "methodCodeRC"     => "del_user_roles",
            "langCode"         => "api_165",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "User Roles",
            "langCodeArea"     => "api_162",
            "method"           => "Export User-Role Assignment",
            "content"          => "userRoleMapping",
            "action"           => "export",
            "data"             => "",
            "methodCode"       => "userRoleMapping_export",
            "methodCodeRC"     => "exp_user_role_maps",
            "langCode"         => "api_172",
            "langCodeInternal" => ""
        ],
        [
            "area"             => "User Roles",
            "langCodeArea"     => "api_162",
            "method"           => "Import User-Role Assignment",
            "content"          => "userRoleMapping",
            "action"           => "import",
            "data"             => true,
            "methodCode"       => "userRoleMapping_import",
            "methodCodeRC"     => "imp_user_role_maps",
            "langCode"         => "api_173",
            "langCodeInternal" => ""
        ]
    ];

    /**
     * API requests (content => REDCap's computed actions) that are never gated, because they expose no project data
     * and/or cannot be attributed to a project user, so REDCap's own checks apply:
     * - fieldValidation: system-wide field validation types (used by the Mobile App)
     * - appRightsCheck: Mobile App device check
     * - authkey: Advanced Link authentication (no API token)
     * - tableau: Tableau Web Data Connector page (its data requests are gated record exports)
     * - mycap: participant-facing MyCap endpoint (no user token)
     *
     * Any other request that does not match an entry in $methods is rejected, so API methods added by future
     * REDCap versions stay blocked until this module knows about them.
     * @var array<string, string[]>
     */
    static array $exemptRequests = [
        'fieldValidation' => [ 'export' ],
        'appRightsCheck'  => [ 'export' ],
        'authkey'         => [ 'export' ],
        'tableau'         => [ 'display' ],
        'mycap'           => [ 'display' ],
    ];

    private const RIGHTS_SETTING_PREFIX  = 'allowed-api-methods-';
    private const DEFAULT_RIGHTS_SYSTEM  = 'default-rights-json-system';
    private const DEFAULT_RIGHTS_PROJECT = 'default-rights-json-project';

    public function redcap_module_ajax($action, $payload, $project_id, $record, $instrument, $event_id, $repeat_instance, $survey_hash, $response_id, $survey_queue_hash, $page, $page_full, $user_id, $group_id)
    {
        try {
            if (empty($project_id) || !$this->canManageApiRights($project_id)) {
                return [ 'status' => 'error', 'message' => $this->framework->tt('error_no_permission') ];
            }
            $payload = is_array($payload) ? $payload : [];
            // Like REDCap's User Rights page, users assigned to a DAG only see and manage users in their DAG
            $groupId = $this->getManagerGroupId($project_id);

            switch ( $action ) {
                case 'getApiUserRights':
                    $headerInfo = $this->getTableHeader();
                    return [
                        'status'      => 'ok',
                        'methodOrder' => $headerInfo['methodOrder'],
                        'methodCodes' => $headerInfo['methodCodes'],
                        'users'       => $this->getAllUsers($project_id, $groupId)
                    ];
                case 'saveApiUserRights':
                    return $this->saveRightsFromEditor($payload, $project_id, $groupId);
                case 'importRightsCsv':
                    return $this->importRightsCsv($payload, $project_id, $groupId);
                case 'saveApiUserRightsSnapshot':
                    $this->saveSnapshot($project_id, $groupId);
                    return [ 'status' => 'ok', 'tstext' => $this->getLastSnapshotText($project_id) ];
                case 'getSnapshotsInfo':
                    return [ 'status' => 'ok', 'snapshots' => $this->getSnapshotsInfo($project_id, $groupId) ];
                case 'downloadSnapshot':
                    $data = $this->downloadSnapshot($payload['snapshotId'] ?? '', $project_id, $groupId);
                    if ( $data === null ) {
                        return [ 'status' => 'error', 'message' => $this->framework->tt('error_downloading_snapshot') ];
                    }
                    $this->logEvent('API User Rights Snapshot Downloaded', [ 'Snapshot Timestamp' => $data['ts'] ]);
                    return [ 'status' => 'ok', 'snapshot' => $data['snapshot'], 'tsFormatted' => $data['tsFormatted'], 'methodCodes' => $data['methodCodes'] ];
            }
            return [ 'status' => 'error', 'message' => $this->framework->tt('error') ];
        } catch ( \Throwable $e ) {
            $this->safeLog('Ajax error', [ 'error' => $e->getMessage() ]);
            return [ 'status' => 'error', 'message' => $this->framework->tt('error') ];
        }
    }

    private function saveRightsFromEditor(array $payload, $projectId, ?string $groupId) : array
    {
        $rights        = is_array($payload['rights'] ?? null) ? $payload['rights'] : [];
        $rightsChecker = new RightsChecker($this, (string) ($payload['user'] ?? ''), $rights, (int) $projectId, $groupId);
        if ( !$rightsChecker->isValid() ) {
            return [ 'status' => 'error', 'errors' => $rightsChecker->getErrorMessages() ];
        }
        $this->saveRights($rightsChecker->getUsername(), $rightsChecker->getCleanRights(), $projectId);
        return [ 'status' => 'ok' ];
    }

    private function importRightsCsv(array $payload, $projectId, ?string $groupId) : array
    {
        $importer = new CsvImporter($this, (string) ($payload['data'] ?? ''), (int) $projectId, $groupId);
        $importer->parseCsvString();

        if ( $importer->contentsValid() !== true ) {
            return [
                'status' => 'error',
                'data'   => [
                    'errors'     => $importer->errorMessages,
                    'badUsers'   => $importer->badUsers,
                    'badMethods' => $importer->badMethods
                ]
            ];
        }

        if ( !filter_var($payload['confirm'] ?? false, FILTER_VALIDATE_BOOLEAN) ) {
            return [ 'status' => 'ok', 'data' => $importer->getUpdateTable() ];
        }

        $this->saveSnapshot($projectId, $groupId);
        $this->logEvent('API User Rights Imported');
        if ( !$importer->import() ) {
            return [ 'status' => 'error', 'data' => [ 'errors' => [ $this->framework->tt('error_importing_csv') ], 'badUsers' => [], 'badMethods' => [] ] ];
        }
        return [ 'status' => 'ok', 'data' => true ];
    }

    /**
     * Super users, and project users with full User Rights privileges, may manage API user rights.
     */
    public function canManageApiRights($projectId) : bool
    {
        if ( empty($projectId) ) {
            return false;
        }
        try {
            $user = $this->framework->getUser();
            if ( $user->isSuperUser() ) {
                return true;
            }
            $rights = $user->getRights($projectId);
            return (string) ($rights['user_rights'] ?? '') === '1';
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    /**
     * The Data Access Group the current user is restricted to when managing users, or null for no restriction.
     */
    public function getManagerGroupId($projectId) : ?string
    {
        $user = $this->framework->getUser();
        if ( $user->isSuperUser() ) {
            return null;
        }
        $groupId = ($user->getRights($projectId) ?? [])['group_id'] ?? null;
        return ($groupId === null || $groupId === '') ? null : (string) $groupId;
    }

    public function redcap_module_configuration_settings($project_id, $settings)
    {
        try {
            $isProject   = !empty($project_id);
            $settingName = $isProject ? self::DEFAULT_RIGHTS_PROJECT : self::DEFAULT_RIGHTS_SYSTEM;
            $current     = $this->decodeRightsJson($isProject
                ? $this->framework->getProjectSetting($settingName, $project_id)
                : $this->framework->getSystemSetting($settingName));
            $title       = $this->framework->tt($isProject ? 'default_rights_title_project' : 'default_rights_title_system');
            $description = $this->framework->tt($isProject ? 'default_rights_description_project' : 'default_rights_description_system');
            $readOnly    = $isProject && !$this->canManageProjectDefaults($project_id);

            $html = "<tr id='aur-default-rights-field'><td colspan='3'><p><span class='font-weight-bold'>" . $title . "</span><br>" . $description . "</p>";
            if ( $readOnly ) {
                $html .= "<p class='text-danger'>" . $this->framework->tt('default_rights_read_only') . "</p>";
            }
            $html .= "<div class='row row-cols-1 row-cols-sm-2 row-cols-lg-3'>";
            $odd  = true;
            foreach ( $this->getTableHeader()['sections'] as $section => $methods ) {
                $cardClass = $odd ? 'odd' : 'even';
                $odd       = !$odd;
                $html .= "<div class='col card-container g-2'><div class='card h-100 " . $cardClass . "'><div class='card-body'><h5 class='card-title'>" . $section . "</h5>";
                foreach ( $methods as $method ) {
                    // No name attribute: the framework saves every named input in the dialog as a setting
                    // (it also names unnamed inputs in rows it knows about, so the block is added after it does that)
                    $code     = $this->framework->escape($method['methodCode']);
                    $checked  = $this->normalizeRightValue($current[$method['methodCode']] ?? 0) === 1 ? ' checked' : '';
                    $disabled = $readOnly ? ' disabled' : '';
                    $html .= "<div class='form-check'><input class='form-check-input default-api-rights-input' type='checkbox' id='aur-default-" . $code . "' data-method-code='" . $code . "'" . $checked . $disabled . "><label class='form-check-label' for='aur-default-" . $code . "'>" . $this->getMethodLabel($method) . "</label></div>";
                }
                $html .= "</div></div></div>";
            }
            $html .= "</div></td></tr>";

            // The framework renders 'json' settings as a <textarea>; keep it hidden and fill it from the checkboxes.
            // The framework renames the inputs of every settings row right after inserting the rows, so add the
            // checkboxes afterwards, and strip any name again before saving so they are never saved as settings.
            $script = "<script>(function () {
                const settingName = " . json_encode($settingName) . ";
                const row = $('tr[field=\"' + settingName + '\"]');
                row.hide();
                setTimeout(function () {
                    $('#aur-default-rights-field').remove();
                    row.after($(" . json_encode($html) . "));
                    const inputs = $('input.default-api-rights-input');
                    inputs.removeAttr('name').on('change', function () {
                        const rights = {};
                        inputs.each(function () {
                            rights[this.dataset.methodCode] = this.checked ? 1 : 0;
                        });
                        row.find('[name=\"' + settingName + '\"]').val(JSON.stringify(rights));
                    });
                    row.closest('.modal').find('.modal-footer button.save').on('mousedown keydown', function () {
                        inputs.removeAttr('name');
                    });
                }, 0);
            })();</script><style> div.card.odd {background-color: #eee;} div.card.even {background-color: #fcfef5;}</style>";
            $settings[] = [
                'key'  => $settingName,
                'name' => $script,
                'type' => 'json'
            ];
        } catch ( \Throwable $e ) {
            $this->safeLog('Error adding default rights config', [ 'error' => $e->getMessage() ]);
        }
        return $settings;
    }

    /**
     * Called by the framework before settings are saved from the module configuration dialog.
     * Per-user API rights may only be changed through this module's own page, and project default rights only by
     * users who may manage API user rights for the whole project.
     */
    public function validateSettings($settings)
    {
        $settings = is_array($settings) ? $settings : [];
        // Allowlist of exact keys. The settings table compares keys case-, accent- and trailing-space-insensitively,
        // so any other key (e.g. 'Allowed-API-Methods-x') could overwrite stored API rights.
        foreach ( array_keys($settings) as $key ) {
            if ( !$this->isAllowedConfigurationKey((string) $key) ) {
                return $this->framework->tt('error_rights_setting_not_allowed');
            }
        }

        foreach ( [ self::DEFAULT_RIGHTS_SYSTEM, self::DEFAULT_RIGHTS_PROJECT ] as $key ) {
            if ( !array_key_exists($key, $settings) || $settings[$key] === null || $settings[$key] === '' ) {
                continue;
            }
            if ( !$this->isValidRightsJson($settings[$key]) ) {
                return $this->framework->tt('error_invalid_default_rights');
            }
        }

        $projectId = $this->framework->getProjectId();
        if ( !empty($projectId) && array_key_exists(self::DEFAULT_RIGHTS_PROJECT, $settings) ) {
            // Compare the defaults that would actually apply (project value, else system value, else deny)
            $systemDefaults  = $this->decodeRightsJson($this->framework->getSystemSetting(self::DEFAULT_RIGHTS_SYSTEM));
            $currentDefaults = $this->effectiveDefaults($this->decodeRightsJson($this->framework->getProjectSetting(self::DEFAULT_RIGHTS_PROJECT, $projectId)), $systemDefaults);
            $newDefaults     = $this->effectiveDefaults($this->decodeRightsJson($settings[self::DEFAULT_RIGHTS_PROJECT]), $systemDefaults);
            if ( $currentDefaults !== $newDefaults && !$this->canManageProjectDefaults($projectId) ) {
                return $this->framework->tt('error_default_rights_permission');
            }
        }

        return null;
    }

    /**
     * Keys the module configuration dialog may save: this module's default-rights settings and the framework's own
     * settings (e.g. 'enabled', 'reserved-language-project'). None of these can match a rights key under the
     * settings table's collation.
     */
    private function isAllowedConfigurationKey(string $key) : bool
    {
        return $key === self::DEFAULT_RIGHTS_SYSTEM
            || $key === self::DEFAULT_RIGHTS_PROJECT
            || strpos($key, 'reserved-') === 0
            || \ExternalModules\ExternalModules::isReservedSettingKey($key)
            || \ExternalModules\ExternalModules::getSettingDetails($this->PREFIX, $key) !== null;
    }

    /**
     * Project default rights apply to every user in the project, so users restricted to a Data Access Group may not
     * change them.
     */
    public function canManageProjectDefaults($projectId) : bool
    {
        try {
            return $this->canManageApiRights($projectId) && $this->getManagerGroupId($projectId) === null;
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    public function redcap_module_link_check_display($project_id, $link)
    {
        return $this->canManageApiRights($project_id) ? $link : null;
    }

    /**
     * Enforce API user rights. REDCap calls this just before running an API method, with $post['action'] set to the
     * action REDCap computed (not necessarily the raw request value).
     *
     * Returning a string rejects the request: REDCap answers HTTP 403 in the caller's requested format. Returning
     * null lets REDCap continue. Any unexpected error rejects the request (fail closed).
     *
     * @param int|string|null $project_id The project the API token belongs to (null for super API tokens)
     * @param array $post REDCap's normalized API request
     * @return string|null
     */
    public function redcap_module_api_before($project_id, $post) : ?string
    {
        try {
            // Super API token requests (e.g. Create Project, version) have no project context
            if ( empty($project_id) ) {
                return null;
            }

            $post    = is_array($post) ? $post : [];
            $content = $post['content'] ?? '';
            if ( $this->isExemptRequest($post) ) {
                return null;
            }

            $username = strtolower(trim((string) ($post['username'] ?? (defined('USERID') ? USERID : ''))));
            $method   = $this->determineApiMethod($post);
            if ( $method === false || $username === '' ) {
                $this->safeLog('API Method Not Recognized', [
                    'user'       => $username,
                    'project_id' => $project_id,
                    'content'    => is_scalar($content) ? (string) $content : '',
                    'action'     => is_scalar($post['action'] ?? '') ? (string) ($post['action'] ?? '') : ''
                ]);
                return $this->rejectionMessage('invalid_request', 'This API method is not recognized by the API User Rights module.');
            }

            if ( $this->isMethodAllowed($method, $username, $project_id) ) {
                return null;
            }

            $this->safeLog('API Method Not Allowed', [
                'user'       => $username,
                'project_id' => $project_id,
                'methodCode' => $method['methodCode'],
                'method'     => $method['method']
            ]);
            return $this->rejectionMessage('permission_denied', 'You do not have permissions to use this API method.');
        } catch ( \Throwable $e ) {
            $this->safeLog('API enforcement error', [ 'error' => $e->getMessage() ]);
            return $this->rejectionMessage('permission_denied', 'You do not have permissions to use this API method.');
        }
    }

    public function isExemptRequest(array $post) : bool
    {
        $content = $post['content'] ?? '';
        $action  = $post['action'] ?? '';
        return is_string($content) && is_string($action)
            && in_array($action, self::$exemptRequests[$content] ?? [], true);
    }

    private function rejectionMessage(string $key, string $fallback) : string
    {
        try {
            return (string) $this->framework->tt($key);
        } catch ( \Throwable $e ) {
            return $fallback;
        }
    }

    /**
     * Find the API method for a request, using REDCap's computed content/action.
     * @return array|false
     */
    public function determineApiMethod(array $data)
    {
        $content = $data['content'] ?? '';
        $action  = $data['action'] ?? '';
        if ( !is_string($content) || !is_string($action) || $content === '' ) {
            return false;
        }

        // The REDCap Mobile App uploads files with action 'import_app'; treat it as Import File
        if ( $content === 'file' && $action === 'import_app' ) {
            $action = 'import';
        }

        foreach ( self::$methods as $method ) {
            if ( $method['content'] === $content && $method['action'] === $action ) {
                return $method;
            }
        }
        return false;
    }

    public function isMethodAllowed(array $method, $username, $pid) : bool
    {
        $rights = $this->getEffectiveRights((string) $username, $pid);
        return ($rights[$method['methodCode'] ?? ''] ?? 0) === 1;
    }

    /**
     * A user's API rights: their stored rights, with the default rights filling in any method that has no stored
     * value (users without stored rights get the defaults). Nothing is written.
     * @return array<string, int> methodCode => 0|1 for every method
     */
    public function getEffectiveRights(string $username, $pid) : array
    {
        $effective = $this->getDefaultApiRights($pid);
        $stored    = $this->getStoredRights($username, $pid);
        if ( $stored === null ) {
            return $effective;
        }
        foreach ( array_keys($effective) as $methodCode ) {
            if ( array_key_exists($methodCode, $stored) ) {
                $effective[$methodCode] = $this->normalizeRightValue($stored[$methodCode]);
            }
        }
        return $effective;
    }

    /**
     * The rights explicitly stored for a user, keyed by method code, or null if none are stored.
     */
    public function getStoredRights(string $username, $pid) : ?array
    {
        $username = trim($username);
        $value    = $this->framework->getProjectSetting(self::RIGHTS_SETTING_PREFIX . strtolower($username), $pid);
        if ( $value === null && strtolower($username) !== $username ) {
            // Rights saved by older versions could be keyed by the username's original case
            $value = $this->framework->getProjectSetting(self::RIGHTS_SETTING_PREFIX . $username, $pid);
        }
        $value = $this->decodeRightsJson($value);
        if ( empty($value) ) {
            return null;
        }
        if ( $this->needsConversion($value) ) {
            $value = $this->convertRightsFromNamesToCodes($value);
        }
        return $value;
    }

    public function getAllUsers($pid, ?string $groupId = null) : array
    {
        $userRights = [];
        foreach ( $this->getProjectUsernames($pid, $groupId) as $username ) {
            $result             = $this->getEffectiveRights($username, $pid);
            $result['username'] = $username;
            $result['name']     = $this->getFullName($username) ?? '';
            $userRights[]       = $result;
        }
        return $userRights;
    }

    /**
     * Usernames (lowercase) of everyone with a user rights entry in the project, including users who have no
     * REDCap account yet. Limited to one Data Access Group if $groupId is given.
     * @return string[]
     */
    public function getProjectUsernames($pid, ?string $groupId = null) : array
    {
        $sql    = 'SELECT DISTINCT LOWER(username) AS username FROM redcap_user_rights WHERE project_id = ?';
        $params = [ $pid ];
        if ( $groupId !== null ) {
            $sql      .= ' AND group_id = ?';
            $params[] = $groupId;
        }
        $q         = $this->framework->query($sql . ' ORDER BY username', $params);
        $usernames = [];
        while ( $row = $q->fetch_assoc() ) {
            $usernames[] = $row['username'];
        }
        return $usernames;
    }

    /**
     * Whether the user has a user rights entry in the project (and in the given Data Access Group, if any).
     */
    public function isProjectUser(string $username, $pid, ?string $groupId = null) : bool
    {
        $username = strtolower(trim($username));
        if ( $username === '' || empty($pid) ) {
            return false;
        }
        $sql    = 'SELECT 1 AS found FROM redcap_user_rights WHERE project_id = ? AND LOWER(username) = ?';
        $params = [ $pid, $username ];
        if ( $groupId !== null ) {
            $sql      .= ' AND group_id = ?';
            $params[] = $groupId;
        }
        return $this->framework->query($sql . ' LIMIT 1', $params)->fetch_assoc() !== null;
    }

    public function getFullName($username)
    {
        try {
            $sql    = 'SELECT user_firstname, user_lastname FROM redcap_user_information WHERE username = ?';
            $result = $this->framework->query($sql, [ $username ])->fetch_assoc();
            if ( empty($result) ) {
                return null;
            }
            return trim(($result['user_firstname'] ?? '') . ' ' . ($result['user_lastname'] ?? ''));
        } catch ( \Throwable $e ) {
            $this->safeLog('Error getting full name', [ 'error' => $e->getMessage() ]);
            return null;
        }
    }

    /**
     * Default rights for users without stored rights: the project default, then the system default, then deny.
     * @return array<string, int>
     */
    public function getDefaultApiRights($pid) : array
    {
        $projectDefaults = $this->decodeRightsJson($this->framework->getProjectSetting(self::DEFAULT_RIGHTS_PROJECT, $pid));
        $systemDefaults  = $this->decodeRightsJson($this->framework->getSystemSetting(self::DEFAULT_RIGHTS_SYSTEM));

        $defaultRights = [];
        foreach ( array_keys($this->getBlankApiRights()) as $methodCode ) {
            $defaultRights[$methodCode] = $this->normalizeRightValue($projectDefaults[$methodCode] ?? $systemDefaults[$methodCode] ?? 0);
        }
        return $defaultRights;
    }

    /**
     * @param mixed $value A rights array, or a JSON string encoding one
     */
    private function decodeRightsJson($value) : array
    {
        if ( is_string($value) ) {
            $value = $value === '' ? null : json_decode($value, true);
        }
        return is_array($value) ? $value : [];
    }

    private function isValidRightsJson($value) : bool
    {
        if ( !is_string($value) ) {
            return false;
        }
        $decoded = json_decode($value, true);
        if ( !is_array($decoded) ) {
            return false;
        }
        $methodCodes = array_keys($this->getBlankApiRights());
        foreach ( $decoded as $methodCode => $right ) {
            if ( !in_array($methodCode, $methodCodes, true) || !in_array(filter_var($right, FILTER_VALIDATE_INT), [ 0, 1 ], true) ) {
                return false;
            }
        }
        return true;
    }

    /** @return array<string, int> every method code mapped to the 0|1 default that applies */
    private function effectiveDefaults(array $projectDefaults, array $systemDefaults) : array
    {
        $effective = $this->getBlankApiRights();
        foreach ( array_keys($effective) as $methodCode ) {
            $effective[$methodCode] = $this->normalizeRightValue($projectDefaults[$methodCode] ?? $systemDefaults[$methodCode] ?? 0);
        }
        return $effective;
    }

    /**
     * Only an integer 1 (or '1', true) grants a right; anything else denies it.
     * @param mixed $value
     */
    public function normalizeRightValue($value) : int
    {
        if ( is_array($value) || is_object($value) ) {
            return 0;
        }
        return filter_var($value, FILTER_VALIDATE_INT) === 1 ? 1 : 0;
    }

    private function getBlankApiRights() : array
    {
        $blankRights = [];
        foreach ( ApiUserRights::$methods as $method ) {
            $blankRights[$method['methodCode']] = 0;
        }
        return $blankRights;
    }

    public function getMethodLabel(array $method) : string
    {
        global $lang;
        if ( !empty($method['ttCode']) ) {
            return (string) $this->framework->tt($method['ttCode']);
        }
        return (string) ($lang[$method['langCode'] ?? ''] ?? $method['method'] ?? '');
    }

    public function getAreaLabel(array $method) : string
    {
        global $lang;
        return (string) ($lang[$method['langCodeArea'] ?? ''] ?? $method['area'] ?? '');
    }

    public function getTableHeader()
    {
        $header         = "<thead><tr><th rowspan='2'>" . $this->framework->tt('username') . "</th>";
        $header2        = "";
        $sections       = [];
        $allMethods     = [];
        $allMethodCodes = [];
        $even           = true;
        foreach ( ApiUserRights::$methods as $method ) {
            $sections[$this->getAreaLabel($method)][] = $method;
        }
        foreach ( $sections as $section => $methods ) {
            $thisClass = $even ? 'even' : 'odd';
            $even      = !$even;
            $header .= "<th colspan='" . count($methods) . "' class='" . $thisClass . "'>" . $section . "</th>";
            foreach ( $methods as $method ) {
                $thisMethod       = $this->getMethodLabel($method);
                $allMethods[]     = $thisMethod;
                $allMethodCodes[] = $method['methodCode'];
                $header2 .= "<th class='" . $thisClass . " dt-center'>" . $thisMethod . "</th>";
            }
        }
        $header .= "</tr><tr>";
        $header .= $header2;
        $header .= "</tr></thead>";
        return [
            "header"      => $header,
            "methodOrder" => $allMethods,
            "methodCodes" => $allMethodCodes,
            "sections"    => $sections
        ];
    }

    /**
     * Store a user's API rights. Persists first, then logs what changed.
     */
    public function saveRights($userToSet, $rights, $project_id)
    {
        $userToSet      = strtolower(trim((string) $userToSet));
        $rights         = is_array($rights) ? $rights : [];
        $existingRights = $this->getStoredRights($userToSet, $project_id) ?? [];
        $this->framework->setProjectSetting(self::RIGHTS_SETTING_PREFIX . $userToSet, $rights, $project_id);

        $changes = [];
        foreach ( $rights as $methodCode => $value ) {
            if ( !array_key_exists($methodCode, $existingRights) || $this->normalizeRightValue($existingRights[$methodCode]) !== $this->normalizeRightValue($value) ) {
                $changes[$methodCode] = $value;
            }
        }
        if ( !empty($changes) ) {
            $changes['user'] = $userToSet;
            $this->logEvent('API User Rights Changed', [ 'changes' => json_encode($changes, JSON_PRETTY_PRINT) ]);
        }
    }

    private function saveSnapshot($pid, ?string $groupId = null)
    {
        $rights   = $this->getAllUsers($pid, $groupId);
        $username = $this->framework->getUser()->getUsername();
        $this->framework->log('rights snapshot', [ 'rights' => json_encode($rights), 'username' => $username, 'project_id' => $pid ]);
    }

    private function formatDate(string $timestampString, bool $compact = false)
    {
        $dateTime = new \DateTime($timestampString);
        $format   = $compact ? 'Y-m-d_Hi' : 'Y/m/d g:ia';
        return $dateTime->format($format);
    }

    public function getLastSnapshotText($pid = null) : string
    {
        try {
            $pid = $pid ?? $this->framework->getProjectId();
            $sql = "SELECT timestamp WHERE project_id = ? AND message = 'rights snapshot' ORDER BY timestamp DESC LIMIT 1";
            $row = $this->framework->queryLogs($sql, [ $pid ])->fetch_assoc();
            return empty($row) ? $this->framework->tt('snapshot_never') : $this->formatDate($row['timestamp']);
        } catch ( \Throwable $e ) {
            $this->safeLog('Error getting last snapshot', [ 'error' => $e->getMessage() ]);
            return '';
        }
    }

    /**
     * Snapshots of the project. Users restricted to a Data Access Group only see snapshots taken by users in it.
     */
    public function getSnapshotsInfo($pid, ?string $groupId = null)
    {
        $sql          = "SELECT timestamp, username, log_id WHERE project_id = ? AND message = 'rights snapshot' ORDER BY timestamp DESC";
        $q            = $this->framework->queryLogs($sql, [ $pid ]);
        $visibleUsers = $groupId === null ? null : $this->getProjectUsernames($pid, $groupId);
        $snapshots    = [];
        while ( $row = $q->fetch_assoc() ) {
            $username = $row['username'] ?? '';
            if ( $visibleUsers !== null && !in_array(strtolower($username), $visibleUsers, true) ) {
                continue;
            }
            $snapshots[] = [
                'ts'          => $row['timestamp'],
                'tsFormatted' => $this->formatDate($row['timestamp']),
                'username'    => $username,
                'name'        => $this->getFullName($username) ?? '',
                'id'          => $row['log_id']
            ];
        }
        return $snapshots;
    }

    private function downloadSnapshot($snapshotId, $pid, ?string $groupId = null) : ?array
    {
        $sql = "SELECT rights, timestamp WHERE log_id = ? AND project_id = ? AND message = 'rights snapshot'";
        $row = $this->framework->queryLogs($sql, [ $snapshotId, $pid ])->fetch_assoc();
        if ( empty($row) ) {
            return null;
        }
        $snapshot = json_decode($row['rights'] ?? '[]', true);
        $snapshot = is_array($snapshot) ? $snapshot : [];
        // Snapshots taken before version 2.0.0 are keyed by method name
        $snapshot = array_map(function ($userRow) {
            return is_array($userRow) && $this->needsConversion($userRow) ? $this->convertRightsFromNamesToCodes($userRow) : $userRow;
        }, $snapshot);
        if ( $groupId !== null ) {
            $visibleUsers = $this->getProjectUsernames($pid, $groupId);
            $snapshot     = array_values(array_filter($snapshot, function ($userRow) use ($visibleUsers) {
                return in_array(strtolower((string) ($userRow['username'] ?? '')), $visibleUsers, true);
            }));
        }
        // Only the methods the snapshot recorded, so re-importing it leaves newer methods unchanged
        $recorded = [];
        foreach ( $snapshot as $userRow ) {
            $recorded = array_merge($recorded, array_keys(is_array($userRow) ? $userRow : []));
        }
        $methodCodes = array_values(array_intersect(array_column(ApiUserRights::$methods, 'methodCode'), $recorded));
        return [
            'ts'          => $row['timestamp'],
            'tsFormatted' => $this->formatDate($row['timestamp'], true),
            'snapshot'    => $snapshot,
            'methodCodes' => $methodCodes
        ];
    }

    public function logEvent($message, $params = [])
    {
        $this->safeLog($message, $params);
        $lines = [];
        foreach ( $params as $key => $value ) {
            $lines[] = $key . ': ' . (is_scalar($value) ? $value : json_encode($value));
        }
        \REDCap::logEvent($message, implode("\n", $lines));
    }

    /**
     * Log to the module log without letting a logging failure change the outcome of the caller.
     */
    private function safeLog(string $message, array $params = []) : void
    {
        try {
            $this->framework->log($message, $params);
        } catch ( \Throwable $e ) {
            // Logging is best-effort (e.g. log() throws for API requests carrying ?NOAUTH)
        }
    }

    /**
     * Rights saved before version 2.0.0 are keyed by method name; convert those keys to method codes.
     */
    public function convertRightsFromNamesToCodes($rightsToConvert)
    {
        $rights = [];
        foreach ( (is_array($rightsToConvert) ? $rightsToConvert : []) as $key => $value ) {
            $code                                  = $this->convertRightNameToCode($key);
            $rights[$code !== '' ? $code : $key] = $value;
        }
        return $rights;
    }

    public function convertRightNameToCode($rightName)
    {
        foreach ( ApiUserRights::$methods as $method ) {
            if ( $method['method'] === $rightName ) {
                return $method['methodCode'];
            }
        }
        return '';
    }

    public function needsConversion($rights)
    {
        if ( !is_array($rights) ) {
            return false;
        }
        $methodNames = array_column(ApiUserRights::$methods, 'method');
        foreach ( array_keys($rights) as $key ) {
            if ( in_array($key, $methodNames, true) ) {
                return true;
            }
        }
        return false;
    }
}
