<?php
if(!defined('ROOT'))exit;
$waiting=$clock['phase']==='waiting';
$stories=[
    'قرار بود درست سرِ نیمه‌شب، از همهٔ بچه‌های انجمن یک عکس یادگاری بگیریم.',
    'عکاس تا سه شمرد. لبخند زدیم. چند دقیقه گذشت و هنوز یک دقیقه به نیمه‌شب مانده بود.',
    'یکی از بچه‌ها گفت: «باتری ساعت تمام شده.» بعد ساعت گوشی‌اش را دید و ساکت شد.',
    'از پنجره، ساعت بزرگ محوطه پیدا بود. عقربهٔ آن هم تکان نمی‌خورد.',
    'وقتی ساعت را از دیوار برداشتیم، پاکت زردی از پشت قاب افتاد. گوشه‌اش نوشته بود: «برای بچه‌های انجمن».',
    '«سلام، من مینا هستم. اگر دارید این نامه را می‌خوانید، پس دوباره اتفاق افتاده.»',
    '«یک خواهش دارم. وقتی همه‌چیز تمام شد، تا طلوع آفتاب کنار پنجره بمانید.»',
];
$objects=[
    'letter'=>['نامهٔ مینا','روی پاکت، جای یک مُهر سرخ مانده.'],
    'melon'=>['هندوانه','آخرین قاچ را برای عکاس نگه داشتیم.'],
    'film'=>['نگاتیو','چرا همهٔ عکس‌ها در یک دقیقه گرفته شده‌اند؟'],
    'fruit'=>['انار','روی جعبهٔ انارها یک شماره نوشته‌اند.'],
    'candle'=>['شمع','ساعت ایستاده، اما شمع هنوز می‌سوزد.'],
    'book'=>['دیوان حافظ','لای دیوان، سرِ یک روبان پیداست.'],
];
?>
<!doctype html>
<html lang="fa" dir="rtl"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#110f21">
<title>تا آغاز شب یلدا · YALDA.exe</title>
<link rel="icon" href="/assets/images/favicon.svg">
<link rel="preload" href="/assets/fonts/vazirmatn-arabic-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/css/style.css?v=local">
<link rel="stylesheet" href="/assets/css/waiting.css">
<script src="/assets/js/waiting.js" defer></script>
</head>
<body class="eve" data-phase="<?=$clock['phase']?>" data-now="<?=$clock['now']?>" data-start="<?=$clock['start']?>">
<div class="sky" aria-hidden="true">
  <div class="halo"></div><div class="snow"></div>
  <?php foreach([8,24,76,92] as $i=>$x):?><i class="pendant" style="left:<?=$x?>%;height:<?=$i===0||$i===3?24:15?>%"></i><?php endforeach?>
</div>
<header class="mast">
  <a class="wordmark" href="/" dir="ltr"><img width="34" height="34" src="/assets/images/pomegranate.svg" alt=""><b>YALDA<span>.exe</span></b></a>
  <button id="motion" type="button" aria-pressed="false" aria-label="توقف حرکت و پخش خودکار" title="توقف حرکت و پخش خودکار"><span aria-hidden="true">Ⅱ</span></button>
</header>
<main class="vigil">
  <div class="mementos" aria-label="یادگارهای شب یلدا" role="group">
  <?php foreach($objects as $key=>[$name,$hint]):?>
    <button class="relic <?=$key?>" type="button" aria-label="<?=h($name)?>" aria-expanded="false" aria-describedby="hint-<?=$key?>">
      <svg viewBox="0 0 120 120" aria-hidden="true"><use href="/assets/images/keepsakes.svg#<?=$key?>"/></svg>
      <span role="tooltip" id="hint-<?=$key?>"><?=h($hint)?></span>
    </button>
  <?php endforeach?>
  </div>
  <section class="center">
    <svg class="timepiece" viewBox="0 0 300 300" role="img" aria-label="ساعت روی ۲۳:۵۹ ایستاده است">
      <defs>
        <linearGradient id="brass" x2=".8" y2="1"><stop stop-color="#885234"/><stop offset=".24" stop-color="#ffdf94"/><stop offset=".46" stop-color="#b07740"/><stop offset=".72" stop-color="#ffe4a0"/><stop offset="1" stop-color="#834a32"/></linearGradient>
        <radialGradient id="face"><stop stop-color="#512338"/><stop offset=".73" stop-color="#301829"/><stop offset="1" stop-color="#1b1120"/></radialGradient>
        <path id="petal" d="M150 40Q122 78 150 100Q178 78 150 40Z"/>
        <path id="star" d="M0 -9Q1 -1 7 0Q1 1 0 9Q-1 1 -7 0Q-1 -1 0 -9" fill="#ffdb88"/>
      </defs>
      <g fill="none" stroke="url(#brass)">
        <circle cx="150" cy="150" r="141" opacity=".54" stroke-dasharray="1 6.38" stroke-width="2"/>
        <circle cx="150" cy="150" r="134" opacity=".65"/>
        <circle cx="150" cy="150" r="124" stroke-width="9" fill="#281423"/>
        <circle cx="150" cy="150" r="116" stroke-width="2" fill="url(#face)"/>
      </g>
      <?php for($i=0;$i<12;$i++):?>
      <use href="#petal" transform="rotate(<?=$i*30?> 150 150)" stroke="#bf8158" opacity=".19" fill="none"/>
      <?php endfor?>
      <circle cx="150" cy="150" r="73" fill="none" stroke="#dc985a" opacity=".4"/>
      <?php for($i=0;$i<60;$i++):?>
      <path d="M150 39v<?=$i%5?4:9?>" stroke="<?=$i%5?'#b48358':'#ffdf95'?>" stroke-width="<?=$i%5?1:2.5?>" transform="rotate(<?=$i*6?> 150 150)"/>
      <?php endfor?>
      <?php for($i=1;$i<=12;$i++):?>
      <text x="<?=round(150+89*sin($i*M_PI/6),2)?>" y="<?=round(156-89*cos($i*M_PI/6),2)?>" text-anchor="middle" fill="#f3d9a1" font-size="17"><?=fa_digits($i)?></text>
      <?php endfor?>
      <g fill="url(#brass)" stroke="#ffe0a2" stroke-width=".8">
        <path d="M147 158L146 115L150 83L154 115L153 158Z" transform="rotate(-.5 150 150)"/>
        <path d="M149 164L147 81L150 48L153 81L151 164Z" transform="rotate(-6 150 150)"/>
      </g>
      <g class="tremble" stroke="#fb636b" stroke-width="1.8"><path d="M150 48V171"/><circle cx="150" cy="171" r="3" fill="#fb636b"/></g>
      <circle cx="150" cy="150" r="7" stroke="#ffdfa1" stroke-width="2" fill="#a02a3a"/>
      <text x="150" y="200" fill="#ffe2a1" font-size="24" font-weight="800" text-anchor="middle" direction="ltr">۲۳:۵۹</text>
      <?php foreach([[150,16],[150,284],[16,150],[284,150]] as [$x,$y]):?><use href="#star" x="<?=$x?>" y="<?=$y?>"/><?php endforeach?>
    </svg>
    <h1 id="headline"><?=match($clock['phase']){'waiting'=>'تا آغاز مأموریت نجات یلدا','paused'=>'مسابقه موقتاً متوقف شده است',default=>'شب یلدا نزدیک است'}?></h1>
    <div id="countdown" role="timer" dir="ltr" <?=$waiting?'':'hidden'?>>
      <?php foreach(['روز','ساعت','دقیقه','ثانیه'] as $i=>$unit):?>
      <div class="unit"><b>۰۰</b><span><?=$unit?></span></div>
      <?php endforeach?>
    </div>
    <div class="schedule" id="schedule"><?php if($waiting):?>شروع به وقت تهران<?php elseif($clock['phase']==='paused'):?>پس از ادامهٔ مسابقه، این صفحه خودکار به‌روز می‌شود.<?php else:?>زمان شروع مسابقه به‌زودی اعلام می‌شود.<?php endif?></div>
    <p id="connection" role="status" hidden></p>
    <div class="teaser" aria-label="پیش‌نمایش داستان">
      <div class="rule" aria-hidden="true">✦</div>
      <div class="excerpts">
      <?php foreach($stories as $i=>$s):?><p <?=$i?'hidden':''?>><?=h($s)?></p><?php endforeach?>
      </div>
      <div class="paging"><?php foreach($stories as $i=>$_):?><button type="button" aria-label="بخش <?=fa_digits($i+1)?>" aria-pressed="<?=$i?'false':'true'?>"></button><?php endforeach?></div>
    </div>
    <noscript>برای دیدن شمارش معکوس، جاوااسکریپت را روشن کن یا در زمان شروع صفحه را تازه کن.</noscript>
  </section>
</main>
<footer class="signature"><div>۷ مأموریت · ۱۲ معما · ۱۰۰۰ امتیاز<br>انجمن برنامه‌نویسی دانشگاه شهید رجایی</div></footer>
<div id="launch" role="status" hidden><div>✦<br>مأموریت نجات شب یلدا آغاز شد</div></div>
</body></html>
