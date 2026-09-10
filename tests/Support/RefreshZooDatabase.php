<?php

namespace Tests\Support;

use App\Support\Database\ZooModelAlias;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Connection;

/**
 * RefreshDatabase for a split domain: SQLite keeps its per-test transaction,
 * while the MongoDB zoo collections are dropped before the one-off migration
 * run (MongoDB refuses to create an existing collection) and emptied before
 * every test, because MongoDB is outside the transaction.
 */
trait RefreshZooDatabase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (! ZooModelAlias::usesMongoDb()) {
            return;
        }

        if (RefreshDatabaseState::$migrated) {
            return;
        }

        Schema::connection($this->zooConnectionName())->dropAllTables();
    }

    protected function afterRefreshingDatabase(): void
    {
        if (! ZooModelAlias::usesMongoDb()) {
            return;
        }

        $connection = DB::connection($this->zooConnectionName());

        if (! $connection instanceof Connection) {
            return;
        }

        foreach ($connection->getDatabase()->listCollectionNames() as $collectionName) {
            $connection->getCollection($collectionName)->deleteMany([]);
        }
    }

    private function zooConnectionName(): string
    {
        return (string) config('zoo.connection');
    }
}
