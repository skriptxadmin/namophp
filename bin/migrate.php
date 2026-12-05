<?php

define('ROOT_DIR', dirname(__DIR__));

require ROOT_DIR . '/vendor/autoload.php';

$dotenv = \Dotenv\Dotenv::createImmutable(ROOT_DIR);
$dotenv->load();

date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'UTC');

$force = in_array('--force', $argv ?? [], true);

try {
    $manager = new \App\Database\MigrationManager($force);

    $report = $manager->run();

    foreach ($report as $message) {
        echo $message . PHP_EOL;
    }

} catch (\Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
