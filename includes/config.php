<?php
/**
 * LabSync configuration.
 * Defaults match a fresh XAMPP / WAMP install (user "root", empty password).
 * You can also set these as environment variables instead of editing this file.
 */
define('DB_HOST', getenv('LABSYNC_DB_HOST') ?: 'localhost');
define('DB_USER', getenv('LABSYNC_DB_USER') ?: 'root');
define('DB_PASS', getenv('LABSYNC_DB_PASS') !== false ? getenv('LABSYNC_DB_PASS') : '');
define('DB_NAME', getenv('LABSYNC_DB_NAME') ?: 'labsync');
define('DB_PORT', (int)(getenv('LABSYNC_DB_PORT') ?: 3306));

define('APP_NAME', 'LabSync');
define('COLLEGE_NAME', 'Geethanjali College of Engineering and Technology');
define('APP_TIMEZONE', 'Asia/Kolkata');

date_default_timezone_set(APP_TIMEZONE);
