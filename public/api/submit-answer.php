<?php
require dirname(__DIR__,2).'/includes/bootstrap.php';require_method('POST');require_csrf();rate_limit('submit',40,60);$pid=participant_id();$d=input_json();
try{
    session_write_close();
    event_playable();
    $result=do_submit($pid,(int)($d['challenge_id']??0),(string)($d['answer']??''),is_array($d['moves']??null)?$d['moves']:[]);
    if($result['correct']&&!empty($d['next_part'])){
        $mid=one('SELECT mission_id FROM challenges WHERE id=?',[(int)$d['challenge_id']])['mission_id'];
        if(one("SELECT id FROM mission_progress WHERE participant_id=? AND mission_id=? AND status='in_progress'",[$pid,$mid])){
            try{$result['next']=mission_payload($pid,(int)$mid);}
            catch(Throwable $e){error_log($e->getMessage());}
        }
    }
    json_out(['ok'=>true]+$result);
}catch(PDOException $e){error_log($e->getMessage());json_error('ثبت پاسخ انجام نشد.',503);}
catch(Throwable $e){json_error($e->getMessage(),403);}
