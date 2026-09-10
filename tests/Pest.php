<?php

use App\Models\User;
use App\Support\Database\MongoDbGaps;
use App\Support\Database\ZooModelAlias;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\RefreshZooDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshZooDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert various things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every test file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function actingAsAdmin(): User
{
    $user = User::factory()->create();

    test()->actingAs($user);

    return $user;
}

/**
 * @param  array<string, mixed>  $parameters
 */
function livewire(string $component, array $parameters = []): Testable
{
    return Livewire::test($component, $parameters);
}

function usesMongoDb(): bool
{
    return ZooModelAlias::usesMongoDb();
}

/**
 * Marks a Filament feature that MongoDB can only serve through the driver
 * hooks of filamentphp/filament#20442. Skips on MongoDB until the installed
 * Filament ships those hooks, so the run shows what is waiting on Filament.
 */
function skipUntilFilamentDriverHooks(string $hook): void
{
    if (MongoDbGaps::supportedByDriverHooks()) {
        return;
    }

    test()->markTestSkipped("Waiting on Filament driver hook {$hook}");
}

/**
 * Marks a Filament feature that has no MongoDB code path yet. Skipping with the
 * reason keeps the gap visible in the MongoDB test run instead of hiding it.
 */
function skipOnMongoDb(string $reason): void
{
    if (! usesMongoDb()) {
        return;
    }

    test()->markTestSkipped("MongoDB gap: {$reason}");
}
