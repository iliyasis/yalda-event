<?php
require dirname(__DIR__,2).'/includes/bootstrap.php';
$pid=participant_id();
event_playable();
[$vid,$p]=current_trail($pid);
if($_SERVER['REQUEST_METHOD']==='POST'){
    require_csrf();rate_limit('trail',10,60);
    $data=input_json();
    if(!isset($p['gate'])||!hash_equals($p['gate'],answer_digest((string)($data['code']??''),'case_insensitive')))
        json_error('کلید اشتباه است. سرنخ انجمن را دوباره بررسی کن.',422);
    db()->prepare('INSERT IGNORE INTO trail_unlocks(participant_id,variant_id) VALUES(?,?)')->execute([$pid,$vid]);
    $result=['ok'=>true];
    if(!empty($data['with_mission'])){
        $mid=one('SELECT c.mission_id FROM challenges c JOIN challenge_variants v ON v.challenge_id=c.id WHERE v.id=?',[$vid])['mission_id'];
        $result['mission']=mission_payload($pid,(int)$mid);
    }
    json_out($result);
}
header('Cache-Control: private, no-store');
if($p['kind']==='frames'){
    header('X-Frame-Order: '.implode('-',str_split($p['order'])));
    json_out(['ok'=>true,'message'=>'پاسخ بایگانی رسید. ترتیب قاب‌ها در متن پاسخ نیست.']);
}
if($p['kind']==='radio'){
    $pcm='';
    foreach(array_reverse($p['order']) as $n)$pcm.=file_get_contents(ROOT.'/resources/radio/'.(int)$n.'.pcm');
    $size=strlen($pcm);
    header('Content-Type: audio/wav');
    header('Content-Disposition: attachment; filename="yalda.wav"');
    header('Content-Length: '.($size+44));
    echo 'RIFF'.pack('V',$size+36).'WAVEfmt '.pack('VvvVVvv',16,1,1,22050,44100,2,16).'data'.pack('V',$size).$pcm;
    exit;
}
json_error('سرنخ در دسترس نیست.',403);
