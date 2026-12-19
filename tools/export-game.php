<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/includes/bootstrap.php';

// Only the trusted organizer can rebuild the snapshot. No player/admin tables.
$poster=normalize_answer(trim(fgets(STDIN) ?: ''),'case_insensitive');
$comment=normalize_answer(trim(fgets(STDIN) ?: ''),'case_insensitive');
$original=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
$db=db();
$db->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
$event=current_event();
if (($event['description']??'')!=='YALDA-Organizer / 23:59') throw new RuntimeException('Unexpected event');
$id=(int)$event['id'];
$tables=[
    'events'=>$db->query("SELECT id,title,description,starts_at,ends_at,timezone,status,registration_open,poster_url,post_url FROM events WHERE id=$id")->fetchAll(),
    'missions'=>$db->query("SELECT id,event_id,title,slug,story,sort_order,max_points,active FROM missions WHERE event_id=$id ORDER BY sort_order")->fetchAll(),
    'challenges'=>$db->query("SELECT c.* FROM challenges c JOIN missions m ON m.id=c.mission_id WHERE m.event_id=$id ORDER BY m.sort_order,c.sort_order")->fetchAll(),
    'mission_variant_groups'=>$db->query("SELECT g.id,g.mission_id,g.code,g.description,g.active FROM mission_variant_groups g JOIN missions m ON m.id=g.mission_id WHERE m.event_id=$id ORDER BY g.id")->fetchAll(),
    'challenge_variants'=>$db->query("SELECT v.id,v.challenge_id,v.variant_group_id,v.code,v.payload_json,v.options_json,v.hint,v.active FROM challenge_variants v JOIN challenges c ON c.id=v.challenge_id JOIN missions m ON m.id=c.mission_id WHERE m.event_id=$id ORDER BY v.id")->fetchAll()
];
$answers=$db->query("SELECT a.variant_id,a.answer_digest FROM challenge_variant_answers a JOIN challenge_variants v ON v.id=a.variant_id JOIN challenges c ON c.id=v.challenge_id JOIN missions m ON m.id=c.mission_id WHERE m.event_id=$id")->fetchAll();
$db->commit();
if(array_values(array_map('count',$tables))!==[1,7,12,140,240] || count($answers)!==240 ||
    array_sum(array_column($tables['challenges'],'points'))!==1000)throw new RuntimeException('Unexpected contest size');
$expected=array_column($answers,'answer_digest','variant_id');
$codes=array_column($tables['mission_variant_groups'],'code','id');
$offsets=array_flip(array_column($tables['challenges'],'id'));
$keys=[];
foreach($tables['challenge_variants'] as &$row){
    $p=json_decode($row['payload_json'],true,512,JSON_THROW_ON_ERROR);
    $vid=$row['id'];
    $answer='';
    if(isset($p['gate'])){
        $gate=$p['kind']==='press'?$poster:$comment;
        if(!hash_equals($p['gate'],answer_digest($gate,'case_insensitive')))throw new RuntimeException('Wrong gate');
        $p['gate']=$gate;
        $row['payload_json']=json_encode($p,JSON_THROW_ON_ERROR);
    }
    switch($p['kind']){
        case 'organizer':
            $answer=$original[$codes[$row['variant_group_id']]][$offsets[$row['challenge_id']]];
            break;
        case 'press':
        case 'radio':
            foreach($p['order'] as $i)$answer.=($p['letters']??$p['digits'])[$i-1];
            break;
        case 'photos':
            sort($p['photos']);
            $answer=implode(array_column($p['photos'],1));
            break;
        case 'diary':
            preg_match_all('/\p{L}/u',$p['entry'],$letters);
            foreach($p['numbers'] as $n)$answer.=$letters[0][(int)$n-1];
            break;
        case 'lights':
            foreach($p['strip'] as $n)$answer.=$p['film'][$n];
            break;
        case 'mask':
            $board=array_chunk(range(0,15),4);
            for($i=0;$i<$p['corner'];$i++)$board=array_map(null,...array_reverse($board));
            foreach(array_merge(...$board) as $i=>$cell)if(in_array($cell,$p['holes'],true))$answer.=$p['grid'][$i];
            break;
        case 'dial':
            $pos=$p['legend'][$comment[0]][0];
            foreach(str_split($poster) as $i=>$steps){
                $pos=($pos+10+$steps*$p['legend'][$comment[$i+1]][1])%10;
                $answer.=$p['digits'][$pos];
            }
            break;
        default: throw new RuntimeException('Unknown challenge');
    }
    if(!hash_equals($expected[$vid],answer_digest($answer,'case_insensitive')))throw new RuntimeException("Mismatch for variant $vid");
    $keys[$vid]=$answer;
}
unset($row);
umask(0077);
$keyFile=ROOT.'/config/game.key';
if(!file_exists($keyFile)){
    $handle=fopen($keyFile,'xb');
    if(!$handle || fwrite($handle,bin2hex(sodium_crypto_secretbox_keygen()))!==64)throw new RuntimeException('Key write failed');
    fclose($handle);
}
$key=sodium_hex2bin(trim(file_get_contents($keyFile)));
$nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
$payload=json_encode(['version'=>1,'tables'=>$tables,'answers'=>$keys],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
$sealed=$nonce.sodium_crypto_secretbox($payload,$nonce,$key);
$dest=ROOT.'/database/game-data.enc';
if(file_put_contents($dest,$sealed)!==strlen($sealed))throw new RuntimeException('Snapshot write failed');
echo "Verified and encrypted 240 variants. Keep config/game.key private.\n";
