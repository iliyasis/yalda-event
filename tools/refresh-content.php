<?php
require dirname(__DIR__).'/includes/bootstrap.php';
if (PHP_SAPI !== 'cli') exit("CLI only\n");
$data = require __DIR__.'/content.php';
$pdo = db();
$event = current_event();
if (!$event) exit("No event found.\n");
if ($event['description']==='YALDA-Organizer / 23:59')exit("Organizer event: legacy content refresh disabled.\n");
$pdo->beginTransaction();
try {
    foreach ($data as $mi=>$mission) {
        $stmt=$pdo->prepare("SELECT id FROM missions WHERE event_id=? AND sort_order=? LIMIT 1");
        $stmt->execute([$event['id'],$mi+1]);$missionId=(int)$stmt->fetchColumn();
        if (!$missionId) continue;
        $stmt=$pdo->prepare("UPDATE missions SET title=?,slug=?,story=?,max_points=? WHERE id=?");
        $stmt->execute([$mission[0],$mission[1],$mission[2],$mission[3],$missionId]);
        $stmt=$pdo->prepare("SELECT id FROM challenges WHERE mission_id=? ORDER BY sort_order");
        $stmt->execute([$missionId]);$challengeIds=$stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach($mission[4] as $ci=>$spec) {
            if (!isset($challengeIds[$ci])) continue;
            $challengeId=(int)$challengeIds[$ci];
            $stmt=$pdo->prepare("UPDATE challenges SET title=?,prompt=?,challenge_type='hunt',answer_type='numeric',normalization_mode='numeric',points=? WHERE id=?");
            $stmt->execute([$spec[0],$spec[1],$spec[3],$challengeId]);
            $stmt=$pdo->prepare("SELECT v.id,g.code AS group_code FROM challenge_variants v JOIN mission_variant_groups g ON g.id=v.variant_group_id WHERE v.challenge_id=? AND g.code IN ('GROUP-A','GROUP-B','GROUP-C')");
            $stmt->execute([$challengeId]);
            foreach($stmt->fetchAll() as $variant) {
                $groupIndex=max(0,min(2,ord(substr($variant['group_code'],-1))-ord('A')));
                $payload=['recipe'=>$spec[2],'edition'=>$groupIndex];
                $pdo->prepare("UPDATE challenge_variants SET payload_json=?,options_json=NULL,hint=? WHERE id=?")
                    ->execute([json_encode($payload),$spec[4],$variant['id']]);
                $pdo->prepare("DELETE FROM challenge_variant_answers WHERE variant_id=?")->execute([$variant['id']]);
            }
        }
    }
    $pdo->commit();
    echo "Default YALDA challenge copy refreshed. Existing player progress was preserved.\n";
} catch(Throwable $e) {
    if($pdo->inTransaction())$pdo->rollBack();
    fwrite(STDERR,$e->getMessage()."\n");
    exit(1);
}
