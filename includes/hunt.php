<?php
// Only the first element is public. Rebuild the same puzzle when checking a submission.
function hunt(int $pid, array $recipe): array {
    $kind=$recipe['recipe'];
    $edition=(int)$recipe['edition'];
    $seed=hash_hmac('sha256',"hunt-v1:$pid:$edition:$kind",$GLOBALS['app']['answer_pepper']);
    $i=0;
    $pick=static function(int $n) use ($seed,&$i): int {
        return hexdec(substr(hash('sha256',$seed.':'.$i++),0,7))%$n;
    };
    $mix=static function(array $a) use ($pick): array {
        for($k=count($a)-1;$k>0;$k--){
            $j=$pick($k+1);
            [$a[$j],$a[$k]]=[$a[$k],$a[$j]];
        }
        return $a;
    };
    $p=['kind'=>$kind];
    $files=[];
    $digits=fn()=>implode('',array_slice($mix(range(1,9)),0,4));
    switch($kind){
        case 'seeds':
            $n=40+$pick(30);
            $p['display']='1 … '.$n;
            $answer=0;
            for($k=1;$k<=$n;$k++)if(($k%3===0)!==($k%5===0))$answer+=$k;
            break;
        case 'clock':
            $a=3*(4+$pick(5)); $b=3*(9+$pick(6));
            $p['display']="☾  $a s     ✦  $b s";
            for($answer=$a;$answer%$b;$answer+=$a){}
            break;
        case 'archive':
            [$folder,$second,$third]=$mix(['IRIS','RUBY','SNOW']);
            $seal=$pick(5)+1;
            $next=$pick(5)+1; $end=$pick(5)+1;
            $files['منبع صفحه']="<title>23:59</title>\n<!-- $folder / #$seal -->\n<body></body>";
            $used=[];
            foreach(['IRIS','RUBY','SNOW'] as $name){
                $rows=[];
                foreach($mix(range(1,5)) as $s){
                    do{$id=1000+$pick(9000);}while(isset($used[$id]));
                    $used[$id]=true;
                    if($name===$folder)$id="$second / #".($s===$seal?$next:$pick(5)+1);
                    if($name===$second)$id="$third / #".($s===$next?$end:$pick(5)+1);
                    $rows[]="#$s   /   $id";
                    if($name===$third && $s===$end)$answer=$id;
                }
                $files[$name]=implode("\n",$rows);
            }
            break;
        case 'ledger':
            $tags=$mix(['K7','M2','J4','R8','T6','V3']);
            $inside=$tags[$pick(6)];
            $ids=[]; $ins=[]; $outs=[];
            foreach($tags as $k=>$tag){
                $id=1000*($k+1)+$pick(1000);
                $ids[]="$tag  /  $id";
                if($tag!==$inside)$outs[]=$tag;
                $ins[]=sprintf('23:%02d  IN   %s',2+4*$k,$tag);
            }
            foreach($mix($outs) as $k=>$tag)$ins[]=sprintf('23:%02d  OUT  %s',28+6*$k,$tag);
            // After everyone enters, the visitors exchange badges in pairs.
            $owner=array_combine($tags,$tags);
            $swaps=[];
            $chain=$mix(array_values(array_diff($tags,[$inside])));
            $pairs=[[$chain[0],$chain[1]],[$chain[1],$chain[2]],[$chain[2],$inside]];
            array_splice($pairs,$pick(4),0,[[$chain[3],$chain[4]]]);
            array_splice($pairs,$pick(5),0,[[$chain[0],$chain[4]]]);
            foreach($pairs as $k=>$pair){
                [$a,$b]=$mix($pair);
                $swaps[]=sprintf('23:%02d  %s ↔ %s',23+$k,$a,$b);
                [$owner[$a],$owner[$b]]=[$owner[$b],$owner[$a]];
            }
            foreach($ids as $entry)if(str_starts_with($entry,$owner[$inside]))$answer=substr($entry,-4);
            $files=['ثبت تردد'=>implode("\n",$ins),'تعویض کارت'=>implode("\n",$swaps),'دفتر ورود'=>implode("\n",$mix($ids))];
            break;
        case 'lights':
            // The orthogonal toggle matrix on a 3x3 board is invertible over GF(2).
            $cells=array_fill(0,9,1);
            $answer='000000000';
            foreach(array_slice($mix(range(0,8)),0,4+$pick(3)) as $k){
                $answer[$k]='1';
                for($j=0;$j<9;$j++)
                    if(abs($k%3-$j%3)+abs(intdiv($k,3)-intdiv($j,3))<=1)$cells[$j]^=1;
            }
            $p['cells']=$cells;
            break;
        case 'fuel':
        case 'paths':
            $fuel=$kind==='fuel';
            $n=$fuel?6:7;
            do{
                $cells=[]; $dp=[];
                $blocks=array_slice($mix(range(1,$n*$n-2)),0,7);
                for($k=0;$k<$n*$n;$k++){
                    $left=$k%$n?$dp[$k-1]:null;
                    $top=$dp[$k-$n]??null;
                    if($fuel){
                        $cells[$k]=1+$pick(19);
                        $dp[$k]=$cells[$k]+($k?min($left??999,$top??999):0);
                    }else{
                        $cells[$k]=in_array($k,$blocks,true)?'×':'·';
                        $dp[$k]=$cells[$k]==='×'?0:($k?($left??0)+($top??0):1);
                    }
                }
                $answer=end($dp);
            }while(!$fuel && $answer<20);
            $p['cells']=$cells;
            break;
        case 'mask':
            $cells=array_map(fn($k)=>1+$pick(9),range(1,16));
            $corners=[0,3,15,12]; $turn=1+$pick(3);
            $p['star']=$corners[$turn];
            $holes=array_slice($mix(array_values(array_diff(range(0,15),$corners))),0,4);
            $p['holes']=$holes; $p['cells']=$cells;
            for($k=0;$k<$turn;$k++)$holes=array_map(fn($x)=>4*($x%4)+3-intdiv($x,4),$holes);
            sort($holes);
            $answer=implode('',array_map(fn($x)=>$cells[$x],$holes));
            break;
        case 'pulse':
            $answer=$digits();
            $morse=['-----','.----','..---','...--','....-','.....','-....','--...','---..','----.'];
            foreach($morse as $k=>$code)$book[]="$k   $code";
            $order=$mix([0,1,2,3]);
            if($order===[0,1,2,3])$order=[2,0,3,1];
            $wave=$mix(['A','B','C','D']);
            foreach($order as $k){
                $signal=$morse[$answer[$k]];
                $noise=$raw='';
                for($j=0;$j<5;$j++){
                    $noise.=$pick(2)?'.':'-';
                    $raw.=$noise[$j]===$signal[$j]?'.':'-';
                }
                $lines[]=$wave[$k].'   '.$raw;
                $echo[]=$wave[$k].'   '.$noise;
            }
            $files=['گیرنده'=>implode(' → ',$wave)."\n\n".implode("\n",$lines),'پژواک'=>implode("\n",$mix($echo)),'دفترچه'=>implode("\n",$book)];
            break;
        case 'bits':
            $answer=$digits();
            $lines=['DATA      P'];
            foreach(str_split($answer) as $d){
                $bits=sprintf('%04b',$d);
                $parity=substr_count($bits,'1')%2;
                $bits[1+$pick(3)]='?';
                $lines[]=implode(' ',str_split($bits))."   $parity";
            }
            $files=['حافظه'=>implode("\n",$lines),'برچسب مدار'=>"DATA: 8 4 2 1\nP: parity"];
            break;
        case 'memory':
            $addr=$mix(range(0,9));
            $data=$mix(range(0,9));
            $answer=''; $cmd=[];
            foreach(array_slice($addr,0,4) as $k){
                $cmd[]="F$k"; $answer.=$data[$k];
            }
            foreach($data as $k=>$d)$lines[]="F$k    0x3$d";
            $files=['فرمان خواندن'=>implode(' → ',$cmd),'تراشه'=>implode("\n",$lines),'جدول نویسه‌ها'=>"0x30  →  0\n0x31  →  1\n…\n0x39  →  9"];
            break;
        case 'final':
            foreach(['A'=>'bits','B'=>'memory'] as $letter=>$name)
                $keys[$letter]=hunt($pid,['recipe'=>$name,'edition'=>$edition])[1];
            $tape=$mix(['A1','B1','A2','B2','A3','B3','A4','B4']);
            $answer='';
            foreach(array_reverse($tape) as $op)$answer.=$keys[$op[0]][(int)$op[1]-1];
            $files=['نوار آینه‌ای'=>'←   '.implode('  ',$tape),'کلیدهای بازیابی‌شده'=>"A   {$keys['A']}\nB   {$keys['B']}"];
            break;
        default: throw new RuntimeException('پروندهٔ معما شناخته نشد.');
    }
    if($files)$p['files']=$files;
    if(in_array($kind,['archive','ledger','mask','pulse','bits','memory','final'],true))
        $p['length']=$kind==='final'?8:4;
    return [$p,(string)$answer];
}
