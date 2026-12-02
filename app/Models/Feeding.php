<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int|string $id
 * @property int|string|null $animal_id
 * @property Carbon $fed_at
 * @property string $food
 * @property string $portion_kg
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['animal_id', 'fed_at', 'food', 'portion_kg'])]
class Feeding extends Model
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
