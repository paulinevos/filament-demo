<?php

namespace App\Support\Database\MongoDb;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use LogicException;
use MongoDB\Laravel\Query\Builder as MongoQueryBuilder;

/**
 * One $lookup stage for one Eloquent relationship hop.
 *
 * Keys are compared as strings on both sides because laravel-mongodb stores
 * the parent's _id as an ObjectId while foreign keys written through Eloquent
 * arrive as 24-character strings.
 */
final class RelationLookup
{
    /**
     * @param  array<string, mixed>  $stage
     */
    private function __construct(
        public readonly string $alias,
        public readonly array $stage,
    ) {}

    /**
     * @param  Relation<Model, Model, mixed>  $relation
     * @param  Closure(Builder<Model>): mixed|null  $constrainRelated
     */
    public static function for(Relation $relation, string $alias, ?string $sourceAlias, ?Closure $constrainRelated = null): self
    {
        $pipeline = [['$match' => ['$expr' => self::joinExpression($relation)]]];

        foreach (self::relatedConstraints($relation, $constrainRelated) as $match) {
            $pipeline[] = ['$match' => $match];
        }

        return new self($alias, [
            '$lookup' => [
                'from' => $relation->getRelated()->getTable(),
                'let' => ['local' => self::localValue($relation, $sourceAlias)],
                'pipeline' => $pipeline,
                'as' => $alias,
            ],
        ]);
    }

    /**
     * @param  Relation<Model, Model, mixed>  $relation
     * @return array<string, mixed>
     */
    private static function joinExpression(Relation $relation): array
    {
        return match (true) {
            $relation instanceof BelongsTo => ['$eq' => [self::asString(self::field($relation->getOwnerKeyName())), ['$toString' => '$$local']]],
            $relation instanceof HasOneOrMany => ['$eq' => [self::asString(self::field($relation->getForeignKeyName())), ['$toString' => '$$local']]],
            $relation instanceof BelongsToMany => ['$in' => [
                self::asString(self::field($relation->getRelatedKeyName())),
                ['$map' => ['input' => ['$ifNull' => ['$$local', []]], 'in' => ['$toString' => '$$this']]],
            ]],
            default => throw new LogicException(sprintf('Relationship type [%s] is not supported by the MongoDB lookup.', $relation::class)),
        };
    }

    /**
     * The parent-side value handed to the lookup: a plain field on the root
     * document, or the first value inside the previous hop's lookup array.
     *
     * @param  Relation<Model, Model, mixed>  $relation
     * @return string|array<string, mixed>
     */
    private static function localValue(Relation $relation, ?string $sourceAlias): string|array
    {
        $field = match (true) {
            $relation instanceof BelongsTo => self::field($relation->getForeignKeyName()),
            $relation instanceof HasOneOrMany => self::field($relation->getLocalKeyName()),
            $relation instanceof BelongsToMany => self::field($relation->getRelatedPivotKeyName()),
            default => throw new LogicException(sprintf('Relationship type [%s] is not supported by the MongoDB lookup.', $relation::class)),
        };

        if ($sourceAlias === null) {
            return '$'.$field;
        }

        return ['$first' => '$'.$sourceAlias.'.'.$field];
    }

    /**
     * Compiles the constraint closure into a MongoDB filter by letting the
     * related query builder produce its own find() command.
     *
     * @param  Relation<Model, Model, mixed>  $relation
     * @param  Closure(Builder<Model>): mixed|null  $constrainRelated
     * @return list<array<string, mixed>>
     */
    private static function relatedConstraints(Relation $relation, ?Closure $constrainRelated): array
    {
        if ($constrainRelated === null) {
            return [];
        }

        $related = $relation->getRelated()->newQuery();
        $constrainRelated($related);

        $base = $related->getQuery();

        if (! $base instanceof MongoQueryBuilder) {
            throw new LogicException('Relationship constraints can only be compiled for MongoDB queries.');
        }

        $wheres = $base->toMql()['find'][0] ?? [];

        if (! is_array($wheres) || $wheres === []) {
            return [];
        }

        return [$wheres];
    }

    /**
     * @return array<string, mixed>
     */
    private static function asString(string $field): array
    {
        return ['$toString' => '$'.$field];
    }

    /**
     * Eloquent exposes the primary key as "id"; MongoDB stores it as "_id".
     */
    public static function field(string $name): string
    {
        if ($name === 'id') {
            return '_id';
        }

        return $name;
    }
}
