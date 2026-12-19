<?php
function leaderboard(): array {
    $event=current_event(); if(!$event)return [];
    $q=db()->prepare("SELECT nickname,finished_at,score,solved,hints,last_progress FROM (
      SELECT p.nickname,p.finished_at,COALESCE(SUM(cp.score_awarded),0) score,
      COUNT(cp.completed_at) solved,p.id,
      (SELECT COUNT(*) FROM hint_usages h WHERE h.participant_id=p.id) hints,
      (SELECT MAX(s.submitted_at) FROM submissions s WHERE s.participant_id=p.id AND s.is_correct=1) last_progress
      FROM participants p LEFT JOIN challenge_progress cp ON cp.participant_id=p.id
      WHERE p.event_id=? GROUP BY p.id) x
       ORDER BY score DESC,solved DESC,(finished_at IS NULL),finished_at,hints ASC,last_progress ASC,id ASC LIMIT 100");
    $q->execute([$event['id']]); return $q->fetchAll();
}
