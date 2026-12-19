<?php
declare(strict_types=1);
$path = __DIR__ . '/local.php';
$example = is_file(__DIR__ . '/local.example.php') ? __DIR__ . '/local.example.php' : __DIR__ . '/local_example.php';
if (!is_file($path) && !is_file($example)) {
    http_response_code(500);
    exit('پیکربندی نصب نشده است. config/local.example.php را به local.php کپی کنید.');
}
$config = require (is_file($path) ? $path : $example);
$config['db']['dsn'] = getenv('YALDA_DB_DSN') ?: $config['db']['dsn'];
$config['db']['user'] = getenv('YALDA_DB_USER') ?: $config['db']['user'];
$config['db']['password'] = getenv('YALDA_DB_PASSWORD') ?: $config['db']['password'];
$config['app_key'] = getenv('YALDA_APP_KEY') ?: $config['app_key'];
$config['answer_pepper'] = getenv('YALDA_ANSWER_PEPPER') ?: $config['answer_pepper'];
if (strlen((string)($config['app_key'] ?? '')) < 32 || strlen((string)($config['answer_pepper'] ?? '')) < 32) {
    http_response_code(500);
    exit('کلیدهای محرمانه باید حداقل ۳۲ نویسه باشند.');
}
return $config;
