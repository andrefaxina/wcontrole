<?php
// Bootstrap legado — substituído por src/index.php + Composer autoloader.
if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
    \App\Config\Config::load(__DIR__ . '/../..');
}
