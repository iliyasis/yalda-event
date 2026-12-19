<?php
require dirname(__DIR__).'/includes/bootstrap.php';
if (PHP_SAPI!=='cli') exit("CLI only\n");
$user=$argv[1]??''; if(!preg_match('/^[a-zA-Z0-9_.-]{3,80}$/',$user)) exit("Usage: php tools/create-admin.php username\n");
echo "Admin password (min 12 chars): "; system(PHP_OS_FAMILY==='Windows'?'':'stty -echo');
$pass=trim(fgets(STDIN)); system(PHP_OS_FAMILY==='Windows'?'':'stty echo'); echo "\n";
if(strlen($pass)<12) exit("Password too short\n");
$q=db()->prepare("INSERT INTO admins(username,password_hash,role) VALUES(?,?,'superadmin')");
$q->execute([$user,password_hash($pass,PASSWORD_DEFAULT)]); echo "Admin created.\n";
