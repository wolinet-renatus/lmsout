<?php
/**
 * OUT Moodle Docker runtime configuration (MariaDB, Redis MUC, OUT Boost & RustFS objectfs).
 *
 * @copyright  2026 Wolinet Technology (The Open University of Tanzania - OUT - IEMT)
 * @author     Renatus Bernardo
 * @license    Wolinet Licence / GNU GPL v3 or later
 */

unset($CFG);
global $CFG;
$CFG = new stdClass();

$CFG->dbtype    = getenv('MOODLE_DBTYPE') ?: 'mariadb';
$CFG->dblibrary = 'native';
$CFG->dbhost    = getenv('MOODLE_DBHOST') ?: 'out-db';
$CFG->dbname    = getenv('MOODLE_DBNAME') ?: 'moodle_db';
$CFG->dbuser    = getenv('MOODLE_DBUSER') ?: 'moodle_user';
$CFG->dbpass    = getenv('MOODLE_DBPASS') ?: 'moodle_secret_change_me';
$CFG->prefix    = 'mdl_';
$CFG->dboptions = [
    'dbpersist' => false,
    'dbport'    => (int) (getenv('MOODLE_DBPORT') ?: 3306),
    'dbsocket'  => '',
    'dbcollation' => 'utf8mb4_unicode_ci',
];

$CFG->wwwroot   = rtrim(getenv('MOODLE_WWWROOT') ?: 'http://moodle.localhost:8080', '/');
$CFG->dataroot  = '/var/www/moodledata';
$CFG->admin     = 'admin';
$CFG->directorypermissions = 02777;

if (
    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
    str_starts_with($CFG->wwwroot, 'https://')
) {
    $CFG->sslproxy = true;
}

// Redis Session Storage over out-bridge
$redisHost = getenv('MOODLE_REDIS_HOST') ?: '';
if ($redisHost !== '') {
    $CFG->session_handler_class = '\core\session\redis';
    $CFG->session_redis_host = $redisHost;
    $CFG->session_redis_port = (int) (getenv('MOODLE_REDIS_PORT') ?: 6379);
    $CFG->session_redis_database = 2;
    $CFG->session_redis_prefix = 'outmoodle_sess_';
    $CFG->session_redis_acquire_lock_timeout = 120;
    $CFG->session_redis_lock_expire = 7200;
}

// Force OUT Boost child theme
$CFG->theme = 'outboost';

// Alternative File System class when tool_objectfs is installed and RustFS endpoint configured
$rustfsEndpoint = getenv('MOODLE_RUSTFS_ENDPOINT') ?: '';
if ($rustfsEndpoint !== '' && file_exists(__DIR__ . '/admin/tool/objectfs/classes/object_file_system.php')) {
    $CFG->alternative_file_system_class = '\tool_objectfs\s3_file_system';
}

require_once(__DIR__ . '/lib/setup.php');
