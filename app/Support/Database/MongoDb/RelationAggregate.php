<?php

namespace App\Support\Database\MongoDb;

use InvalidArgumentException;

/**
 * The aggregation expression Filament asks for over a looked-up relationship,
 * evaluated against the array a $lookup stage produced.
 */
final readonly class RelationAggregate
{
    private const array FUNCTIONS = ['avg', 'count', 'exists', 'max', 'min', 'sum'];

    private const array OPERATORS = [
        '=' => '$eq',
        '!=' => '$ne',
        '<>' => '$ne',
        '<' => '$lt',
        '<=' => '$lte',
        '>' => '$gt',
        '>=' => '$gte',
    ];

    private function __construct(
        public string $function,
        public string $column,
    ) {}

    public static function of(string $function, string $column): self
    {
        $function = strtolower($function);

        if (! in_array($function, self::FUNCTIONS, true)) {
            throw new InvalidArgumentException("Unsupported relationship aggregate [{$function}].");
        }

        return new self($function, RelationLookup::field($column));
    }

    /**
     * @return array<string, mixed>
     */
    public function expressionOver(string $lookupAlias): array
    {
        $documents = '$'.$lookupAlias;

        return match ($this->function) {
            'count' => ['$size' => $documents],
            'exists' => ['$gt' => [['$size' => $documents], 0]],
            default => ['$'.$this->function => $documents.'.'.$this->column],
        };
    }

    /**
     * @return array<string, float>
     */
    public static function comparison(string $operator, float $value): array
    {
        $mongoOperator = self::OPERATORS[$operator] ?? throw new InvalidArgumentException("Unsupported comparison operator [{$operator}].");

        return [$mongoOperator => $value];
    }
}
