<?php
require dirname(__DIR__,2).'/includes/bootstrap.php';require_method('POST');require_csrf();rate_limit('submit',40,60);$pid=participant_id();$d=input_json();
try{event_playable();$result=do_submit($pid,(int)($d['challenge_id']??0),(string)($d['answer']??''));json_out(['ok'=>true]+$result);}catch(Throwable $e){json_error($e->getMessage(),403);}
