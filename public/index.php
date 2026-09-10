<?php

define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/vendor/autoload.php';

// Load .env
$dotenv = Dotenv\Dotenv::createImmutable(ROOT_PATH);
$dotenv->safeLoad();

// One clock for the whole app (PHP and MySQL are aligned in Core\Database)
date_default_timezone_set($_ENV['APP_TZ'] ?? 'Europe/Bucharest');

// Bootstrap application
$app = new App\Core\App();
$app->run();
