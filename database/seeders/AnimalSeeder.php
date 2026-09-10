<?php

namespace Database\Seeders;

use App\Enums\AnimalSex;
use App\Enums\HealthStatus;
use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\Species;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AnimalSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->roster() as $position => $row) {
            Animal::query()->create($this->attributesFor($row, $position + 1));
        }
    }

    /**
     * Visitor favourites get a tag of their own so there is a tag shared by
     * animals across several enclosures.
     *
     * @var list<string>
     */
    private const array CROWD_FAVOURITES = ['Simba', 'Ganesh', 'Tashi', 'Azul', 'Pesto'];

    /**
     * Colour and temperament per species. Stored as a JSON column on SQL and
     * as an embedded document on MongoDB, so dot-path searching can be tested.
     *
     * @var array<string, array{colour: string, temperament: string}>
     */
    private const array TRAITS = [
        'African Lion' => ['colour' => 'golden', 'temperament' => 'bold'],
        'Plains Zebra' => ['colour' => 'striped', 'temperament' => 'skittish'],
        'Giraffe' => ['colour' => 'spotted', 'temperament' => 'gentle'],
        'Cape Buffalo' => ['colour' => 'dark brown', 'temperament' => 'stubborn'],
        'Asian Elephant' => ['colour' => 'grey', 'temperament' => 'gentle'],
        'Snow Leopard' => ['colour' => 'smoky grey', 'temperament' => 'shy'],
        'Sumatran Tiger' => ['colour' => 'orange', 'temperament' => 'bold'],
        'Ring-tailed Lemur' => ['colour' => 'grey', 'temperament' => 'playful'],
        'Red Panda' => ['colour' => 'russet', 'temperament' => 'shy'],
        'Bornean Orangutan' => ['colour' => 'auburn', 'temperament' => 'curious'],
        'Blue-and-yellow Macaw' => ['colour' => 'blue', 'temperament' => 'chatty'],
        'Komodo Dragon' => ['colour' => 'olive', 'temperament' => 'patient'],
        'King Penguin' => ['colour' => 'black and white', 'temperament' => 'sociable'],
        'Meerkat' => ['colour' => 'tawny', 'temperament' => 'alert'],
    ];

    /**
     * Curated roster of the zoo's individual animals. Species and enclosure
     * are given by name for readability and resolved to keys below.
     *
     * @return array<int, array<string, mixed>>
     */
    private function roster(): array
    {
        return [
            // Serengeti Plains
            ['name' => 'Simba', 'species' => 'African Lion', 'enclosure' => 'Serengeti Plains', 'birth_date' => '2019-04-10', 'sex' => AnimalSex::Male, 'weight_kg' => 185.5, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Nala', 'species' => 'African Lion', 'enclosure' => 'Serengeti Plains', 'birth_date' => '2018-01-22', 'sex' => AnimalSex::Female, 'weight_kg' => 142.0, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Kion', 'species' => 'African Lion', 'enclosure' => 'Serengeti Plains', 'birth_date' => '2023-07-05', 'sex' => AnimalSex::Male, 'weight_kg' => 158.2, 'health_status' => HealthStatus::InTreatment, 'special_needs' => 'Crate rest while the leg injury heals'],
            ['name' => 'Zigzag', 'species' => 'Plains Zebra', 'enclosure' => 'Serengeti Plains', 'birth_date' => '2021-03-18', 'sex' => AnimalSex::Male, 'weight_kg' => 320.4, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Dotty', 'species' => 'Plains Zebra', 'enclosure' => 'Serengeti Plains', 'birth_date' => '2020-09-02', 'sex' => AnimalSex::Female, 'weight_kg' => 295.1, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Stripes', 'species' => 'Plains Zebra', 'enclosure' => 'Serengeti Plains', 'birth_date' => '2017-11-27', 'sex' => AnimalSex::Male, 'weight_kg' => 340.7, 'health_status' => HealthStatus::UnderObservation, 'special_needs' => 'Monitor hoof condition twice a week'],
            ['name' => 'Majani', 'species' => 'Giraffe', 'enclosure' => 'Serengeti Plains', 'birth_date' => '2015-02-14', 'sex' => AnimalSex::Female, 'weight_kg' => 950.0, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Twiga', 'species' => 'Giraffe', 'enclosure' => 'Serengeti Plains', 'birth_date' => '2022-06-30', 'sex' => AnimalSex::Male, 'weight_kg' => 820.3, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Bash', 'species' => 'Cape Buffalo', 'enclosure' => 'Serengeti Plains', 'birth_date' => '2020-05-11', 'sex' => AnimalSex::Male, 'weight_kg' => 780.0, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Omo', 'species' => 'Cape Buffalo', 'enclosure' => 'Serengeti Plains', 'birth_date' => '2019-10-08', 'sex' => AnimalSex::Female, 'weight_kg' => 690.0, 'health_status' => HealthStatus::Healthy],

            // Elephants' Valley
            ['name' => 'Ganesh', 'species' => 'Asian Elephant', 'enclosure' => "Elephants' Valley", 'birth_date' => '2002-08-19', 'sex' => AnimalSex::Male, 'weight_kg' => 4050.0, 'health_status' => HealthStatus::Healthy, 'special_needs' => 'Daily foot soaks for the front right foot'],
            ['name' => 'Meena', 'species' => 'Asian Elephant', 'enclosure' => "Elephants' Valley", 'birth_date' => '2007-12-03', 'sex' => AnimalSex::Female, 'weight_kg' => 3200.0, 'health_status' => HealthStatus::Healthy, 'is_hand_reared' => true],

            // Mighty Mountains
            ['name' => 'Tashi', 'species' => 'Snow Leopard', 'enclosure' => 'Mighty Mountains', 'birth_date' => '2020-04-16', 'sex' => AnimalSex::Female, 'weight_kg' => 38.2, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Kenji', 'species' => 'Snow Leopard', 'enclosure' => 'Mighty Mountains', 'birth_date' => '2017-02-09', 'sex' => AnimalSex::Male, 'weight_kg' => 45.0, 'health_status' => HealthStatus::UnderObservation],

            // Sumatran Rainforest
            ['name' => 'Harimau', 'species' => 'Sumatran Tiger', 'enclosure' => 'Sumatran Rainforest', 'birth_date' => '2019-09-21', 'sex' => AnimalSex::Male, 'weight_kg' => 115.0, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Sari', 'species' => 'Sumatran Tiger', 'enclosure' => 'Sumatran Rainforest', 'birth_date' => '2021-01-14', 'sex' => AnimalSex::Female, 'weight_kg' => 95.4, 'health_status' => HealthStatus::Healthy, 'is_hand_reared' => true],

            // Lemur Grove
            ['name' => 'Julius', 'species' => 'Ring-tailed Lemur', 'enclosure' => 'Lemur Grove', 'birth_date' => '2017-07-25', 'sex' => AnimalSex::Male, 'weight_kg' => 3.1, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Cleo', 'species' => 'Ring-tailed Lemur', 'enclosure' => 'Lemur Grove', 'birth_date' => '2019-03-03', 'sex' => AnimalSex::Female, 'weight_kg' => 2.8, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Ringo', 'species' => 'Ring-tailed Lemur', 'enclosure' => 'Lemur Grove', 'birth_date' => '2024-08-12', 'sex' => AnimalSex::Male, 'weight_kg' => 1.9, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Umbri', 'species' => 'Ring-tailed Lemur', 'enclosure' => 'Lemur Grove', 'birth_date' => '2014-01-30', 'sex' => AnimalSex::Female, 'weight_kg' => 2.9, 'health_status' => HealthStatus::UnderObservation, 'special_needs' => 'Pain relief for mild arthritis'],

            // Asian Highlands
            ['name' => 'Mei', 'species' => 'Red Panda', 'enclosure' => 'Asian Highlands', 'birth_date' => '2022-05-09', 'sex' => AnimalSex::Female, 'weight_kg' => 5.2, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Bao', 'species' => 'Red Panda', 'enclosure' => 'Asian Highlands', 'birth_date' => '2020-10-22', 'sex' => AnimalSex::Male, 'weight_kg' => 6.1, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Surya', 'species' => 'Bornean Orangutan', 'enclosure' => 'Asian Highlands', 'birth_date' => '2012-06-11', 'sex' => AnimalSex::Male, 'weight_kg' => 78.0, 'health_status' => HealthStatus::Healthy, 'special_needs' => 'Prefers bamboo enrichment over rope swings'],
            ['name' => 'Jelita', 'species' => 'Bornean Orangutan', 'enclosure' => 'Asian Highlands', 'birth_date' => '2005-04-28', 'sex' => AnimalSex::Female, 'weight_kg' => 62.4, 'health_status' => HealthStatus::InTreatment, 'special_needs' => 'Root canal scheduled, soft diet only'],
            ['name' => 'Puteri', 'species' => 'Bornean Orangutan', 'enclosure' => 'Asian Highlands', 'birth_date' => '2021-09-06', 'sex' => AnimalSex::Female, 'weight_kg' => 35.0, 'health_status' => HealthStatus::Healthy, 'is_hand_reared' => true],

            // Tropical Flight
            ['name' => 'Azul', 'species' => 'Blue-and-yellow Macaw', 'enclosure' => 'Tropical Flight', 'birth_date' => '2018-01-17', 'sex' => AnimalSex::Male, 'weight_kg' => 0.95, 'health_status' => HealthStatus::Healthy, 'special_needs' => 'Bonded pair with Amare, never separate'],
            ['name' => 'Amare', 'species' => 'Blue-and-yellow Macaw', 'enclosure' => 'Tropical Flight', 'birth_date' => '2019-02-21', 'sex' => AnimalSex::Female, 'weight_kg' => 0.90, 'health_status' => HealthStatus::Healthy, 'special_needs' => 'Bonded pair with Azul, never separate'],
            ['name' => 'Sol', 'species' => 'Blue-and-yellow Macaw', 'enclosure' => 'Tropical Flight', 'birth_date' => '2023-03-19', 'sex' => AnimalSex::Male, 'weight_kg' => 1.00, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Luna', 'species' => 'Blue-and-yellow Macaw', 'enclosure' => 'Tropical Flight', 'birth_date' => '2021-08-07', 'sex' => AnimalSex::Female, 'weight_kg' => 0.88, 'health_status' => HealthStatus::Healthy],

            // Komodo Isle
            ['name' => 'Naga', 'species' => 'Komodo Dragon', 'enclosure' => 'Komodo Isle', 'birth_date' => '2014-11-02', 'sex' => AnimalSex::Female, 'weight_kg' => 48.0, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Ohana', 'species' => 'Komodo Dragon', 'enclosure' => 'Komodo Isle', 'birth_date' => '2011-07-15', 'sex' => AnimalSex::Male, 'weight_kg' => 66.0, 'health_status' => HealthStatus::Healthy],

            // Penguin Cove
            ['name' => 'Pesto', 'species' => 'King Penguin', 'enclosure' => 'Penguin Cove', 'birth_date' => '2023-06-02', 'sex' => AnimalSex::Male, 'weight_kg' => 18.0, 'health_status' => HealthStatus::Healthy, 'is_hand_reared' => true],
            ['name' => 'Tundra', 'species' => 'King Penguin', 'enclosure' => 'Penguin Cove', 'birth_date' => '2021-01-25', 'sex' => AnimalSex::Female, 'weight_kg' => 16.0, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Biscuit', 'species' => 'King Penguin', 'enclosure' => 'Penguin Cove', 'birth_date' => '2022-04-03', 'sex' => AnimalSex::Female, 'weight_kg' => 17.2, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Pepito', 'species' => 'King Penguin', 'enclosure' => 'Penguin Cove', 'birth_date' => '2020-09-18', 'sex' => AnimalSex::Male, 'weight_kg' => 19.0, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Winter', 'species' => 'King Penguin', 'enclosure' => 'Penguin Cove', 'birth_date' => '2017-12-12', 'sex' => AnimalSex::Female, 'weight_kg' => 18.5, 'health_status' => HealthStatus::UnderObservation, 'special_needs' => 'Watch for signs of bumblefoot'],
            ['name' => 'Captain', 'species' => 'King Penguin', 'enclosure' => 'Penguin Cove', 'birth_date' => '2015-05-30', 'sex' => AnimalSex::Male, 'weight_kg' => 20.1, 'health_status' => HealthStatus::Healthy],

            // Desert Digs
            ['name' => 'Bill', 'species' => 'Meerkat', 'enclosure' => 'Desert Digs', 'birth_date' => '2022-10-10', 'sex' => AnimalSex::Male, 'weight_kg' => 0.8, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Pebbles', 'species' => 'Meerkat', 'enclosure' => 'Desert Digs', 'birth_date' => '2023-03-27', 'sex' => AnimalSex::Female, 'weight_kg' => 0.7, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Scout', 'species' => 'Meerkat', 'enclosure' => 'Desert Digs', 'birth_date' => '2021-07-16', 'sex' => AnimalSex::Male, 'weight_kg' => 0.9, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Dottie', 'species' => 'Meerkat', 'enclosure' => 'Desert Digs', 'birth_date' => '2024-01-08', 'sex' => AnimalSex::Female, 'weight_kg' => 0.6, 'health_status' => HealthStatus::Healthy],
            ['name' => 'Whiskers', 'species' => 'Meerkat', 'enclosure' => 'Desert Digs', 'birth_date' => '2020-02-14', 'sex' => AnimalSex::Male, 'weight_kg' => 0.9, 'health_status' => HealthStatus::Healthy, 'special_needs' => 'Earns the sentry duty slot every morning'],
            ['name' => 'Tiny', 'species' => 'Meerkat', 'enclosure' => 'Desert Digs', 'birth_date' => '2025-08-21', 'sex' => AnimalSex::Female, 'weight_kg' => 0.5, 'health_status' => HealthStatus::Healthy, 'is_hand_reared' => true],
        ];
    }

    /**
     * Map a curated roster row to the attributes ready for insertion.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function attributesFor(array $row, int $sortOrder): array
    {
        return [
            'name' => $row['name'],
            'species_id' => Species::query()->where('name', $row['species'])->valueOrFail('id'),
            'enclosure_id' => Enclosure::query()->where('name', $row['enclosure'])->valueOrFail('id'),
            'birth_date' => $row['birth_date'],
            'sex' => $row['sex'],
            'weight_kg' => $row['weight_kg'],
            'health_status' => $row['health_status'] ?? HealthStatus::Healthy,
            'special_needs' => $row['special_needs'] ?? null,
            'is_hand_reared' => $row['is_hand_reared'] ?? false,
            'traits' => self::TRAITS[$row['species']],
            'tags' => $this->tagsFor($row),
            'sort_order' => $sortOrder,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    private function tagsFor(array $row): array
    {
        $birthYear = (int) substr($row['birth_date'], 0, 4);

        return array_values(array_filter([
            in_array($row['name'], self::CROWD_FAVOURITES, true) ? 'crowd-favourite' : null,
            ($row['is_hand_reared'] ?? false) ? 'hand-reared' : null,
            isset($row['special_needs']) ? 'special-needs' : null,
            $birthYear >= 2023 ? 'juvenile' : null,
            $birthYear < 2010 ? 'senior' : null,
        ]));
    }
}
