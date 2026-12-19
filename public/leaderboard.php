<?php
require dirname(__DIR__).'/includes/bootstrap.php';
$rows=leaderboard();
?>
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#100d1c"><title>جدول قهرمان‌ها · YALDA.exe</title><link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg"><link rel="stylesheet" href="/assets/css/style.css"><meta http-equiv="refresh" content="60"></head>
<body><main class="wrap"><nav class="nav"><a class="brand" href="/"><span class="brand-mark">🍉</span><span>YALDA<span style="color:#fff8ee">.exe</span></span></a><a class="nav-link" href="/">بازگشت به بازی</a></nav>
<section class="card"><span class="eyebrow">🏆 تالار افتخار</span><h1>جدول قهرمان‌های یلدا</h1><p class="muted">نام واقعی بازیکنان محرمانه است. جدول هر ۶۰ ثانیه به‌روز می‌شود.</p>
<?php if(!$rows):?><div class="notice">هنوز کسی وارد رقابت نشده؛ جایگاه اول منتظر توست! <a href="/register.php">ثبت‌نام کن</a></div><?php else:?>
<div style="overflow-x:auto"><table class="table"><thead><tr><th>رتبه</th><th>نام مستعار</th><th>امتیاز</th><th>پیشرفت</th><th>وضعیت</th></tr></thead><tbody>
<?php foreach($rows as $i=>$row):?><tr class="leader-row"><td><span class="rank-badge"><?=fa_digits($i+1)?></span></td><td><strong><bdi dir="ltr"><?=h($row['nickname'])?></bdi></strong></td><td><bdi dir="ltr"><?=fa_digits((int)$row['score'])?></bdi></td><td><?=fa_digits((int)$row['solved'])?> معما</td><td><?= $row['finished_at']?'<span class="success">☀️ طلوع کرده</span>':'در مسیر مأموریت' ?></td></tr><?php endforeach?>
</tbody></table></div><?php endif?></section></main></body></html>
