<?php

namespace App\Support\DemoServe;

use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\Process;

final class ServerPool
{
    /** @var list<PooledServer> */
    private array $servers = [];

    public function __construct(private readonly OutputInterface $output) {}

    /**
     * @param  list<string>  $command
     */
    public function add(string $label, array $command, string $directory): void
    {
        $this->servers[] = new PooledServer($label, new Process($command, $directory));
    }

    public function run(): void
    {
        $this->startAll();
        $this->installSignalHandling();

        try {
            $this->streamUntilFinished();
        } finally {
            $this->stopAll();
        }
    }

    private function startAll(): void
    {
        foreach ($this->servers as $server) {
            $server->process->start();
        }
    }

    private function streamUntilFinished(): void
    {
        while ($this->anyRunning()) {
            foreach ($this->servers as $server) {
                $server->streamTo($this->output);
            }

            usleep(100_000);
        }

        foreach ($this->servers as $server) {
            $server->streamTo($this->output);
        }
    }

    private function anyRunning(): bool
    {
        foreach ($this->servers as $server) {
            if ($server->process->isRunning()) {
                return true;
            }
        }

        return false;
    }

    private function installSignalHandling(): void
    {
        if (! function_exists('pcntl_signal')) {
            return;
        }

        pcntl_async_signals(true);

        $stop = function (): void {
            $this->stopAll();
            exit(0);
        };

        pcntl_signal(SIGINT, $stop);
        pcntl_signal(SIGTERM, $stop);
    }

    private function stopAll(): void
    {
        foreach ($this->servers as $server) {
            $server->stop();
        }
    }
}
