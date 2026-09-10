<?php

namespace App\Support\DemoServe;

final readonly class DemoDatabase
{
    public function __construct(private ProcessRunner $processes) {}

    public function migrateAndSeed(string $path): void
    {
        $this->createSqliteFileIfMissing($path);

        $this->processes->run([PHP_BINARY, 'artisan', 'migrate', '--force', '--seed'], $path);
    }

    private function createSqliteFileIfMissing(string $path): void
    {
        $database = $path.'/database/database.sqlite';

        if (file_exists($database)) {
            return;
        }

        touch($database);
    }
}
