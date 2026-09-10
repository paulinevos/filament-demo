<?php

namespace App\Models;

use Database\Factories\VetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use MongoDB\Laravel\Eloquent\HybridRelations;

/**
 * A SQL model that reaches the MongoDB zoo domain: when the zoo runs on
 * MongoDB, the health checks of a vet are a hybrid through relation.
 *
 * @property int $id
 * @property string $name
 */
#[Fillable(['name'])]
class Vet extends Model
{
    /** @use HasFactory<VetFactory> */
    use HasFactory;

    use HybridRelations;

    protected $connection = 'sqlite';

    /**
     * @return HasManyThrough<HealthCheck, Animal, $this>
     */
    public function healthChecks(): HasManyThrough
    {
        return $this->hasManyThrough(HealthCheck::class, Animal::class, 'vet_id');
    }
}
