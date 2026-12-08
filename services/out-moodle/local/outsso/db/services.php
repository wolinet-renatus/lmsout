<?php
/**
 * OUT LMSOUT Unified Bridge Web Service & External Function Definitions.
 *
 * Upgrade-safe custom service registration: defines `lmsout_unified_bridge`
 * bundling Moodle core APIs alongside `local_outsso` discovery & provisioning APIs.
 *
 * @package    local_outsso
 * @copyright  2026 Wolinet Technology (The Open University of Tanzania - OUT - IEMT)
 * @author     Renatus Bernardo
 * @license    Wolinet Licence / GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_outsso_get_system_inventory' => [
        'classname'   => 'local_outsso\external\bridge_api',
        'methodname'  => 'get_system_inventory',
        'description' => 'Return dynamic inventory of installed Moodle plugins, capabilities, Web Service functions, H5P libraries, and counts.',
        'type'        => 'read',
        'ajax'        => false,
    ],
    'local_outsso_provision_course_structure' => [
        'classname'   => 'local_outsso\external\bridge_api',
        'methodname'  => 'provision_course_structure',
        'description' => 'Idempotently create or update course sections and activities (page, url, quiz, assign, checklist) via core course APIs.',
        'type'        => 'write',
        'ajax'        => false,
    ],
    'local_outsso_import_questions' => [
        'classname'   => 'local_outsso\external\bridge_api',
        'methodname'  => 'import_questions',
        'description' => 'Import Moodle XML questions (multichoice, truefalse, shortanswer, matching, essay, puzzle types) into a course question bank.',
        'type'        => 'write',
        'ajax'        => false,
    ],
    'local_outsso_list_contentbank' => [
        'classname'   => 'local_outsso\external\bridge_api',
        'methodname'  => 'list_contentbank',
        'description' => 'List Content Bank H5P items and installed H5P content types for LMSOUT Course Builder.',
        'type'        => 'read',
        'ajax'        => false,
    ],
    'local_outsso_get_course_overview' => [
        'classname'   => 'local_outsso\external\bridge_api',
        'methodname'  => 'get_course_overview',
        'description' => 'Return course telemetry: participants, module counts, grades, question bank counts, and completion overview.',
        'type'        => 'read',
        'ajax'        => false,
    ],
];

$services = [
    'LMSOUT Unified Bridge API' => [
        'functions' => [
            'local_outsso_get_system_inventory',
            'local_outsso_provision_course_structure',
            'local_outsso_import_questions',
            'local_outsso_list_contentbank',
            'local_outsso_get_course_overview',
            'core_webservice_get_site_info',
            'core_user_get_users',
            'core_user_get_users_by_field',
            'core_user_create_users',
            'core_user_update_users',
            'enrol_manual_enrol_users',
            'core_enrol_get_enrolled_users',
            'core_enrol_get_users_courses',
            'core_role_assign_roles',
            'core_course_get_categories',
            'core_course_create_categories',
            'core_course_update_categories',
            'core_course_get_courses',
            'core_course_create_courses',
            'core_course_update_courses',
            'core_course_get_contents',
            'core_cohort_create_cohorts',
            'core_cohort_update_cohorts',
            'core_cohort_get_cohorts',
            'core_cohort_add_cohort_members',
            'core_cohort_delete_cohort_members',
            'mod_quiz_get_quizzes_by_courses',
            'mod_assign_get_assignments',
            'core_completion_get_course_completion_status',
            'core_completion_get_activities_completion_status',
            'gradereport_user_get_grade_items',
            'core_badges_get_user_badges',
            'core_competency_list_competency_frameworks',
            'core_competency_list_competencies',
            'core_h5p_get_trusted_h5p_file',
        ],
        'enabled'         => 1,
        'restrictedusers' => 0,
        'shortname'       => 'lmsout_unified_bridge',
        'downloadfiles'   => 1,
        'uploadfiles'     => 1,
    ],
];
