<?php

namespace Database\Seeders;

use App\Enums\KeeperRole;
use App\Models\Enclosure;
use App\Models\Keeper;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class KeeperSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->roster() as $data) {
            $keeper = Keeper::query()->updateOrCreate(
                ['email' => $data['email']],
                Arr::except($data, ['enclosures']),
            );

            $keeper->enclosures()->sync($this->assignmentsFor($data));
        }
    }

    /**
     * The first listed enclosure is the one the keeper leads; the others they
     * support. Pivot values are silently dropped on MongoDB, which has no
     * pivot documents, so the SQL run is the reference for these.
     *
     * @param  array<string, mixed>  $data
     * @return array<int|string, array<string, mixed>>
     */
    private function assignmentsFor(array $data): array
    {
        $assignments = [];

        foreach ($data['enclosures'] as $position => $enclosureName) {
            $enclosureKey = Enclosure::query()->where('name', $enclosureName)->valueOrFail('id');

            $assignments[$enclosureKey] = [
                'role' => $position === 0 ? KeeperRole::Lead->value : KeeperRole::Support->value,
                'assigned_at' => $data['hired_at'],
            ];
        }

        return $assignments;
    }

    /**
     * Curated keeper roster, each with the enclosures they are assigned to.
     *
     * @return array<int, array<string, mixed>>
     */
    private function roster(): array
    {
        return [
            [
                'name' => 'Ada Obi',
                'email' => 'ada.obi@willowcreek-zoo.test',
                'phone' => '+1 555 0101',
                'title' => 'Head of Herbivores',
                'hired_at' => '2018-03-12',
                'enclosures' => ['Serengeti Plains', "Elephants' Valley", 'Asian Highlands'],
            ],
            [
                'name' => 'Liam Cheng',
                'email' => 'liam.cheng@willowcreek-zoo.test',
                'phone' => '+1 555 0102',
                'title' => 'Big Cat Specialist',
                'hired_at' => '2019-06-03',
                'enclosures' => ['Serengeti Plains', 'Sumatran Rainforest', 'Mighty Mountains'],
            ],
            [
                'name' => 'Maya Rodriguez',
                'email' => 'maya.rodriguez@willowcreek-zoo.test',
                'phone' => '+1 555 0103',
                'title' => 'Avian Specialist',
                'hired_at' => '2021-02-19',
                'enclosures' => ['Tropical Flight', 'Lemur Grove'],
            ],
            [
                'name' => 'Noor Haddad',
                'email' => 'noor.haddad@willowcreek-zoo.test',
                'phone' => '+1 555 0104',
                'title' => 'Aquatics Lead',
                'hired_at' => '2017-09-28',
                'enclosures' => ['Penguin Cove'],
            ],
            [
                'name' => 'Elias van der Berg',
                'email' => 'elias.vanderberg@willowcreek-zoo.test',
                'phone' => '+1 555 0105',
                'title' => 'Herptile Keeper',
                'hired_at' => '2022-11-07',
                'enclosures' => ['Komodo Isle', 'Desert Digs'],
            ],
            [
                'name' => 'Priya Sharma',
                'email' => 'priya.sharma@willowcreek-zoo.test',
                'phone' => '+1 555 0106',
                'title' => 'Veterinary Technician',
                'hired_at' => '2020-04-15',
                'enclosures' => ['Sumatran Rainforest', 'Desert Digs'],
            ],
        ];
    }
}
