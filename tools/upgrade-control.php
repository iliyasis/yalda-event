<?php
if(PHP_SAPI!=='cli')exit;
require_once dirname(__DIR__).'/includes/bootstrap.php';
$db=db();
if(!$db->query("SHOW COLUMNS FROM participants LIKE 'blocked'")->fetch())
    $db->exec('ALTER TABLE participants ADD blocked TINYINT(1) NOT NULL DEFAULT 0');
foreach(['poster_url','post_url'] as $column){
    if(!$db->query("SHOW COLUMNS FROM events LIKE '$column'")->fetch())
        $db->exec("ALTER TABLE events ADD $column VARCHAR(1000) NULL");
}
$db->exec("CREATE TABLE IF NOT EXISTS trail_unlocks(
 participant_id BIGINT UNSIGNED NOT NULL,variant_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(participant_id,variant_id),
 FOREIGN KEY(participant_id) REFERENCES participants(id) ON DELETE CASCADE,
 FOREIGN KEY(variant_id) REFERENCES challenge_variants(id) ON DELETE CASCADE) ENGINE=InnoDB");
