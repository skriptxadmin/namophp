<?php

define('ROOT_DIR', dirname(__DIR__));

require ROOT_DIR . '/vendor/autoload.php';

$dotenv = \Dotenv\Dotenv::createImmutable(ROOT_DIR);
$dotenv->load();

date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'UTC');

$force = in_array('--force', $argv ?? [], true);

try {
    $seeder = new \App\Database\SeederManager();
    $report = $seeder->run();
    foreach ($report as $message) {
        echo $message . PHP_EOL;
    }
} catch (\Throwable $e) {
    fwrite(STDERR, 'Seeder failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
