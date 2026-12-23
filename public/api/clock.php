<?php
// The waiting room needs no login, cookies, or access to a player's session.
define('ROOT',dirname(__DIR__,2));
$GLOBALS['app']=require ROOT.'/config/app.php';
require ROOT.'/includes/db.php';
require ROOT.'/includes/auth.php';
require ROOT.'/includes/http.php';
json_out(public_clock(current_event()));
