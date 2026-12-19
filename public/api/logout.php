<?php
require dirname(__DIR__,2).'/includes/bootstrap.php';require_method('POST');require_csrf();unset($_SESSION['participant_id']);session_regenerate_id(true);json_out(['ok'=>true]);
