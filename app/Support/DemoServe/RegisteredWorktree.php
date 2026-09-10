<?php

namespace App\Support\DemoServe;

final readonly class RegisteredWorktree
{
    public function __construct(
        public string $path,
        public string $branch = '',
    ) {}

    public function isOnBranch(string $branch): bool
    {
        return $this->branch === 'refs/heads/'.$branch;
    }
}
