<?php

namespace Database\Seeders;

use App\Enums\HabitatType;
use App\Models\Enclosure;
use App\Models\Zone;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class EnclosureSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->roster() as $attributes) {
            Enclosure::query()->updateOrCreate(['name' => $attributes['name']], [
                ...Arr::except($attributes, ['zone']),
                'zone_id' => Zone::query()->where('name', $attributes['zone'])->valueOrFail('id'),
            ]);
        }
    }

    /**
     * Curated enclosure roster. Komodo Isle is kept closed while it
     * undergoes renovation, so there is a closed habitat to play with.
     *
     * @return array<int, array<string, mixed>>
     */
    private function roster(): array
    {
        return [
            ['name' => 'Serengeti Plains', 'zone' => 'Savannah Trail', 'habitat_type' => HabitatType::Savannah, 'size_sqm' => 1400, 'max_capacity' => 25, 'is_open' => true],
            ['name' => "Elephants' Valley", 'zone' => 'Savannah Trail', 'habitat_type' => HabitatType::Savannah, 'size_sqm' => 1800, 'max_capacity' => 6, 'is_open' => true],
            ['name' => 'Mighty Mountains', 'zone' => 'Himalaya Heights', 'habitat_type' => HabitatType::Mountain, 'size_sqm' => 900, 'max_capacity' => 5, 'is_open' => true],
            ['name' => 'Sumatran Rainforest', 'zone' => 'Rainforest Walk', 'habitat_type' => HabitatType::Rainforest, 'size_sqm' => 700, 'max_capacity' => 6, 'is_open' => true],
            ['name' => 'Lemur Grove', 'zone' => 'Rainforest Walk', 'habitat_type' => HabitatType::Rainforest, 'size_sqm' => 300, 'max_capacity' => 10, 'is_open' => true],
            ['name' => 'Asian Highlands', 'zone' => 'Himalaya Heights', 'habitat_type' => HabitatType::Rainforest, 'size_sqm' => 500, 'max_capacity' => 8, 'is_open' => true],
            ['name' => 'Tropical Flight', 'zone' => 'Rainforest Walk', 'habitat_type' => HabitatType::Aviary, 'size_sqm' => 400, 'max_capacity' => 12, 'is_open' => true],
            ['name' => 'Komodo Isle', 'zone' => 'Coast and Dunes', 'habitat_type' => HabitatType::ReptileHouse, 'size_sqm' => 250, 'max_capacity' => 4, 'is_open' => false],
            ['name' => 'Penguin Cove', 'zone' => 'Coast and Dunes', 'habitat_type' => HabitatType::Aquatic, 'size_sqm' => 600, 'max_capacity' => 20, 'is_open' => true],
            ['name' => 'Desert Digs', 'zone' => 'Coast and Dunes', 'habitat_type' => HabitatType::Desert, 'size_sqm' => 450, 'max_capacity' => 10, 'is_open' => true],
        ];
    }
}
