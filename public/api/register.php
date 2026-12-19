<?php
require dirname(__DIR__,2).'/includes/bootstrap.php'; require_method('POST'); require_csrf(); rate_limit('register',5,3600);
$d=input_json();$student=trim((string)($d['student_number']??''));$name=trim((string)($d['full_name']??''));
if(!preg_match('/^[\pL\pN-]{3,50}$/u',$student)||mb_strlen($name)>160||mb_strlen($name)<3)json_error('شماره دانشجویی یا نام معتبر نیست.');
$e=current_event();if(!$e||!$e['registration_open'])json_error('ثبت‌نام بسته است.',403);
$code=bin2hex(random_bytes(8));$nick='Yalda'.['Fox','Pomegranate','Moon','Coder','Phoenix'][random_int(0,4)].'-'.random_int(100,999);
try{$pdo=db();$pdo->beginTransaction();$q=$pdo->prepare("INSERT INTO participants(event_id,student_number,full_name,nickname,recovery_hash) VALUES(?,?,?,?,?)");$q->execute([$e['id'],$student,$name,$nick,password_hash($code,PASSWORD_DEFAULT)]);$pid=(int)$pdo->lastInsertId();
$q=$pdo->prepare("SELECT id FROM missions WHERE event_id=? ORDER BY sort_order");$q->execute([$e['id']]);foreach($q->fetchAll(PDO::FETCH_COLUMN) as $i=>$mid)$pdo->prepare("INSERT INTO mission_progress(participant_id,mission_id,status) VALUES(?,?,?)")->execute([$pid,$mid,$i===0?'available':'locked']);
$pdo->commit();session_regenerate_id(true);$_SESSION['participant_id']=$pid;json_out(['ok'=>true,'nickname'=>$nick,'recovery_code'=>$code,'csrf'=>csrf_token()]);
}catch(Throwable $x){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();json_error('ثبت‌نام انجام نشد؛ شماره دانشجویی ممکن است تکراری باشد.',409);}
