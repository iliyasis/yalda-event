<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
define('ROOT',dirname(__DIR__));
// Write as the checkout owner on Linux bind mounts.
if(function_exists('posix_getuid') && posix_getuid()===0 && fileowner(ROOT)>0){
    if(!posix_setgid(filegroup(ROOT)) || !posix_setuid(fileowner(ROOT)))throw new RuntimeException('Cannot switch to checkout owner');
}
require ROOT.'/includes/answer-validator.php';
require ROOT.'/includes/security.php';
umask(0077);
function saveNew(string $name,string $bytes):void {
    $dir=dirname($name);
    if(!is_dir($dir) && !mkdir($dir,0700,true))throw new RuntimeException("Cannot create $dir");
    $file=fopen($name,'xb');
    if(!$file || fwrite($file,$bytes)!==strlen($bytes))throw new RuntimeException("Cannot write $name");
    fclose($file);
}
function sqlValue(mixed $value):string{
    // No dependence on backslash escaping, server charset or SQL mode.
    if($value===null)return 'NULL';
    if(is_int($value))return (string)$value;
    return "CONVERT(X'".bin2hex($value)."' USING utf8mb4)";
}
function gameSql(array $data,bool $host):string{
    $tables=$data['tables'];
    $counts=['events'=>1,'missions'=>7,'challenges'=>12,'mission_variant_groups'=>140,'challenge_variants'=>240];
    if($data['version']!==1 || array_map('count',$tables)!==$counts || count($data['answers'])!==240)
        throw new RuntimeException('Unexpected contest format');
    $event=&$tables['events'][0];
    if($host){
        $event['status']='draft';
        $event['registration_open']=0;
    }else{
        $event['status']='active';
        $event['registration_open']=1;
    }
    $tables['challenge_variant_answers']=[];
    foreach($tables['challenge_variants'] as &$row){
        $payload=json_decode($row['payload_json'],true,512,JSON_THROW_ON_ERROR);
        if(isset($payload['gate'])){
            $payload['gate']=answer_digest($payload['gate'],'case_insensitive');
            $row['payload_json']=json_encode($payload,JSON_THROW_ON_ERROR);
        }
        $id=$row['id'];
        $tables['challenge_variant_answers'][]=[
            'variant_id'=>$id,'answer_digest'=>answer_digest($data['answers'][$id],'case_insensitive')
        ];
    }
    unset($row);
    $sql="SET NAMES utf8mb4;\nSTART TRANSACTION;\n";
    foreach($tables as $table=>$rows){
        foreach($rows as $item){
            $values=array_map('sqlValue',$item);
            if($table==='events'&&!$host){
                $values['starts_at']='UTC_TIMESTAMP()';
                $values['ends_at']='DATE_ADD(UTC_TIMESTAMP(),INTERVAL 30 DAY)';
            }
            $sql.="INSERT INTO `$table` (`".implode('`,`',array_keys($values))."`) VALUES (".implode(',',$values).");\n";
        }
    }
    return $sql."COMMIT;\n";
}
function hostFiles(string $out,string $sql,string $appKey,string $pepper):void{
    $upload="$out/upload";
    $password=bin2hex(random_bytes(16));
    $hash=sqlValue(password_hash($password,PASSWORD_DEFAULT));
    $sql.="INSERT INTO admins(username,password_hash,role) VALUES('admin',$hash,'superadmin');\n";
    saveNew("$out/install.sql",file_get_contents(ROOT.'/database/schema.sql')."\n".$sql);
    saveNew("$out/admin.txt","Username: admin\nPassword: $password\n");
    $local=require ROOT.'/config/local_example.php';
    $local['db']=['dsn'=>'mysql:host=localhost;dbname=YOUR_DATABASE;charset=utf8mb4','user'=>'YOUR_USER','password'=>'YOUR_PASSWORD'];
    $local['app_key']=$appKey;
    $local['answer_pepper']=$pepper;
    saveNew("$upload/config/local.php","<?php\nreturn ".var_export($local,true).";\n");
    foreach(['config/app.php','admin/*.php','includes/*.php','resources/radio/*.pcm',
        'public/.htaccess','public/*.php','public/api/*.php','public/assets/css/*.css',
        'public/assets/js/*.js','public/assets/images/*.svg'] as $pattern){
        foreach(glob(ROOT.'/'.$pattern) as $path){
            $relative=substr($path,strlen(ROOT)+1);
            $target=preg_replace('#^public/#','public_html/',$relative);
            saveNew("$upload/$target",file_get_contents($path));
        }
    }
    // On shared hosts there is usually no Apache Alias for /admin.
    foreach(['index','login','export','variant-groups'] as $page)
        saveNew("$upload/public_html/admin/$page.php","<?php\nrequire dirname(__DIR__,2).'/admin/$page.php';\n");
}

$mode=$argv[1]??'';
if(!in_array($mode,['docker','host'],true)){
    fwrite(STDERR,"Usage: php tools/setup.php docker|host\n");exit(1);
}
$host=$mode==='host';
$out=ROOT.($host?'/dist/host':'/database/generated');
if(file_exists($out)||(!$host&&file_exists(ROOT.'/.env'))){
    fwrite(STDERR,"Existing setup found. Refusing to overwrite files. Use a fresh clone for a new installation.\n");exit(1);
}
$keyPath=ROOT.'/config/game.key';
if(!is_file($keyPath)||!extension_loaded('sodium')||!extension_loaded('mbstring')){
    fwrite(STDERR,"Requires private config/game.key, sodium and mbstring.\n");exit(1);
}
$key=trim(file_get_contents($keyPath));
if(!preg_match('/^[a-f0-9]{64}$/D',$key))throw new RuntimeException('Invalid game.key');
$blob=file_get_contents(ROOT.'/database/game-data.enc');
$n=SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
$plain=sodium_crypto_secretbox_open(substr($blob,$n),substr($blob,0,$n),hex2bin($key));
if($plain===false)throw new RuntimeException('Invalid snapshot or game.key');
$appKey=bin2hex(random_bytes(32));
$pepper=bin2hex(random_bytes(32));
$GLOBALS['app']=['answer_pepper'=>$pepper];
$sql=gameSql(json_decode($plain,true,512,JSON_THROW_ON_ERROR),$host);
if($host){
    hostFiles($out,$sql,$appKey,$pepper);
    echo "Private hosting files: dist/host. Edit upload/config/local.php before upload. See README.\n";
}else{
    $env='YALDA_MYSQL_PASSWORD='.bin2hex(random_bytes(32))."\nYALDA_MYSQL_ROOT_PASSWORD=".bin2hex(random_bytes(32))
        ."\nYALDA_APP_KEY=$appKey\nYALDA_ANSWER_PEPPER=$pepper\n";
    saveNew("$out/game-data.sql",$sql);
    // The MySQL image initializes the volume under its own Unix account.
    chmod($out,0755);
    chmod("$out/game-data.sql",0644);
    saveNew(ROOT.'/.env',$env);
    echo "Ready for a NEW MySQL volume: docker compose up --build -d --wait\n";
}
