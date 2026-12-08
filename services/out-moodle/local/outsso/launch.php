<?php
/**
 * Signed HMAC-SHA256 SSO entry point from LMSOUT -> OUT Moodle.
 *
 * Supports institutional role mapping (editingteacher vs student), safe user
 * provisioning/sync, and open-redirect-hardened target routing.
 *
 * @package    local_outsso
 * @copyright  2026 Wolinet Technology (The Open University of Tanzania - OUT - IEMT)
 * @author     Renatus Bernardo
 * @license    Wolinet Licence / GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->libdir . '/enrollib.php');

$token = required_param('token', PARAM_RAW_TRIMMED);
$sig   = required_param('sig', PARAM_ALPHANUMEXT);

$secret = getenv('MOODLE_SHARED_SECRET') ?: '';
if ($secret === '') {
    throw new moodle_exception('OUT SSO shared secret is not configured.');
}

$expectedSig = hash_hmac('sha256', $token, $secret);
if (!hash_equals($expectedSig, $sig)) {
    throw new moodle_exception('Invalid OUT SSO signature.');
}

$b64 = strtr($token, '-_', '+/');
$pad = strlen($b64) % 4;
if ($pad > 0) {
    $b64 .= str_repeat('=', 4 - $pad);
}

$payload = json_decode((string) base64_decode($b64, true), true);
if (!is_array($payload) || empty($payload['email']) || empty($payload['exp']) || (int) $payload['exp'] < time()) {
    throw new moodle_exception('OUT SSO token expired or malformed.');
}

$email = clean_param($payload['email'], PARAM_EMAIL);
if ($email === '') {
    throw new moodle_exception('Invalid OUT SSO user email.');
}

$firstname = clean_param($payload['firstname'] ?? 'Learner', PARAM_TEXT) ?: 'Learner';
$lastname  = clean_param($payload['lastname'] ?? 'OUT', PARAM_TEXT) ?: 'OUT';

$user = $DB->get_record('user', ['email' => $email, 'deleted' => 0]);

if (!$user) {
    $newuser = new stdClass();
    $newuser->auth        = 'manual';
    $newuser->confirmed   = 1;
    $newuser->mnethostid  = $CFG->mnet_localhost_id;
    $newuser->username    = core_text::strtolower(
        preg_replace('/[^a-zA-Z0-9._-]/', '_', explode('@', $email)[0]) . '_' . substr(md5($email), 0, 6)
    );
    $newuser->password    = hash_internal_user_password(bin2hex(random_bytes(16)));
    $newuser->email       = $email;
    $newuser->firstname   = $firstname;
    $newuser->lastname    = $lastname;
    $newuser->institution = 'The Open University of Tanzania (OUT)';
    $newuser->id          = user_create_user($newuser, false, false);
    $user = $DB->get_record('user', ['id' => $newuser->id], '*', MUST_EXIST);
} else {
    $updates = [];
    if ($user->firstname !== $firstname) {
        $updates['firstname'] = $firstname;
    }
    if ($user->lastname !== $lastname) {
        $updates['lastname'] = $lastname;
    }
    if (!empty($updates)) {
        $updates['id'] = $user->id;
        $DB->update_record('user', (object) $updates);
        $user = $DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST);
    }
}

complete_user_login($user);

$courseid = (int) ($payload['courseid'] ?? 0);
$cmid     = (int) ($payload['cmid'] ?? 0);
$redirect = trim((string) ($payload['redirect'] ?? ''));
$lmsRole  = core_text::strtolower(trim((string) ($payload['role'] ?? 'student')));

$instructorRoles = ['super-admin', 'admin', 'system-administrator', 'director', 'deputy-director', 'branch-registrar', 'coordinator', 'instructor'];
$targetRoleShortname = in_array($lmsRole, $instructorRoles, true) ? 'editingteacher' : 'student';
$roleRecord = $DB->get_record('role', ['shortname' => $targetRoleShortname]);
$roleId = $roleRecord ? (int) $roleRecord->id : 5;

if ($courseid > 1 && $DB->record_exists('course', ['id' => $courseid])) {
    $context = context_course::instance($courseid);
    if (!is_enrolled($context, $user->id, '', true)) {
        enrol_try_internal_enrol($courseid, $user->id, $roleId);
    } elseif ($targetRoleShortname === 'editingteacher' && !user_has_role_assignment($user->id, $roleId, $context->id)) {
        role_assign($roleId, $user->id, $context->id);
    }
}

$wwwrootPrefix = rtrim($CFG->wwwroot, '/') . '/';
$embedParam = optional_param('embed', 0, PARAM_INT);

if ($redirect !== '' && (str_starts_with($redirect, $wwwrootPrefix) || (str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')))) {
    redirect($redirect);
} elseif ($cmid > 0) {
    $params = ['id' => $cmid];
    if ($embedParam) {
        $params['embed'] = 1;
    }
    redirect(new moodle_url('/mod/url/view.php', $params));
} elseif ($courseid > 1) {
    $params = ['id' => $courseid];
    if ($embedParam) {
        $params['embed'] = 1;
    }
    redirect(new moodle_url('/course/view.php', $params));
} else {
    redirect(new moodle_url('/my/'));
}
