<?php

namespace App\Support\DemoServe;

use RuntimeException;

final readonly class MongodLauncher
{
    private const string HOST = '127.0.0.1';

    private const int PORT = 27017;

    public function __construct(
        private string $repositoryPath,
        private ProcessRunner $processes,
    ) {}

    public function ensureRunning(): void
    {
        if ($this->isListening()) {
            return;
        }

        $this->start();
    }

    private function isListening(): bool
    {
        $socket = @fsockopen(self::HOST, self::PORT, timeout: 1.0);

        if ($socket === false) {
            return false;
        }

        fclose($socket);

        return true;
    }

    private function start(): void
    {
        @mkdir($this->repositoryPath.'/storage/mongodb', recursive: true);

        $this->processes->run([
            'mongod',
            '--dbpath', $this->repositoryPath.'/storage/mongodb',
            '--port', (string) self::PORT,
            '--bind_ip', self::HOST,
            '--fork',
            '--logpath', $this->repositoryPath.'/storage/logs/mongod.log',
        ], $this->repositoryPath);

        $this->waitUntilListening();
    }

    private function waitUntilListening(): void
    {
        foreach (range(1, 50) as $attempt) {
            if ($this->isListening()) {
                return;
            }

            usleep(100_000);
        }

        throw new RuntimeException('mongod did not accept connections on '.self::HOST.':'.self::PORT.'.');
    }
}
