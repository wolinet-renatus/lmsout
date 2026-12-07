CREATE DATABASE IF NOT EXISTS `lmsout_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS `moodle_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'lmsout_user'@'%' IDENTIFIED BY 'lmsout_secret_change_me';
GRANT ALL PRIVILEGES ON `lmsout_db`.* TO 'lmsout_user'@'%';

CREATE USER IF NOT EXISTS 'moodle_user'@'%' IDENTIFIED BY 'moodle_secret_change_me';
GRANT ALL PRIVILEGES ON `moodle_db`.* TO 'moodle_user'@'%';

FLUSH PRIVILEGES;
