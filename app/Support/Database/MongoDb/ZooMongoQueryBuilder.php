<?php

namespace App\Support\Database\MongoDb;

use Illuminate\Support\Collection;
use LogicException;
use MongoDB\Laravel\Query\Builder;

/**
 * MongoDB query builder that can carry aggregation stages produced by the
 * relationship hooks ($lookup, $addFields, $match). A plain find() cannot
 * express those, so when stages are present the whole query is executed as an
 * aggregation pipeline: filters, relation stages, sorting, paging, projection.
 */
final class ZooMongoQueryBuilder extends Builder
{
    /** @var list<array<string, mixed>> */
    private array $relationStages = [];

    /** @var array<string, int> */
    private array $relationSorts = [];

    /** @var list<string> */
    private array $temporaryFields = [];

    /**
     * @param  array<string, mixed>  $stage
     */
    public function addRelationStage(array $stage): static
    {
        $this->relationStages[] = $stage;

        return $this;
    }

    public function sortByRelationField(string $field, int $direction): static
    {
        $this->relationSorts[$field] = $direction;

        return $this;
    }

    public function forgetRelationField(string $field): static
    {
        $this->temporaryFields[] = $field;

        return $this;
    }

    /**
     * A distinct query cannot carry relation stages, so it runs as a $group
     * over the same match and stages and yields the plain values.
     */
    #[\Override]
    public function pluck($column, $key = null)
    {
        if (! $this->distinct || $this->relationStages === [] || $key !== null) {
            return parent::pluck($column, $key);
        }

        $pipeline = [
            ...$this->matchStage($this->grammar->prepareFieldsForQuery($this->compileWheres())),
            ...$this->relationStages,
            ['$group' => ['_id' => '$'.$column]],
        ];

        $values = $this->collection->aggregate($pipeline, ['typeMap' => ['root' => 'array', 'document' => 'array']]);

        return Collection::make($values)->pluck('_id')->values();
    }

    /**
     * @return array<string, mixed[]>
     */
    public function toMql(): array
    {
        $command = parent::toMql();

        if ($this->relationStages === []) {
            return $command;
        }

        $method = (string) array_key_first($command);

        return match ($method) {
            'find' => $this->findAsPipeline($command['find']),
            'countDocuments' => $this->countAsPipeline($command['countDocuments']),
            'aggregate' => $this->pipelineWithRelationStages($command['aggregate']),
            default => throw new LogicException("Relationship stages cannot be combined with a [{$method}] query."),
        };
    }

    /**
     * @param  array<mixed>  $find
     * @return array<string, mixed[]>
     */
    private function findAsPipeline(array $find): array
    {
        [$wheres, $options] = $find;

        $wheres = is_array($wheres) ? $wheres : [];
        $options = is_array($options) ? $options : [];

        $pipeline = $this->matchStage($wheres);
        array_push($pipeline, ...$this->relationStages);

        $sort = [...$this->relationSorts, ...($options['sort'] ?? [])];

        if ($sort !== []) {
            $pipeline[] = ['$sort' => $sort];
        }

        if (isset($options['skip'])) {
            $pipeline[] = ['$skip' => $options['skip']];
        }

        if (isset($options['limit'])) {
            $pipeline[] = ['$limit' => $options['limit']];
        }

        if (isset($options['projection'])) {
            $pipeline[] = ['$project' => $options['projection']];
        }

        if ($this->temporaryFields !== []) {
            $pipeline[] = ['$unset' => $this->temporaryFields];
        }

        return ['aggregate' => [$pipeline, ['typeMap' => $options['typeMap']]]];
    }

    /**
     * @param  array<mixed>  $count
     * @return array<string, mixed[]>
     */
    private function countAsPipeline(array $count): array
    {
        [$wheres] = $count;

        $pipeline = $this->matchStage(is_array($wheres) ? $wheres : []);
        array_push($pipeline, ...$this->relationStages);
        $pipeline[] = ['$count' => 'aggregate'];

        return ['aggregate' => [$pipeline, ['typeMap' => ['root' => 'object', 'document' => 'array']]]];
    }

    /**
     * laravel-mongodb builds its own pipeline when the query carries internal
     * stages (embedded aggregates), so the relation stages, sort keys and
     * cleanup are woven into it instead of replacing it.
     *
     * @param  array<mixed>  $aggregate
     * @return array<string, mixed[]>
     */
    private function pipelineWithRelationStages(array $aggregate): array
    {
        [$pipeline, $options] = $aggregate;

        $pipeline = is_array($pipeline) ? array_values($pipeline) : [];
        $leadingMatch = isset($pipeline[0]['$match']) ? [array_shift($pipeline)] : [];
        $pipeline = $this->withRelationSorts($pipeline);
        $pipeline = $this->withTemporaryFieldsRemoved($pipeline);

        return ['aggregate' => [[...$leadingMatch, ...$this->relationStages, ...$pipeline], $options]];
    }

    /**
     * @param  list<array<string, mixed>>  $pipeline
     * @return list<array<string, mixed>>
     */
    private function withRelationSorts(array $pipeline): array
    {
        if ($this->relationSorts === []) {
            return $pipeline;
        }

        $sortIndex = $this->firstStageIndex($pipeline, ['$sort']);

        if ($sortIndex !== null) {
            $pipeline[$sortIndex]['$sort'] = [...$this->relationSorts, ...$pipeline[$sortIndex]['$sort']];

            return $pipeline;
        }

        $pagingIndex = $this->firstStageIndex($pipeline, ['$skip', '$limit']) ?? count($pipeline);
        array_splice($pipeline, $pagingIndex, 0, [['$sort' => $this->relationSorts]]);

        return $pipeline;
    }

    /**
     * Removed right after paging, so stages laravel-mongodb adds after paging
     * (embedded aggregates) still see a plain document.
     *
     * @param  list<array<string, mixed>>  $pipeline
     * @return list<array<string, mixed>>
     */
    private function withTemporaryFieldsRemoved(array $pipeline): array
    {
        if ($this->temporaryFields === []) {
            return $pipeline;
        }

        $afterPagingIndex = $this->lastStageIndex($pipeline, ['$sort', '$skip', '$limit']) + 1;
        array_splice($pipeline, $afterPagingIndex, 0, [['$unset' => $this->temporaryFields]]);

        return $pipeline;
    }

    /**
     * @param  list<array<string, mixed>>  $pipeline
     * @param  list<string>  $operators
     */
    private function firstStageIndex(array $pipeline, array $operators): ?int
    {
        foreach ($pipeline as $index => $stage) {
            if (array_intersect(array_keys($stage), $operators) !== []) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $pipeline
     * @param  list<string>  $operators
     */
    private function lastStageIndex(array $pipeline, array $operators): int
    {
        $lastIndex = -1;

        foreach ($pipeline as $index => $stage) {
            $lastIndex = array_intersect(array_keys($stage), $operators) === [] ? $lastIndex : $index;
        }

        return $lastIndex;
    }

    /**
     * @param  array<string, mixed>  $wheres
     * @return list<array<string, mixed>>
     */
    private function matchStage(array $wheres): array
    {
        if ($wheres === []) {
            return [];
        }

        return [['$match' => $wheres]];
    }
}
