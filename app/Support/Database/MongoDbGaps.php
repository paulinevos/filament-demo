<?php

namespace App\Support\Database;

/**
 * Filament features that have no MongoDB code path yet. Used by the resources
 * to leave those features out on MongoDB, because several of them break the
 * whole page instead of failing gracefully:
 *
 * - BelongsToMany pivot values have no storage in the ID-array pivot model
 * - sorting or filtering by an aggregate over a through relation (laravel-mongodb
 *   lookups cover a single hop)
 *
 * Each gap has a tagged test in tests/Feature that documents it.
 */
final class MongoDbGaps
{
    /**
     * Keep the given table columns, summarizers or schema components on SQL
     * only.
     *
     * @template TComponent
     *
     * @param  list<TComponent>  $components
     * @return list<TComponent>
     */
    public static function sqlOnly(array $components): array
    {
        if (ZooModelAlias::usesMongoDb()) {
            return [];
        }

        return $components;
    }

    /**
     * Keep the given components once the driver hooks of
     * filamentphp/filament#20442 route them through the MongoDB builder,
     * and drop them on MongoDB while the hooks are missing.
     *
     * @template TComponent
     *
     * @param  list<TComponent>  $components
     * @return list<TComponent>
     */
    public static function enabledByDriverHooks(array $components): array
    {
        if (self::supportedByDriverHooks()) {
            return $components;
        }

        return [];
    }

    /**
     * True once the installed Filament exposes the driver hooks from
     * filamentphp/filament#20442, which route the affected features through
     * the MongoDB builder instead of SQL.
     */
    public static function filamentHasDriverHooks(): bool
    {
        return function_exists('Filament\Support\is_database_driver_supported');
    }

    /**
     * Features that are fixed by the driver hooks can stay enabled on SQL and
     * on MongoDB once Filament ships the hooks.
     */
    public static function supportedByDriverHooks(): bool
    {
        if (! ZooModelAlias::usesMongoDb()) {
            return true;
        }

        return self::filamentHasDriverHooks();
    }
}
