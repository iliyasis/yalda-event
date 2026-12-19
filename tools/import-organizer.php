<?php
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/includes/bootstrap.php';
$root=realpath($argv[1]??'/tmp/yalda-organizer');
if(!$root)exit("Pass the extracted organizer directory.\n");
$read=static function(string $path) use($root):string {
    $file="$root/$path";
    if(!is_file($file) || !filesize($file))throw new RuntimeException("Missing $path");
    return file_get_contents($file);
};
$json=fn($path)=>json_decode($read($path),true,512,JSON_THROW_ON_ERROR);
$content=$json('PRIVATE-content.json');
$keys=$json('PRIVATE-keys.json');
$db=db();
$previous=current_event();
$marker='YALDA-Organizer / 23:59';
if($previous && $previous['description']===$marker)exit("Organizer already installed.\n");
if(count($content)!==7)throw new RuntimeException('Expected seven missions');
$db->beginTransaction();
try {
    $insert=static function($sql,$values) use($db){
        $db->prepare($sql)->execute($values);
        return (int)$db->lastInsertId();
    };
    $event=$insert('INSERT INTO events(title,description,starts_at,ends_at,timezone,status,registration_open) VALUES(?,?,?,?,?,?,?)',
        ['YALDA.exe',$marker,$previous['starts_at']??'2026-12-21 18:30:00',$previous['ends_at']??'2026-12-21 21:00:00',
        $previous['timezone']??'Asia/Tehran',$previous['status']??'draft',$previous['registration_open']??1]);
    $offset=0; $total=0;
    foreach($content as $index=>$m){
        $n=$index+1;
        $file=$n===2?'2.html':"$n.json";
        if($m['mission']!==$n || $m['file']!==$file)throw new RuntimeException("Mission mismatch: $n");
        $points=array_sum(array_column($m['questions'],'points'));
        $total+=$points;
        $mid=$insert('INSERT INTO missions(event_id,title,slug,story,sort_order,max_points) VALUES(?,?,?,?,?,?)',
            [$event,$m['name'],"night-$n",$m['story'],$n,$points]);
        $ids=[];
        foreach($m['questions'] as $j=>$q){
            $ids[]=$insert("INSERT INTO challenges(mission_id,code,title,prompt,challenge_type,answer_type,normalization_mode,points,sort_order)
                VALUES(?,?,?,?,'organizer','text','case_insensitive',?,?)",
                [$mid,sprintf('M%02d-C%02d',$n,$j+1),$q['title'],implode("\n",$q['body']),$q['points'],$j+1]);
        }
        for($v=1;$v<=20;$v++){
            $code=sprintf('V%02d',$v);
            $raw=$read("inputs/$code/$file");
            if($n!==2)json_decode($raw,true,512,JSON_THROW_ON_ERROR);
            $gid=$insert('INSERT INTO mission_variant_groups(mission_id,code,description) VALUES(?,?,?)',[$mid,$code,$m['title']]);
            foreach($ids as $j=>$cid){
                $q=$m['questions'][$j];
                $payload=['kind'=>'organizer','stage'=>$n,'number'=>$q['number'],'chapter'=>$m['title'],
                    'part'=>$j+1,'parts'=>count($ids),'file'=>$file,'raw'=>$raw];
                $vid=$insert('INSERT INTO challenge_variants(challenge_id,variant_group_id,code,payload_json,hint) VALUES(?,?,?,?,?)',
                    [$cid,$gid,"$code-C".($j+1),json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$m['hint']]);
                $answer=$keys[$code][$offset+$j]??null;
                if(!is_string($answer)||trim($answer)==='')throw new RuntimeException("Missing key: $code / $cid");
                $insert('INSERT INTO challenge_variant_answers(variant_id,answer_digest) VALUES(?,?)',
                    [$vid,answer_digest($answer,'case_insensitive')]);
            }
        }
        $offset+=count($ids);
    }
    if($total!==1000 || $offset!==12)throw new RuntimeException('Unexpected scoring or key order');
    if($previous){
        $db->prepare("INSERT INTO participants(event_id,student_number,full_name,nickname,recovery_hash)
            SELECT ?,student_number,full_name,nickname,recovery_hash FROM participants WHERE event_id=?")
            ->execute([$event,$previous['id']]);
        $db->prepare("INSERT INTO mission_progress(participant_id,mission_id,status)
            SELECT p.id,m.id,IF(m.sort_order=1,'available','locked') FROM participants p JOIN missions m ON m.event_id=p.event_id WHERE p.event_id=?")
            ->execute([$event]);
        $db->prepare("UPDATE events SET status='finished',registration_open=0 WHERE id=?")->execute([$previous['id']]);
    }
    $db->commit();
    echo "Installed event $event: 7 missions / 12 questions / 140 groups / 240 keys.\n";
}catch(Throwable $e){
    $db->rollBack();
    throw $e;
}
