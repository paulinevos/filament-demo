<?php

namespace App\Models;

use App\Enums\ConservationStatus;
use App\Enums\Diet;
use Database\Factories\SpeciesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;

/**
 * @property int|string $id
 * @property string $name
 * @property string $scientific_name
 * @property string $family
 * @property string|null $image
 * @property ConservationStatus $conservation_status
 * @property Diet $diet
 * @property int $average_lifespan_years
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'scientific_name', 'family', 'image', 'conservation_status', 'diet', 'average_lifespan_years'])]
class Species extends Model
{
    /** @use HasFactory<SpeciesFactory> */
    use HasFactory;

    /**
     * @return HasMany<Animal, $this>
     */
    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    /**
     * @return HasManyThrough<HealthCheck, Animal, $this>
     */
    public function healthChecks(): HasManyThrough
    {
        return $this->hasManyThrough(HealthCheck::class, Animal::class);
    }

    /**
     * The generated pictures live under public/, not on a storage disk, so
     * the stored path has to become a public asset URL before Filament can
     * show it.
     */
    public function imageUrl(): ?string
    {
        if (blank($this->image)) {
            return null;
        }

        return asset($this->image);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'conservation_status' => ConservationStatus::class,
            'diet' => Diet::class,
        ];
    }
}
