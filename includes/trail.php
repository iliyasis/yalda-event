<?php
function trail_open(int $pid,int $vid):bool {
    $q=db()->prepare('SELECT 1 FROM trail_unlocks WHERE participant_id=? AND variant_id=?');
    $q->execute([$pid,$vid]);
    return (bool)$q->fetchColumn();
}
function trail_public(array $p,int $pid,int $vid):array {
    if(($p['kind']??'')==='organizer' && $p['stage']===2)return ['kind'=>'fal'];
    if(isset($p['gate'])&&!trail_open($pid,$vid)){
        $event=current_event();
        return ['kind'=>$p['kind'],'locked'=>true,'link'=>$event[$p['kind']==='press'?'poster_url':'post_url']??null];
    }
    if(($p['kind']??'')==='dial'){
        $event=current_event();
        $p['links']=['پوستر'=>$event['poster_url']??null,'پست تلگرام'=>$event['post_url']??null];
    }
    unset($p['gate']);
    if(($p['kind']??'')==='radio')unset($p['order']);
    return $p;
}
// No player-supplied filename or group: derive the first unsolved lock from the active session.
function current_trail(int $pid):array {
    $q=db()->prepare("SELECT v.id,v.payload_json,c.challenge_type FROM mission_progress mp
        JOIN challenges c ON c.mission_id=mp.mission_id AND c.active=1
        JOIN challenge_variants v ON v.challenge_id=c.id AND v.variant_group_id=mp.variant_group_id AND v.active=1
        LEFT JOIN challenge_progress cp ON cp.participant_id=mp.participant_id AND cp.challenge_id=c.id
        WHERE mp.participant_id=? AND mp.status IN ('available','in_progress') AND cp.completed_at IS NULL
        ORDER BY c.sort_order LIMIT 1");
    $q->execute([$pid]);$row=$q->fetch();
    if(!$row||$row['challenge_type']!=='trail')json_error('این سرنخ در دسترس نیست.',403);
    return [(int)$row['id'],json_decode($row['payload_json'],true,512,JSON_THROW_ON_ERROR)];
}
