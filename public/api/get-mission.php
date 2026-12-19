<?php
require dirname(__DIR__,2).'/includes/bootstrap.php';$pid=participant_id();$mid=(int)($_GET['id']??0);
try{event_playable();json_out(['ok'=>true]+mission_payload($pid,$mid));}catch(Throwable $e){json_error($e->getMessage(),403);}
