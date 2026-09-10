<?php

namespace App\Support\Database;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use MongoDB\Laravel\Eloquent\Model as MongoDbModel;

/**
 * Resolves the parent class of the zoo domain models at runtime.
 *
 * A MongoDB model must extend MongoDB\Laravel\Eloquent\Model, while a SQL
 * model must not. PHP cannot pick a parent class conditionally, so the models
 * extend the alias App\Models\ZooEloquentModel, which this autoloader binds
 * to the right Eloquent base class the first time it is requested.
 */
final class ZooModelAlias
{
    public const string ALIAS = 'App\Models\ZooEloquentModel';

    public const string MONGODB_DRIVER = 'mongodb';

    public static function register(): void
    {
        spl_autoload_register(static function (string $class): void {
            if ($class !== self::ALIAS) {
                return;
            }

            class_alias(self::baseClass(), self::ALIAS);
        }, prepend: true);
    }

    public static function usesMongoDb(): bool
    {
        $connection = (string) config('zoo.connection');

        return config("database.connections.{$connection}.driver") === self::MONGODB_DRIVER;
    }

    /**
     * @return class-string<EloquentModel>
     */
    private static function baseClass(): string
    {
        if (self::usesMongoDb()) {
            return MongoDbModel::class;
        }

        return EloquentModel::class;
    }
}
