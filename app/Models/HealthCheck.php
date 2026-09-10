<?php

namespace App\Models;

use App\Observers\HealthCheckObserver;
use Database\Factories\HealthCheckFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int|string $id
 * @property int|string $animal_id
 * @property Carbon $checked_at
 * @property string|null $weight_kg
 * @property string|null $temperature_c
 * @property string|null $notes
 * @property int $sort
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['animal_id', 'checked_at', 'weight_kg', 'temperature_c', 'notes', 'sort'])]
#[ObservedBy(HealthCheckObserver::class)]
class HealthCheck extends ZooModel
{
    /** @use HasFactory<HealthCheckFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Animal, $this>
     */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checked_at' => 'date',
            'sort' => 'integer',
        ];
    }
}
