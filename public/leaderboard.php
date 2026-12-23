<?php require dirname(__DIR__).'/includes/bootstrap.php';
$me=current_player((int)($_SESSION['participant_id']??0))['nickname']??null;?>
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>جدول قهرمان‌ها</title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body><main class="wrap"><nav class="nav"><a class="brand" dir="ltr" href="/">🍉 YALDA.exe</a><a href="/login.php">ورود به بازی</a></nav>
<section class="card"><span class="eyebrow">🏆 تا طلوع</span><h1>جدول قهرمان‌ها</h1>
<p>در تساوی، زمان کمتر برای رسیدن به امتیاز فعلی ملاک است. زمان هر نفر فقط پس از پایان بازی دیده می‌شود.</p>
<div style="overflow:auto"><table class="table" style="white-space:nowrap"><thead><tr><th>رتبه</th><th>نام</th><th>امتیاز</th><th>مرحلهٔ فعلی</th><th>چهار رقم آخر</th><th>زمان پایان</th></tr></thead><tbody></tbody></table></div>
<small id="live" class="muted" role="status"></small></section></main>
<script>
const me=<?=json_encode($me,JSON_HEX_TAG)?>,fa=n=>String(n).replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[d]);
async function refresh(){
 try{
 const {rows}=await (await fetch('/api/get-leaderboard.php')).json();
 const body=document.querySelector('tbody');body.replaceChildren();
 for(const p of rows){
  const tr=body.insertRow(),t=Number(p.duration);
  if(p.nickname===me)tr.style.background='#83542e55';
  const clock=[Math.floor(t/3600),Math.floor(t/60)%60,t%60].map(n=>String(n).padStart(2,'0')).join(':');
  for(const v of [p.place,p.nickname,p.score,p.duration===null?(p.stage??'—'):'پایان بازی ✓',p.suffix,p.duration===null?'—':clock]){
    const b=document.createElement('bdi');b.dir='auto';b.textContent=fa(v);tr.insertCell().append(b);
  }
 }
 document.querySelector('#live').textContent=rows.length?'به‌روزرسانی هر ۱۵ ثانیه':'هنوز کسی بازی را شروع نکرده است.';
 }catch{document.querySelector('#live').textContent='ارتباط برقرار نشد؛ تلاش مجدد تا ۱۵ ثانیه دیگر.'}
}
refresh();setInterval(refresh,15000);
</script></body></html>
