<?php

namespace App\Support\Database\MongoDb;

use Closure;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use LogicException;
use MongoDB\BSON\ObjectId;
use MongoDB\Laravel\Eloquent\Builder;

/**
 * Prototype of the relationship column sort hook Filament calls for drivers it
 * does not support natively (filamentphp/filament#20442). The aggregate hooks
 * now come from laravel-mongodb itself.
 *
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
final class ZooMongoBuilder extends Builder
{
    /**
     * Prototype of the reorder hook Filament calls for drivers it does not
     * support natively: one bulk write instead of a SQL `case` update. The
     * query is already scoped to the table's filters and the reordered keys.
     *
     * @param  array<int, int|string>  $orderedKeys  Record keys in their new order; the first gets position 1.
     */
    public function reorderRecords(string $keyColumn, string $orderColumn, array $orderedKeys): void
    {
        $positions = array_flip(array_map('strval', $orderedKeys));

        $operations = $this->pluck($keyColumn)
            ->map(fn (mixed $recordKey): array => [
                'updateOne' => [
                    ['_id' => $this->objectIdFor((string) $recordKey)],
                    ['$set' => [$orderColumn => $positions[(string) $recordKey] + 1]],
                ],
            ])
            ->values()
            ->all();

        if ($operations === []) {
            return;
        }

        $this->getModel()->getConnection()->getCollection($this->getModel()->getTable())->bulkWrite($operations);
    }

    public function orderByRelation(string $relation, string $column, string $direction = 'asc'): static
    {
        $alias = $this->lookupChain($relation);
        $field = "__sort_{$alias}";

        $this->pipeline()
            ->addRelationStage(['$addFields' => [$field => ['$first' => '$'.$alias.'.'.RelationLookup::field($column)]]])
            ->sortByRelationField($field, $this->sortDirection($direction))
            ->forgetRelationField($field);

        return $this;
    }

    /**
     * Adds one $lookup per hop of a dot-notated relationship path and returns
     * the alias holding the documents of the last hop.
     *
     * @param  Closure(EloquentBuilder<Model>): mixed|null  $constrainLast
     */
    private function lookupChain(string $relationPath, ?Closure $constrainLast = null): string
    {
        $model = $this->getModel();
        $sourceAlias = null;
        $alias = '';
        $segments = explode('.', $relationPath);

        foreach ($segments as $index => $name) {
            /** @var Relation<Model, Model, mixed> $relation */
            $relation = Relation::noConstraints(fn (): Relation => $model->{$name}());
            $isLast = $index === array_key_last($segments);
            $alias = '__rel_'.implode('_', array_slice($segments, 0, $index + 1));

            $lookup = RelationLookup::for($relation, $alias, $sourceAlias, $isLast ? $constrainLast : null);

            $this->pipeline()
                ->addRelationStage($lookup->stage)
                ->forgetRelationField($alias);

            $model = $relation->getRelated();
            $sourceAlias = $alias;
        }

        return $alias;
    }

    private function pipeline(): ZooMongoQueryBuilder
    {
        $query = $this->getQuery();

        if (! $query instanceof ZooMongoQueryBuilder) {
            throw new LogicException('The relationship hooks need the zoo MongoDB query builder.');
        }

        return $query;
    }

    private function objectIdFor(string $recordKey): ObjectId|string
    {
        return preg_match('/^[a-f0-9]{24}$/i', $recordKey) === 1 ? new ObjectId($recordKey) : $recordKey;
    }

    private function sortDirection(string $direction): int
    {
        return strtolower($direction) === 'desc' ? -1 : 1;
    }
}
