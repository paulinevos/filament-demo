<?php

use App\Support\DemoServe\WorktreeRegistry;

const PORCELAIN_OUTPUT = <<<'OUTPUT'
worktree /repo
HEAD 8cce9b47333ac80cb1a555095df9f1dcbf606ff3
branch refs/heads/mongo

worktree /repo-sqlite
HEAD e4ce4ec12d8d85af7ca53a1c79e6d8bde279db0b
branch refs/heads/master

worktree /bare-checkout
HEAD abc123

OUTPUT;

test('it finds the worktree checked out on the given branch', function () {
    $registry = WorktreeRegistry::fromPorcelain(PORCELAIN_OUTPUT);

    expect($registry->pathForBranch('master'))->toBe('/repo-sqlite');
});

test('it returns no path when no worktree is on the given branch', function () {
    $registry = WorktreeRegistry::fromPorcelain(PORCELAIN_OUTPUT);

    expect($registry->pathForBranch('main'))->toBeNull();
});

test('it reads detached and bare worktrees as branchless', function () {
    $registry = WorktreeRegistry::fromPorcelain(PORCELAIN_OUTPUT);

    expect($registry->pathForBranch('mongo'))->toBe('/repo');
    expect($registry->pathForBranch('abc123'))->toBeNull();
});
