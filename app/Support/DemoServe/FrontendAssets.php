<?php

namespace App\Support\DemoServe;

final readonly class FrontendAssets
{
    public function __construct(private ProcessRunner $processes) {}

    public function build(string $path): void
    {
        if (is_dir($path.'/public/build')) {
            return;
        }

        if (! is_dir($path.'/node_modules')) {
            $this->processes->run(['npm', 'install'], $path);
        }

        $this->processes->run(['npm', 'run', 'build'], $path);
    }
}
