<?php
function participant_id(): int {
    if (empty($_SESSION['participant_id'])) json_error('ابتدا وارد حساب شوید.',401);
    $q=db()->prepare("SELECT p.id,p.blocked FROM participants oldp JOIN participants p
        ON p.student_number=oldp.student_number AND p.recovery_hash=oldp.recovery_hash
        WHERE oldp.id=? AND p.event_id=(SELECT MAX(id) FROM events)");
    $q->execute([$_SESSION['participant_id']]);
    $user=$q->fetch();
    if(!$user)json_error('دوباره وارد حساب شوید.',401);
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
function event_playable(): array {
    $e=current_event();
    if (!$e || $e['status']!=='active' || strtotime($e['starts_at'].' UTC')>time() || strtotime($e['ends_at'].' UTC')<=time()) {
        json_error('رویداد در حال حاضر فعال نیست.',403);
    }
    return $e;
}
