<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/src/core.php';
$username=$argv[1]??'';
if(!$username){fwrite(STDERR,"Usage: php bin/reset-manager-password.php USERNAME\n");exit(1);}
$u=query('SELECT id FROM users WHERE username=? AND (is_superadmin=1 OR EXISTS(SELECT 1 FROM organization_users WHERE user_id=users.id))',[$username])->fetch();
if(!$u){fwrite(STDERR,"Manager not found\n");exit(1);}
$password=bin2hex(random_bytes(18));
db()->beginTransaction();
try{
 query('UPDATE users SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$u['id']]);
 query('INSERT INTO audit_logs(action,payload_json) VALUES(?,?)',['manager.password.cli_reset',json_encode(['user_id'=>$u['id']])]);
 db()->commit();
}catch(Throwable $e){db()->rollBack();throw $e;}
fwrite(STDOUT,"Temporary password (share securely): ".$password."\n");
