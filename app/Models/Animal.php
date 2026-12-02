<?php

namespace App\Models;

use App\Enums\AnimalSex;
use App\Enums\HealthStatus;
use Database\Factories\AnimalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int|string $id
 * @property string $name
 * @property int|string $species_id
 * @property int|string|null $enclosure_id
 * @property Carbon|null $birth_date
 * @property AnimalSex $sex
 * @property string|null $weight_kg
 * @property HealthStatus $health_status
 * @property string|null $special_needs
 * @property bool $is_hand_reared
 * @property array<string, string>|null $traits
 * @property list<string>|null $tags
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'species_id', 'enclosure_id', 'vet_id', 'birth_date', 'sex', 'weight_kg', 'health_status', 'special_needs', 'is_hand_reared', 'traits', 'tags', 'sort_order'])]
class Animal extends Model
{
    /** @use HasFactory<AnimalFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Species, $this>
     */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }

    /**
     * @return BelongsTo<Enclosure, $this>
     */
    public function enclosure(): BelongsTo
    {
        return $this->belongsTo(Enclosure::class);
    }

    /**
     * @return HasMany<HealthCheck, $this>
     */
    public function healthChecks(): HasMany
    {
        return $this->hasMany(HealthCheck::class);
    }

    /**
     * @return HasMany<Feeding, $this>
     */
    public function feedings(): HasMany
    {
        return $this->hasMany(Feeding::class);
    }

    /**
     * @return MorphMany<Note, $this>
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable');
    }

    public function ageInYears(): int
    {
        return (int) $this->birth_date?->diffInYears(now());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'sex' => AnimalSex::class,
            'health_status' => HealthStatus::class,
            'is_hand_reared' => 'boolean',
            'sort_order' => 'integer',
            'traits' => 'array',
            'tags' => 'array',
        ];
    }
}
