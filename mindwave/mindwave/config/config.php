<?php
define('APP_NAME', 'MindWave');
define('APP_URL', 'http://localhost/mindwave/mindwave');
define('APP_VERSION', '1.0.0');

// Roles
define('ROLE_ADMIN', 'admin');
define('ROLE_USER',  'user');

// Session
session_start();

// Autoload config
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
