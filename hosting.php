<?php

/**
 * Готовит систему к работе на хостинге: ключ, база и суперадмин.
 *
 * Запускать после первой загрузки и после каждого обновления.
 * Повторный запуск безопасен: данные и ключ остаются на месте.
 */

if (PHP_SAPI !== 'cli') {
    exit('Запускайте этот файл через планировщик задач хостинга.');
}

chdir(__DIR__);

foreach (['storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'] as $folder) {
    if (! is_dir($folder)) {
        mkdir($folder, 0755, true);
    }
}

$databasePath = 'database/database.sqlite';

if (! file_exists($databasePath)) {
    touch($databasePath);
}

$commands = ['package:discover', 'migrate --force', 'admin:create', 'route:cache', 'view:clear'];

if (! preg_match('/^APP_KEY=.+$/m', file_get_contents('.env'))) {
    array_unshift($commands, 'key:generate --force');
}

foreach ($commands as $command) {
    passthru(escapeshellarg(PHP_BINARY).' artisan '.$command.' 2>&1', $code);

    if ($code !== 0) {
        echo "Ошибка в команде «{$command}»\n";
        exit($code);
    }
}

echo "Готово\n";
