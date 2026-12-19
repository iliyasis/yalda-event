<?php
require dirname(__DIR__,2).'/includes/bootstrap.php';$pid=participant_id();
$q=db()->prepare("SELECT m.id,m.title,m.slug,m.sort_order,mp.status,mp.completed_at FROM mission_progress mp JOIN missions m ON m.id=mp.mission_id WHERE mp.participant_id=? ORDER BY m.sort_order");$q->execute([$pid]);
json_out(['ok'=>true,'participant'=>participant_snapshot($pid),'missions'=>$q->fetchAll(),'csrf'=>csrf_token()]);
