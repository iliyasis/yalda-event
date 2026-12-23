<?php
function one(string $sql,array $args=[]):array{
    $q=db()->prepare($sql);$q->execute($args);
    return $q->fetch()?:[];
}
function write_db(string $sql,array $args=[]):int{
    $q=db()->prepare($sql);$q->execute($args);return $q->rowCount();
}
function captions(string $story):array{return explode("\n",trim($story));}
function current_player(int $pid):array{
    return one('SELECT nickname,chosen,started_at,finished_at,dawn_seen FROM participants WHERE id=?',[$pid]);
}
function duration_text(int $s):string{
    return sprintf('%02d:%02d:%02d',intdiv($s,3600),intdiv($s,60)%60,$s%60);
}
function pick_name(int $pid,string $group):void{
    $names=require ROOT.'/includes/names.php';
    if(!isset($names[$group]))json_error('گروه نام را انتخاب کن.');
    $db=db();$db->beginTransaction();
    try{
        $eid=one('SELECT id FROM events ORDER BY id DESC LIMIT 1 FOR UPDATE')['id'];
        $p=one('SELECT chosen FROM participants WHERE id=? AND event_id=? FOR UPDATE',[$pid,$eid]);
        if($p&&!$p['chosen']){
            $q=$db->prepare('SELECT nickname FROM participants WHERE event_id=? AND chosen=1');
            $q->execute([$eid]);
            $pool=array_diff(array_keys($names[$group]),$q->fetchAll(PDO::FETCH_COLUMN));
            if(!$pool)throw new DomainException('نام آزاد باقی نمانده؛ به مدیر اطلاع بده.');
            write_db('UPDATE participants SET chosen=1,nickname=? WHERE id=?',[$pool[array_rand($pool)],$pid]);
        }
        $db->commit();
    }catch(Throwable $e){$db->rollBack();throw $e;}
}
function bag(int $pid):array{
    $q=db()->prepare("SELECT m.artifact,m.sort_order,m.title FROM mission_progress mp JOIN missions m ON m.id=mp.mission_id
        WHERE mp.participant_id=? AND mp.status='completed' ORDER BY m.sort_order");
    $q->execute([$pid]);
    $items=$q->fetchAll();
    $symbols=player_symbols($pid);
    foreach($items as $i=>&$item)$item['symbol']=$i<5?$symbols[$i]:'✦';
    return $items;
}
function player_symbols(int $pid):array{
    $all=['☀','☾','♣','❄','♫','⚑','✿','♥','⚓'];
    usort($all,fn($a,$b)=>strcmp(hash_hmac('sha256',"$pid:$a",$GLOBALS['app']['app_key']),hash_hmac('sha256',"$pid:$b",$GLOBALS['app']['app_key'])));
    return $all;
}
function mark_score(int $pid):void{
    write_db('UPDATE participants SET score_at=UTC_TIMESTAMP(6) WHERE id=?',[$pid]);
}
function advance_story(int $pid,int $mid,int $expected):array{
    $db=db();$db->beginTransaction();
    $result=[];
    try{
        $mp=one("SELECT * FROM mission_progress WHERE participant_id=? AND mission_id=? AND status IN ('available','in_progress') FOR UPDATE",[$pid,$mid]);
        if(!$mp||!current_player($pid)['started_at'])throw new DomainException('ابتدا وارد مرحله شو.');
        $step=(int)$mp['story_step'];
        $lines=captions(one('SELECT story FROM missions WHERE id=?',[$mid])['story']);
        if(!$mp['story_done']&&$expected===$step){
            ++$step;
            write_db('UPDATE mission_progress SET story_step=?,story_done=? WHERE participant_id=? AND mission_id=?',
                [$step,(int)($step>=count($lines)),$pid,$mid]);
        }
        $result=['step'=>$step,'caption'=>$mp['story_done']?null:($lines[$step]??null),'total'=>count($lines)];
        $db->commit();
        return $result;
    }catch(Throwable $e){$db->rollBack();throw $e;}
}
function valid_beam(array $p,array $program):bool{
    if(count($program)>$p['limit'])return false;
    $dir=$p['direction'];$cell=$p['start'];$lit=[];
    foreach($program as $cmd){
        if(!is_string($cmd))return false;
        if($cmd==='L'||$cmd==='R'){$dir=($dir+($cmd==='L'?3:1))%4;continue;}
        if($cmd==='M'){
            if($cell!==$p['mirror'])return false;
            $dir=[1,0,3,2][$dir];
            if($p['direction']===1 && $p['start']===0 || $p['direction']===3 && $p['start']===35)$dir=($dir+2)%4;
            $lit['mirror']=1;continue;
        }
        if(!preg_match('/^F[1-5]$/D',$cmd))return false;
        for($i=0;$i<(int)$cmd[1];$i++){
            $next=$cell+[-6,1,6,-1][$dir];
            if($next<0||$next>35||abs($next%6-$cell%6)>1||in_array($next,$p['walls'],true))return false;
            $cell=$next;
            if(in_array($cell,$p['stars'],true))$lit[$cell]=1;
        }
    }
    return $cell===$p['goal'] && count($lit)===4;
}
// Interactive puzzles accept the actual choices/moves. A plain answer is never sufficient.
function play_answer(array $p,array $moves,int $pid,int $vid):string{
    if(!array_is_list($moves)||!$moves||count($moves)>30)return '';
    if($p['kind']==='beam')return valid_beam($p,$moves)?'BEAM':'';
    if($p['kind']==='tiles'){
        if(count($moves)!==9)return '';
        $out='';
        foreach($moves as $m){
            if(!is_array($m)||count($m)!==2||!array_is_list($m)||!is_int($m[0])||!is_int($m[1])||$m[0]<0||$m[0]>8||$m[1]<0||$m[1]>3)return '';
            $out.=$m[0].$m[1];
        }
        return $out;
    }
    foreach($moves as $n)if(!is_int($n)||abs($n)>9)return '';
    if(min($moves)<0&&$p['kind']!=='dial')return '';
    switch($p['kind']){
        case 'clocks':
            if(count($moves)>$p['limit']||max($moves)>8)return '';
            $grid=$p['grid'];
            foreach($moves as $i)foreach($grid as $j=>$v)
                if(abs($i%3-$j%3)+abs(intdiv($i,3)-intdiv($j,3))<=1)$grid[$j]=($v+1)%4;
            return array_sum($grid)===0?'CLOCKS':'';
        case 'radio':
            if(count($moves)!==6||min($moves)<1)return '';
            return implode('',array_map(fn($i)=>$p['digits'][$i-1],$moves));
        case 'dial':
            if($moves!==$p['moves'])return '';
            $pos=array_shift($moves);$out='';
            foreach($moves as $step){$pos=($pos+$step+10)%10;$out.=$p['digits'][$pos];}
            return $out;
        case 'photos':
            if(count($moves)!==4 || max($moves)>3)return '';
            return implode('',array_map(fn($i)=>$p['photos'][$i][1],$moves));
        case 'frames':return implode('',$moves);
        case 'relic':
            if(count($moves)!==5||max($moves)>8)return '';
            $tiles=trail_public($p,$pid,$vid)['tiles'];
            $symbols=player_symbols($pid);
            return implode('',array_map(fn($i)=>array_search($tiles[$i]['mark'],$symbols,true),$moves));
    }
    return '';
}
