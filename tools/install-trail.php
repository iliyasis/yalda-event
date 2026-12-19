<?php
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/includes/bootstrap.php';
$db=db();
$event=current_event();
if(($event['description']??'')!=='YALDA-Organizer / 23:59')throw new RuntimeException('Import organizer first');
$upgrade=in_array('--diary',$argv,true);
$wordFile=ROOT.'/config/diary-words.txt';
if(!is_file($wordFile))throw new RuntimeException('Missing private config/diary-words.txt (see README)');
$words=preg_split('/\s+/u',trim(file_get_contents($wordFile)));
if(count($words)!==20 || count(array_unique($words))!==20)
    throw new RuntimeException('Expected 20 distinct diary words');
if(!$upgrade){
$poster=normalize_answer(trim(fgets(STDIN)),'case_insensitive');
$comment=normalize_answer(trim(fgets(STDIN)),'case_insensitive');
if(!preg_match('/^\d{6}$/D',$poster)||!preg_match('/^[A-Z0-9]{7}$/D',$comment))throw new RuntimeException('Invalid poster/comment');
}
require __DIR__.'/upgrade-control.php';
$chapters=[
 3=>['اتاق چاپ','جوهر فال به یک پوستر روی دیوار انجمن اشاره می‌کند. گوشهٔ پوستر شش رقم جا مانده است. پشت درِ اتاق چاپ، هشت مُهر منتظرند تا دوباره به کار بیفتند.'],
 4=>['دفتر خاطرات مینا','از چاپگر چهار عکس فوری بیرون افتاد. پشت هر کدام، مینا با خودکار آبی عددی نوشته بود. لای عکس‌ها یک برگ از دفتر شب یلدای پارسالش هم بود.'],
 5=>['تاریک‌خانهٔ یلدا','زیر آخرین خط دفتر، مینا نشانی تاریک‌خانهٔ دانشگاه را نوشته بود. کنار دستگاه چاپ عکس، سه چراغ رنگی و یک شابلون پیدا کردی. روی پاکت نوشته بود «هدیه برای نگهبان رصدخانه».'],
 7=>['طلوع خورشید','عبارت روی کتیبه دریچهٔ تعمیر را باز کرد. پشت آن نُه ساعت و یک ضبط‌صوت قدیمی می‌بینی. وقتی ساعت‌ها به صفر برسند نوار به حرکت درمی‌آید. دو یادگار انجمن را نگه دار؛ آخرین عقربه به هر دو نیاز دارد.']
];
$definitions=[
 '1.1'=>['organizer','رسیدهای بی‌پاسخ',"در گزارش شب یلدا، هر ردیف شامل شناسه و نوع رویداد است. IN یعنی ورود و OUT یعنی خروج. ردیف‌ها به ترتیب زمان نیستند و بعضی چند بار چاپ شده‌اند. سه شناسه‌ای را که ورود دارند ولی خروج ندارند، از کوچک به بزرگ با خط تیره جدا کن.\nاگر برای 4120 دو رسید ورود و یک رسید خروج ببینی، این شناسه جزو پاسخ نیست. نمونهٔ قالب پاسخ: 1023-3150-9001.",'برای هر شناسه وجود رسید خروج را بررسی کن، نه تعداد آن را.'],
 '2.1'=>['fal','ردّ جوهر','فال یلدا را باز کن. چاپچی نشانی شروع و تعداد واژه‌ها را جایی در همان صفحه گذاشته که روی کاغذ نمی‌آید. از واژهٔ شروع تا پایان مسیر، رقم جوهر هر واژه را به ترتیب بنویس. صفرهای اول هم حساب می‌شوند.','در صفحهٔ فال، View Page Source را باز کن. از start آغاز کن و به تعداد hops، اول data-ink را بردار و بعد به data-next برو.'],
 '3.1'=>['press','مُهرهای نامرئی','قفل چاپخانه با شش رقم پنهان در پوستر مسابقهٔ انجمن برنامه‌نویسی دانشگاه شهید رجایی باز می‌شود. هر مُهر یک حرف لاتین دارد که روی کاغذ نمی‌افتد. شش حرف را به ترتیب نوار سفارش از چپ به راست بفرست.','روی هر مُهر از Inspect استفاده کن. مقدار data-type حرف آن مُهر است.'],
 '4.1'=>['photos','چهار لحظه از یک شب','کلید هفت‌نویسه‌ای آلبوم را در کامنت‌های پست مسابقهٔ انجمن برنامه‌نویسی دانشگاه شهید رجایی در تلگرام پیدا کن. عکس‌ها را از زودترین تا دیرترین مرتب کن. عددهای آبی را به همین ترتیب، با صفرهای اول و بدون فاصله بنویس.','زمان عکس‌ها را از روی ساعت بخوان. هر عدد آبی دو رقم دارد و بعداً جای یک حرف را در دفتر نشان می‌دهد.'],
 '4.2'=>['diary','یک برگ از دفتر مینا','چهار عدد آبی عکس‌ها را از چپ به راست بخوان. هر عدد جای یک حرف در متن خاطره است. از اولین حرف متن با ۱ شروع کن؛ فاصله و نشانه‌گذاری را نشمار. چهار حرف را به ترتیب کنار هم بگذار و کلمهٔ فارسی را بفرست.','برای هر عدد از ابتدای متن بشمار. می‌توانی روی واژه‌ها بزنی تا شمارهٔ حروفشان را ببینی.'],
 '5.1'=>['lights','نوردهی آزمایشی','روی نگاتیو یلدا سه نشان و سه عدد دورقمی ثبت شده‌اند. عکاس می‌گوید: «با نور سفید چیزی دستگیرت نمی‌شود.» عددها را به ترتیب نشان‌های روی پاکت از چپ به راست کنار هم بگذار.','هر بار فقط یک چراغ را روشن بگذار. نشان هر نور را با پاکت تطبیق بده. برای چاپ نهایی هم به جای ستاره دقت کن.'],
 '5.2'=>['mask','چاپ آخر','چهار ردیف حروف زیر شابلون است. عکاس گوشهٔ قاب و گوشهٔ شابلون را با ستاره علامت زده. وقتی شابلون درست قرار گرفت، شش حرف پیدای عکس را سطر به سطر از بالا، در هر سطر از چپ به راست بخوان.','دو ستاره باید در یک گوشه باشند. با هر بار چرخاندن، پنجره‌های شابلون هم جابه‌جا می‌شوند.'],
 '6.1'=>['organizer','مهر مرمتگر',"هر قطعه در cards به ترتیب شامل شیار چپ، شیار راست و عمق خراش‌هاست. هر ۱۲ قطعه را یک بار، بدون چرخاندن، از چپ به راست بچین. شیار اول ۰ و شیار آخر ۵ است. شیارهای روبه‌روی هم باید برابر باشند.\nبرای بررسی مهر، با h=0 شروع کن. به هر حرف از A=1 تا L=12 مقدار بده و از چپ به راست برای هر حرف h=(31*h+value)%10007 را حساب کن. ترتیب ۱۲ حرفی را بفرست که مقدار نهایی آن برابر seal است.\nبرای نمونه، مهر BA برابر 63 است.",'در هر گام فقط قطعه‌های سازگار با شیار قبلی را امتحان کن. در بخش بعد، زوج یا فرد بودن عمق‌ها مهم است.'],
 '6.2'=>['organizer','سایهٔ خراش‌ها',"قطعه‌ها را به ترتیب پاسخ قبلی بچین. هشت عمق هر قطعه یک ستون از بالا به پایین می‌سازند. روی قاب نوشته‌اند: «در عمق صفر تاریکی است. دو پله پایین‌تر، سایه همان است.» تاریکی ۰ و روشنایی ۱ است.\nسایه‌ها را سطر به سطر از بالا، در هر سطر از چپ به راست بخوان. هر هشت بیت یک نویسهٔ ASCII می‌سازد؛ بیت با بیشترین ارزش در ابتداست. عبارت ۱۲ حرفی را بفرست.\nبرای نمونه 01000001 یعنی A. اگر سطر تمام شد، گروه هشت‌تایی را در سطر بعد ادامه بده.",'عمق زوج تاریک و عمق فرد روشن است. برای خواندن، ابتدا اولین عدد هر ۱۲ ستون را بردار.'],
 '7.1'=>['organizer','هم‌زمانی ساعت‌ها',"نُه ساعت در وضعیت‌های ۰ تا ۸ قرار دارند. هر فرمان هم‌زمان روی همه اجرا می‌شود. در جدول، سطر وضعیت فعلی و ستون فرمان A یا B یا C را نشان می‌دهد. عدد داخل خانه وضعیت بعدی است. حتی ساعت صفر هم فرمان می‌گیرد.\nکوتاه‌ترین رشتهٔ فرمانی را بفرست که در پایان همهٔ ساعت‌ها را به صفر برساند. اگر چند جواب هست، اولین را به ترتیب الفبایی انتخاب کن.\nدر جدول کوچک [[1,0,1],[0,0,1]] فرمان B هر دو ساعت را صفر می‌کند.",'بعد از هر فرمان، مجموعهٔ وضعیت‌های باقی‌مانده را یادداشت کن. رشته‌ها را از کوتاه به بلند و به ترتیب الفبا امتحان کن.'],
 '7.2'=>['radio','ضبط شب یلدا','در فایل ضبط‌شدهٔ شب یلدا، گوینده شمارهٔ شش ساعت را به انگلیسی می‌گوید. پیام را بازیابی کن. برای هر شماره، رقم بزرگ همان ساعت را بردار و شش رقم را به ترتیب پیام بفرست.','فایل را در یک ویرایشگر صوتی بررسی کن. شماره‌های کنار علامت # آدرس ساعت‌اند؛ رقم بزرگ هر ساعت را در پاسخ بنویس.'],
 '7.3'=>['dial','آخرین عقربه','برای راه‌اندازی ساعت، کلید کامنت تلگرام و کد پوستر را از چپ به راست بخوان. اولین نویسهٔ کامنت خانهٔ شروع را مشخص می‌کند. شش نویسهٔ بعدی را به ترتیب با شش رقم پوستر جفت کن. در هر جفت، نویسه جهت را می‌دهد و رقم تعداد گام‌ها را.','مثلاً اگر کنار یک نویسه ↻ باشد و رقم متناظر ۳ باشد، سه بار ساعت‌گرد بزن و فقط یک بار مقصد را ثبت کن.']
];
$db->beginTransaction();
try {
    $eid=$event['id'];
    foreach($chapters as $n=>[$title,$story])
        $db->prepare('UPDATE missions SET title=?,story=? WHERE event_id=? AND sort_order=?')->execute([$title,$story,$eid,$n]);
    $find=$db->prepare("SELECT c.id cid,v.id,g.code,v.payload_json FROM challenges c JOIN missions m ON m.id=c.mission_id
        JOIN challenge_variants v ON v.challenge_id=c.id JOIN mission_variant_groups g ON g.id=v.variant_group_id
        WHERE m.event_id=? AND m.sort_order=? AND c.sort_order=? AND g.code REGEXP '^V(0[1-9]|1[0-9]|20)$' ORDER BY g.code");
    foreach($definitions as $key=>[$kind,$title,$prompt,$hint]){
        [$stage,$part]=explode('.',$key);
        $find->execute([$eid,$stage,$part]);$rows=$find->fetchAll();
        if(count($rows)!==20)throw new RuntimeException("Expected 20 inputs for $key");
        $db->prepare("UPDATE challenges SET title=?,prompt=?,challenge_type=? WHERE id=?")->execute([$title,$prompt,$kind==='organizer'?'organizer':'trail',$rows[0]['cid']]);
        $seen=[];
        foreach($rows as $row){
            $vid=$row['id'];
            $old=json_decode($row['payload_json'],true,512,JSON_THROW_ON_ERROR);
            if($kind==='fal'||$kind==='organizer'||($upgrade&&$kind===$old['kind']&&!in_array($stage,['4','5'],true))){
                if($key==='7.1'){
                    $old['raw']=json_encode(['table'=>json_decode($old['raw'],true,512,JSON_THROW_ON_ERROR)['table']]);
                    $old['chapter']='نُه ساعت تا طلوع';
                }
                $db->prepare('UPDATE challenge_variants SET hint=?,payload_json=? WHERE id=?')->execute([$hint,json_encode($old,JSON_THROW_ON_ERROR),$vid]);
                continue;
            }
            $expected=$upgrade?(['4.1'=>'book','4.2'=>'receipt','5.1'=>'organizer','5.2'=>'organizer'][$key]??null):'organizer';
            if($old['kind']!==$expected)throw new RuntimeException("Already installed or custom data at $key");
            $p=['kind'=>$kind,'stage'=>(int)$stage,'part'=>(int)$part];
            $order=array_slice(str_split(str_shuffle('12345678')),0,6);
            $letters=str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ');
            $answer='';
            switch($kind){
                case 'press':
                    $p['letters']=substr($letters,0,8);
                    $p['order']=$order;
                    if($kind==='press')$p['gate']=answer_digest($poster,'case_insensitive');
                    foreach($order as $i)$answer.=$letters[$i-1];
                    break;
                case 'photos':
                    $p['gate']=$upgrade?$old['gate']:answer_digest($comment,'case_insensitive');
                    $entry='امشب مادربزرگ برای اولین بار به خوابگاه ما آمد. برف روی شال سرخش نشسته بود و یک انار بزرگ در دست داشت. تا نشست، برق رفت. شمع را توی یک استکان گذاشتیم و دورش جمع شدیم. وقتی نوبت فال من رسید، مادربزرگ عینکش را پیدا نکرد. زیر نور شمع از روی حافظ برایش خواندم. وسط بیت دوم زد زیر خنده. تازه دیدم عینکش تمام این مدت روی سر خودم بوده!';
                    $word=$words[(int)substr($row['code'],1)-1];
                    if(!preg_match('/^\p{L}{4}$/u',$word))throw new RuntimeException('Expected a four-letter diary word');
                    $chars=array_slice(mb_str_split(preg_replace('/[^\p{L}]/u','',$entry)),0,99);
                    $numbers=[];
                    foreach(mb_str_split($word) as $ch){
                        $matches=array_keys($chars,$ch,true);
                        if(!$matches)throw new RuntimeException('Diary word unavailable in the first 99 letters: '.$row['code']);
                        $idx=$matches[array_rand($matches)];
                        $numbers[]=sprintf('%02d',$idx+1);
                        $chars[$idx]=null;
                    }
                    $diaries[$row['code']]=[$entry,$numbers,$word];
                    foreach(['18:24','19:47','21:12','23:51'] as $i=>$time)$p['photos'][]=[$time,$numbers[$i],['❄️','🧣','🕯️','📖'][$i]];
                    do{shuffle($p['photos']);}while(array_column($p['photos'],1)===$numbers);
                    $answer=implode($numbers);
                    break;
                case 'diary':
                    [$p['entry'],$p['numbers'],$answer]=$diaries[$row['code']];
                    break;
                case 'lights':
                    $p['symbols']=['☾','✦','♥'];
                    shuffle($p['symbols']);
                    $p['strip']=array_map('intval',array_slice(str_split(str_shuffle('012')),0,3));
                    $p['film']=str_split(substr(str_shuffle('0123456789'),0,6),2);
                    foreach($p['strip'] as $i)$answer.=$p['film'][$i];
                    break;
                case 'mask':
                    $p['grid']=substr($letters,0,16);
                    $p['corner']=random_int(1,3);
                    $cells=range(0,15);shuffle($cells);
                    $p['holes']=array_slice($cells,0,6);
                    $holes=$p['holes'];
                    for($i=0;$i<$p['corner'];$i++)$holes=array_map(fn($n)=>4*($n%4)+3-intdiv($n,4),$holes);
                    sort($holes);
                    foreach($holes as $n)$answer.=$p['grid'][$n];
                    break;
                case 'radio':
                    $p['digits']=substr(str_shuffle('0123456789'),0,9);
                    $p['order']=array_slice(str_split(str_shuffle('123456789')),0,6);
                    foreach($p['order'] as $i)$answer.=$p['digits'][$i-1];
                    break;
                case 'dial':
                    $p['digits']=str_shuffle('0123456789');
                    $legend=[];
                    foreach(str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789') as $char)$legend[$char]=[random_int(0,9),random_int(0,1)?1:-1];
                    $legend['P'][1]=1;$legend['H'][1]=-1;
                    $p['legend']=$legend;
                    $pos=$legend[$comment[0]][0];
                    foreach(str_split($poster) as $j=>$steps){
                        $pos=($pos+$steps*$legend[$comment[$j+1]][1]+10)%10;
                        $answer.=$p['digits'][$pos];
                    }
                    break;
            }
            if(isset($seen[$answer]))throw new RuntimeException("Duplicate solution in $key; retry");
            $seen[$answer]=true;
            $db->prepare('UPDATE challenge_variants SET payload_json=?,hint=? WHERE id=?')->execute([json_encode($p,JSON_THROW_ON_ERROR),$hint,$vid]);
            $db->prepare('DELETE FROM challenge_variant_answers WHERE variant_id=?')->execute([$vid]);
            $db->prepare('INSERT INTO challenge_variant_answers(variant_id,answer_digest) VALUES(?,?)')->execute([$vid,answer_digest($answer,'case_insensitive')]);
        }
    }
    $db->commit();
    echo "Trail installed. Existing progress preserved.\n";
}catch(Throwable $e){$db->rollBack();throw $e;}
