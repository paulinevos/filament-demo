<?php

namespace App\Support\Database;

use Illuminate\Database\Migrations\Migration;

/**
 * Migrations for zoo domain tables run on the zoo connection, so the migrator
 * makes it the default connection while up()/down() execute.
 */
abstract class ZooMigration extends Migration
{
    public function getConnection(): ?string
    {
        return config('zoo.connection');
    }
}
