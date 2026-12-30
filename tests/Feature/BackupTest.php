<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use Tests\TestCase;

class BackupTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        // Копируется настоящий файл, поэтому базы в памяти здесь мало.
        $this->folder = sys_get_temp_dir().'/magazin-'.uniqid();
        File::ensureDirectoryExists($this->folder);
        touch($this->folder.'/shop.sqlite');

        $this->app->useStoragePath($this->folder);
        config(['database.connections.sqlite.database' => $this->folder.'/shop.sqlite']);
        DB::purge('sqlite');
        DB::statement('CREATE TABLE notes (text TEXT)');
        DB::table('notes')->insert(['text' => 'Продажа']);
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_copy_has_data_and_only_last_fourteen_days_are_kept(): void
    {
        foreach (range(1, 16) as $day) {
            $this->travelTo("2027-01-{$day} 03:00:00");
            $this->artisan('backup:create')->assertSuccessful();
        }

        $copies = array_map('basename', File::glob($this->folder.'/app/backups/*'));

        $this->assertCount(14, $copies);
        $this->assertSame('2027-01-03.sqlite', $copies[0]);
        $this->assertSame('2027-01-16.sqlite', $copies[13]);

        $copy = new PDO('sqlite:'.$this->folder.'/app/backups/2027-01-16.sqlite');

        $this->assertSame('Продажа', $copy->query('SELECT text FROM notes')->fetchColumn());

        // После копирования база снова доступна для записи.
        $this->assertTrue(DB::table('notes')->insert(['text' => 'Ещё одна']));
    }
}
