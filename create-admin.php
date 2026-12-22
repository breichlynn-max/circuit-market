<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/app.php';
try {
    echo "Admin username: "; $user=trim((string)fgets(STDIN));
    echo "New password (at least 12 characters; input is visible): "; $pass=rtrim((string)fgets(STDIN),"\r\n");
    if (!preg_match('/^[A-Za-z0-9_.-]{3,80}$/',$user) || strlen($pass)<12 || strlen($pass)>72) throw new RuntimeException('Use a 3–80 character username and a 12–72 character password.');
    $s=db()->prepare('INSERT INTO admins(username,password_hash) VALUES (?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash)');
    $s->execute([$user,password_hash($pass,PASSWORD_DEFAULT)]); echo "Admin account ready.\n";
} catch(Throwable $ex) { fwrite(STDERR,"Could not create admin. Check database setup and username/password.\n"); exit(1); }
