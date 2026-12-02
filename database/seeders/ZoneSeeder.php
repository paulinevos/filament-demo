<?php

namespace Database\Seeders;

use App\Models\Zone;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ZoneSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->roster() as $attributes) {
            Zone::query()->updateOrCreate(['code' => $attributes['code']], $attributes);
        }
    }

    /**
     * The visitor trails that group the enclosures.
     *
     * @return array<int, array<string, mixed>>
     */
    private function roster(): array
    {
        return [
            ['name' => 'Savannah Trail', 'code' => 'SAV', 'description' => 'Open grassland habitats along the eastern loop.'],
            ['name' => 'Himalaya Heights', 'code' => 'HIM', 'description' => 'Cool mountain and highland habitats.'],
            ['name' => 'Rainforest Walk', 'code' => 'RAIN', 'description' => 'Humid tropical habitats under the canopy.'],
            ['name' => 'Coast and Dunes', 'code' => 'COAST', 'description' => 'Shoreline, island and desert habitats.'],
        ];
    }
}
