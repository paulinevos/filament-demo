<?php

namespace Database\Seeders;

use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\Feeding;
use App\Models\HealthCheck;
use App\Models\Keeper;
use App\Models\Note;
use App\Models\Species;
use App\Models\TicketSale;
use App\Models\TicketType;
use App\Models\User;
use App\Models\Vet;
use App\Models\Zone;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->resetDemoData();

        $this->call([
            ZoneSeeder::class,
            SpeciesSeeder::class,
            EnclosureSeeder::class,
            KeeperSeeder::class,
            AnimalSeeder::class,
            VetSeeder::class,
            HealthCheckSeeder::class,
            FeedingSeeder::class,
            NoteSeeder::class,
            TicketTypeSeeder::class,
            TicketSaleSeeder::class,
        ]);

        User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => 'password'],
        );
    }

    /**
     * These seeders are the single source of truth for the demo dataset, so a
     * full re-seed rebuilds it instead of appending duplicates.
     */
    private function resetDemoData(): void
    {
        Note::query()->delete();
        Vet::query()->delete();
        HealthCheck::query()->delete();
        Feeding::query()->delete();
        Animal::query()->delete();
        TicketSale::query()->delete();
        Keeper::query()->each(fn (Keeper $keeper) => $keeper->enclosures()->detach());
        Keeper::query()->delete();
        TicketType::query()->delete();
        Species::query()->delete();
        Enclosure::query()->delete();
        Zone::query()->delete();
    }
}
