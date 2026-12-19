<?php
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/includes/bootstrap.php';
$missions=require __DIR__.'/content.php';
$tested=0;
foreach($missions as $mission)foreach($mission[4] as $spec){
    for($edition=0;$edition<3;$edition++)for($pid=1;$pid<=100;$pid++){
        $recipe=['recipe'=>$spec[2],'edition'=>$edition];
        [$board,$answer]=hunt($pid,$recipe);
        $valid=hunt($pid,$recipe)===[$board,$answer] && ctype_digit($answer)
            && strlen($answer)===($board['length']??strlen($answer));
        $files=array_values($board['files']??[]);
        switch($board['kind']){
            case 'ledger':
                [$log,$swaps,$ids]=$files;
                $people=[];
                foreach(explode("\n",$ids) as $line){
                    [$badge,$id]=explode('  /  ',$line);
                    $people[$badge]=$id;
                }
                foreach(explode("\n",$log) as $line)if(str_contains($line,'OUT'))unset($people[substr($line,-2)]);
                $badge=array_key_first($people);
                foreach(array_reverse(explode("\n",$swaps)) as $line){
                    [$a,$b]=explode(' ↔ ',substr($line,7));
                    $badge=[$a=>$b,$b=>$a][$badge]??$badge;
                }
                $valid=$valid && count($people)===1 && str_contains($ids,"$badge  /  $answer");
                break;
            case 'pulse':
                [$order,$raw]=explode("\n\n",$files[0]);
                $decoded='';
                foreach(explode(' → ',$order) as $channel){
                    preg_match("/$channel +([.-]+)/",$raw,$signal);
                    preg_match("/$channel +([.-]+)/",$files[1],$echo);
                    $pattern=$signal[1];
                    for($i=0;$i<5;$i++)if($echo[1][$i]==='-')$pattern[$i]=$pattern[$i]==='-'?'.':'-';
                    foreach(explode("\n",$files[2]) as $line)if(str_ends_with($line,$pattern))$decoded.=$line[0];
                }
                $valid=$valid && $decoded===$answer;
                break;
            case 'lights':
                $cells=$board['cells'];
                foreach(str_split($answer) as $i=>$pressed)if($pressed){
                    foreach([$i,$i-3,$i+3,$i%3?$i-1:-1,$i%3<2?$i+1:-1] as $j)
                        if(isset($cells[$j]))$cells[$j]^=1;
                }
                $valid=$valid && array_sum($cells)===9;
                break;
        }
        if(!$valid)throw new RuntimeException("Invalid {$spec[2]}: $pid / $edition");
        $tested++;
    }
}
echo "$tested puzzle instances checked.\n";
