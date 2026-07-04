<?php
// Bootstrap legado — substituído por src/index.php + Composer autoloader.
// Mantido apenas para evitar erros caso algum arquivo externo ainda o inclua.
if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
    \App\Config\Config::load(__DIR__ . '/../..');
}
