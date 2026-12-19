<?php
require dirname(__DIR__).'/includes/bootstrap.php';
if($_SERVER['REQUEST_METHOD']==='POST'){require_csrf();rate_limit('admin_login',8,300);$u=trim($_POST['username']??'');$q=db()->prepare("SELECT * FROM admins WHERE username=? AND active=1");$q->execute([$u]);$a=$q->fetch();if($a&&password_verify($_POST['password']??'',$a['password_hash'])){session_regenerate_id(true);$_SESSION['admin_id']=(int)$a['id'];db()->prepare("UPDATE admins SET last_login_at=UTC_TIMESTAMP() WHERE id=?")->execute([$a['id']]);header('Location: /admin/');exit;}$error='نام کاربری یا رمز عبور نادرست است.';}
?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ورود به اتاق فرمان</title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body><main class="wrap"><nav class="nav"><a href="/" class="brand" dir="ltr">🍉 YALDA.exe</a><a href="/">بازگشت به سایت</a></nav>
<div class="auth-shell"><section class="card auth-card"><span class="eyebrow">مدیریت مسابقه</span><h1>ورود به اتاق فرمان</h1>
<?php if(!empty($error)):?><p class="error" role="alert"><?=h($error)?></p><?php endif?>
<form method="post"><input type="hidden" name="_csrf" value="<?=h(csrf_token())?>">
<label>نام کاربری<input dir="ltr" class="field" autocomplete="username" name="username" required></label>
<label>رمز عبور<input dir="ltr" class="field" autocomplete="current-password" name="password" type="password" required></label>
<button>ورود به پنل ←</button></form></section></div></main></body></html>
