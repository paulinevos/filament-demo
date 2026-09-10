<?php

namespace App\Models;

use App\Support\Database\MongoDb\ZooMongoBuilder;
use App\Support\Database\MongoDb\ZooMongoQueryBuilder;
use App\Support\Database\ZooModelAlias;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Query\Builder;
use LogicException;
use MongoDB\Laravel\Eloquent\Model as MongoDbModel;
use MongoDB\Laravel\Relations\EmbedsMany;

/**
 * Base class of every zoo domain model.
 *
 * The parent is an alias resolved by App\Support\Database\ZooModelAlias to
 * either Illuminate's Model or MongoDB's Model, depending on the connection
 * configured in config/zoo.php. See stubs/ZooEloquentModel.stub.php for the
 * static-analysis view of the alias.
 *
 * On MongoDB the model swaps in the prototype builders and relationship that
 * implement Filament's driver hooks (filamentphp/filament#20442).
 */
abstract class ZooModel extends ZooEloquentModel
{
    public function getConnectionName(): ?string
    {
        return config('zoo.connection');
    }

    /**
     * @param  Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder<*>
     */
    public function newEloquentBuilder($query)
    {
        if ($query instanceof ZooMongoQueryBuilder) {
            return new ZooMongoBuilder($query);
        }

        return parent::newEloquentBuilder($query);
    }

    /**
     * @return Builder
     */
    protected function newBaseQueryBuilder()
    {
        if (! ZooModelAlias::usesMongoDb()) {
            return parent::newBaseQueryBuilder();
        }

        $connection = $this->getConnection();

        return new ZooMongoQueryBuilder($connection, $connection->getQueryGrammar(), $connection->getPostProcessor());
    }

    /**
     * Embedded relations only exist on MongoDB, where the alias resolves the
     * parent class to MongoDB's Model.
     *
     * @template TRelatedModel of EloquentModel
     *
     * @param  class-string<TRelatedModel>  $related
     * @return EmbedsMany<TRelatedModel, MongoDbModel, Collection<int, TRelatedModel>>
     */
    protected function embedsManyOnMongoDb(string $related, string $relation): EmbedsMany
    {
        return self::mongoDbModel($this)->embedsMany($related, relation: $relation);
    }

    private static function mongoDbModel(EloquentModel $model): MongoDbModel
    {
        if ($model instanceof MongoDbModel) {
            return $model;
        }

        throw new LogicException('Embedded relations only exist when the zoo runs on MongoDB.');
    }

    /**
     * SQL stores structured attributes in JSON columns that need an `array`
     * cast. MongoDB stores them as native embedded documents, where the same
     * cast would serialise them to a JSON string and break dot-path queries.
     *
     * @param  array<string, string>  $casts
     * @return array<string, string>
     */
    protected function jsonColumnCasts(array $casts): array
    {
        if (ZooModelAlias::usesMongoDb()) {
            return [];
        }

        return $casts;
    }
}
