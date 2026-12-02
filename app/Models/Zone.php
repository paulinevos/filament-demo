<?php

namespace App\Models;

use Database\Factories\ZoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;

/**
 * @property int|string $id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'code', 'description'])]
class Zone extends Model
{
    /** @use HasFactory<ZoneFactory> */
    use HasFactory;

    /**
     * @return HasMany<Enclosure, $this>
     */
    public function enclosures(): HasMany
    {
        return $this->hasMany(Enclosure::class);
    }

    /**
     * @return HasManyThrough<Animal, Enclosure, $this>
     */
    public function animals(): HasManyThrough
    {
        return $this->hasManyThrough(Animal::class, Enclosure::class);
    }
}
