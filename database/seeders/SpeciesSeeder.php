<?php

namespace Database\Seeders;

use App\Enums\ConservationStatus;
use App\Enums\Diet;
use App\Models\Species;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SpeciesSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->roster() as $attributes) {
            Species::query()->updateOrCreate(['scientific_name' => $attributes['scientific_name']], $attributes);
        }
    }

    /**
     * Curated roster of the zoo's species.
     *
     * @return array<int, array<string, mixed>>
     */
    private function roster(): array
    {
        return [
            ['name' => 'African Lion', 'scientific_name' => 'Panthera leo', 'family' => 'Felidae', 'image' => 'images/animals/african-lion.png', 'conservation_status' => ConservationStatus::Vulnerable, 'diet' => Diet::Carnivore, 'average_lifespan_years' => 15],
            ['name' => 'Sumatran Tiger', 'scientific_name' => 'Panthera tigris sondaica', 'family' => 'Felidae', 'image' => 'images/animals/sumatran-tiger.png', 'conservation_status' => ConservationStatus::CriticallyEndangered, 'diet' => Diet::Carnivore, 'average_lifespan_years' => 20],
            ['name' => 'Snow Leopard', 'scientific_name' => 'Panthera uncia', 'family' => 'Felidae', 'image' => 'images/animals/snow-leopard.png', 'conservation_status' => ConservationStatus::Vulnerable, 'diet' => Diet::Carnivore, 'average_lifespan_years' => 18],
            ['name' => 'Asian Elephant', 'scientific_name' => 'Elephas maximus', 'family' => 'Elephantidae', 'image' => 'images/animals/asian-elephant.png', 'conservation_status' => ConservationStatus::Endangered, 'diet' => Diet::Herbivore, 'average_lifespan_years' => 60],
            ['name' => 'Giraffe', 'scientific_name' => 'Giraffa camelopardalis', 'family' => 'Giraffidae', 'image' => 'images/animals/giraffe.png', 'conservation_status' => ConservationStatus::Endangered, 'diet' => Diet::Herbivore, 'average_lifespan_years' => 25],
            ['name' => 'Plains Zebra', 'scientific_name' => 'Equus quagga', 'family' => 'Equidae', 'image' => 'images/animals/plains-zebra.png', 'conservation_status' => ConservationStatus::LeastConcern, 'diet' => Diet::Herbivore, 'average_lifespan_years' => 25],
            ['name' => 'Cape Buffalo', 'scientific_name' => 'Syncerus caffer', 'family' => 'Bovidae', 'image' => 'images/animals/cape-buffalo.png', 'conservation_status' => ConservationStatus::NearThreatened, 'diet' => Diet::Herbivore, 'average_lifespan_years' => 25],
            ['name' => 'Ring-tailed Lemur', 'scientific_name' => 'Lemur catta', 'family' => 'Lemuridae', 'image' => 'images/animals/ring-tailed-lemur.png', 'conservation_status' => ConservationStatus::Endangered, 'diet' => Diet::Omnivore, 'average_lifespan_years' => 18],
            ['name' => 'Red Panda', 'scientific_name' => 'Ailurus fulgens', 'family' => 'Ailuridae', 'image' => 'images/animals/red-panda.png', 'conservation_status' => ConservationStatus::Endangered, 'diet' => Diet::Omnivore, 'average_lifespan_years' => 14],
            ['name' => 'Bornean Orangutan', 'scientific_name' => 'Pongo pygmaeus', 'family' => 'Hominidae', 'image' => 'images/animals/bornean-orangutan.png', 'conservation_status' => ConservationStatus::CriticallyEndangered, 'diet' => Diet::Omnivore, 'average_lifespan_years' => 45],
            ['name' => 'Blue-and-yellow Macaw', 'scientific_name' => 'Ara ararauna', 'family' => 'Psittacidae', 'image' => 'images/animals/blue-and-yellow-macaw.png', 'conservation_status' => ConservationStatus::LeastConcern, 'diet' => Diet::Herbivore, 'average_lifespan_years' => 35],
            ['name' => 'Komodo Dragon', 'scientific_name' => 'Varanus komodoensis', 'family' => 'Varanidae', 'image' => 'images/animals/komodo-dragon.png', 'conservation_status' => ConservationStatus::Endangered, 'diet' => Diet::Carnivore, 'average_lifespan_years' => 30],
            ['name' => 'King Penguin', 'scientific_name' => 'Aptenodytes patagonicus', 'family' => 'Spheniscidae', 'image' => 'images/animals/king-penguin.png', 'conservation_status' => ConservationStatus::LeastConcern, 'diet' => Diet::Carnivore, 'average_lifespan_years' => 25],
            ['name' => 'Meerkat', 'scientific_name' => 'Suricata suricatta', 'family' => 'Herpestidae', 'image' => 'images/animals/meerkat.png', 'conservation_status' => ConservationStatus::LeastConcern, 'diet' => Diet::Insectivore, 'average_lifespan_years' => 12],
        ];
    }
}
