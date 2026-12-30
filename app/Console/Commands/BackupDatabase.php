<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use RuntimeException;

class BackupDatabase extends Command
{
    // Копия одна на день, поэтому это же число — сколько дней они хранятся.
    private const KEEP_COUNT = 14;

    protected $signature = 'backup:create';

    protected $description = 'Сохраняет копию базы и удаляет старые копии';

    public function handle(): int
    {
        $folder = storage_path('app/backups');
        $path = $folder.'/'.now()->format('Y-m-d').'.sqlite';
        $temporaryPath = $path.'.tmp';

        File::ensureDirectoryExists($folder);

        $this->copyDatabase($temporaryPath);
        $this->checkCopy($temporaryPath);
        File::move($temporaryPath, $path);

        // Старое удаляется, только когда новая копия уже готова.
        $this->deleteOldCopies($folder);

        $this->info('Копия готова: '.basename($path));

        return self::SUCCESS;
    }

    /**
     * Пока файл копируется, запись в базу ждёт: иначе продажа
     * могла бы попасть в копию наполовину.
     */
    private function copyDatabase(string $path): void
    {
        DB::statement('BEGIN IMMEDIATE');

        try {
            if (! File::copy(DB::getDatabaseName(), $path)) {
                throw new RuntimeException('Не получилось скопировать базу. Проверьте место на диске.');
            }
        } finally {
            DB::statement('ROLLBACK');
        }
    }

    private function checkCopy(string $path): void
    {
        $result = (new PDO("sqlite:{$path}"))->query('PRAGMA integrity_check')->fetchColumn();

        if ($result !== 'ok') {
            File::delete($path);

            throw new RuntimeException('Копия повреждена и удалена. Запустите копирование ещё раз.');
        }
    }

    private function deleteOldCopies(string $folder): void
    {
        $copies = collect(File::glob($folder.'/*.sqlite'))->sort()->values();

        File::delete($copies->slice(0, -self::KEEP_COUNT)->all());
    }
}
