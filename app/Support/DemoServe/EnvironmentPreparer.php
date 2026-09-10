<?php

namespace App\Support\DemoServe;

final readonly class EnvironmentPreparer
{
    public function __construct(
        private string $path,
        private ProcessRunner $processes,
    ) {}

    public function prepare(bool $withMongoDb): void
    {
        $dotenv = new DotenvFile($this->path.'/.env');

        $this->createIfMissing($dotenv);

        if ($withMongoDb) {
            $dotenv->set('ZOO_DB_CONNECTION', 'mongodb');
        }

        $this->generateKeyIfMissing($dotenv);
    }

    private function createIfMissing(DotenvFile $dotenv): void
    {
        if ($dotenv->exists()) {
            return;
        }

        $dotenv->copyFrom($this->path.'/.env.example');
    }

    private function generateKeyIfMissing(DotenvFile $dotenv): void
    {
        if ($dotenv->valueFor('APP_KEY')) {
            return;
        }

        $this->processes->run([PHP_BINARY, 'artisan', 'key:generate'], $this->path);
    }
}
