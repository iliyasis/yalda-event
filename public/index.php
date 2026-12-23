<?php
require dirname(__DIR__).'/includes/bootstrap.php';
$event=current_event();
header('Cache-Control: no-store');
$clock=public_clock($event);
if($clock['phase']==='finished'){header('Location: /leaderboard.php');exit;}
if($clock['phase']!=='active'){require ROOT.'/includes/waiting.php';exit;}
$q=db()->prepare('SELECT title,sort_order,max_points FROM missions WHERE event_id=? ORDER BY sort_order');
$q->execute([$event['id']??0]);$missions=$q->fetchAll();
?>
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>YALDA.exe | شب یلدا را نجات بده</title><link rel="icon" href="/assets/images/favicon.svg"><link rel="stylesheet" href="/assets/css/style.css"></head>
<body><main class="wrap"><nav class="nav"><a class="brand" dir="ltr" href="/">🍉 YALDA.exe</a><div class="nav-links"><a href="#missions">نقشهٔ شب</a><a href="/leaderboard.php">جدول قهرمان‌ها</a></div></nav>
<section class="hero"><div class="hero-copy"><span class="eyebrow"><span class="live-dot"></span> انجمن برنامه‌نویسی دانشگاه شهید رجایی</span>
<h1>ساعت روی <em>۲۳:۵۹</em> مانده!</h1><p class="hero-lead">یک شب، هفت مأموریت، یک طلوع.</p>
<p class="hero-desc">شب یلدا، تمام ساعت‌های دانشگاه یک دقیقه مانده به نیمه‌شب ایستادند. پشت ساعت سالن، نامه‌ای از مینا پیدا کردیم. سال‌ها پیش او هم همین شب را از سر گذرانده بود. می‌توانی با سرنخ‌هایش زمان را دوباره به راه بیندازی؟</p>
<div class="hero-actions"><a class="btn" href="/login.php">🎮 ورود به بازی</a><a class="btn secondary" href="/leaderboard.php">جدول قهرمان‌ها</a></div>
<div class="hero-meta"><span>۱۲ معما</span><span>۷ مرحله</span><span>۱۰۰۰ امتیاز</span></div></div>
<img class="hero-art" src="/assets/images/yalda-night.svg" alt="انار، هندوانه و ماه شب یلدا"></section>
<section id="missions"><div class="section-head"><h2>از نامهٔ مینا تا طلوع</h2></div><div class="mission-grid">
<?php foreach($missions as $i=>$m):?><article class="mission-card"><div class="mission-card-top"><span class="mission-icon"><?=['🖨️','📔','📜','🍎','📷','🪨','🌅'][$i]?></span><span class="mission-num"><?=fa_digits($i+1)?> / ۷</span></div><div><h3><?=h($m['title'])?></h3><small><?=fa_digits($m['max_points'])?> امتیاز</small></div></article><?php endforeach?>
</div></section><section><div class="section-head"><h2>پیش از شروع</h2></div><div class="how-grid">
<article class="info-card"><h3>سرنخ‌ها</h3><p>با مرورگر دسکتاپ و هدفون بیا. پوستر و پست مسابقه در تلگرام یا بله را نگه دار. در مرحلهٔ چهار گزارش پذیرایی را دانلود کن و فقط پاسخ نهایی را بفرست.</p></article>
<article class="info-card"><h3>زمان و رتبه</h3><p>زمان با ورود به بازی شروع می‌شود و هنگام استراحت ادامه دارد. در امتیاز برابر، زمان کمتر برای رسیدن به آن امتیاز برنده است.</p></article>
<article class="info-card"><h3>یک راهنمایی برای هر مرحله</h3><p>هزینه را پیش از تأیید می‌بینی. در هر مرحله فقط برای یک معما می‌توانی راهنمایی بگیری. خواندن دوباره‌اش رایگان است.</p></article>
</div></section><footer class="footer">YALDA.exe · نامه‌ای برای یک شب طولانی</footer></main></body></html>
