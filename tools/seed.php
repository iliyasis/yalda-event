<?php
require dirname(__DIR__).'/includes/bootstrap.php';
if (PHP_SAPI !== 'cli') exit("CLI only\n");
$data = require __DIR__.'/content.php';

$pdo = db();
$pdo->beginTransaction();
try {
    $pdo->exec("INSERT INTO events(title,description,starts_at,ends_at,timezone,status,registration_open) VALUES('YALDA.exe','یک شب، هفت مأموریت، یک طلوع!','2026-12-21 18:30:00','2026-12-21 22:30:00','Asia/Tehran','draft',1)");
    $eventId = (int)$pdo->lastInsertId();
    foreach ($data as $mi => $mission) {
        $stmt = $pdo->prepare("INSERT INTO missions(event_id,title,slug,story,sort_order,max_points) VALUES(?,?,?,?,?,?)");
        $stmt->execute([$eventId,$mission[0],$mission[1],$mission[2],$mi+1,$mission[3]]);
        $missionId = (int)$pdo->lastInsertId();
        $challengeIds = [];
        foreach ($mission[4] as $ci => $spec) {
            $stmt = $pdo->prepare("INSERT INTO challenges(mission_id,code,title,prompt,challenge_type,answer_type,normalization_mode,points,sort_order) VALUES(?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$missionId,sprintf('M%02d-C%02d',$mi+1,$ci+1),$spec[0],$spec[1],'hunt','numeric','numeric',$spec[3],$ci+1]);
            $challengeIds[] = (int)$pdo->lastInsertId();
        }

        for ($groupIndex=0; $groupIndex<3; $groupIndex++) {
            $groupCode = 'GROUP-'.chr(65+$groupIndex);
            $stmt = $pdo->prepare("INSERT INTO mission_variant_groups(mission_id,code,description) VALUES(?,?,?)");
            $stmt->execute([$missionId,$groupCode,'بسته نسخه '.chr(65+$groupIndex)]);
            $groupId = (int)$pdo->lastInsertId();
            foreach ($mission[4] as $ci => $spec) {
                $payload = ['recipe'=>$spec[2],'edition'=>$groupIndex];
                $stmt = $pdo->prepare("INSERT INTO challenge_variants(challenge_id,variant_group_id,code,payload_json,hint) VALUES(?,?,?,?,?)");
                $stmt->execute([$challengeIds[$ci],$groupId,$groupCode.'-C'.($ci+1),json_encode($payload),$spec[4]]);
            }
        }
    }
    $pdo->commit();
    echo "Seed complete. Event remains draft; review event dates and activate in admin.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR,$e->getMessage()."\n");
    exit(1);
}
