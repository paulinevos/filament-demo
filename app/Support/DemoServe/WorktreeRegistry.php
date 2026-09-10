<?php

namespace App\Support\DemoServe;

final readonly class WorktreeRegistry
{
    /** @param list<RegisteredWorktree> $worktrees */
    private function __construct(private array $worktrees) {}

    public static function fromPorcelain(string $output): self
    {
        return new self(array_values(array_map(
            self::registeredFromBlock(...),
            array_filter(explode("\n\n", trim($output))),
        )));
    }

    public function pathForBranch(string $branch): ?string
    {
        foreach ($this->worktrees as $worktree) {
            if ($worktree->isOnBranch($branch)) {
                return $worktree->path;
            }
        }

        return null;
    }

    private static function registeredFromBlock(string $block): RegisteredWorktree
    {
        $path = '';
        $branch = '';

        foreach (explode("\n", $block) as $line) {
            if (str_starts_with($line, 'worktree ')) {
                $path = substr($line, strlen('worktree '));

                continue;
            }

            if (str_starts_with($line, 'branch ')) {
                $branch = substr($line, strlen('branch '));
            }
        }

        return new RegisteredWorktree($path, $branch);
    }
}
