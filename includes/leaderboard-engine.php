<?php
function leaderboard():array{
    return db()->query("SELECT nickname,suffix,score,stage,IF(finished_at IS NULL,NULL,FLOOR(elapsed/1000000)) duration,
        RANK() OVER (ORDER BY score DESC,elapsed ASC) place FROM (
        SELECT p.id,p.nickname,RIGHT(p.student_number,4) suffix,COALESCE(SUM(cp.score_awarded),0) score,p.finished_at,
        (SELECT CONCAT(m.sort_order,' · ',m.title) FROM mission_progress mp JOIN missions m ON m.id=mp.mission_id
         WHERE mp.participant_id=p.id AND mp.status IN ('available','in_progress') ORDER BY m.sort_order LIMIT 1) stage,
        TIMESTAMPDIFF(MICROSECOND,p.started_at,COALESCE(p.score_at,p.started_at)) elapsed
        FROM participants p LEFT JOIN challenge_progress cp ON cp.participant_id=p.id
        WHERE p.event_id=(SELECT MAX(id) FROM events) AND p.started_at IS NOT NULL AND p.blocked=0
        GROUP BY p.id,p.nickname,p.student_number,p.started_at,p.score_at,p.finished_at
        ) scores ORDER BY place,nickname")->fetchAll();
}
