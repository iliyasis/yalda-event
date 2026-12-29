<?php
require dirname(__DIR__).'/includes/bootstrap.php';
if(empty($_SESSION['participant_id'])){header('Location: /login.php');exit;}
$pid=participant_id();
$q=db()->prepare("SELECT m.sort_order,m.title,m.story FROM mission_progress mp
    JOIN missions m ON m.id=mp.mission_id WHERE mp.participant_id=? AND mp.story_done=1 ORDER BY m.sort_order");
$q->execute([$pid]);
$chapters=$q->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
$selected=(int)($_GET['chapter']??0);
if(!isset($chapters[$selected]))$selected=array_key_last($chapters);
header('Cache-Control: private, no-store');
?>
<!doctype html><html lang="fa" dir="rtl"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>مرور داستان · نامه‌های مینا</title>
<link rel="stylesheet" href="/assets/css/style.css?v=local"><link rel="stylesheet" href="/assets/css/mina.css?v=4">
</head><body><main class="wrap">
<nav class="nav"><a class="brand" dir="ltr" href="/">🍉 YALDA.exe</a><a class="btn secondary" href="/game.php">بازگشت به بازی</a></nav>
<span class="eyebrow">نامه‌های مینا</span><h1>مرور داستان</h1>
<?php if(!$chapters):?><p class="notice">وقتی روایت اولین مرحله را کامل کردی، اینجا می‌توانی دوباره آن را بخوانی.</p>
<?php else:?>
<nav class="chapters" aria-label="روایت‌های خوانده‌شده">
<?php foreach($chapters as $n=>$chapter):?>
<a class="btn <?=$n===$selected?'':'secondary'?>" <?=$n===$selected?'aria-current="page"':''?> href="?chapter=<?=$n?>"><?=fa_digits($n)?> · <?=h($chapter['title'])?></a>
<?php endforeach?></nav>
<article class="card chapter-text">
<span class="eyebrow">مأموریت <?=fa_digits($selected)?> از ۷</span>
<h2><?=h($chapters[$selected]['title'])?></h2>
<?php foreach(captions($chapters[$selected]['story']) as $paragraph):?><p><?=h($paragraph)?></p><?php endforeach?>
</article>
<?php endif?>
</main></body></html>
