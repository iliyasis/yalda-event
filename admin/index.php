<?php
require dirname(__DIR__).'/includes/bootstrap.php';
$aid=admin_id();$db=db();
$rows=static function($sql,$args=[])use($db){$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll();};
$row=static fn($sql,$args=[])=>$rows($sql,$args)[0]??throw new DomainException('رکوردی برای این عملیات یافت نشد.');
$admin=$row('SELECT username,role FROM admins WHERE id=?',[$aid]);
$canEdit=$admin['role']!=='viewer';
$event=current_event();$eid=(int)($event['id']??0);
$zone=new DateTimeZone('Asia/Tehran');
$local=static fn($date,$format='m/d H:i:s')=>$date?(new DateTimeImmutable($date,new DateTimeZone('UTC')))->setTimezone($zone)->format($format):'—';
$statuses=['draft'=>'پیش‌نویس','scheduled'=>'زمان‌بندی‌شده','active'=>'فعال','paused'=>'متوقف','finished'=>'پایان‌یافته'];
$tabs=['event'=>'مسابقه','people'=>'بازیکنان','answers'=>'پاسخ‌ها','missions'=>'معماها','log'=>'گزارش مدیران'];
$tab=isset($tabs[$_GET['tab']??''])?$_GET['tab']:'event';
if($_SERVER['REQUEST_METHOD']==='POST')require __DIR__.'/actions.php';
$notice=$_SESSION['admin_notice']??'';unset($_SESSION['admin_notice']);
$csrf='<input type="hidden" name="_csrf" value="'.h(csrf_token()).'">';
$stats=$row("SELECT COUNT(*) players,COUNT(finished_at) finished,SUM(blocked) blocked FROM participants WHERE event_id=?",[$eid]);
$attempts=$row("SELECT COUNT(*) total,SUM(s.is_correct) correct FROM submissions s JOIN participants p ON p.id=s.participant_id WHERE p.event_id=?",[$eid]);
$q=mb_substr(trim($_GET['q']??''),0,100);
$like="%$q%";
function pager(int $page,bool $more):void{
    echo '<div class="bar">';
    foreach([-1=>'قبلی',1=>'بعدی'] as $step=>$title)if(($step<0&&$page>1)||($step>0&&$more))
        echo '<a class="btn ghost" href="?'.h(http_build_query(['page'=>$page+$step]+$_GET)).'">'.$title.'</a>';
    echo '</div>';
}
$page=max(1,min(100000,(int)($_GET['page']??1)));$offset=($page-1)*30;
?>
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>اتاق فرمان | YALDA.exe</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="stylesheet" href="/assets/css/admin.css"></head>
<body class="control"><main class="wrap">
<nav class="nav"><a class="brand" dir="ltr" href="/">🍉 YALDA.exe</a><div class="bar"><span class="muted"><?=h($admin['username'])?> · <?=h($admin['role'])?></span>
<form method="post"><?=$csrf?><button name="action" value="logout" class="btn ghost">خروج</button></form></div></nav>
<header class="bar split"><div><small class="muted">شب یلدای انجمن · زمان تهران</small><h1>اتاق فرمان مسابقه</h1></div>
<span class="eyebrow"><?=h(['waiting'=>'شمارش معکوس','active'=>'فعال','finished'=>'پایان‌یافته','paused'=>'متوقف','draft'=>'پیش‌نویس'][event_phase($event)])?> · پایان <bdi dir="ltr"><?=fa_digits($local($event['ends_at']??null,'Y/m/d H:i'))?></bdi></span></header>
<section class="stats"><?php foreach(['بازیکن'=>$stats['players'],'خط پایان'=>$stats['finished'],'تلاش'=>$attempts['total'],'پاسخ درست'=>$attempts['correct']] as $title=>$num):?>
<article><small><?=$title?></small><strong><?=fa_digits((int)$num)?></strong></article><?php endforeach?></section>
<nav class="panel-tabs"><?php foreach($tabs as $id=>$name):?><a href="?tab=<?=$id?>" class="<?=$tab===$id?'selected':''?>"><?=$name?></a><?php endforeach?></nav>
<?php if($notice):?><p class="notice" role="status"><?=h($notice)?></p><?php endif?>
<section class="card">
<?php if($tab==='event'&&$event):?>
<div class="bar split"><h2>تنظیمات رویداد</h2><?php if($canEdit):?><form method="post"><?=$csrf?><button class="btn secondary" name="action" value="extend">۱۵ دقیقه تمدید</button></form><?php endif?></div>
<form method="post"><?=$csrf?><fieldset class="settings" <?=$canEdit?'':'disabled'?>>
<label>عنوان<input name="title" maxlength="160" required value="<?=h($event['title'])?>"></label>
<label>وضعیت<select name="status"><?php foreach($statuses as $v=>$label):?><option value="<?=$v?>" <?=$event['status']===$v?'selected':''?>><?=$label?></option><?php endforeach?></select></label>
<?php foreach(['starts_at'=>'شروع','ends_at'=>'پایان'] as $col=>$name):?><label><?=$name?> · تهران<input dir="ltr" type="datetime-local" name="<?=$col?>" required value="<?=$local($event[$col],'Y-m-d\TH:i')?>"></label><?php endforeach?>
<?php foreach(['poster_url'=>'پوستر رسمی مسابقه','post_url'=>'پست تلگرام انجمن'] as $col=>$name):?><label><?=$name?> · اختیاری<input dir="ltr" type="url" name="<?=$col?>" maxlength="1000" placeholder="https://" value="<?=h($event[$col]??'')?>"></label><?php endforeach?>
<label>پست بله<input dir="ltr" type="url" name="bale_url" value="<?=h($event['bale_url']??'')?>"></label>
<label>ترتیب پیام‌ها از قدیم به جدید · <bdi dir="ltr">0 ❄️ / 1 🧣 / 2 🕯️ / 3 📖</bdi><input dir="ltr" name="order" pattern="[0123]{4}" required value="<?=h($event['emoji_order'])?>"></label>
<button name="action" value="event">ذخیرهٔ تغییرات</button></fieldset></form>
<p class="muted">تاریخ میلادی و ساعت تهران را وارد کن و «زمان‌بندی‌شده» را انتخاب کن. تا شروع، شمارش معکوس نمایش داده می‌شود و در ساعت مقرر مسابقه خودکار باز می‌شود. «فعال» هم بازهٔ زمانی را رعایت می‌کند. در پیش‌نویس تاریخ عمومی نیست. توقف زمان پایان را تغییر نمی‌دهد.</p>
<a class="btn secondary" href="/" target="_blank" rel="noopener">دیدن صفحهٔ عمومی ↗</a>
<?php elseif($tab==='people'):?>
<?php if($canEdit):?><form class="bar" method="post"><?=$csrf?><input name="student" dir="ltr" required placeholder="شماره دانشجویی"><button name="action" value="create">ساخت حساب و رمز</button></form><?php endif?>
<div class="bar split"><h2>بازیکنان · <?=fa_digits((int)$stats['blocked'])?> مسدود</h2><a href="/admin/export.php" class="btn secondary">خروجی CSV</a></div>
<form class="bar"><input type="hidden" name="tab" value="people"><input name="q" value="<?=h($q)?>" placeholder="نام، مستعار یا شمارهٔ دانشجویی"><button>جست‌وجو</button></form>
<?php $list=$rows("SELECT p.*,COALESCE(SUM(cp.score_awarded),0) score,COUNT(cp.completed_at) solved,
 (SELECT COUNT(*) FROM hint_usages u WHERE u.participant_id=p.id) hints FROM participants p LEFT JOIN challenge_progress cp ON cp.participant_id=p.id
 WHERE p.event_id=? AND (p.full_name LIKE ? OR p.student_number LIKE ? OR p.nickname LIKE ?) GROUP BY p.id ORDER BY score DESC,p.id LIMIT 31 OFFSET $offset",[$eid,$like,$like,$like]);?>
<div class="scroll"><table class="table"><tr><th>بازیکن</th><th>دانشجویی</th><th>امتیاز</th><th>حل / راهنما</th><th>مدیریت</th></tr>
<?php foreach(array_slice($list,0,30) as $p):?><tr><td><?=h($p['full_name'])?> <small class="muted"><?=h($p['nickname'])?></small> <?=$p['blocked']?'⛔':''?></td><td dir="ltr"><?=h($p['student_number'])?></td>
<td><bdi><?=fa_digits($p['score'])?></bdi></td><td><?=fa_digits($p['solved'])?> / <?=fa_digits($p['hints'])?></td>
<td><details><summary>عملیات</summary><a href="?tab=answers&amp;q=<?=urlencode($p['nickname'])?>">مشاهدهٔ تلاش‌ها</a>
<?php if($canEdit):?><form method="post" class="bar" data-confirm="وضعیت دسترسی این بازیکن تغییر کند؟"><?=$csrf?><input type="hidden" name="pid" value="<?=$p['id']?>"><button name="action" value="<?=$p['blocked']?'unblock':'block'?>"><?=$p['blocked']?'رفع مسدودی':'مسدود کردن'?></button></form>
<?php if($admin['role']==='superadmin'):?><form method="post" data-confirm="کد قبلی از اعتبار می‌افتد. کد ورود جدید صادر شود؟"><?=$csrf?><input type="hidden" name="pid" value="<?=$p['id']?>"><button class="btn secondary" name="action" value="recovery">صدور کد جدید</button></form><?php endif?>
<?php if($p['solved']):?><form method="post" class="bar" data-confirm="این تغییر به امتیاز آخرین معمای حل‌شده اضافه می‌شود. ثبت شود؟"><?=$csrf?><input type="hidden" name="pid" value="<?=$p['id']?>"><input type="number" name="amount" required min="-100" max="100" placeholder="تغییر ±۱۰۰"><input name="reason" required maxlength="180" placeholder="دلیل تغییر"><button name="action" value="score">اصلاح امتیاز</button></form><?php endif;endif?></details></td></tr><?php endforeach?></table></div>
<?php pager($page,count($list)>30);elseif($tab==='answers'):?>
<h2>بررسی پاسخ‌ها</h2>
<?php $filter=$_GET['result']??'';$where=in_array($filter,['0','1'],true)?' AND s.is_correct='.(int)$filter:'';
$list=$rows("SELECT s.*,p.nickname,c.title,g.code FROM submissions s JOIN participants p ON p.id=s.participant_id JOIN challenges c ON c.id=s.challenge_id JOIN challenge_variants v ON v.id=s.variant_id JOIN mission_variant_groups g ON g.id=v.variant_group_id WHERE p.event_id=? AND (p.nickname LIKE ? OR p.student_number LIKE ? OR c.title LIKE ? OR g.code LIKE ?) $where ORDER BY s.id DESC LIMIT 31 OFFSET $offset",[$eid,$like,$like,$like,$like]);?>
<form class="bar"><input type="hidden" name="tab" value="answers"><input name="q" value="<?=h($q)?>" placeholder="بازیکن، معما یا نسخه"><select name="result"><option value="">همه</option><option value="1" <?=$filter==='1'?'selected':''?>>درست</option><option value="0" <?=$filter==='0'?'selected':''?>>غلط</option></select><button>فیلتر</button></form>
<div class="scroll"><table class="table"><tr><th>بازیکن</th><th>معما / نسخه</th><th>پاسخ</th><th>تهران</th><th>نتیجه</th></tr>
<?php foreach(array_slice($list,0,30) as $s):?><tr><td><?=h($s['nickname'])?></td><td><?=h($s['title'])?> · <?=h($s['code'])?></td><td><code dir="ltr"><?=h($s['submitted_answer'])?></code></td><td dir="ltr"><?=$local($s['submitted_at'])?></td><td><?=$s['is_correct']?'<span class="success">درست</span>':'<span class="error">غلط</span>'?>
<?php if(!$s['is_correct']&&$canEdit):?><form method="post" data-confirm="این پاسخ برای همهٔ دریافت‌کنندگان همین نسخه معتبر شود؟ امتیاز پس از ارسال مجدد ثبت می‌شود."><?=$csrf?><input type="hidden" name="sid" value="<?=$s['id']?>"><button class="btn secondary" name="action" value="accept">پذیرش جایگزین</button></form><?php endif?></td></tr><?php endforeach?></table></div>
<?php pager($page,count($list)>30);?>
<h3>کلیدهای جایگزین</h3>
<?php foreach($rows("SELECT a.id,c.title,g.code FROM challenge_variant_answers a JOIN challenge_variants v ON v.id=a.variant_id JOIN challenges c ON c.id=v.challenge_id JOIN missions m ON m.id=c.mission_id JOIN mission_variant_groups g ON g.id=v.variant_group_id WHERE m.event_id=? AND a.id>(SELECT MIN(b.id) FROM challenge_variant_answers b WHERE b.variant_id=a.variant_id)",[$eid]) as $key):?>
<form method="post" class="bar" data-confirm="پذیرش این پاسخ جایگزین لغو شود؟"><?=$csrf?><?=h($key['title'])?> · <?=h($key['code'])?> · #<?=$key['id']?><input type="hidden" name="key" value="<?=$key['id']?>"><?php if($canEdit):?><button name="action" value="remove">لغو پذیرش</button><?php endif?></form><?php endforeach?>
<?php elseif($tab==='missions'):?>
<div class="bar split"><h2>پیشرفت مرحله‌ها</h2><a class="btn secondary" href="/admin/variant-groups.php">مدیریت نسخه‌ها</a></div>
<?php foreach($rows("SELECT m.title,m.sort_order,c.title puzzle,c.points,COUNT(DISTINCT cp.participant_id) done,COUNT(DISTINCT v.id) versions FROM missions m JOIN challenges c ON c.mission_id=m.id LEFT JOIN challenge_variants v ON v.challenge_id=c.id AND v.active=1 LEFT JOIN challenge_progress cp ON cp.challenge_id=c.id AND cp.completed_at IS NOT NULL WHERE m.event_id=? GROUP BY c.id ORDER BY m.sort_order,c.sort_order",[$eid]) as $m):?>
<article class="progress-row"><strong><?=fa_digits($m['sort_order'])?> · <?=h($m['title'].' / '.$m['puzzle'])?></strong><small><?=fa_digits($m['points'])?> امتیاز · <?=fa_digits($m['versions'])?> نسخه · <?=fa_digits($m['done'])?> حل</small><progress max="<?=max(1,$stats['players'])?>" value="<?=$m['done']?>"></progress></article><?php endforeach?>
<?php elseif($tab==='log'):?>
<h2>آخرین عملیات</h2>
<?php foreach($rows('SELECT l.*,a.username FROM audit_logs l LEFT JOIN admins a ON a.id=l.admin_id ORDER BY l.id DESC LIMIT 100') as $log):?><article class="progress-row"><b><?=h(($log['username']??'—').' · '.$log['action'])?></b> <bdi dir="ltr"><?=$local($log['created_at'])?></bdi><div><?=h($log['details']??'')?></div></article><?php endforeach;endif?>
</section></main>
<script>document.querySelectorAll('form[data-confirm]').forEach(form=>form.onsubmit=()=>confirm(form.dataset.confirm));</script>
</body></html>
