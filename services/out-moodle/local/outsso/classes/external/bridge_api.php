<?php
/**
 * OUT LMSOUT External Web Service API Implementation (`local_outsso`).
 *
 * Uses official Moodle core PHP APIs (`core_plugin_manager`, `add_moduleinfo`,
 * `course_create_sections_if_missing`, `qformat_xml`) without touching Moodle core files.
 *
 * @package    local_outsso
 * @copyright  2026 Wolinet Technology (The Open University of Tanzania - OUT - IEMT)
 * @author     Renatus Bernardo
 * @license    Wolinet Licence / GNU GPL v3 or later
 */

namespace local_outsso\external;

use context_course;
use context_system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use core_plugin_manager;
use core_question\local\bank\question_edit_contexts;
use qformat_xml;
use stdClass;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->libdir . '/resourcelib.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/format.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');
require_once($CFG->dirroot . '/question/editlib.php');

class bridge_api extends external_api
{
    public static function get_system_inventory_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'include_functions' => new external_value(PARAM_BOOL, 'Include all registered external WS functions', VALUE_DEFAULT, true),
        ]);
    }

    public static function get_system_inventory(bool $include_functions = true): array
    {
        global $CFG, $DB;
        self::validate_parameters(self::get_system_inventory_parameters(), ['include_functions' => $include_functions]);
        self::validate_context(context_system::instance());

        $pm = core_plugin_manager::instance();
        $allPlugins = $pm->get_plugins();
        $pluginsList = [];
        foreach ($allPlugins as $type => $items) {
            foreach ($items as $name => $info) {
                $pluginsList[] = [
                    'type' => (string) $type,
                    'name' => (string) $name,
                    'component' => (string) ($info->component ?? ($type . '_' . $name)),
                    'displayname' => (string) ($info->displayname ?? $name),
                    'version' => (string) ($info->versiondb ?? $info->versiondisk ?? ''),
                    'release' => (string) ($info->release ?? ''),
                    'enabled' => method_exists($info, 'is_enabled') ? (int) ((bool) $info->is_enabled()) : 1,
                    'is_standard' => method_exists($info, 'is_standard') ? (int) ((bool) $info->is_standard()) : 1,
                ];
            }
        }

        $wsFunctions = [];
        if ($include_functions) {
            $recs = $DB->get_records('external_functions', [], 'name ASC', 'name,component,capabilities');
            foreach ($recs as $r) {
                $wsFunctions[] = [
                    'name' => (string) $r->name,
                    'component' => (string) $r->component,
                ];
            }
        }

        $h5pLibs = $DB->get_records('h5p_libraries', [], 'title ASC', 'id,machinename,title,majorversion,minorversion');
        $h5pList = [];
        foreach ($h5pLibs as $lib) {
            $h5pList[] = [
                'id' => (int) $lib->id,
                'machinename' => (string) $lib->machinename,
                'title' => (string) $lib->title,
                'version' => $lib->majorversion . '.' . $lib->minorversion,
            ];
        }

        return [
            'release' => (string) ($CFG->release ?? ''),
            'version' => (string) ($CFG->version ?? ''),
            'features' => [
                'webservices' => (int) get_config('core', 'enablewebservices'),
                'badges' => (int) get_config('core', 'enablebadges'),
                'competencies' => (int) get_config('core_competency', 'enabled'),
                'analytics' => (int) get_config('core', 'enableanalytics'),
                'objectfs_rustfs' => (int) (!empty(get_config('tool_objectfs', 's3_base_url'))),
                'contentbank_items' => (int) $DB->count_records('contentbank_content'),
                'h5p_libraries' => count($h5pList),
                'courses' => (int) $DB->count_records_select('course', 'id > 1'),
                'categories' => (int) $DB->count_records('course_categories'),
                'users' => (int) $DB->count_records('user', ['deleted' => 0]),
                'questions' => (int) $DB->count_records('question'),
            ],
            'plugins' => $pluginsList,
            'h5p_libraries' => $h5pList,
            'ws_functions' => $wsFunctions,
        ];
    }

    public static function get_system_inventory_returns(): external_single_structure
    {
        return new external_single_structure([
            'release' => new external_value(PARAM_TEXT, 'Moodle release'),
            'version' => new external_value(PARAM_TEXT, 'Moodle version'),
            'features' => new external_single_structure([
                'webservices' => new external_value(PARAM_INT, ''),
                'badges' => new external_value(PARAM_INT, ''),
                'competencies' => new external_value(PARAM_INT, ''),
                'analytics' => new external_value(PARAM_INT, ''),
                'objectfs_rustfs' => new external_value(PARAM_INT, ''),
                'contentbank_items' => new external_value(PARAM_INT, ''),
                'h5p_libraries' => new external_value(PARAM_INT, ''),
                'courses' => new external_value(PARAM_INT, ''),
                'categories' => new external_value(PARAM_INT, ''),
                'users' => new external_value(PARAM_INT, ''),
                'questions' => new external_value(PARAM_INT, ''),
            ]),
            'plugins' => new external_multiple_structure(new external_single_structure([
                'type' => new external_value(PARAM_TEXT, ''),
                'name' => new external_value(PARAM_TEXT, ''),
                'component' => new external_value(PARAM_TEXT, ''),
                'displayname' => new external_value(PARAM_TEXT, ''),
                'version' => new external_value(PARAM_TEXT, ''),
                'release' => new external_value(PARAM_TEXT, ''),
                'enabled' => new external_value(PARAM_INT, ''),
                'is_standard' => new external_value(PARAM_INT, ''),
            ])),
            'h5p_libraries' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, ''),
                'machinename' => new external_value(PARAM_TEXT, ''),
                'title' => new external_value(PARAM_TEXT, ''),
                'version' => new external_value(PARAM_TEXT, ''),
            ])),
            'ws_functions' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_TEXT, ''),
                'component' => new external_value(PARAM_TEXT, ''),
            ])),
        ]);
    }

    public static function provision_course_structure_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Moodle course ID'),
            'sections' => new external_multiple_structure(
                new external_single_structure([
                    'sectionnum' => new external_value(PARAM_INT, 'Section number (>= 1)'),
                    'name' => new external_value(PARAM_TEXT, 'Section title'),
                    'summary' => new external_value(PARAM_RAW, 'Section summary', VALUE_DEFAULT, ''),
                    'modules' => new external_multiple_structure(
                        new external_single_structure([
                            'modname' => new external_value(PARAM_ALPHANUMEXT, 'page|url|quiz|assign|checklist|forum|data|h5pactivity|bigbluebuttonbn'),
                            'name' => new external_value(PARAM_TEXT, 'Activity name'),
                            'idnumber' => new external_value(PARAM_RAW_TRIMMED, 'Unique LMSOUT idnumber e.g. LMSOUT-L16'),
                            'intro' => new external_value(PARAM_RAW, 'Activity intro HTML', VALUE_DEFAULT, ''),
                            'content' => new external_value(PARAM_RAW, 'Page HTML or URL externalurl', VALUE_DEFAULT, ''),
                            'completion' => new external_value(PARAM_INT, 'Completion tracking 0=none,1=manual,2=auto', VALUE_DEFAULT, 1),
                            'availability' => new external_value(PARAM_RAW, 'Optional Moodle availability JSON condition', VALUE_DEFAULT, ''),
                        ]),
                        'Activities in section',
                        VALUE_DEFAULT,
                        []
                    ),
                ]),
                'Course sections & activities'
            ),
        ]);
    }

    public static function provision_course_structure(int $courseid, array $sections): array
    {
        global $DB;
        $params = self::validate_parameters(self::provision_course_structure_parameters(), [
            'courseid' => $courseid,
            'sections' => $sections,
        ]);

        $course = get_course($params['courseid']);
        $context = context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);

        $created = 0;
        $updated = 0;
        $mappedModules = [];

        foreach ($params['sections'] as $secData) {
            $sectionNum = max(1, (int) $secData['sectionnum']);
            course_create_sections_if_missing($course, [$sectionNum]);
            $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $sectionNum], '*', MUST_EXIST);

            $secUpdate = new stdClass();
            $secUpdate->name = clean_text((string) $secData['name'], FORMAT_PLAIN);
            $secUpdate->summary = (string) ($secData['summary'] ?? '');
            $secUpdate->summaryformat = FORMAT_HTML;
            course_update_section($course, $section, $secUpdate);

            foreach ($secData['modules'] ?? [] as $modData) {
                $modname = (string) $modData['modname'];
                $moduleRec = $DB->get_record('modules', ['name' => $modname, 'visible' => 1]);
                if (! $moduleRec) {
                    continue;
                }

                $idnumber = trim((string) $modData['idnumber']);
                $existingCm = $idnumber !== ''
                    ? $DB->get_record('course_modules', ['course' => $course->id, 'idnumber' => $idnumber])
                    : false;

                if ($existingCm) {
                    if ($DB->record_exists($modname, ['id' => $existingCm->instance])) {
                        $inst = new stdClass();
                        $inst->id = $existingCm->instance;
                        $inst->name = (string) $modData['name'];
                        $inst->intro = (string) ($modData['intro'] ?? '');
                        if ($modname === 'page' && (string) ($modData['content'] ?? '') !== '') {
                            $inst->content = (string) $modData['content'];
                        } elseif ($modname === 'url' && (string) ($modData['content'] ?? '') !== '') {
                            $inst->externalurl = (string) $modData['content'];
                        }
                        $DB->update_record($modname, $inst);
                    }
                    $updated++;
                    $mappedModules[] = ['idnumber' => $idnumber, 'cmid' => (int) $existingCm->id, 'modname' => $modname];
                    continue;
                }

                $moduleinfo = self::build_moduleinfo($course->id, (int) $moduleRec->id, $modname, $sectionNum, $idnumber, $modData);
                $saved = add_moduleinfo($moduleinfo, $course);
                $created++;
                $mappedModules[] = ['idnumber' => $idnumber, 'cmid' => (int) ($saved->coursemodule ?? 0), 'modname' => $modname];
            }
        }

        rebuild_course_cache($course->id, true);

        return [
            'courseid' => (int) $course->id,
            'created' => $created,
            'updated' => $updated,
            'modules' => $mappedModules,
        ];
    }

    public static function provision_course_structure_returns(): external_single_structure
    {
        return new external_single_structure([
            'courseid' => new external_value(PARAM_INT, ''),
            'created' => new external_value(PARAM_INT, ''),
            'updated' => new external_value(PARAM_INT, ''),
            'modules' => new external_multiple_structure(new external_single_structure([
                'idnumber' => new external_value(PARAM_RAW, ''),
                'cmid' => new external_value(PARAM_INT, ''),
                'modname' => new external_value(PARAM_ALPHANUMEXT, ''),
            ])),
        ]);
    }

    public static function import_questions_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Moodle course ID'),
            'xml' => new external_value(PARAM_RAW, 'Valid Moodle XML quiz payload'),
        ]);
    }

    public static function import_questions(int $courseid, string $xml): array
    {
        global $DB;
        $params = self::validate_parameters(self::import_questions_parameters(), [
            'courseid' => $courseid,
            'xml' => $xml,
        ]);

        $course = get_course($params['courseid']);
        $context = context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/question:add', $context);

        $xmlPayload = (string) $params['xml'];
        if (strpos($xmlPayload, 'type="category"') === false) {
            $catName = htmlspecialchars(($course->shortname ?: 'Course') . ' Quiz Bank', ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xmlPayload = preg_replace(
                '/(<quiz\b[^>]*>)/i',
                "$1\n  <question type=\"category\"><category><text>\$course\$/top/{$catName}</text></category></question>",
                $xmlPayload,
                1
            ) ?? $xmlPayload;
        }

        $tmpDir = make_request_directory();
        $tmpFile = $tmpDir . '/lmsout_qbank_import.xml';
        file_put_contents($tmpFile, $xmlPayload);

        $contexts = (new question_edit_contexts($context))->all();
        $defaultcat = question_make_default_categories($contexts);

        $qformat = new qformat_xml();
        $qformat->setCategory($defaultcat);
        $qformat->setContexts($contexts);
        $qformat->setCourse($course);
        $qformat->setFilename($tmpFile);
        $qformat->setRealfilename('lmsout_qbank_import.xml');
        $qformat->setMatchgrades('nearest');
        $qformat->setCatfromfile(true);
        $qformat->setContextfromfile(false);
        $qformat->setStoponerror(false);
        $qformat->set_display_progress(false);

        $importedOk = $qformat->importprocess();

        $totalInCourse = (int) $DB->count_records_sql(
            "SELECT COUNT(DISTINCT q.id)
               FROM {question} q
               JOIN {question_versions} qv ON qv.questionid = q.id
               JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
               JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
              WHERE qc.contextid = :ctxid",
            ['ctxid' => $context->id]
        );

        return [
            'courseid' => (int) $course->id,
            'contextid' => (int) $context->id,
            'ok' => (int) ((bool) $importedOk),
            'total_questions' => $totalInCourse,
        ];
    }

    public static function import_questions_returns(): external_single_structure
    {
        return new external_single_structure([
            'courseid' => new external_value(PARAM_INT, ''),
            'contextid' => new external_value(PARAM_INT, ''),
            'ok' => new external_value(PARAM_INT, ''),
            'total_questions' => new external_value(PARAM_INT, ''),
        ]);
    }

    public static function list_contentbank_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Optional context ID (0 = all)', VALUE_DEFAULT, 0),
        ]);
    }

    public static function list_contentbank(int $contextid = 0): array
    {
        global $DB;
        $params = self::validate_parameters(self::list_contentbank_parameters(), ['contextid' => $contextid]);
        self::validate_context(context_system::instance());

        $conditions = $params['contextid'] > 0 ? ['contextid' => $params['contextid']] : [];
        $rows = $DB->get_records('contentbank_content', $conditions, 'timemodified DESC', 'id,name,contenttype,contextid,usercreated,timemodified', 0, 100);
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'contenttype' => (string) $row->contenttype,
                'contextid' => (int) $row->contextid,
                'timemodified' => (int) $row->timemodified,
            ];
        }

        return ['items' => $items, 'total' => count($items)];
    }

    public static function list_contentbank_returns(): external_single_structure
    {
        return new external_single_structure([
            'items' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, ''),
                'name' => new external_value(PARAM_TEXT, ''),
                'contenttype' => new external_value(PARAM_TEXT, ''),
                'contextid' => new external_value(PARAM_INT, ''),
                'timemodified' => new external_value(PARAM_INT, ''),
            ])),
            'total' => new external_value(PARAM_INT, ''),
        ]);
    }

    public static function get_course_overview_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Moodle course ID'),
        ]);
    }

    public static function get_course_overview(int $courseid): array
    {
        global $DB;
        $params = self::validate_parameters(self::get_course_overview_parameters(), ['courseid' => $courseid]);
        $course = get_course($params['courseid']);
        $context = context_course::instance($course->id);
        self::validate_context($context);

        $enrolled = count_enrolled_users($context);
        $modules = (int) $DB->count_records('course_modules', ['course' => $course->id, 'deletioninprogress' => 0]);
        $questions = (int) $DB->count_records_sql(
            "SELECT COUNT(DISTINCT q.id)
               FROM {question} q
               JOIN {question_versions} qv ON qv.questionid = q.id
               JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
               JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
              WHERE qc.contextid = :ctxid",
            ['ctxid' => $context->id]
        );
        $badges = (int) $DB->count_records('badge', ['courseid' => $course->id]);

        return [
            'courseid' => (int) $course->id,
            'contextid' => (int) $context->id,
            'fullname' => (string) $course->fullname,
            'shortname' => (string) $course->shortname,
            'enrolled_users' => (int) $enrolled,
            'modules_count' => $modules,
            'questions_count' => $questions,
            'badges_count' => $badges,
        ];
    }

    public static function get_course_overview_returns(): external_single_structure
    {
        return new external_single_structure([
            'courseid' => new external_value(PARAM_INT, ''),
            'contextid' => new external_value(PARAM_INT, ''),
            'fullname' => new external_value(PARAM_TEXT, ''),
            'shortname' => new external_value(PARAM_TEXT, ''),
            'enrolled_users' => new external_value(PARAM_INT, ''),
            'modules_count' => new external_value(PARAM_INT, ''),
            'questions_count' => new external_value(PARAM_INT, ''),
            'badges_count' => new external_value(PARAM_INT, ''),
        ]);
    }

    private static function build_moduleinfo(int $courseId, int $moduleId, string $modname, int $sectionNum, string $idnumber, array $data): stdClass
    {
        $m = new stdClass();
        $m->course = $courseId;
        $m->modulename = $modname;
        $m->module = $moduleId;
        $m->section = $sectionNum;
        $m->visible = 1;
        $m->visibleoncoursepage = 1;
        $m->cmidnumber = $idnumber;
        $m->groupmode = 0;
        $m->groupingid = 0;
        $m->availability = !empty($data['availability']) ? (string) $data['availability'] : null;
        $m->completion = isset($data['completion']) ? (int) $data['completion'] : COMPLETION_TRACKING_MANUAL;
        $m->completionview = ($m->completion === 2 && $modname === 'page') ? 1 : 0;
        $m->completionexpected = 0;
        $m->completionpassgrade = 0;
        $m->name = (string) ($data['name'] ?? 'Activity');
        $m->intro = (string) ($data['intro'] ?? '<p>Synchronized from LMSOUT.</p>');
        $m->introformat = FORMAT_HTML;
        $m->showdescription = 0;

        if ($modname === 'page') {
            $m->content = (string) ($data['content'] ?? '<p>Lesson content synchronized from LMSOUT.</p>');
            $m->contentformat = FORMAT_HTML;
            $m->display = RESOURCELIB_DISPLAY_OPEN;
            $m->printintro = 0;
            $m->printlastmodified = 1;
        } elseif ($modname === 'url') {
            $m->externalurl = (string) ($data['content'] ?: 'http://localhost:8088');
            $m->display = RESOURCELIB_DISPLAY_AUTO;
            $m->parameters = serialize([]);
        } elseif ($modname === 'quiz') {
            $m->preferredbehaviour = 'deferredfeedback';
            $m->attempts = 0;
            $m->attemptonlast = 0;
            $m->grademethod = 1;
            $m->decimalpoints = 2;
            $m->questiondecimalpoints = -1;
            $m->attemptduring = 1;
            $m->correctnessduring = 1;
            $m->maxmarksduring = 1;
            $m->marksduring = 1;
            $m->specificfeedbackduring = 1;
            $m->generalfeedbackduring = 1;
            $m->rightanswerduring = 1;
            $m->overallfeedbackduring = 0;
            $m->attemptimmediately = 1;
            $m->correctnessimmediately = 1;
            $m->maxmarksimmediately = 1;
            $m->marksimmediately = 1;
            $m->specificfeedbackimmediately = 1;
            $m->generalfeedbackimmediately = 1;
            $m->rightanswerimmediately = 1;
            $m->overallfeedbackimmediately = 1;
            $m->attemptopen = 1;
            $m->correctnessopen = 1;
            $m->maxmarksopen = 1;
            $m->marksopen = 1;
            $m->specificfeedbackopen = 1;
            $m->generalfeedbackopen = 1;
            $m->rightansweropen = 1;
            $m->overallfeedbackopen = 1;
            $m->attemptclosed = 1;
            $m->correctnessclosed = 1;
            $m->maxmarksclosed = 1;
            $m->marksclosed = 1;
            $m->specificfeedbackclosed = 1;
            $m->generalfeedbackclosed = 1;
            $m->rightanswerclosed = 1;
            $m->overallfeedbackclosed = 1;
            $m->questionsperpage = 1;
            $m->shuffleanswers = 1;
            $m->sumgrades = 0;
            $m->grade = 100;
            $m->timelimit = 0;
            $m->overduehandling = 'autosubmit';
            $m->graceperiod = 86400;
            $m->quizpassword = '';
            $m->subnet = '';
            $m->browsersecurity = '-';
            $m->delay1 = 0;
            $m->delay2 = 0;
            $m->showuserpicture = 0;
            $m->showblocks = 0;
            $m->navmethod = 'free';
        } elseif ($modname === 'assign') {
            $m->alwaysshowdescription = 1;
            $m->submissiondrafts = 0;
            $m->requiresubmissionstatement = 0;
            $m->sendnotifications = 0;
            $m->sendstudentnotifications = 1;
            $m->sendlatenotifications = 0;
            $m->duedate = 0;
            $m->allowsubmissionsfromdate = 0;
            $m->grade = 100;
            $m->cutoffdate = 0;
            $m->gradingduedate = 0;
            $m->teamsubmission = 0;
            $m->requireallteammemberssubmit = 0;
            $m->teamsubmissiongroupingid = 0;
            $m->blindmarking = 0;
            $m->attemptreopenmethod = 'none';
            $m->maxattempts = -1;
            $m->markingworkflow = 0;
            $m->markingallocation = 0;
            $m->markinganonymous = 0;
            $m->timelimit = 0;
            $m->submissionattachments = 0;
        } elseif ($modname === 'checklist') {
            $m->useritemsallowed = 0;
            $m->teacheredit = 2;
            $m->theme = 'default';
            $m->duecomments = 0;
            $m->maxgrade = 0;
            $m->autopopulate = 1;
            $m->autoupdate = 1;
            $m->completionpercent = 0;
        } elseif ($modname === 'forum') {
            $m->type = 'general';
            $m->forcesubscribe = 0;
            $m->trackingtype = 1;
            $m->maxbytes = 0;
            $m->maxattachments = 9;
            $m->displaywordcount = 0;
            $m->lockdiscussionafter = 0;
            $m->assessed = 0;
            $m->scale = 100;
        } elseif ($modname === 'data') {
            $m->comments = 1;
            $m->requiredentries = 0;
            $m->requiredentriestoview = 0;
            $m->maxentries = 0;
            $m->approval = 0;
            $m->manageapproved = 1;
            $m->assessed = 0;
            $m->scale = 100;
        } elseif ($modname === 'bigbluebuttonbn') {
            $m->type = 0;
            $m->openingtime = 0;
            $m->closingtime = 0;
            $m->wait = 0;
            $m->record = 1;
            $m->recordallfromstart = 0;
            $m->recordhidebutton = 0;
            $m->welcome = (string) ($data['intro'] ?? 'Welcome to the live session.');
        }

        return $m;
    }
}
