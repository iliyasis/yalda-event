<?php
require dirname(__DIR__).'/includes/bootstrap.php';
if(!isset($_SESSION['participant_id'])){header('Location: /login.php');exit;}
$pid=participant_id();$p=current_player($pid);
if(!$p['started_at']){header('Location: /login.php');exit;}
$event=current_event();
if(!$p['finished_at']&&event_phase($event)!=='active'){header('Location: /');exit;}
$progress=participant_snapshot($pid);
$q=db()->prepare('SELECT mp.mission_id id,mp.story_done,mp.story_step,mp.status,m.title,m.sort_order,m.story FROM mission_progress mp JOIN missions m ON m.id=mp.mission_id WHERE mp.participant_id=? ORDER BY m.sort_order');
$q->execute([$pid]);$track=$q->fetchAll();
$m=null;
foreach($track as $row)if(in_array($row['status'],['available','in_progress'],true)){$m=$row;break;}
$stage=(int)($m['sort_order']??0);
$pending=$m&&!$m['story_done'];
$dawn=$p['finished_at']&&$p['dawn_seen'];
$icons=['🌅','🖨️','📔','📜','🍎','📷','🪨','🌅'];
$bag=$m&&!$pending?bag($pid):[];
$initial=null;
if($m&&!$pending&&event_phase($event)==='active'){
    try{$initial=mission_payload($pid,(int)$m['id']);}
    catch(Throwable $ex){error_log($ex->getMessage());}
}
$clock=one('SELECT TIMESTAMPDIFF(SECOND,started_at,COALESCE(finished_at,LEAST(UTC_TIMESTAMP(),?))) elapsed,TIMESTAMPDIFF(SECOND,UTC_TIMESTAMP(),?) remaining FROM participants WHERE id=?',[$event['ends_at'],$event['ends_at'],$pid]);
?>
<!doctype html><html lang="fa" dir="rtl" data-stage="<?=$stage?>" class="<?=$pending?'story-pending':''?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf" content="<?=h(csrf_token())?>">
<title><?=h($m['title']??'طلوع')?> · YALDA.exe</title><link rel="icon" href="/assets/images/favicon.svg">
<link rel="stylesheet" href="/assets/css/style.css?v=local"><link rel="stylesheet" href="/assets/css/night.css?v=mina">
<link rel="stylesheet" href="/assets/css/mina.css?v=4"></head>
<body><main class="wrap" data-mid="<?=(int)($m['id']??0)?>">
<nav class="nav"><a href="/" class="brand" dir="ltr">🍉 YALDA.exe</a><div class="nav-links"><span><?=h($p['nickname'])?></span><a target="_blank" rel="noopener" href="/leaderboard.php">رتبه‌ها</a><button id="leave" class="btn ghost">خروج موقت</button></div></nav>
<div class="chronos" data-elapsed="<?=$clock['elapsed']?>" data-remaining="<?=$clock['remaining']?>" data-stop="<?=(int)(bool)$p['finished_at']?>">
<span>زمان من <bdi dir="ltr" id="elapsed"></bdi></span><span>فرصت مسابقه <bdi dir="ltr" id="remaining"></bdi></span><span>⭐ <bdi id="score"><?=fa_digits($progress['score'])?></bdi> امتیاز</span>
</div>
<?php if(!$m):?>
<section class="card sunrise <?=$dawn?'light':''?>"><div class="sun"></div>
<?php if(!$dawn):?><div class="eyebrow" id="midnight">۲۳:۵۹:۵۹</div><h1>ساعت راه افتاد!</h1>
<p id="ending">اول صدای تیک ثانیه‌شمار آمد. بعد، یکی‌یکی، ساعت‌های سالن از نیمه‌شب گذشتند.</p>
<button id="dawn">تا سپیده‌دم کنار پنجره بمان ←</button>
<?php endif?><article <?=$dawn?'':'hidden'?> id="letter"><h2>شب یلدا را نجات دادی، <?=h($p['nickname'])?>!</h2>
<p>با اولین نور صبح، چند سطر کم‌رنگ پشت نامه پیدا شد:</p>
<blockquote>«آن شب، همین‌جا ایستاده بودم که آفتاب روی دیوار افتاد. با خودم گفتم اگر روزی این اتفاق دوباره افتاد، نگذارم بچه‌های بعد از ما تنها بمانند. حالا نوبت توست. نامه را پشت ساعت بگذار. شاید یک شب یلدای دیگر کسی به آن احتیاج پیدا کند.»<br>— مینا</blockquote>
<a class="btn" href="/leaderboard.php">دیدن جدول قهرمان‌ها</a> <a class="btn ghost" href="/story.php">مرور داستان</a></article></section>
<?php elseif($pending):$lines=captions($m['story']);$i=(int)$m['story_step'];?>
<section class="cinematic" id="cinematic"><div class="scene-art"><div class="scene-orbit"></div><div class="scene-symbol"><?=$icons[$stage]?></div></div>
<div class="scene-copy"><span class="eyebrow">نامه‌های مینا · <?=fa_digits($stage)?> از ۷</span><h1><?=h($m['title'])?></h1>
<p class="scene-subtitle" aria-live="polite" aria-atomic="true"><?=h($lines[$i])?></p><div class="scene-progress" data-step="<?=$i?>"><?php foreach($lines as $j=>$_):?><span class="scene-progress-dot <?=$i===$j?'current':($j<$i?'passed':'')?>"></span><?php endforeach?><span class="scene-count"><?=fa_digits($i+1)?> از <?=fa_digits(count($lines))?></span></div>
<div class="scene-actions"><button id="scene-next"><?=$i+1===count($lines)?'ورود به مأموریت':'ادامهٔ روایت'?> ←</button><button class="btn ghost" id="scene-break">خروج موقت</button><span role="alert"></span></div></div></section>
<?php else:?>
<div class="game-shell"><aside class="game-sidebar"><h2 class="sidebar-title">نقشهٔ شب</h2><div class="mission-track">
<?php foreach($track as $n=>$r):?><div class="track-item <?=$r['status']==='completed'?'complete':($n+1===$stage?'active':'locked')?>"><span class="track-number"><?=$r['status']==='completed'?'✓':fa_digits($n+1)?></span><span class="track-label"><?=h($r['title'])?></span></div><?php endforeach?>
</div><details class="bag" <?=$stage===6?'open':''?>><summary>کیف سرنخ‌ها · <?=fa_digits(count($bag))?></summary>
<?php if(!$bag):?>با پایان هر مرحله یک یادگار می‌گیری.<?php endif?>
<?php foreach($bag as $item):?><div><b><?=h($item['symbol'])?></b> <?=h($item['artifact'])?></div><?php endforeach?></details>
<a class="story-link" href="/story.php" target="_blank" rel="noopener">📖 مرور داستان ↗</a></aside>
<section class="game-main"><header class="mission-banner"><span class="mission-kicker">مأموریت <?=fa_digits($stage)?> از ۷</span><h1><?=$icons[$stage]?> <?=h($m['title'])?></h1></header>
<div id="game-root" class="loading">در حال بارگذاری…</div></section></div>
<?php endif?></main>
<?php if($m&&!$pending):?>
<button type="button" id="extra-solution" hidden aria-hidden="true" tabindex="-1" style="display:none!important">نمایش پاسخ معما</button>
<script type="application/json" id="initial-mission"><?=json_encode($initial,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)?></script>
<script src="/assets/js/puzzles.js?v=4" defer></script><script src="/assets/js/trail.js?v=4" defer></script>
<?php endif?><script src="/assets/js/game.js?v=5" defer></script>
</body></html>
