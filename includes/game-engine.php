<?php
const WRONG_CHOICE_COST=5;

// Until the lock opens, its progress row carries only deductions.
function deduct_points(PDO $pdo,int $pid,int $cid,int $vid,int $cost): void {
    $pdo->prepare("INSERT INTO challenge_progress(participant_id,challenge_id,variant_id,score_awarded)
        VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE score_awarded=score_awarded-?")
        ->execute([$pid,$cid,$vid,-$cost,$cost]);
}
function participant_snapshot(int $pid): array {
    $q=db()->prepare("SELECT p.nickname,p.finished_at,COALESCE(SUM(cp.score_awarded),0) score,
      (SELECT COUNT(*) FROM challenge_progress x WHERE x.participant_id=p.id AND x.completed_at IS NOT NULL) solved
      FROM participants p LEFT JOIN challenge_progress cp ON cp.participant_id=p.id WHERE p.id=? GROUP BY p.id");
    $q->execute([$pid]); return $q->fetch() ?: [];
}
function mission_payload(int $pid, int $missionId): array {
    $pdo=db(); $pdo->beginTransaction();
    try {
        one('SELECT id FROM mission_progress WHERE participant_id=? AND mission_id=? FOR UPDATE',[$pid,$missionId]);
        $q=$pdo->prepare("SELECT mp.*,m.title,m.story,m.sort_order,m.hint_cost FROM mission_progress mp JOIN missions m ON m.id=mp.mission_id WHERE mp.participant_id=? AND mp.mission_id=?");
        $q->execute([$pid,$missionId]); $mp=$q->fetch();
        if (!$mp || !in_array($mp['status'],['available','in_progress'],true)) throw new RuntimeException('این مرحله در دسترس نیست.');
        if(!$mp['story_done'])throw new DomainException('ابتدا روایت را کامل کن.');
        $group=get_or_assign_group($pdo,$pid,$missionId);
        $q=$pdo->prepare("SELECT c.id,c.title challenge_title,c.prompt,c.answer_type,c.points,c.sort_order,v.id variant_id,v.payload_json,v.options_json,
          EXISTS(SELECT 1 FROM challenge_progress cp WHERE cp.participant_id=? AND cp.challenge_id=c.id AND cp.completed_at IS NOT NULL) solved
          FROM challenges c JOIN challenge_variants v ON v.challenge_id=c.id AND v.variant_group_id=? AND v.active=1
          WHERE c.mission_id=? AND c.active=1 ORDER BY c.sort_order");
        $q->execute([$pid,$group,$missionId]); $items=$q->fetchAll();
        $q=$pdo->prepare("SELECT variant_id FROM hint_usages WHERE participant_id=? AND mission_id=?");
        $q->execute([$pid,$missionId]); $used=$q->fetchColumn();
        $current=[];
        foreach($items as $item) {
            if($item['solved'])continue;
            $payload=json_decode($item['payload_json'],true) ?: [];
            $item['payload']=isset($payload['recipe'])?hunt($pid,$payload)[0]:trail_public($payload,$pid,$item['variant_id']);
            if(!empty($item['payload']['locked'])){
                $item['prompt']=$payload['kind']==='press'?'شش رقم پنهان روی پوستر مسابقهٔ انجمن برنامه‌نویسی دانشگاه شهید رجایی را پیدا کن.':'کلید هفت‌نویسه‌ای آلبوم را در کامنت‌های پست مسابقه در تلگرام یا بلهٔ انجمن برنامه‌نویسی دانشگاه شهید رجایی پیدا کن.';
                $item['challenge_title']='قفل ورودی';
            }
            $item['options']=json_decode($item['options_json']??'[]',true) ?: [];
            unset($item['payload_json'],$item['options_json'],$item['variant_id']);
            $current[]=$item;
            break;
        }
        $pdo->commit();
        return ['mission'=>['id'=>(int)$missionId,'title'=>$mp['title'],'story'=>$mp['story'],'status'=>$mp['status']],
        'challenges'=>$current,'hint_used'=>(bool)$used,'hint_cost'=>(int)$mp['hint_cost'],'choice_cost'=>WRONG_CHOICE_COST];
    } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
}
function do_submit(int $pid, int $challenge, string $answer,array $moves=[]): array {
    if(strlen($answer)>1500) throw new RuntimeException('پاسخ بیش از حد طولانی است.');
    $pdo=db(); $pdo->beginTransaction();
    try {
        // Serialize a player's attempts without locking the shared event, mission or puzzle.
        $mid=one('SELECT mission_id FROM challenges WHERE id=?',[$challenge])['mission_id']??0;
        one('SELECT id FROM mission_progress WHERE participant_id=? AND mission_id=? FOR UPDATE',[$pid,$mid]);
        one('SELECT id FROM participants WHERE id=? FOR UPDATE',[$pid]);
        $q=$pdo->prepare("SELECT c.*,m.id mission_id,v.id variant_id,v.payload_json,v.options_json,p.event_id,p.finished_at,e.status event_status,e.starts_at,e.ends_at
          FROM challenges c JOIN missions m ON m.id=c.mission_id JOIN participants p ON p.id=?
          JOIN events e ON e.id=p.event_id JOIN mission_progress mp ON mp.participant_id=p.id AND mp.mission_id=m.id
          JOIN challenge_variants v ON v.challenge_id=c.id AND v.variant_group_id=mp.variant_group_id
          WHERE c.id=? AND c.active=1 AND mp.story_done=1 AND p.blocked=0 AND mp.status IN ('available','in_progress')");
        $q->execute([$pid,$challenge]); $c=$q->fetch();
        if(!$c) throw new RuntimeException('این معما در دسترس نیست.');
        if($c['finished_at']) throw new RuntimeException('بازی شما تکمیل شده است.');
        $prior=$pdo->prepare("SELECT COUNT(*) FROM challenges prev LEFT JOIN challenge_progress cp ON cp.participant_id=? AND cp.challenge_id=prev.id AND cp.completed_at IS NOT NULL WHERE prev.mission_id=? AND prev.active=1 AND prev.sort_order<? AND cp.challenge_id IS NULL");
        $prior->execute([$pid,$c['mission_id'],$c['sort_order']]);
        if((int)$prior->fetchColumn()>0) throw new RuntimeException('ابتدا معمای قبلی همین مرحله را حل کنید.');
        if(event_phase(['status'=>$c['event_status']]+$c)!=='active')throw new RuntimeException('مسابقه در حال حاضر فعال نیست.');
        $already=$pdo->prepare("SELECT completed_at FROM challenge_progress WHERE participant_id=? AND challenge_id=? FOR UPDATE");
        $already->execute([$pid,$challenge]); $progress=$already->fetch();
        if($progress && $progress['completed_at'])throw new RuntimeException('این قفل قبلاً باز شده است.');
        $payload=json_decode($c['payload_json'],true);
        if(isset($payload['gate'])&&!trail_open($pid,$c['variant_id']))throw new RuntimeException('ابتدا قفل ورودی را باز کن.');
        if($payload['kind']==='code'){
            $answer=normalize_answer(strtr($answer,['–'=>'-','—'=>'-','−'=>'-','‑'=>'-']),'case_insensitive');
            if(!preg_match('/^\d{4}-\d{4}-\d{4}$/D',$answer))throw new DomainException('سه شناسهٔ چهاررقمی را با خط تیره جدا کن.');
        }elseif(!in_array($payload['kind'],['press','diary','fal'],true)){
            $answer=play_answer($payload,$moves,$pid,(int)$c['variant_id']);
            if($answer==='')throw new DomainException('حرکت‌ها کامل یا درست نیستند. مسیر را دوباره بررسی کن.');
        }
        $options=json_decode($c['options_json']??'[]',true);
        if(isset($payload['recipe'])){
            [$board,$expected]=hunt($pid,$payload);
            $code=str_replace([',','٬'],'',normalize_answer($answer,'case_insensitive'));
            if(!preg_match('/^[0-9]+$/D',$code))throw new RuntimeException('فقط رقم وارد کن.');
            if(isset($board['length']) && strlen($code)!==$board['length'])throw new RuntimeException('تعداد رقم‌های کد درست نیست.');
            $correct=($board['kind']==='lights'||isset($board['length']))?$code===$expected:ltrim($code,'0')===$expected;
        }else{
            $digest=answer_digest($answer,$c['normalization_mode']);
            $q=$pdo->prepare("SELECT answer_digest FROM challenge_variant_answers WHERE variant_id=?"); $q->execute([$c['variant_id']]);
            $correct=false; foreach($q->fetchAll(PDO::FETCH_COLUMN) as $valid) if(hash_equals($valid,$digest)){$correct=true;break;}
        }
        $points=(int)$c['points'];
        $penalty=(!$correct && $options)?WRONG_CHOICE_COST:0;
        if($penalty)deduct_points($pdo,$pid,$challenge,$c['variant_id'],$penalty);
        $pdo->prepare("INSERT INTO submissions(participant_id,challenge_id,variant_id,submitted_answer,is_correct,score_awarded,submitted_at) VALUES(?,?,?,?,?,?,UTC_TIMESTAMP())")
            ->execute([$pid,$challenge,$c['variant_id'],$answer,$correct?1:0,$correct?$points:-$penalty]);
        $awarded=$correct;
        if($awarded){
            mark_score($pid);
            $pdo->prepare("INSERT INTO challenge_progress(participant_id,challenge_id,variant_id,score_awarded,completed_at) VALUES(?,?,?,?,UTC_TIMESTAMP())
               ON DUPLICATE KEY UPDATE variant_id=VALUES(variant_id),score_awarded=score_awarded+VALUES(score_awarded),completed_at=VALUES(completed_at)")
              ->execute([$pid,$challenge,$c['variant_id'],$points]);
            $left=$pdo->prepare("SELECT COUNT(*) FROM challenges c LEFT JOIN challenge_progress cp ON cp.challenge_id=c.id AND cp.participant_id=? AND cp.completed_at IS NOT NULL WHERE c.mission_id=? AND c.active=1 AND cp.challenge_id IS NULL");
            $left->execute([$pid,$c['mission_id']]);
            if((int)$left->fetchColumn()===0){
                $pdo->prepare("UPDATE mission_progress SET status='completed',completed_at=UTC_TIMESTAMP() WHERE participant_id=? AND mission_id=?")->execute([$pid,$c['mission_id']]);
                $nextQ=$pdo->prepare("SELECT m2.id FROM missions m1 JOIN missions m2 ON m2.event_id=m1.event_id AND m2.sort_order=m1.sort_order+1 WHERE m1.id=? LIMIT 1");
                $nextQ->execute([$c['mission_id']]);$next=$nextQ->fetchColumn();
                if($next) $pdo->prepare("UPDATE mission_progress SET status='available' WHERE participant_id=? AND mission_id=? AND status='locked'")->execute([$pid,$next]);
                $total=$pdo->prepare("SELECT COUNT(*) FROM mission_progress WHERE participant_id=? AND status<>'completed'"); $total->execute([$pid]);
            if((int)$total->fetchColumn()===0) $pdo->prepare("UPDATE participants SET finished_at=score_at WHERE id=? AND finished_at IS NULL")->execute([$pid]);
            } else $pdo->prepare("UPDATE mission_progress SET status='in_progress' WHERE participant_id=? AND mission_id=?")->execute([$pid,$c['mission_id']]);
        }
        $score=participant_snapshot($pid)['score'];
        $pdo->commit(); return ['correct'=>$correct,'awarded'=>$awarded,'points'=>$awarded?$points:0,'penalty'=>$penalty,'score'=>(int)$score];
    } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
