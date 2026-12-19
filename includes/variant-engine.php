<?php
function get_or_assign_group(PDO $pdo, int $participant, int $mission): int {
    $q=$pdo->prepare("SELECT variant_group_id FROM mission_progress WHERE participant_id=? AND mission_id=? FOR UPDATE");
    $q->execute([$participant,$mission]); $row=$q->fetch();
    if (!$row) throw new RuntimeException('پیشرفت مرحله یافت نشد.');
    if ($row['variant_group_id']) return (int)$row['variant_group_id'];
    $lock=$pdo->prepare("SELECT id FROM mission_variant_groups WHERE mission_id=? AND active=1 FOR UPDATE");
    $lock->execute([$mission]); $lock->fetchAll();
    $q=$pdo->prepare("SELECT g.id,COUNT(DISTINCT a.participant_id) AS allocations FROM mission_variant_groups g
      JOIN challenges c ON c.mission_id=g.mission_id AND c.active=1
      JOIN challenge_variants v ON v.variant_group_id=g.id AND v.challenge_id=c.id AND v.active=1
      LEFT JOIN variant_group_allocations a ON a.variant_group_id=g.id AND a.mission_id=g.mission_id
      WHERE g.mission_id=? AND g.active=1 GROUP BY g.id
      HAVING COUNT(DISTINCT c.id)=(SELECT COUNT(*) FROM challenges WHERE mission_id=? AND active=1)
      ORDER BY allocations ASC, g.id ASC");
    $q->execute([$mission,$mission]); $group=$q->fetch();
    if (!$group) throw new RuntimeException('برای این مرحله بسته نسخه کامل و فعالی وجود ندارد.');
    $min=(int)$group['allocations']; $ties=[$group];
    foreach($q->fetchAll() as $candidate) { if((int)$candidate['allocations']!==$min)break; $ties[]=$candidate; }
    $id=(int)$ties[random_int(0,count($ties)-1)]['id'];
    $pdo->prepare("UPDATE mission_progress SET variant_group_id=? WHERE participant_id=? AND mission_id=?")->execute([$id,$participant,$mission]);
    $pdo->prepare("INSERT INTO variant_group_allocations(participant_id,mission_id,variant_group_id,assigned_at) VALUES(?,?,?,UTC_TIMESTAMP())")
        ->execute([$participant,$mission,$id]);
    return $id;
}
