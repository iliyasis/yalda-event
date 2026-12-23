<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
$GLOBALS['app'] = require ROOT . '/config/app.php';
date_default_timezone_set('UTC');
if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('yalda_mina');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/security.php';
require_once ROOT . '/includes/http.php';
require_once ROOT . '/includes/auth.php';
require_once ROOT . '/includes/answer-validator.php';
require_once ROOT . '/includes/variant-engine.php';
require_once ROOT . '/includes/hunt.php';
require_once ROOT . '/includes/trail.php';
require_once ROOT . '/includes/mina.php';
require_once ROOT . '/includes/game-engine.php';
require_once ROOT . '/includes/leaderboard-engine.php';
