<?php

namespace App\Models;

use App\Enums\ConservationStatus;
use App\Enums\Diet;
use Database\Factories\SpeciesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
 * @property int $health_checks_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'scientific_name', 'family', 'image', 'conservation_status', 'diet', 'average_lifespan_years'])]
class Species extends ZooModel
{
    /** @use HasFactory<SpeciesFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['health_checks_count' => 0];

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
     * Stored counter instead of counts('healthChecks'): MongoDB aggregate lookups cover a
     * single relationship hop, and species to health checks takes two (via animals).
     * Recomputing rather than incrementing keeps the counter correct however it drifted, and writing
     * straight to the query avoids a stale in-memory copy deciding there is nothing to save.
     */
    public function refreshHealthChecksCount(): void
    {
        $animalKeys = $this->animals()->get()->modelKeys();
        $count = HealthCheck::query()->whereIn('animal_id', $animalKeys)->count();

        $this->newQuery()->whereKey($this->getKey())->update(['health_checks_count' => $count]);

        $this->forceFill(['health_checks_count' => $count])->syncOriginalAttribute('health_checks_count');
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
