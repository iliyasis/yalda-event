<?php
require dirname(__DIR__,2).'/includes/bootstrap.php';
require_method('POST');
require_csrf();
$pid=participant_id();
rate_limit('extra',3,60);
session_write_close();
event_playable();

$player=one("SELECT p.nickname,m.sort_order,m.title
    FROM participants p JOIN mission_progress mp ON mp.participant_id=p.id
    JOIN missions m ON m.id=mp.mission_id
    WHERE p.id=? AND p.started_at IS NOT NULL AND p.finished_at IS NULL
      AND mp.story_done=1 AND mp.status IN ('available','in_progress')
    ORDER BY m.sort_order LIMIT 1",[$pid]);

// A click alone never changes a participant's score or access.
if($player){
    $record=[
        'time'=>(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i:s'),
        'id'=>$pid,'player'=>$player['nickname'],'stage'=>$player['sort_order'],
        'mission'=>$player['title'],'event'=>'hidden_button_click'
    ];
    $line=json_encode($record,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
    if(file_put_contents(ROOT.'/extra-events.log',$line,FILE_APPEND|LOCK_EX)===false)
        json_error('خطای ثبت درخواست',500);
}
json_out(['ok'=>true]);
