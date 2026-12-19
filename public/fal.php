<?php
require dirname(__DIR__).'/includes/bootstrap.php';
$pid=participant_id();event_playable();
[, $p]=current_trail($pid);
if(($p['stage']??0)!==2 || !isset($p['raw']))json_error('فال در دسترس نیست.',403);
header("Content-Security-Policy: default-src 'none'; style-src 'self'; base-uri 'none'; frame-ancestors 'none'");
header('Cache-Control: private, no-cache');
preg_match('/start=(\d+)\s*;\s*hops=(\d+)/',$p['raw'],$start);
preg_match_all('/<span id="w(\d+)" data-next="(\d+)" data-ink="(\d+)">([^<]+)<\/span>/u',$p['raw'],$words,PREG_SET_ORDER);
if(!$start||count($words)!==27)json_error('نسخهٔ فال ناقص است.',500);
?>
<!doctype html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>فال حافظ</title><link rel="stylesheet" href="/assets/css/fal.css"></head>
<body><main>
<!-- start=<?=$start[1]?> ; hops=<?=$start[2]?> -->
<?php foreach($words as $i=>$w):?>
<span id="w<?=$w[1]?>" data-next="<?=$w[2]?>" data-ink="<?=$w[3]?>"><?=h($w[4])?></span>
<?php if(in_array($i,[7,14,20],true))echo "<br>\n";endforeach?>
</main></body></html>
