<?php
// Local XAMPP configuration. Change these values when connecting to the group's shared DB.
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'carepoint_hospital');

define('APP_TIMEZONE', 'Asia/Dhaka');
define('APPOINTMENTS_TABLE', getenv('APPOINTMENTS_TABLE') ?: 'appointments');

date_default_timezone_set(APP_TIMEZONE);
