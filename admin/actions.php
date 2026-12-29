<?php
if(!defined('ROOT'))exit;
require_csrf();
$action=$_POST['action']??'';
if($action==='logout'){
    unset($_SESSION['admin_id'],$_SESSION['admin_notice']);
    session_regenerate_id(true);
    header('Location: /admin/login.php');exit;
}
if(!$canEdit||!$eid){http_response_code(403);exit('دسترسی ندارید.');}
$dest='event';
$note=''; $message='تغییرات ثبت شد.';
try {
    $db->beginTransaction();
    $row('SELECT id FROM events WHERE id=? FOR UPDATE',[$eid]);
    if($action==='event'){
        $status=$_POST['status']??'';
        $title=trim($_POST['title']??'');
        if(!in_array($status,array_keys($statuses),true)||!$title||mb_strlen($title)>160)throw new DomainException('نام یا وضعیت معتبر نیست.');
        $parse=static function($s)use($zone){
            $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$s,$zone);
            if(!$d || $d->format('Y-m-d\TH:i')!==$s)throw new DomainException('زمان معتبر نیست.');
            return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        };
        $start=$parse($_POST['starts_at']??'');$end=$parse($_POST['ends_at']??'');
        if($start>=$end)throw new DomainException('پایان باید بعد از شروع باشد.');
        $links=[];
        foreach(['poster_url','post_url','bale_url'] as $field){
            $link=trim($_POST[$field]??'');
            if($link!=='' && (strlen($link)>1000 || !filter_var($link,FILTER_VALIDATE_URL) || parse_url($link,PHP_URL_SCHEME)!=='https'))
                throw new DomainException('نشانی سرنخ باید یک لینک معتبر HTTPS باشد.');
            $links[]=$link?:null;
        }
        $order=$_POST['order']??'';
        if(count_chars($order,3)!=='0123'||strlen($order)!==4)throw new DomainException('ترتیب چهار نشانه را بررسی کنید.');
        if($order!==$event['emoji_order']&&one('SELECT id FROM participants WHERE event_id=? AND started_at IS NOT NULL LIMIT 1',[$eid]))throw new DomainException('پس از ورود بازیکن تغییر ترتیب ممکن نیست.');
        write_db('UPDATE events SET title=?,status=?,starts_at=?,ends_at=?,poster_url=?,post_url=?,bale_url=?,emoji_order=? WHERE id=?',[$title,$status,$start,$end,...$links,$order,$eid]);
        $note="$status $start → $end UTC";
    }elseif($action==='create'){
        $dest='people';
        $student=normalize_answer($_POST['student']??'','case_insensitive');
        if(!preg_match('/^\d{5,20}$/D',$student))throw new DomainException('شمارهٔ دانشجویی باید ۵ تا ۲۰ رقم باشد.');
        $code=bin2hex(random_bytes(8));
        write_db("INSERT INTO participants(event_id,student_number,full_name,nickname,recovery_hash) VALUES(?,?,'',?,?)",[$eid,$student,'#'.bin2hex(random_bytes(6)),password_hash($code,PASSWORD_DEFAULT)]);
        $pid=$db->lastInsertId();
        write_db("INSERT INTO mission_progress(participant_id,mission_id,status) SELECT ?,id,IF(sort_order=1,'available','locked') FROM missions WHERE event_id=? AND active=1",[$pid,$eid]);
        $note="player=$pid";
        $message="شمارهٔ دانشجویی: $student · رمز یک‌بارنمایش: $code";
    }elseif($action==='extend'){
        $db->prepare('UPDATE events SET ends_at=DATE_ADD(GREATEST(ends_at,UTC_TIMESTAMP()),INTERVAL 15 MINUTE) WHERE id=?')->execute([$eid]);
        $message='۱۵ دقیقه به مهلت مسابقه اضافه شد.';
    }elseif(in_array($action,['block','unblock','recovery','score'],true)){
        $dest='people';
        $pid=(int)($_POST['pid']??0);
        $person=$row('SELECT nickname FROM participants WHERE id=? AND event_id=? FOR UPDATE',[$pid,$eid]);
        $note="player=$pid ".$person['nickname'];
        if($action==='score'){
            $amount=filter_var($_POST['amount']??'',FILTER_VALIDATE_INT);
            $reason=trim($_POST['reason']??'');
            if(!$amount||abs($amount)>100||!$reason||mb_strlen($reason)>180)throw new DomainException('تغییر غیرصفر تا ۱۰۰ امتیاز و دلیل آن را وارد کنید.');
            $cp=$row('SELECT id FROM challenge_progress WHERE participant_id=? AND completed_at IS NOT NULL ORDER BY completed_at DESC,id DESC LIMIT 1 FOR UPDATE',[$pid]);
            $db->prepare('UPDATE challenge_progress SET score_awarded=score_awarded+? WHERE id=?')->execute([$amount,$cp['id']]);
            $note.=" change=$amount · $reason";
        }elseif($action==='recovery'){
            if($admin['role']!=='superadmin')throw new DomainException('فقط مدیر ارشد اجازهٔ صدور کد دارد.');
            $code=bin2hex(random_bytes(8));
            $db->prepare('UPDATE participants SET recovery_hash=? WHERE id=?')->execute([password_hash($code,PASSWORD_DEFAULT),$pid]);
            $message="کد جدید {$person['nickname']} (فقط همین بار نمایش داده می‌شود): $code";
        }else{
            $db->prepare('UPDATE participants SET blocked=? WHERE id=?')->execute([(int)($action==='block'),$pid]);
        }
    }elseif($action==='accept'){
        $dest='answers';
        $sid=(int)($_POST['sid']??0);
        $s=$row("SELECT s.variant_id,s.submitted_answer,c.normalization_mode FROM submissions s
            JOIN participants p ON p.id=s.participant_id JOIN challenges c ON c.id=s.challenge_id
            WHERE s.id=? AND p.event_id=? AND s.is_correct=0 FOR UPDATE",[$sid,$eid]);
        $normalized=normalize_answer($s['submitted_answer'],$s['normalization_mode']);
        if($normalized===''||$normalized==='#INVALID#')throw new DomainException('قالب پاسخ نامعتبر است.');
        $db->prepare('INSERT INTO challenge_variant_answers(variant_id,answer_digest) VALUES(?,?)')
            ->execute([$s['variant_id'],answer_digest($s['submitted_answer'],$s['normalization_mode'])]);
        $note="submission=$sid variant=".$s['variant_id'];
        $message='پاسخ جایگزین فقط برای همین نسخه پذیرفته شد. بازیکن باید پاسخ را دوباره بفرستد.';
    }elseif($action==='remove'){
        $dest='answers';
        $id=(int)($_POST['key']??0);
        $key=$row('SELECT a.variant_id FROM challenge_variant_answers a JOIN challenge_variants v ON a.variant_id=v.id JOIN challenges c ON c.id=v.challenge_id JOIN missions m ON m.id=c.mission_id WHERE a.id=? AND m.event_id=? FOR UPDATE',[$id,$eid]);
        $first=$row('SELECT MIN(id) first_id FROM challenge_variant_answers WHERE variant_id=?',[$key['variant_id']]);
        if($id<=(int)$first['first_id'])throw new DomainException('حذف کلید اصلی مجاز نیست.');
        $db->prepare('DELETE FROM challenge_variant_answers WHERE id=?')->execute([$id]);
        $note="key=$id variant=".$key['variant_id'];
    }else throw new DomainException('عملیات نامعتبر است.');
    $db->prepare('INSERT INTO audit_logs(admin_id,action,details,ip_address,created_at) VALUES(?,?,?,?,UTC_TIMESTAMP())')
        ->execute([$aid,$action,"event=$eid $note",$_SERVER['REMOTE_ADDR']??'']);
    $db->commit();
}catch(Throwable $e){
    if($db->inTransaction())$db->rollBack();
    $message=$e instanceof DomainException?$e->getMessage():'تغییر ثبت نشد. ممکن است درخواست تکراری باشد.';
}
$_SESSION['admin_notice']=$message;
header('Location: /admin/?tab='.$dest);exit;
