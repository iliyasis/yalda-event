<?php
require dirname(__DIR__).'/includes/bootstrap.php';
$pid=participant_id();
$q=db()->prepare("SELECT m.id,m.title,m.story,m.slug,m.sort_order,mp.status FROM mission_progress mp JOIN missions m ON m.id=mp.mission_id WHERE mp.participant_id=? AND mp.status IN ('available','in_progress') ORDER BY m.sort_order LIMIT 1");
$q->execute([$pid]);$mission=$q->fetch();
$q=db()->prepare("SELECT m.sort_order,m.title,mp.status FROM mission_progress mp JOIN missions m ON m.id=mp.mission_id WHERE mp.participant_id=? ORDER BY m.sort_order");
$q->execute([$pid]);$track=$q->fetchAll();
$player=participant_snapshot($pid);$csrf=csrf_token();
$scenes=require dirname(__DIR__).'/includes/story-scenes.php';
$scene=$mission?($scenes[(int)$mission['sort_order']]??null):null;
$stage=(int)($mission['sort_order']??0);
$organizer=$mission && str_starts_with($mission['slug'],'night-');
if($organizer){
    $scene=[
        'label'=>$stage===1?'پیش‌درآمد · انجمن، ساعت ۲۳:۵۹':'روایت شب · پردهٔ '.fa_digits($stage),
        'title'=>$mission['title'],
        'symbol'=>['','🍎','📜','🖨️','📔','📷','🪨','🌅'][$stage],
        'captions'=>preg_split('/(?<=\.)\s+/u',$mission['story'])
    ];
    if($stage===1)array_unshift($scene['captions'],'شب یلدا، درست یک دقیقه مانده به نیمه‌شب، از رایانه‌ای خاموش پیامی رسید: «اگر این را می‌خوانی، هنوز فردا نشده.»');
}
$storyKey=$mission?'yalda-story-v1-'.$pid.'-'.(int)$mission['sort_order']:'';
?>
<!doctype html>
<html lang="fa" dir="rtl" data-stage="<?=$stage?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#100d1c">
<meta name="csrf" content="<?=h($csrf)?>"><title><?= $mission?h($mission['title']).' · بازی':'پایان بازی' ?> | YALDA.exe</title><link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg"><link rel="stylesheet" href="/assets/css/style.css?v=night-2"><link rel="stylesheet" href="/assets/css/night.css?v=diary-1">
<?php if($scene):?><script>try{if(localStorage.getItem(<?=json_encode($storyKey,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP)?>)!=='complete')document.documentElement.classList.add('story-pending')}catch(e){document.documentElement.classList.add('story-pending')}</script><?php endif?>
</head>
<body><main class="wrap">
  <nav class="nav"><a class="brand" href="/"><span class="brand-mark">🍉</span><span>YALDA<span style="color:#fff8ee">.exe</span></span></a><div class="nav-links"><span class="nav-link">بازیکن: <bdi dir="ltr"><?=h($player['nickname']??'')?></bdi></span><button class="btn ghost" id="logout">خروج از بازی</button></div></nav>
 <?php if(!$mission):?>
  <section class="card finish-panel"><div class="eyebrow">۰۰:۰۰ · اولین دقیقهٔ فردا</div><h1>ساعت راه افتاد!</h1><p class="hero-lead">هر ۹ ساعت با هم تیک زدند. از چاپگر، آخرین برگ فال بیرون آمد: «شب هرقدر بلند، آخرش صبح است.»</p><p>آفرین <bdi dir="ltr"><?=h($player['nickname']??'قهرمان')?></bdi>، تو فردا را به دانشگاه برگرداندی.</p><p class="muted">امتیاز نهایی: <bdi dir="ltr"><?=fa_digits((int)($player['score']??0))?></bdi> از ۱۰۰۰</p><a class="btn" href="/leaderboard.php">دیدن جدول قهرمان‌ها</a></section>
 <?php else:?>
  <?php if($scene):?><section class="cinematic" id="cinematic" data-story-key="<?=h($storyKey)?>" aria-label="روایت داستان">
   <div class="scene-art" aria-hidden="true"><div class="scene-orbit"></div><div class="scene-symbol"><?php if($stage===1):?><img src="/assets/images/pomegranate.svg" alt=""><?php else:?><?=h($scene['symbol'])?><?php endif?></div><span class="scene-star star-one">✦</span><span class="scene-star star-two">✦</span><span class="scene-star star-three">·</span></div>
   <div class="scene-copy"><span class="eyebrow"><?=h($scene['label'])?></span><h1><?=h($scene['title'])?></h1><p class="scene-subtitle" id="scene-caption" aria-live="polite"></p>
    <div class="scene-progress" id="scene-progress" aria-label="پیشرفت روایت"></div>
    <div class="scene-actions"><button type="button" id="scene-next">ادامهٔ روایت <span aria-hidden="true">←</span></button></div>
   </div>
   <script type="application/json" id="scene-captions"><?=json_encode($scene['captions'],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script>
  </section><?php endif?>
  <div class="game-play">
  <header class="game-top"><div><span class="eyebrow"><span class="live-dot"></span> مأموریت در حال اجرا</span></div><div class="status-chip">⭐ <bdi dir="ltr" id="score"><?=fa_digits((int)($player['score']??0))?></bdi> امتیاز <span aria-hidden="true">·</span> 🧩 <?=fa_digits((int)($player['solved']??0))?> معما</div></header>
  <div class="game-shell">
   <aside class="game-sidebar"><h2 class="sidebar-title">نقشهٔ مأموریت‌ها</h2><div class="mission-track">
    <?php foreach($track as $i=>$item):$state=$item['status']==='completed'?'complete':($item['status']==='available'||$item['status']==='in_progress'?'active':'locked');?>
      <div class="track-item <?=$state?>"><span class="track-number"><?=$item['status']==='completed'?'✓':fa_digits($i+1)?></span><span class="track-label"><?=h($item['title'])?></span></div>
    <?php endforeach?>
   </div><p class="question-foot">🍉 هر مرحله یک راهنمایی دارد.</p></aside>
   <section class="game-main">
      <header class="mission-banner"><span class="mission-kicker">مأموریت <?=fa_digits($stage)?> از ۷</span><h1><?=h($mission['title'])?></h1><?php if($organizer):?><details><summary>مرور داستان</summary><p><?=h($mission['story'])?></p></details><?php else:?><p><?=h($mission['story']??'')?></p><?php endif?></header>
    <div id="game-root" data-mission-id="<?= (int)$mission['id'] ?>" class="loading">در حال بارگذاری سرنخ‌ها…</div>
   </section>
  </div>
  </div>
  <?php endif?>
</main>
 <script src="/assets/js/desk.js?v=1" defer></script>
 <script src="/assets/js/night.js?v=diary-1" defer></script>
 <script src="/assets/js/trail.js?v=diary-1" defer></script>
 <script src="/assets/js/game.js?v=diary-1" defer></script>
</body></html>
