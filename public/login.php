<?php
require dirname(__DIR__).'/includes/bootstrap.php';
if(in_array(event_phase(current_event()),['draft','waiting','paused'],true)){header('Location: /');exit;}
$error='';$pid=0;
if(isset($_SESSION['participant_id'])){
    $pid=(int)$_SESSION['participant_id'];
    $u=one('SELECT * FROM participants WHERE id=? AND event_id=(SELECT MAX(id) FROM events) AND blocked=0',[$pid]);
    if(!$u||!hash_equals(hash('sha256',$u['recovery_hash']),$_SESSION['auth_stamp']??'')){
        unset($_SESSION['participant_id']);$pid=0;
    }
}
if($_SERVER['REQUEST_METHOD']==='POST'&&$pid){
    require_csrf();
    try {
        if(isset($_POST['group']))pick_name($pid,$_POST['group']);
        elseif(!empty($_POST['start'])&&$u['chosen']){
            $e=current_event();
            if(!$u['finished_at']&&event_phase($e)!=='active')throw new DomainException('مسابقه هنوز باز نیست یا زمانش تمام شده است.');
            write_db('UPDATE participants SET started_at=COALESCE(started_at,UTC_TIMESTAMP(6)) WHERE id=?',[$pid]);
            header('Location: /game.php');exit;
        }
        header('Location: /login.php');exit;
    }catch(DomainException $ex){$error=$ex->getMessage();}
}
?>
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf" content="<?=h(csrf_token())?>"><title>ورود · شب یلدا</title><link rel="stylesheet" href="/assets/css/style.css?v=local"></head>
<body><main class="wrap"><nav class="nav"><a class="brand" dir="ltr" href="/">🍉 YALDA.exe</a><a href="/">خانه</a></nav>
<div class="auth-shell"><section class="card auth-card">
<span class="eyebrow">انجمن برنامه‌نویسی دانشگاه شهید رجایی</span>
<?php if(!$pid):?>
<h1>ورود به مسابقه</h1><p>شمارهٔ دانشجویی و رمزی را که برگزارکننده برایت فرستاده وارد کن.</p>
<form id="login"><label>شمارهٔ دانشجویی<input name="student_number" dir="ltr" class="field" autocomplete="username" inputmode="numeric" required></label>
<label>رمز ورود<input type="password" dir="ltr" name="recovery_code" class="field" autocomplete="current-password" required></label>
<button>ورود</button><p class="error" role="alert"></p></form>
<?php else:?>
<form method="post"><input type="hidden" name="_csrf" value="<?=h(csrf_token())?>">
<?php if(!$u['chosen']):?>
<h1>امشب با چه نامی بازی می‌کنی؟</h1>
<p>گروه نام را انتخاب کن. نام ایرانی‌ات به قرعه انتخاب می‌شود و تا پایان مسابقه ثابت می‌ماند. زمان بازی هنوز شروع نشده.</p>
<button name="group" value="f">زن</button> <button name="group" value="m">مرد</button>
<?php else:$names=require ROOT.'/includes/names.php';?>
<h1><?=h($u['nickname'])?></h1><p><?=h(($names['m']+$names['f'])[$u['nickname']]??'')?></p>
<a href="https://vajehyab.com/?q=<?=rawurlencode($u['nickname'])?>" target="_blank" rel="noopener noreferrer">جست‌وجوی معنی و پیشینهٔ این نام در واژه‌یاب ↗</a>
<p>در جدول عمومی نام بازی، چهار رقم آخر شمارهٔ دانشجویی و امتیازت دیده می‌شود. زمان فقط پس از پایان بازی نمایش داده می‌شود.</p>
<p>زمان با اولین ورود به بازی شروع می‌شود و هنگام استراحت هم ادامه دارد. هر وقت برگشتی، از همان‌جا ادامه می‌دهی.</p>
<button name="start" value="1"><?=$u['started_at']?'ادامهٔ بازی':'ورود به بازی و شروع زمان'?></button>
<?php endif?></form><button id="leave" class="btn ghost">خروج از حساب</button><p class="error"><?=h($error)?></p>
<?php endif?></section></div></main>
<script>
async function post(path,data={}){
 const r=await fetch('/api/'+path+'.php',{method:'POST',headers:{'X-CSRF-Token':document.querySelector('meta[name=csrf]').content,'Content-Type':'application/json'},body:JSON.stringify(data)});
 const j=await r.json();if(!j.ok)throw Error(j.error);location.replace(j.resume?'/game.php':'/login.php');
}
document.querySelector('#login')?.addEventListener('submit',async e=>{
 e.preventDefault();const form=e.target;form.querySelector('button').disabled=true;
 form.querySelector('button').textContent='در حال ورود…';
 try{await post('login',Object.fromEntries(new FormData(form)))}catch(err){form.querySelector('.error').textContent=err.message;form.querySelector('button').disabled=false;form.querySelector('button').textContent='ورود'}
});
document.querySelector('#leave')?.addEventListener('click',()=>post('logout'));
</script></body></html>
