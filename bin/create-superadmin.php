<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
require dirname(__DIR__).'/src/core/init.php';
echo "Username: "; $username=trim((string)fgets(STDIN));
echo "First name: "; $first=trim((string)fgets(STDIN));
echo "Last name: "; $last=trim((string)fgets(STDIN));
echo "Password (input visible; use a private terminal): "; $password=rtrim((string)fgets(STDIN),"\r\n");
if(!preg_match('/^[a-zA-Z0-9_.-]{4,80}$/D',$username) || !$first || !$last || strlen($password)<12) {
    fwrite(STDERR,"Invalid username, names or password shorter than 12 characters.\n"); exit(1);
}
query('INSERT INTO users(username,first_name,last_name,password_hash,is_superadmin) VALUES(?,?,?,?,1)',
    [$username,$first,$last,password_hash($password,PASSWORD_DEFAULT)]);
echo "Superadmin created.\n";
