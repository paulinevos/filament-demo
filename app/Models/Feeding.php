<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Support\Carbon;

/**
 * A feeding is embedded in its animal on MongoDB and stored in its own table
 * on SQL, so the animals table can compare an embedded relation with the
 * referenced health checks.
 *
 * @property int|string $id
 * @property int|string|null $animal_id
 * @property Carbon $fed_at
 * @property string $food
 * @property string $portion_kg
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['animal_id', 'fed_at', 'food', 'portion_kg'])]
class Feeding extends ZooModel
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fed_at' => 'date',
        ];
    }
}
