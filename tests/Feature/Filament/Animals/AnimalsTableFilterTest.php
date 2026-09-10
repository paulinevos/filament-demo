<?php

use App\Enums\HealthStatus;
use App\Filament\Resources\Animals\Pages\ListAnimals;
use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\HealthCheck;
use App\Models\Species;
use Filament\QueryBuilder\Constraints\BooleanConstraint;
use Filament\QueryBuilder\Constraints\BooleanConstraint\Operators\IsTrueOperator;
use Filament\QueryBuilder\Constraints\DateConstraint;
use Filament\QueryBuilder\Constraints\DateConstraint\Operators\IsYearOperator;
use Filament\QueryBuilder\Constraints\NumberConstraint;
use Filament\QueryBuilder\Constraints\NumberConstraint\Operators\IsMinOperator;
use Filament\QueryBuilder\Constraints\Operators\Operator;
use Filament\QueryBuilder\Constraints\RelationshipConstraint;
use Filament\QueryBuilder\Constraints\RelationshipConstraint\Operators\HasMinOperator;
use Filament\QueryBuilder\Constraints\RelationshipConstraint\Operators\IsEmptyOperator;
use Filament\QueryBuilder\Constraints\RelationshipConstraint\Operators\IsRelatedToOperator;
use Filament\QueryBuilder\Constraints\SelectConstraint;
use Filament\QueryBuilder\Constraints\SelectConstraint\Operators\IsOperator;
use Filament\QueryBuilder\Constraints\TextConstraint;
use Filament\QueryBuilder\Constraints\TextConstraint\Operators\ContainsOperator;
use Filament\QueryBuilder\Constraints\TextConstraint\Operators\StartsWithOperator;

beforeEach(function () {
    actingAsAdmin();

    $this->lion = Species::factory()->create(['name' => 'African Lion']);
    $this->meerkat = Species::factory()->create(['name' => 'Meerkat']);
    $plains = Enclosure::factory()->create();

    $this->simba = Animal::factory()->for($this->lion)->for($plains)->create([
        'name' => 'Simba', 'birth_date' => '2019-04-10', 'is_hand_reared' => false, 'weight_kg' => 185,
        'health_status' => HealthStatus::Healthy, 'tags' => ['crowd-favourite'],
    ]);
    $this->nala = Animal::factory()->for($this->lion)->for($plains)->create([
        'name' => 'Nala', 'birth_date' => '2018-01-22', 'is_hand_reared' => true, 'weight_kg' => 142,
        'health_status' => HealthStatus::UnderObservation, 'tags' => ['breeding-programme'],
    ]);
    $this->bill = Animal::factory()->for($this->meerkat)->create([
        'name' => 'Bill', 'enclosure_id' => null, 'birth_date' => '2022-10-10', 'is_hand_reared' => false, 'weight_kg' => 0.8,
        'health_status' => HealthStatus::Healthy, 'tags' => ['crowd-favourite', 'juvenile'],
    ]);

    HealthCheck::factory()->for($this->simba)->count(2)->create(['weight_kg' => 180]);
    HealthCheck::factory()->for($this->nala)->create(['weight_kg' => 140]);

    $this->simba->feedings()->create(['food' => 'Beef', 'portion_kg' => 6, 'fed_at' => now()->subDay()]);
    $this->simba->feedings()->create(['food' => 'Beef', 'portion_kg' => 6, 'fed_at' => now()]);
    $this->nala->feedings()->create(['food' => 'Chicken', 'portion_kg' => 4, 'fed_at' => now()]);
});

/**
 * Runs a query-builder operator the way the QueryBuilder filter does and
 * returns the matching animal names.
 *
 * @return list<string>
 */
function animalsMatching(Operator $operator): array
{
    return $operator->applyToBaseQuery(Animal::query())->orderBy('name')->pluck('name')->all();
}

it('filters animals by species through the relationship select filter', function () {
    livewire(ListAnimals::class)
        ->filterTable('species', [$this->meerkat->getKey()])
        ->assertCanSeeTableRecords([$this->bill])
        ->assertCanNotSeeTableRecords([$this->simba, $this->nala]);
});

it('filters animals with and without an enclosure through the ternary filter', function () {
    livewire(ListAnimals::class)
        ->filterTable('enclosure_id', false)
        ->assertCanSeeTableRecords([$this->bill])
        ->assertCanNotSeeTableRecords([$this->simba, $this->nala])
        ->filterTable('enclosure_id', true)
        ->assertCanSeeTableRecords([$this->simba, $this->nala])
        ->assertCanNotSeeTableRecords([$this->bill]);
});

it('filters hand-reared animals through the boolean ternary filter', function () {
    livewire(ListAnimals::class)
        ->filterTable('is_hand_reared', true)
        ->assertCanSeeTableRecords([$this->nala])
        ->assertCanNotSeeTableRecords([$this->simba, $this->bill]);
});

it('filters animals by tag with a JSON contains query', function () {
    skipOnMongoDb('whereJsonContains has no MongoDB compiler; use where("tags", "all", [...]) instead');

    livewire(ListAnimals::class)
        ->filterTable('tags', ['tags' => ['juvenile']])
        ->assertCanSeeTableRecords([$this->bill])
        ->assertCanNotSeeTableRecords([$this->simba, $this->nala]);
})->group('mongodb-gap');

it('applies text constraints on own and relationship attributes', function () {
    $ownName = ContainsOperator::make()
        ->constraint(TextConstraint::make('name'))
        ->settings(['text' => 'IMB'])
        ->inverse(false);

    $speciesName = StartsWithOperator::make()
        ->constraint(TextConstraint::make('species.name'))
        ->settings(['text' => 'african'])
        ->inverse(false);

    $notLion = ContainsOperator::make()
        ->constraint(TextConstraint::make('species.name'))
        ->settings(['text' => 'lion'])
        ->inverse();

    expect(animalsMatching($ownName))->toBe(['Simba'])
        ->and(animalsMatching($speciesName))->toBe(['Nala', 'Simba'])
        ->and(animalsMatching($notLion))->toBe(['Bill']);
});

it('applies a number constraint on an aggregated relationship attribute', function () {
    skipUntilFilamentDriverHooks('whereRelationAggregate');

    $heavyChecks = IsMinOperator::make()
        ->constraint(NumberConstraint::make('healthChecks.weight_kg'))
        ->settings(['number' => 300, 'aggregate' => 'sum']);

    $averageAtLeast = IsMinOperator::make()
        ->constraint(NumberConstraint::make('healthChecks.weight_kg'))
        ->settings(['number' => 150, 'aggregate' => 'avg']);

    expect(animalsMatching($heavyChecks))->toBe(['Simba'])
        ->and(animalsMatching($averageAtLeast))->toBe(['Simba']);
})->group('mongodb-hook');

it('applies relationship count and membership constraints', function () {
    $twoChecks = HasMinOperator::make()
        ->constraint(RelationshipConstraint::make('healthChecks'))
        ->settings(['count' => 2]);

    $noChecks = IsEmptyOperator::make()
        ->constraint(RelationshipConstraint::make('healthChecks'));

    $isMeerkat = IsRelatedToOperator::make()
        ->constraint(RelationshipConstraint::make('species')->multiple())
        ->settings(['values' => [$this->meerkat->getKey()]]);

    expect(animalsMatching($twoChecks))->toBe(['Simba'])
        ->and(animalsMatching($noChecks))->toBe(['Bill'])
        ->and(animalsMatching($isMeerkat))->toBe(['Bill']);
});

it('applies a number constraint on an aggregated embedded relationship attribute', function () {
    skipUntilFilamentDriverHooks('whereRelationAggregate');

    $largeFeedings = IsMinOperator::make()
        ->constraint(NumberConstraint::make('feedings.portion_kg'))
        ->settings(['number' => 10, 'aggregate' => 'sum']);

    $averageAtLeast = IsMinOperator::make()
        ->constraint(NumberConstraint::make('feedings.portion_kg'))
        ->settings(['number' => 5, 'aggregate' => 'avg']);

    expect(animalsMatching($largeFeedings))->toBe(['Simba'])
        ->and(animalsMatching($averageAtLeast))->toBe(['Simba']);
})->group('mongodb-hook');

it('applies embedded relationship count constraints', function () {
    $twoFeedings = HasMinOperator::make()
        ->constraint(RelationshipConstraint::make('feedings'))
        ->settings(['count' => 2]);

    $noFeedings = IsEmptyOperator::make()
        ->constraint(RelationshipConstraint::make('feedings'));

    expect(animalsMatching($twoFeedings))->toBe(['Simba'])
        ->and(animalsMatching($noFeedings))->toBe(['Bill']);
});

it('applies date, boolean and select constraints', function () {
    $bornIn2018 = IsYearOperator::make()
        ->constraint(DateConstraint::make('birth_date'))
        ->settings(['year' => 2018]);

    $handReared = IsTrueOperator::make()
        ->constraint(BooleanConstraint::make('is_hand_reared'));

    $underObservation = IsOperator::make()
        ->constraint(SelectConstraint::make('health_status')->options(HealthStatus::class))
        ->settings(['value' => HealthStatus::UnderObservation->value]);

    expect(animalsMatching($bornIn2018))->toBe(['Nala'])
        ->and(animalsMatching($handReared))->toBe(['Nala'])
        ->and(animalsMatching($underObservation))->toBe(['Nala']);
});
