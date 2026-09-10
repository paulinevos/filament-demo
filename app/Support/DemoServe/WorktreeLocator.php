<?php

namespace App\Support\DemoServe;

use Symfony\Component\Process\Process;

final readonly class WorktreeLocator
{
    public function __construct(
        private string $repositoryPath,
        private ProcessRunner $processes,
    ) {}

    public function ensureForBranch(string $branch, string $fallbackPath): string
    {
        (new GitignoreFile($this->repositoryPath.'/.gitignore', $this->ignoredDirectory($fallbackPath)))->ensureEntry();

        $registered = $this->registered()->pathForBranch($branch);

        if ($registered !== null) {
            return $registered;
        }

        return $this->createAt($fallbackPath, $branch);
    }

    private function registered(): WorktreeRegistry
    {
        $process = new Process(['git', 'worktree', 'list', '--porcelain'], $this->repositoryPath);
        $process->mustRun();

        return WorktreeRegistry::fromPorcelain($process->getOutput());
    }

    private function createAt(string $path, string $branch): string
    {
        $this->processes->run(['git', 'worktree', 'add', $path, $branch], $this->repositoryPath);

        return $path;
    }

    private function ignoredDirectory(string $path): string
    {
        $relative = ltrim(substr($path, strlen($this->repositoryPath)), '/');

        return '/'.explode('/', $relative)[0];
    }
}
