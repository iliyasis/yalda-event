<?php
require dirname(__DIR__,2).'/includes/bootstrap.php';
require_method('POST');
require_csrf();
$pid=participant_id();
$d=input_json();
$mid=(int)($d['mission_id']??0);
$pdo=db();
try {
    event_playable();
    $pdo->beginTransaction();
    $q=$pdo->prepare("SELECT variant_group_id FROM mission_progress WHERE participant_id=? AND mission_id=?
        AND story_done=1 AND status IN ('available','in_progress') FOR UPDATE");
    $q->execute([$pid,$mid]);
    $group=$q->fetchColumn();
    if(!$group)throw new RuntimeException('مرحله در دسترس نیست.');
    $q=$pdo->prepare("SELECT v.id,v.hint,v.payload_json,c.id cid FROM challenge_variants v JOIN challenges c ON c.id=v.challenge_id
        LEFT JOIN challenge_progress cp ON cp.participant_id=? AND cp.challenge_id=c.id
        WHERE v.variant_group_id=? AND c.mission_id=? AND v.active=1 AND c.active=1 AND cp.completed_at IS NULL
        ORDER BY c.sort_order LIMIT 1");
    $q->execute([$pid,$group,$mid]);
    $v=$q->fetch();
    if(!$v || !$v['hint'] || (int)$v['cid']!==(int)($d['challenge_id']??0))
        throw new RuntimeException('راهنما در دسترس نیست. صفحه را تازه کن.');
    if(isset(json_decode($v['payload_json'],true)['gate'])&&!trail_open($pid,$v['id']))throw new DomainException('اول قفل ورودی را باز کن.');
    $cost=(int)one('SELECT hint_cost FROM missions WHERE id=?',[$mid])['hint_cost'];
    $q=$pdo->prepare('SELECT variant_id FROM hint_usages WHERE participant_id=? AND mission_id=?');
    $q->execute([$pid,$mid]);
    $used=$q->fetchColumn();
    if($used){
        $q=$pdo->prepare('SELECT hint FROM challenge_variants WHERE id=?');
        $q->execute([$used]);
        $v['hint']=$q->fetchColumn();
    }
    if(!$used){
        if((int)($d['cost']??-1)!==$cost)throw new DomainException('هزینه تغییر کرده است. صفحه را تازه کن.');
        $pdo->prepare("INSERT INTO hint_usages(participant_id,mission_id,variant_id,cost,used_at) VALUES(?,?,?,?,UTC_TIMESTAMP())")
            ->execute([$pid,$mid,$v['id'],$cost]);
        deduct_points($pdo,$pid,$v['cid'],$v['id'],$cost);
        if($cost)mark_score($pid);
    }
    $score=participant_snapshot($pid)['score'];
    $pdo->commit();
    json_out(['ok'=>true,'hint'=>$v['hint'],'score'=>(int)$score,'penalty'=>$used?0:$cost]);
} catch(Throwable $e){
    if($pdo->inTransaction())$pdo->rollBack();
    json_error($e->getMessage(),409);
}
