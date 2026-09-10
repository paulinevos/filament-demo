# Filament on MongoDB: compatibility notes

What breaks, what works through Filament's driver hooks, and what to use instead when the zoo domain runs on MongoDB. Every claim here is checked against the installed vendor sources and the tagged tests, not just the research log — see [filament-mongodb-compatibility.md](filament-mongodb-compatibility.md) for the original research snapshot (2026-09-10). A few of its findings are superseded; they are marked as such below.

## Versions and sources of truth

Verified against the installed vendors (2026-12-02):

- **filament/filament** `5.99.x-dev`, branch `poc/unsupported-database-5x` from `https://github.com/paulinevos/filament` — a rebase of [filamentphp/filament#20442](https://github.com/filamentphp/filament/pull/20442) ("support unsupported database drivers") onto 5.x. Its own documentation is `vendor/filament/filament/docs/09-advanced/07-database-compatibility.md`.
- **mongodb/laravel-mongodb** `5.x-dev` (commit `71d22cab`) — newer than the 5.11 snapshot in the research log; it has since gained through-relation support between MongoDB models (see below).
- **laravel/framework** `^13.17`.

The gate Filament uses is `Filament\Support\is_database_driver_supported()` (`packages/support/src/helpers.php`), which returns `false` for the `mongodb` driver, plus `method_exists()` checks for the hook methods. The hooks must be real public methods on the Eloquent builder or relation class — macros and `__call()` are not detected.

## How this demo switches connections

`ZOO_DB_CONNECTION` (`config/zoo.php`) picks the zoo connection. `App\Support\Database\ZooModelAlias` aliases the models' base class to Laravel's or laravel-mongodb's `Model`; zoo migrations run on the zoo connection through `App\Support\Database\ZooMigration`. Users, sessions, cache, queues and Filament's own tables (including export/import bookkeeping) always stay on the default SQLite connection. Features without a MongoDB code path are removed per connection by `App\Support\Database\MongoDbGaps::sqlOnly()`.

## Status overview

| Status | Features |
|---|---|
| Works as-is | Column search and sort on own, relationship, nested-relationship and embedded-document attributes; `SelectFilter` (relationship, searchable, preload, multiple); `TernaryFilter` (relationship, nullable); QueryBuilder Text, Boolean, Select, Date, plain Number, and Relationship-count constraints; display grouping (including relationship and date groups, collapsible); pagination in all modes including cursor and `all`; aggregate display columns over referenced relations (`counts`, `exists`, `avg`, `sum`, `min`, `max`, aliased and constrained); embedded-document display columns; `Select->relationship()`, `CheckboxList`, `Repeater->relationship()`, `MorphToSelect`; `AssociateAction`/`DissociateAction`; `AttachAction`/`DetachAction`/`sync` with the ID-array pivot (without pivot values); `unique`/`exists` validation via laravel-mongodb's presence verifier; `KeyValue` and `TagsInput` on native BSON arrays; global search |
| Works through the driver hooks (prototype in `app/Support/Database/MongoDb/`) | `whereLike` (already native in laravel-mongodb); `orderByRelation` for relationship-column and group ordering; `orderByRelationAggregate` for sorting by every aggregate function including aliases and callbacks; `whereRelationAggregate` for the QueryBuilder aggregate constraint; `BelongsToMany::newUnattachedQuery()` (laravel-mongodb) for `TableSelect::ignoreRelatedRecords()` and `AttachAction::tableSelect()` |
| No code path yet — SQL-only in this demo | See the gaps below |

The prototype (`ZooMongoBuilder`, `ZooMongoQueryBuilder`, `RelationLookup`, `RelationAggregate`, `ZooMongoBelongsToMany`) implements the hooks with `$lookup`/`$addFields`/`$match` pipelines and is exercised by `tests/Feature/MongoDb/DriverHooksTest.php`. With the POC Filament installed, the 24 `mongodb-hook` feature tests run on MongoDB; as of 2026-12-02, 9 pass and 14 fail — the prototype's pipeline approach still has rough edges around Filament's real call sites (relationship sorts, group ordering, aggregate sorts, embedded-relation aggregate constraints, and the unattached-records select).

## Gaps and recommended alternatives

### SQL-shaped relationships: pivot data and through relations

Both limitations have one cause. In SQL a relationship can carry extra data or extra hops because rows are joined at query time: a pivot table holds columns of its own (`role`, `assigned_at`), and a through relation walks an intermediate table (species to animals to health checks). laravel-mongodb stores a relationship as plain references (ID arrays, foreign keys) and has no join table and no multi-hop lookup, so anything that needs the extra column or the second hop has nothing to read.

The MongoDB answer is the same for both: **store the data where it is read.** Put the pivot columns on the related document (or a dedicated collection), and put the through-relation answer on the parent as a stored value, such as a counter. Both trade a little write-time work for plain attributes that Filament can search, sort and summarize without hooks.

| | Pivot data | Through relations |
|---|---|---|
| What is missing | Storage for pivot columns | A second relationship hop in aggregate lookups |
| What still works | `attach`/`detach`/`sync` by ID, `newUnattachedQuery()` hook | Eager loads, `has()`/`whereHas()`, between MongoDB models and on hybrid chains |
| MongoDB way | Model the extra data on the related document | Stored counter (or the grandparent key on the child) |

#### Pivot data (`BelongsToMany`)

laravel-mongodb stores a BelongsToMany as ID arrays on both documents; there is no pivot document. `withPivot()`, `wherePivot()`, `updateExistingPivot()`, `withTimestamps()` are inert, and `attach($id, $values)` drops the values. Any Filament usage that reads or writes pivot columns therefore has nothing to store or show: `pivot.*` columns on a relation manager, pivot form fields in `AttachAction`, `syncWithPivotValues()`. Also note `getTable()` on the relation returns the related collection. `newUnattachedQuery()`, the hook for unattached records, is implemented by laravel-mongodb's `BelongsToMany` itself.

**Alternative:** attach/detach/sync by ID work. Model the extra data on the related document (an `assignments` array or a dedicated collection) instead of pivot columns, or keep the relationship on a SQL connection. Pivot-data cases are out of scope in this demo and used only to document the limitation (`tests/Feature/Filament/EnclosureResourceTest.php`, group `mongodb-gap`). The POC docs add a second hard boundary: `allowDuplicates()` needs independently addressable pivot records and cannot be supported by `newUnattachedQuery()` alone.

#### Through relations

`5.x-dev` supports `HasManyThrough`/`HasOneThrough` between MongoDB models (`tests/Feature/ThroughRelationsTest.php`) and, since PHPLARA-332 ([mongodb/laravel-mongodb#3695](https://github.com/mongodb/laravel-mongodb/pull/3695), merged 2026-12-03), a through relation declared on a **SQL** model whose chain lives in MongoDB (the hybrid case, `Vet::healthChecks()`):

- Eager loading, `has()` and `whereHas()` work. The Vets table filter `has('healthChecks')` is tested on MongoDB (`VetResourceTest`).
- Aggregating the hybrid chain, for example `withCount('healthChecks')`, throws `Aggregating the hybrid through relation to [...] from a SQL model is not supported: MongoDB cannot be queried inside a SQL subquery`. `VetResourceTest` asserts that message.
- **Aggregates over a through relation** (`counts('healthChecks')` on `Species`, a plain `hasManyThrough` between MongoDB models, no pivot involved) throw from laravel-mongodb's `RelationLookup`: `HasManyThrough is not supported for relationship lookups. One lookup covers a single relationship hop`. Through relations themselves work (`ThroughRelationsTest`); only the aggregate lookup is single-hop.

**Recommended usage on MongoDB:** use `has()`/`whereHas()` and eager loads on through relations, compute aggregates per record (as `VetsTable` does with `count()` in a state closure), and for a sortable, filterable aggregate column use a stored counter, described next.

##### The MongoDB way: a stored counter instead of an aggregate over a through relation

Through relations exist to emulate SQL joins, and a count over one is a join plus a group. MongoDB's answer is to store the answer where it is read (the *computed pattern*). The demo does this for `Species::health_checks_count`:

| Piece | Where |
|---|---|
| Counter column, default `0` | `database/migrations/2026_12_03_132449_add_health_checks_count_to_species_table.php`, default in `Species::$attributes` |
| Recompute from the source of truth | `Species::refreshHealthChecksCount()` (counts the health checks of the species' animals, writes straight to the query so a stale in-memory copy cannot skip the write) |
| Keep it in sync | `HealthCheckObserver` (`created`, `deleted`), `AnimalObserver` (species change, `deleted`) |
| Seeding runs without model events | `HealthCheckSeeder` refreshes every species at the end |
| Repair drift | `php artisan zoo:refresh-counters` recomputes every species counter (`RefreshZooCountersCommand`, tested in `RefreshZooCountersCommandTest`) |
| Filament column | `TextColumn::make('health_checks_count')->sortable()`, a plain attribute, so sorting, filtering and summaries need no hook and no lookup |
| Tests | `tests/Feature/SpeciesHealthCheckCountTest.php`, `SpeciesResourceTest` (both drivers) |

Trade-off: writes pay for reads. Every path that changes the data must refresh the counter (an observer does not see `insert()`, `query()->delete()` or writes outside Eloquent), so keep a command or job that recomputes all counters (the demo has `zoo:refresh-counters`). Recomputing instead of incrementing makes that safe to run at any time.

Alternatives when a counter does not fit: store the grandparent key on the child (`species_id` on each health check) so it becomes an ordinary `hasMany`, or aggregate over the first hop only (`counts('animals')`).

### Reorderable tables

`CanReorderRecords` writes the new order with a SQL `CASE` expression inside `update()` (`vendor/filament/filament/packages/tables/src/Concerns/CanReorderRecords.php`), which laravel-mongodb rejects. Unchanged in the POC.

**Alternative:** drop `->reorderable()` on MongoDB and order by an indexed `sort_order` column maintained in the form (`defaultSort('sort_order')`, as on `TicketTypesTable` without drag-and-drop).

### Column summaries and grouped summaries

Upstream Filament wraps the table query as a derived table with `toSql()` and runs raw aggregate SQL over it, which breaks the whole page on MongoDB. **The POC branch replaces this with a driver-native fallback**: per-summary queries through the driver's own `sum()`/`avg()`/`count()`/`min()`/`max()`, and display-group summaries as separate group-scoped queries (including `whereDate()` date groups) instead of `groupByRaw()`. The demo runs its summarizers on MongoDB through `MongoDbGaps::enabledByDriverHooks()` (`AnimalsTable`, `SpeciesTable`, `TicketTypesTable`, `TicketSalesTable`), and the summary tests are tagged `mongodb-hook`.

**Decimal128 wrinkle:** `decimal:2` casts make laravel-mongodb return `Decimal128` from `sum()`/`avg()`, which breaks `Sum::summarize(): int|float|null`. `TicketTypesTable` coerces the value to float with `using()`, which is valid on SQL too.

**Limits:** the fallback rejects sources using `distinct()`, `groupBy()`, `having()`, or unions, which also applies to a MongoDB pipeline build.

### Custom filters with `whereJsonContains`

laravel-mongodb has no compiler for `whereJsonContains`/`whereJsonLength`/`whereJsonContainsKey` (verified: no implementation in `vendor/mongodb/laravel-mongodb/src`).

**Alternative:** a Mongo filter array — `$query->where('tags', 'all', $tags)` — in the filter's `query()` closure, or a QueryBuilder `TextConstraint` on the array field. Demo: the tags filter on `AnimalsTable` (`tests/Feature/Filament/Animals/AnimalsTableFilterTest.php`, group `mongodb-gap`).

### Embedded-relation aggregates

Display aggregation over embedded relations works (laravel-mongodb hydrates `feedings_count`/`feedings_max_portion_kg` post-fetch). What does not:

- Constrained aggregates of an embedded relation throw (`withCount(['feedings as recent_feedings_count' => $callback])`) — PHPLARA-330.
- `orderByRelationAggregate()` does not support embedded relations yet — PHPLARA-337.

**Alternative:** keep embedded aggregate *sorting* columns behind `MongoDbGaps::sqlOnly()` (the demo keeps `recent_feedings_count` entirely SQL-only), or promote the embedded relation to a referenced collection when you need constrained aggregates. Demo: `AnimalsTable`, `tests/Feature/Filament/Animals/AnimalsTableSortTest.php`, `tests/Feature/MongoDb/DriverHooksTest.php`.

### Embedded documents in edit forms

Filament fills an edit form with every attribute of the record. On MongoDB an embedded relation (`Animal::feedings()`) is stored inside the document, and each embedded entry carries an `_id` that is an `ObjectId`. Livewire cannot hold an `ObjectId` in component state, so opening the edit page of a record that has embedded entries throws `Property type not supported in Livewire for property: [{"$oid": …}]`. Records without embedded entries (such as factory-made ones) open fine, which is why a test needs seeded or realistic data to catch it.

**Alternative:** drop the embedded attribute from the form data when the form has no field for it, as `EditAnimal::mutateFormDataBeforeFill()` does. If a form does edit embedded entries, convert the `ObjectId`s to strings before filling. Covered by `AnimalFormTest` ("edits an animal that already has health checks and feedings").

### MorphTo aggregates

`QueriesRelationshipAggregates` throws `MorphTo is not supported for relation aggregates.` — MorphTo is excluded from the aggregate allow-list. **Alternative:** query each morph type separately, as `VetsTable`'s computed column does for counts; the demo avoids MorphTo aggregate columns (`NoteResource` uses only plain MorphTo columns and `MorphToSelect`, which work).

### Sorting by aggregate aliases and relationship columns without the hooks

`orderBy('health_checks_count')` throws a `LogicException` (laravel-mongodb cannot order by a hydrated alias), and a dotted `orderBy('species.name')` sorts an embedded field path, not a relationship. **Alternative:** the `orderByRelation()` / `orderByRelationAggregate()` hooks from the prototype. Without them, sortable aggregate/relationship columns must be dropped on MongoDB.

### `distinct()` semantics

`distinct()` exists but differs: `distinct()->get()` returns full documents, and `distinct()` combined with `paginate()` throws. Upstream Filament's `RelationshipJoiner::prepareQueryForNoConstraints()` applied `distinct()->select('keepers.*')` unconditionally, which emptied **every** BelongsToMany option list on MongoDB (`Select`, `CheckboxList`, `AttachAction`, `SelectFilter->relationship()`) and broke `TableSelect` with "Distinct queries cannot be used for pagination". **Fixed in the POC:** the select/distinct now only applies when a pivot join exists, which is a no-op on MongoDB. The POC also adds the `getOrders()` hook so a driver can expose its order clauses in Laravel's list shape; laravel-mongodb does not implement it yet, so Filament still reads `orders` in the wrong shape (`[column => 1|-1]`) and harmlessly appends an `_id` sort — worth implementing upstream.

### laravel-mongodb grammar bug: renamed sort keys lose their position

`Query\Grammar::prepareFieldsForQuery()` rewrites `traits->colour` to `traits.colour` by unsetting the old key and appending the new one, moving that sort to the end of the order list. With Filament's secondary default sort appended, the requested sort is silently lost (`{"name":1,"_id":1,"traits.colour":1}`). Demo: `tests/Feature/Filament/Animals/AnimalsTableSortTest.php`, group `mongodb-bug`. **Alternative:** none at app level; report upstream. `getOrders()` on the builder would also bypass Filament's own orders inspection.

### Raw-SQL query-builder surface

These Laravel methods throw at call time or execution on laravel-mongodb: `whereColumn`, `whereExists` (sub-select form), `join*`, `selectRaw` (SQL strings), `groupByRaw`, `having*`, `orderByRaw`, `toSql`, `union`, `inRandomOrder`, `whereJsonContains`. Filament features that reach them are exactly the gaps above. `whereRaw()` exists but takes a Mongo filter document. **Alternative:** gate the components behind `MongoDbGaps::sqlOnly()`; use `whereRaw([...])` with Mongo filters for custom logic.

### Export and Import

In this demo export and import work on MongoDB **because the bookkeeping models** (`Filament\Actions\Exports\Models\Export`, `…\Imports\Import`, failed-row models) **stay on the default SQLite connection**; the record query half (`orderedChunkById`, `EloquentSerialize` of a MongoDB builder, aggregate export columns) passed the test run in the research log. If the bookkeeping models were moved to MongoDB, `lockForUpdate()`, `Expression('processed_rows + n')` arithmetic and the CSV chunking would need their own driver paths — not verified, and not required here. Demo: `AnimalExporter`/`AnimalImporter`, `tests/Feature/Filament/Animals/AnimalsTableGroupingTest.php` (export test, runs on both).

### Other Laravel-level notes

- `RefreshDatabase`/`DatabaseTransactions` do not work on MongoDB. The demo ships `Tests\Support\RefreshZooDatabase`: SQLite keeps per-test transactions, MongoDB collections are dropped once and emptied before every test.
- The `array` cast is deprecated on laravel-mongodb (serialises to a JSON string and breaks dot paths). `Animal::jsonColumnCasts()` applies it on SQL only and stores native BSON arrays/documents on MongoDB.
- The `decimal:2` cast stores `Decimal128` on MongoDB.
- Schema calls that cannot map (`$table->id()`, `string()`, `foreignId()`) run as no-ops in MongoDB migrations; `unique`/`index` create real indexes. Zoo migrations use `App\Support\Database\ZooMigration` to target the zoo connection.
- `_id` is an ObjectId exposed as a string `id`; route keys and string-compare handling follow from that (`DocumentModel`). Edit/view routes with ObjectId route keys work.

## Where the demo gates features

`app/Support/Database/MongoDbGaps.php`:

- `sqlOnly(array $components)` — removes components on MongoDB. Call sites: `AnimalsTable` (recent-feedings count column), `EnclosureForm` (via `supportedByDriverHooks()` for `ignoreRelatedRecords()`).
- `supportedByDriverHooks()` — true on SQL, and on MongoDB once Filament exposes `is_database_driver_supported()`; used by `EnclosureForm` so `TableSelect::ignoreRelatedRecords()` turns on with the POC Filament.
- `enabledByDriverHooks(array $components)` — keeps components on SQL, and on MongoDB once Filament exposes the hooks; used for the table summarizers.
- `filamentHasDriverHooks()` — the feature detection itself.

## Test groups on a MongoDB run

| Group | Tests | Current state (2026-12-02) |
|---|---|---|
| `mongodb-hook` | see `grep -r "group('mongodb-hook')" tests` | Run on MongoDB now that the POC Filament ships the hooks; all pass on the last full run (121 passed, 22 skipped) |
| `mongodb-gap` | see `grep -r "group('mongodb-gap')" tests` | Skipped on MongoDB with the reason |
| `mongodb-bug` | 1 | laravel-mongodb grammar defect |
| `tests/Feature/MongoDb/DriverHooksTest.php` | 13 | Prototype direct tests, MongoDB only |

## Run the hooks POC

For Filament maintainers. Verified against `.env.example`, `config/database.php`, `config/zoo.php` and `phpunit.mongodb.xml`.

```bash
git clone https://github.com/paulinevos/filament-demo.git
cd filament-demo && git switch mongo

# Filament comes from the VCS repository already registered in composer.json
# ("filament-hooks": https://github.com/paulinevos/filament, branch
# poc/unsupported-database-5x — a rebase of filamentphp/filament#20442 onto 5.x).
./setup.sh    # sets up both demos in one go; the steps below are the manual MongoDB-only route

composer install
npm install && npm run build   # the page tests need the Vite manifest

# Local MongoDB; the test database is filament_demo_test, the demo database filament_demo.
mongod --dbpath storage/mongodb --port 27017 --bind_ip 127.0.0.1 --fork --logpath storage/logs/mongod.log

cp .env.example .env
php artisan key:generate
# .env: set ZOO_DB_CONNECTION=mongodb (MONGODB_URI defaults to mongodb://127.0.0.1:27017).
# The default SQLite connection keeps users, sessions and Filament's own tables.

php artisan migrate --seed   # zoo migrations run on MongoDB; the seeder resets its own data
# Browse the panel at /admin, or reseed any time with:
# ZOO_DB_CONNECTION=mongodb php artisan migrate:fresh --seed

vendor/bin/pest --configuration=phpunit.mongodb.xml                    # whole suite, zoo models on MongoDB
vendor/bin/pest --configuration=phpunit.mongodb.xml --group=mongodb-hook    # only the driver-hook feature tests
vendor/bin/pest --configuration=phpunit.mongodb.xml tests/Feature/MongoDb   # the hook prototype itself
```

On plain SQLite (`php artisan test --compact`) everything passes; the MongoDB configuration is what surfaces the gaps above.
