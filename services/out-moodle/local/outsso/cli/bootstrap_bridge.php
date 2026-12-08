<?php
/**
 * OUT LMSOUT Unified Bridge Bootstrap CLI.
 *
 * Ensures Web Services + REST protocol, core capabilities (H5P, Badges,
 * Competencies, Analytics, RustFS ObjectFS), and `lmsout_unified_bridge`
 * token for the site admin user are initialized safely on boot/upgrade.
 *
 * @package    local_outsso
 * @copyright  2026 Wolinet Technology (The Open University of Tanzania - OUT - IEMT)
 * @author     Renatus Bernardo
 * @license    Wolinet Licence / GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/externallib.php');
require_once($CFG->dirroot . '/webservice/lib.php');

set_config('enablewebservices', 1);
set_config('webserviceprotocols', 'rest');
set_config('enablebadges', 1);
set_config('enabled', 1, 'core_competency');
set_config('enableanalytics', 1);

$service = $DB->get_record('external_services', ['shortname' => 'lmsout_unified_bridge']);
if ($service) {
    if ((int) $service->enabled !== 1) {
        $service->enabled = 1;
        $DB->update_record('external_services', $service);
    }

    $adminUser = $DB->get_record('user', ['username' => 'outadmin', 'deleted' => 0])
        ?: $DB->get_record('user', ['id' => 2, 'deleted' => 0]);

    if ($adminUser) {
        $existingToken = $DB->get_record_sql(
            "SELECT * FROM {external_tokens}
              WHERE externalserviceid = :sid AND userid = :uid AND tokentype = :ttype
              ORDER BY id DESC LIMIT 1",
            [
                'sid' => $service->id,
                'uid' => $adminUser->id,
                'ttype' => EXTERNAL_TOKEN_PERMANENT,
            ]
        );

        if (! $existingToken) {
            $tokenValue = external_generate_token(
                EXTERNAL_TOKEN_PERMANENT,
                $service->id,
                $adminUser->id,
                context_system::instance(),
                0
            );
        } else {
            $tokenValue = $existingToken->token;
        }

        echo json_encode([
            'ok' => true,
            'service' => $service->shortname,
            'admin_user' => $adminUser->username,
            'token' => $tokenValue,
        ]) . "\n";

        // Prevent aggressive per-minute ObjectFS background tasks from stacking CPU
        $throttledTasks = [
            '\tool_objectfs\task\push_objects_to_storage' => '*/15',
            '\tool_objectfs\task\delete_local_objects' => '*/15',
            '\tool_objectfs\task\pull_objects_from_storage' => '*/15',
        ];
        foreach ($throttledTasks as $classname => $minuteSchedule) {
            $task = $DB->get_record('task_scheduled', ['classname' => $classname]);
            if ($task && $task->minute === '*') {
                $task->minute = $minuteSchedule;
                $task->customised = 1;
                $DB->update_record('task_scheduled', $task);
            }
        }

        exit(0);
    }
}

echo json_encode(['ok' => false, 'reason' => 'lmsout_unified_bridge service or admin user missing']) . "\n";
exit(1);
