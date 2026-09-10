<?php

namespace App\Support\DemoServe;

use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\Process;

final readonly class ProcessRunner
{
    public function __construct(private OutputInterface $output) {}

    /**
     * @param  list<string>  $command
     */
    public function run(array $command, string $directory): void
    {
        $process = new Process($command, $directory);
        $process->setTimeout(null);
        $process->run(fn (string $type, string $buffer) => $this->output->write($buffer));

        if (! $process->isSuccessful()) {
            throw new RuntimeException(sprintf('Command failed: %s%s', implode(' ', $command), $this->outputTail($process)));
        }
    }

    private function outputTail(Process $process): string
    {
        $tail = mb_substr(trim($process->getErrorOutput().$process->getOutput()), -500);

        return $tail === '' ? '' : PHP_EOL.$tail;
    }
}
