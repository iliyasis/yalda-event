<?php
function trail_open(int $pid,int $vid):bool {
    $q=db()->prepare('SELECT 1 FROM trail_unlocks WHERE participant_id=? AND variant_id=?');
    $q->execute([$pid,$vid]);
    return (bool)$q->fetchColumn();
}
function trail_public(array $p,int $pid,int $vid):array {
    if($p['kind']==='fal')return ['kind'=>'fal'];
    $event=current_event();
    $social=['تلگرام انجمن'=>$event['post_url'],'بلهٔ انجمن'=>$event['bale_url']];
    if(isset($p['gate'])&&!trail_open($pid,$vid)){
        return ['kind'=>$p['kind'],'locked'=>true,'links'=>$p['kind']==='press'?['پوستر'=>$event['poster_url']]:$social];
    }
    if(($p['kind']??'')==='dial'){
        $p['links']=['پوستر'=>$event['poster_url']]+$social;
    }
    if($p['kind']==='photos'){
        $p['links']=$social;
        $icons=['❄️','🧣','🕯️','📖'];
        $p['photos']=array_map(fn($a)=>[$icons[$event['emoji_order'][$a[0]]],$a[1]],$p['photos']);
    }
    if($p['kind']==='relic'){
        $prior=one("SELECT v.payload_json,s.submitted_answer FROM submissions s JOIN challenge_variants v ON v.id=s.variant_id
           JOIN challenges c ON c.id=v.challenge_id JOIN missions m ON m.id=c.mission_id
           WHERE s.participant_id=? AND s.is_correct=1 AND m.sort_order=6 AND c.sort_order=1 ORDER BY s.id DESC LIMIT 1",[$pid]);
        $p['tiles']=json_decode($prior['payload_json'],true)['tiles'];
        $p['layout']=str_split($prior['submitted_answer'],2);
    }
    if(isset($p['tiles'])){
        $symbols=player_symbols($pid);
        // Do not expose which glyphs belong to the five artifacts.
        foreach($p['tiles'] as &$tile)$tile['mark']=$symbols[$tile['mark']];
        unset($tile);
    }
    unset($p['gate'],$p['moves']);
    if($p['kind']!=='press')unset($p['order']);
    return $p;
}
// No player-supplied filename or group: derive the first unsolved lock from the active session.
function current_trail(int $pid):array {
    $q=db()->prepare("SELECT v.id,v.payload_json,c.challenge_type FROM mission_progress mp
        JOIN challenges c ON c.mission_id=mp.mission_id AND c.active=1
        JOIN challenge_variants v ON v.challenge_id=c.id AND v.variant_group_id=mp.variant_group_id AND v.active=1
        LEFT JOIN challenge_progress cp ON cp.participant_id=mp.participant_id AND cp.challenge_id=c.id
        WHERE mp.participant_id=? AND mp.story_done=1 AND mp.status IN ('available','in_progress') AND cp.completed_at IS NULL
        ORDER BY c.sort_order LIMIT 1");
    $q->execute([$pid]);$row=$q->fetch();
    if(!$row||$row['challenge_type']!=='trail')json_error('این سرنخ در دسترس نیست.',403);
    return [(int)$row['id'],json_decode($row['payload_json'],true,512,JSON_THROW_ON_ERROR)];
}
