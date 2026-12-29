<?php
// Update only the seven v2 stories, leaving assignments and progress intact.
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/includes/bootstrap.php';
$sealed=file_get_contents(ROOT.'/database/game-data.enc');
$n=SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
$plain=sodium_crypto_secretbox_open(substr($sealed,$n),substr($sealed,0,$n),hex2bin(trim(file_get_contents(ROOT.'/config/game.key'))));
if($plain===false)throw new RuntimeException('Invalid content key');
$data=json_decode($plain,true,512,JSON_THROW_ON_ERROR);
if($data['version']!==2||count($data['tables']['missions'])!==7)throw new RuntimeException('Expected seven v2 missions');
$eid=current_event()['id'];
db()->beginTransaction();
try{
    foreach($data['tables']['missions'] as $m){
        $existing=one('SELECT id,title,story FROM missions WHERE event_id=? AND slug=? AND sort_order=? FOR UPDATE',[$eid,$m['slug'],$m['sort_order']]);
        if(!$existing||$existing['title']!==$m['title']||count(captions($m['story']))<count(captions($existing['story'])))
            throw new RuntimeException('Incompatible mission or shorter story');
        write_db('UPDATE missions SET story=? WHERE id=?',[$m['story'],$existing['id']]);
    }
    db()->commit();
    echo "Synced 7 stories.\n";
}catch(Throwable $e){db()->rollBack();throw $e;}
