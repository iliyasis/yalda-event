<?php
require dirname(__DIR__,2).'/includes/bootstrap.php';
require_method('POST');require_csrf();$pid=participant_id();rate_limit('story',100);
$d=input_json();
session_write_close();
if(($d['action']??'')==='dawn'&&current_player($pid)['finished_at']){
    write_db('UPDATE participants SET dawn_seen=1 WHERE id=? AND finished_at IS NOT NULL',[$pid]);
    json_out(['ok'=>true]);
}
if(($d['action']??'')!=='story'||!is_int($d['step']??null))json_error('درخواست روایت معتبر نیست.');
event_playable();
try{
    $result=advance_story($pid,(int)($d['mid']??0),$d['step']);
    json_out(['ok'=>true]+$result);
}catch(DomainException $e){json_error($e->getMessage(),409);}
