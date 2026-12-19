<?php
require dirname(__DIR__).'/includes/bootstrap.php';
$event=current_event();
$missions=[
 ['انار گمشده','انار','/assets/images/pomegranate.svg','سه دانه روی سیم'],
 ['فال حافظ','کتاب','📜','حاشیه‌ای که چاپ نشد'],
 ['اتاق چاپ','مهر','🖨️','مُهرهای نامرئی'],
 ['دفتر خاطرات مینا','دفتر','📔','چهار لحظه از یک شب'],
 ['تاریک‌خانهٔ یلدا','دوربین','📷','آخرین نگاتیو'],
 ['کتیبهٔ باستانی','سنگ','🪨','دوازده تکه از صدای سنگ'],
 ['طلوع خورشید','خورشید','🌅','نوار و آخرین عقربه'],
];
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#100d1c">
<title>YALDA.exe | شب یلدا را نجات بده</title>
<link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<main class="wrap">
 <nav class="nav" aria-label="ناوبری اصلی">
  <a class="brand" href="/"><span class="brand-mark">🍉</span><span>YALDA<span style="color:#fff8ee">.exe</span></span></a>
  <div class="nav-links"><a class="nav-link" href="#missions">نقشهٔ مأموریت‌ها</a><a class="nav-link" href="/leaderboard.php">جدول قهرمان‌ها</a></div>
 </nav>
 <section class="hero">
  <div class="hero-copy">
   <span class="eyebrow"><span class="live-dot"></span> هشدار سامانهٔ زمان · شب یلدا</span>
   <h1>ساعت روی <em>۲۳:۵۹</em> مانده!</h1>
   <p class="hero-lead">یک شب، هفت مأموریت، یک طلوع.</p>
   <p class="hero-desc">شب یلدای انجمن، همهٔ ساعت‌های دانشگاه یک دقیقه مانده به نیمه‌شب ایستاده‌اند. از سه تپش گمشده تا آخرین فرمان رصدخانه، با کد و منطق راهی به فردا پیدا کن.</p>
   <div class="hero-actions"><a class="btn" href="/register.php">🎮 شروع بازی</a><a class="btn secondary" href="/login.php">ادامهٔ ماجراجویی</a></div>
   <div class="hero-meta"><span class="meta-item">🧩 <strong>۱۲</strong> معما</span><span class="meta-item">🗺️ <strong>۷</strong> مرحله</span><span class="meta-item">⏱️ یک رقابت زمان‌دار</span></div>
  </div>
  <img class="hero-art" src="/assets/images/yalda-night.svg" alt="انار یلدایی، هندوانه و ماه در آسمان شب">
 </section>
 <section id="missions">
  <div class="section-head"><div><h2>نقشهٔ شب یلدا</h2><p>هر مأموریت سرنخی برای مرحلهٔ بعد دارد.</p></div><span class="pill">۷ ایستگاه تا طلوع</span></div>
  <div class="mission-grid">
   <?php foreach($missions as $i=>$mission):?>
    <article class="mission-card"><div class="mission-card-top"><span class="mission-icon" aria-hidden="true"><?php if($i===0):?><img src="<?=h($mission[2])?>" width="34" height="34" alt=""><?php else:?><?=h($mission[2])?><?php endif?></span><span class="mission-num"><?=fa_digits(sprintf('%02d',$i+1))?> / ۰۷</span></div><div><h3><?=h($mission[0])?></h3><small><?=h($mission[3])?></small></div></article>
   <?php endforeach?>
  </div>
 </section>
 <section>
  <div class="section-head"><div><h2>قانون‌های بازی</h2><p>آماده‌ای؟ این چند نکته مسیر را روشن می‌کند.</p></div></div>
  <div class="how-grid">
   <article class="info-card"><span class="info-icon">🧠</span><h3>تا ۱۰۰۰ امتیاز جمع کن</h3><p>با مرورگر دسکتاپ و هدفون بیا. پوستر و پست تلگرامی مسابقهٔ انجمن برنامه‌نویسی دانشگاه شهید رجایی را تا آخر شب نگه دار. تلاش دوباره جریمه ندارد.</p></article>
   <article class="info-card"><span class="info-icon">🧭</span><h3>پیشرفتت ذخیره می‌شود</h3><p>از بازی خارج شو و بعداً برگرد؛ مرحله و نسخهٔ معما برای حسابت ثابت می‌ماند.</p></article>
   <article class="info-card"><span class="info-icon">🍉</span><h3>یک راهنمایی برای هر مرحله</h3><p>هر راهنمایی <?=fa_digits(HINT_COST)?> امتیاز از مجموعت کم می‌کند، حتی اگر امتیازت صفر باشد. در مرحله‌های چندمعمایی، انتخاب کن کجا خرجش کنی.</p></article>
  </div>
 </section>
 <footer class="footer"><?=h($event['title']??'YALDA.exe')?> · ساخته‌شده برای طولانی‌ترین شب سال</footer>
</main>
</body>
</html>
