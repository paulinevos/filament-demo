<?php

namespace App\Models;

use Database\Factories\KeeperFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int|string $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string $title
 * @property Carbon|null $hired_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'phone', 'title', 'hired_at'])]
class Keeper extends Model
{
    /** @use HasFactory<KeeperFactory> */
    use HasFactory;

    /**
     * @return BelongsToMany<Enclosure, $this>
     */
    public function enclosures(): BelongsToMany
    {
        return $this->belongsToMany(Enclosure::class)->withPivot(['role', 'assigned_at']);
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
            'hired_at' => 'date',
        ];
    }
}
