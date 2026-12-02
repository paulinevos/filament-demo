<?php

namespace App\Models;

use App\Enums\HabitatType;
use Database\Factories\EnclosureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int|string $id
 * @property int|string|null $zone_id
 * @property string $name
 * @property HabitatType $habitat_type
 * @property int $size_sqm
 * @property int $max_capacity
 * @property bool $is_open
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['zone_id', 'name', 'habitat_type', 'size_sqm', 'max_capacity', 'is_open'])]
class Enclosure extends Model
{
    /** @use HasFactory<EnclosureFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Zone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /**
     * @return HasMany<Animal, $this>
     */
    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    /**
     * @return BelongsToMany<Keeper, $this>
     */
    public function keepers(): BelongsToMany
    {
        return $this->belongsToMany(Keeper::class)->withPivot(['role', 'assigned_at']);
    }

    /**
     * @return MorphMany<Note, $this>
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'habitat_type' => HabitatType::class,
            'is_open' => 'boolean',
        ];
    }
}
