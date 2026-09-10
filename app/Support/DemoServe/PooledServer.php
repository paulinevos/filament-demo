<?php

namespace App\Support\DemoServe;

use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\Process;

final class PooledServer
{
    private int $standardEmitted = 0;

    private int $errorEmitted = 0;

    public function __construct(
        public readonly string $label,
        public readonly Process $process,
    ) {}

    public function streamTo(OutputInterface $output): void
    {
        $this->stream($output, $this->process->getOutput(), $this->standardEmitted, '');
        $this->stream($output, $this->process->getErrorOutput(), $this->errorEmitted, '!');
    }

    public function stop(): void
    {
        if (! $this->process->isRunning()) {
            return;
        }

        $this->process->stop(3);
    }

    private function stream(OutputInterface $output, string $produced, int &$emitted, string $marker): void
    {
        $fresh = substr($produced, $emitted);

        if ($fresh === '') {
            return;
        }

        $lines = explode("\n", $fresh);
        $emitted += strlen($fresh) - strlen((string) array_pop($lines));

        foreach ($lines as $line) {
            $output->writeln(sprintf('<comment>[%s%s]</> %s', $this->label, $marker, $line));
        }
    }
}
