<?php

namespace Database\Seeders;

use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\Keeper;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class NoteSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Notes hang off animals, enclosures and keepers alike so the polymorphic
     * relationship has every target type represented.
     */
    public function run(): void
    {
        Animal::query()->where('name', 'Kion')->firstOrFail()->notes()->createMany([
            ['body' => 'Leg injury reviewed by the vet; crate rest extended by two weeks.', 'is_pinned' => true],
            ['body' => 'Appetite back to normal.', 'is_pinned' => false],
        ]);

        Animal::query()->where('name', 'Ganesh')->firstOrFail()->notes()->create([
            'body' => 'Front right foot soak schedule moved to mornings.',
            'is_pinned' => true,
        ]);

        Enclosure::query()->where('name', 'Komodo Isle')->firstOrFail()->notes()->create([
            'body' => 'Renovation of the basking area runs until the end of the season.',
            'is_pinned' => true,
        ]);

        Keeper::query()->where('email', 'ada.obi@willowcreek-zoo.test')->firstOrFail()->notes()->create([
            'body' => 'Leads the giraffe enrichment programme.',
            'is_pinned' => false,
        ]);
    }
}
