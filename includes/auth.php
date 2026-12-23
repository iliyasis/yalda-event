<?php
function participant_id(): int {
    if (empty($_SESSION['participant_id'])) json_error('ابتدا وارد حساب شوید.',401);
    $q=db()->prepare("SELECT id,blocked,recovery_hash FROM participants WHERE id=? AND event_id=(SELECT MAX(id) FROM events)");
    $q->execute([$_SESSION['participant_id']]);
    $user=$q->fetch();
    if(!$user||!hash_equals(hash('sha256',$user['recovery_hash']),$_SESSION['auth_stamp']??''))json_error('دوباره وارد حساب شوید.',401);
    if($user['blocked'])json_error('دسترسی این حساب موقتاً بسته شده است.',403);
    return $_SESSION['participant_id']=(int)$user['id'];
}
function admin_id(): int {
    $q=db()->prepare("SELECT id FROM admins WHERE id=? AND active=1");
    $q->execute([$_SESSION['admin_id']??0]);
    if (!$q->fetchColumn()) { unset($_SESSION['admin_id']); header('Location: /admin/login.php'); exit; }
    return (int)$_SESSION['admin_id'];
}
function current_event(): ?array {
    return db()->query("SELECT * FROM events ORDER BY id DESC LIMIT 1")->fetch() ?: null;
}
// A scheduled event opens at its start even if nobody is in the admin panel.
function event_phase(?array $event,?int $now=null):string {
    if(!$event||$event['status']==='draft')return 'draft';
    $now??=time();
    if($event['status']==='finished'||$now>=strtotime($event['ends_at'].' UTC'))return 'finished';
    if($event['status']==='paused')return 'paused';
    if(!in_array($event['status'],['scheduled','active'],true))return 'draft';
    return $now<strtotime($event['starts_at'].' UTC')?'waiting':'active';
}
function public_clock(?array $event):array {
    $now=(int)floor(microtime(true)*1000);
    $phase=event_phase($event,intdiv($now,1000));
    return ['phase'=>$phase,'now'=>$now,'start'=>$phase==='waiting'?strtotime($event['starts_at'].' UTC')*1000:null];
}
function event_playable(): array {
    $e=current_event();
    if (event_phase($e)!=='active') {
        json_error('رویداد در حال حاضر فعال نیست.',403);
    }
    return $e;
}
