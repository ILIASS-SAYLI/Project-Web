<?php
// Identifiants MySQL locaux. Ne pas y mettre les comptes de l'application.
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'clubs_ensam_26');
define('DB_USER', getenv('CLUBS_USER') ?: 'clubs_web');
define('DB_PASS', getenv('CLUBS_PASS') ?: 'Changer-Ce-Mot-2026!');
define('APP_NAME', 'Clubs ENSAM Meknès');
define('ECOLE', 'ENSAM Meknès');
date_default_timezone_set('Africa/Casablanca');
