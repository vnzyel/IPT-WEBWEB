<?php
// ============================================================
//  MERCEDES TOURISM CONNECT — CONFIG
//  Edit these values to match your hosting environment
// ============================================================

define('DB_HOST', 'mysql.railway.internal');
define('DB_NAME', 'mercedes_tourism');
define('DB_USER', 'root');        // change in production
define('DB_PASS', 'kBgTEzcQjzHlZVjMuKHlmLExaifDRoqr');            // change in production
define('DB_CHARSET', 'utf8mb4');

// ── Error display (set to false in production) ────────────
ini_set('display_errors', 1);
error_reporting(E_ALL);
