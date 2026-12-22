<?php
// Local XAMPP defaults. Override with environment variables or config.local.php.
return array_replace([
    'host' => getenv('DB_HOST') ?: 'localhost',
    'port' => getenv('DB_PORT') ?: '3306',
    'db' => getenv('DB_NAME') ?: 'circuit_shop',
    'user' => getenv('DB_USER') ?: 'root',
    'password' => getenv('DB_PASSWORD') === false ? '' : getenv('DB_PASSWORD'),
], is_file(__DIR__.'/config.local.php') ? require __DIR__.'/config.local.php' : []);
