<?php

namespace App\Console\Commands;

use App\Support\DemoServe\ComposerDependencies;
use App\Support\DemoServe\DemoDatabase;
use App\Support\DemoServe\EnvironmentPreparer;
use App\Support\DemoServe\FrontendAssets;
use App\Support\DemoServe\MongodLauncher;
use App\Support\DemoServe\ProcessRunner;
use App\Support\DemoServe\ServerPool;
use App\Support\DemoServe\WorktreeLocator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:serve
    {--sqlite-port=8000 : Port for the SQLite demo}
    {--mongo-port=8001 : Port for the MongoDB demo}')]
#[Description('Run the SQLite and MongoDB zoo demos side by side')]
class DemoServeCommand extends Command
{
    private const string SQLITE_BRANCH = 'master';

    private const string SQLITE_WORKTREE = 'worktrees/sqlite';

    private const string SQLITE_LABEL = 'sqlite';

    private const string MONGO_LABEL = 'mongodb';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $processes = new ProcessRunner($this->output);
        $sqlitePath = $this->ensureSqliteWorktree($processes);
        $mongoPath = base_path();

        (new MongodLauncher($mongoPath, $processes))->ensureRunning();

        $this->prepareSide(self::MONGO_LABEL, $mongoPath, $processes, withMongoDb: true);
        $this->prepareSide(self::SQLITE_LABEL, $sqlitePath, $processes, withMongoDb: false);

        return $this->serve($sqlitePath, $mongoPath);
    }

    private function ensureSqliteWorktree(ProcessRunner $processes): string
    {
        return (new WorktreeLocator(base_path(), $processes))
            ->ensureForBranch(self::SQLITE_BRANCH, base_path(self::SQLITE_WORKTREE));
    }

    private function prepareSide(string $label, string $path, ProcessRunner $processes, bool $withMongoDb): void
    {
        $this->info(sprintf('Preparing the %s demo in %s...', $label, $path));

        (new ComposerDependencies($processes))->install($path);
        (new EnvironmentPreparer($path, $processes))->prepare($withMongoDb);
        (new DemoDatabase($processes))->migrateAndSeed($path);
        (new FrontendAssets($processes))->build($path);
    }

    private function serve(string $sqlitePath, string $mongoPath): int
    {
        $sqlitePort = (int) $this->option('sqlite-port');
        $mongoPort = (int) $this->option('mongo-port');

        $this->reportEndpoint(self::SQLITE_LABEL, $sqlitePort);
        $this->reportEndpoint(self::MONGO_LABEL, $mongoPort);
        $this->info('Press Ctrl+C to stop both servers.');

        $pool = new ServerPool($this->output);
        $pool->add(self::SQLITE_LABEL, [PHP_BINARY, 'artisan', 'serve', '--port='.$sqlitePort], $sqlitePath);
        $pool->add(self::MONGO_LABEL, [PHP_BINARY, 'artisan', 'serve', '--port='.$mongoPort], $mongoPath);
        $pool->run();

        return self::SUCCESS;
    }

    private function reportEndpoint(string $label, int $port): void
    {
        $this->info(sprintf('%s demo: http://127.0.0.1:%d', $label, $port));
    }
}
