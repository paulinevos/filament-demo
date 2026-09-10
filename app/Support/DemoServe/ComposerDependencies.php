<?php

namespace App\Support\DemoServe;

final readonly class ComposerDependencies
{
    public function __construct(private ProcessRunner $processes) {}

    public function install(string $path): void
    {
        if (is_dir($path.'/vendor')) {
            return;
        }

        $this->processes->run(['composer', 'install'], $path);
    }
}
