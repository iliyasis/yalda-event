<?php
require dirname(__DIR__,2).'/includes/bootstrap.php';require_method('POST');require_csrf();rate_limit('login',8,300);
$d=input_json();$student=normalize_answer((string)($d['student_number']??''),'case_insensitive');$code=trim((string)($d['recovery_code']??''));
$e=current_event();if(!$e)json_error('رویدادی برای ورود وجود ندارد.',403);
if(in_array(event_phase($e),['draft','waiting','paused'],true))json_error('در حال حاضر ورود به مسابقه باز نیست.',403);
$q=db()->prepare("SELECT id,recovery_hash,blocked,started_at,finished_at FROM participants WHERE student_number=? AND event_id=? LIMIT 1");$q->execute([$student,$e['id']]);$p=$q->fetch();
if(!$p||!password_verify($code,$p['recovery_hash']))json_error('شمارهٔ دانشجویی یا رمز ورود نادرست است.',401);
if($p['blocked'])json_error('دسترسی این حساب موقتاً بسته شده است.',403);
session_regenerate_id(true);$_SESSION['participant_id']=(int)$p['id'];$_SESSION['auth_stamp']=hash('sha256',$p['recovery_hash']);$_SESSION['csrf']=bin2hex(random_bytes(32));
$resume=$p['started_at']&&($p['finished_at']||event_phase($e)==='active');
json_out(['ok'=>true,'csrf'=>csrf_token(),'resume'=>$resume]);
