# Filament on MongoDB: compatibility notes

What breaks, what works through Filament's driver hooks, and what to use instead when the zoo domain runs on MongoDB. Every claim here is checked against the installed vendor sources and the tagged tests.

## Versions and sources of truth

Verified against the installed vendors (2026-12-03):

- **filament/filament** `5.99.x-dev`, branch `poc/unsupported-database-5x` from `https://github.com/paulinevos/filament` — a rebase of [filamentphp/filament#20442](https://github.com/filamentphp/filament/pull/20442) ("support unsupported database drivers") onto 5.x. Its own documentation is `vendor/filament/filament/docs/09-advanced/07-database-compatibility.md`.
- **mongodb/laravel-mongodb** `5.x-dev` (commit `21e84ce`) — implements `getOrders()`, `orderByRelationAggregate()`, `whereRelationAggregate()`, `newUnattachedQuery()` and through relations itself.
- **laravel/framework** `^13.17`.

The gate Filament uses is `Filament\Support\is_database_driver_supported()` (`packages/support/src/helpers.php`), which returns `false` for the `mongodb` driver, plus `method_exists()` checks for the hook methods. The hooks must be real public methods on the Eloquent builder or relation class — macros and `__call()` are not detected.

## How this demo switches connections

`ZOO_DB_CONNECTION` (`config/zoo.php`) picks the zoo connection. `App\Support\Database\ZooModelAlias` aliases the models' base class to Laravel's or laravel-mongodb's `Model`; zoo migrations run on the zoo connection through `App\Support\Database\ZooMigration`. Users, sessions, cache, queues and Filament's own tables (including export/import bookkeeping) always stay on the default SQLite connection. Features without a MongoDB code path are removed per connection by `App\Support\Database\MongoDbGaps::sqlOnly()`.

## Status overview

| Status | Features |
|---|---|
| Works as-is | Column search and sort on own, relationship, nested-relationship and embedded-document attributes; `SelectFilter` (relationship, searchable, preload, multiple); `TernaryFilter` (relationship, nullable); QueryBuilder Text, Boolean, Select, Date, plain Number, and Relationship-count constraints; display grouping (including relationship and date groups, collapsible); pagination in all modes including cursor and `all`; aggregate display columns over referenced relations (`counts`, `exists`, `avg`, `sum`, `min`, `max`, aliased and constrained); embedded-document display columns; `Select->relationship()`, `CheckboxList`, `Repeater->relationship()`, `MorphToSelect`; `AssociateAction`/`DissociateAction`; `AttachAction`/`DetachAction`/`sync` with the ID-array pivot (without pivot values); `unique`/`exists` validation via laravel-mongodb's presence verifier; `KeyValue` and `TagsInput` on native BSON arrays; global search |
| Works through the driver hooks | Implemented by laravel-mongodb: `getOrders()`, `orderByRelationAggregate()` (sorting by every aggregate function including aliases and callbacks), `whereRelationAggregate()` (the QueryBuilder aggregate constraint), `BelongsToMany::newUnattachedQuery()` (`TableSelect::ignoreRelatedRecords()`, `AttachAction::tableSelect()`), native `whereLike`. Prototyped in the demo (`app/Support/Database/MongoDb/`): `orderByRelation()` for relationship-column and group ordering, and `reorderRecords()` for table reordering |
| No code path yet — SQL-only in this demo | See the gaps below |

The prototypes left are `orderByRelation()` and `reorderRecords()` (`ZooMongoBuilder`, with `RelationLookup` and `RelationAggregate` helpers building `$lookup`/`$addFields` pipelines), exercised by `tests/Feature/MongoDb/DriverHooksTest.php`. With the POC Filament installed, every `mongodb-hook` feature test passes on MongoDB.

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
- **Aggregates over a through relation** between MongoDB models (`Species::healthChecks()`, a plain `hasManyThrough`, no pivot involved): *displaying* them works (`withCount('healthChecks')`, `withMax(...)` are hydrated after the fetch), but *sorting and filtering* by them (`orderByRelationAggregate()`, `whereRelationAggregate()`) throw from laravel-mongodb's `RelationLookup`: `HasManyThrough is not supported for relationship lookups. One lookup covers a single relationship hop`. This is a laravel-mongodb limitation, not a Filament gap; see the upstream fix below.

**Recommended usage on MongoDB:** use `has()`/`whereHas()` and eager loads on through relations, show aggregates with `counts()`/`max()` columns, compute them per record where a hybrid chain forbids it (as `VetsTable` does with `count()` in a state closure), and for a sortable, filterable aggregate column use a stored counter, described next.

**Upstream fix:** `RelationLookup` could chain one `$lookup` per hop for `HasManyThrough`/`HasOneThrough`. The demo's `orderByRelation()` prototype (`ZooMongoBuilder::lookupChain()`) already does exactly that for dot-notated relationship paths.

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

Upstream `CanReorderRecords::reorderTable()` writes the new order with one `update()` carrying a SQL `CASE` expression, which laravel-mongodb rejects. A hook for this is proposed in [filamentphp/filament#21245](https://github.com/filamentphp/filament/pull/21245) against the hooks PR: if the table's Eloquent builder defines `reorderRecords(string $keyColumn, string $orderColumn, array $orderedKeys)`, Filament calls it instead of the SQL expression. The query is already scoped to the table's filters and the reordered keys; `$orderedKeys` lists the record keys in their new order (reversed for descending tables), so the first key gets position 1.

The demo prototypes the hook in `ZooMongoBuilder::reorderRecords()` as a single `bulkWrite` of `updateOne` operations. Drag-and-drop and the up/down buttons work on MongoDB in `AnimalsTable` and `TicketTypesTable` (`mongodb-hook` tests). Without the hook Filament still runs the SQL expression. Reordering by a `BelongsToMany` pivot column is not covered; pivot values have no MongoDB storage anyway.

### Column summaries and grouped summaries

Upstream Filament wraps the table query as a derived table with `toSql()` and runs raw aggregate SQL over it, which breaks the whole page on MongoDB. **The POC branch replaces this with a driver-native fallback**: per-summary queries through the driver's own `sum()`/`avg()`/`count()`/`min()`/`max()`, and display-group summaries as separate group-scoped queries (including `whereDate()` date groups) instead of `groupByRaw()`. The demo runs its summarizers on MongoDB through `MongoDbGaps::enabledByDriverHooks()` (`AnimalsTable`, `SpeciesTable`, `TicketTypesTable`, `TicketSalesTable`), and the summary tests are tagged `mongodb-hook`.

**Decimal128 wrinkle:** `decimal:2` casts make laravel-mongodb return `Decimal128` from `sum()`/`avg()`, which breaks `Sum::summarize(): int|float|null`. `TicketTypesTable` coerces the value to float with `using()`, which is valid on SQL too.

**Limits:** the fallback rejects sources using `distinct()`, `groupBy()`, `having()`, or unions, which also applies to a MongoDB pipeline build.

### Custom filters with `whereJsonContains`

Not a Filament gap: Filament never calls `whereJson*`. The call lives in application filter closures, and laravel-mongodb has no compiler for `whereJsonContains`/`whereJsonLength`/`whereJsonContainsKey`. On MongoDB, tags are a native array, so use a Mongo filter instead: `$query->where('tags', 'all', $tags)`. The demo's tags filter does that per connection (`AnimalsTable::whereHasAllTags()`, `tests/Feature/Filament/Animals/AnimalsTableFilterTest.php`, passing on both drivers). Implementing the three methods in laravel-mongodb (`$all`, `$size`, `$exists`) would make the SQL form work unchanged.

### Embedded-relation aggregates

Aggregates over embedded relations work in full: display, constrained (`withCount(['feedings as recent_feedings_count' => $callback])`, PHPLARA-330) and sorting (PHPLARA-337). `AnimalsTable` shows `feedings_count`, `recent_feedings_count` and `feedings_max_portion_kg` on both drivers, all sortable.

One pitfall, now fixed in the demo prototype: when a query carries embedded aggregates, laravel-mongodb builds its own `aggregate` pipeline, and the `orderByRelation()` prototype lost its sort key in that path, so relationship-column sorts silently fell back to the default order. A real hook implementation must merge its sort into the driver's pipeline instead of assuming a `find`. `ZooMongoQueryBuilder::pipelineWithRelationStages()` shows how.

### Embedded documents in edit forms

Filament fills an edit form with every attribute of the record. On MongoDB an embedded relation (`Animal::feedings()`) is stored inside the document, and each embedded entry carries an `_id` that is an `ObjectId`. Livewire cannot hold an `ObjectId` in component state, so opening the edit page of a record that has embedded entries throws `Property type not supported in Livewire for property: [{"$oid": …}]`. Records without embedded entries (such as factory-made ones) open fine, which is why a test needs seeded or realistic data to catch it.

**Alternative:** drop the embedded attribute from the form data when the form has no field for it, as `EditAnimal::mutateFormDataBeforeFill()` does. If a form does edit embedded entries, convert the `ObjectId`s to strings before filling. Covered by `AnimalFormTest` ("edits an animal that already has health checks and feedings").

### MorphTo aggregates

laravel-mongodb's `QueriesRelationshipAggregates` throws a `LogicException` (`MorphTo is not supported for relation aggregates.`). This is not a MongoDB gap: Laravel itself has no meaningful aggregate over a `MorphTo` (on SQLite `withCount('noteable')` compiles to nonsense SQL), because the related table depends on the row. Query each morph type separately, as `VetsTable`'s computed column does. `NoteResource` uses only plain MorphTo columns and `MorphToSelect`, which work.

### Sorting by aggregate aliases and relationship columns without the hooks

On plain Filament, `orderBy('health_checks_count')` fails on MongoDB (a hydrated alias cannot be ordered), and a dotted `orderBy('species.name')` sorts an embedded field path, not a relationship. **Alternative:** the POC's `orderByRelationAggregate()` (implemented by laravel-mongodb) and `orderByRelation()` (demo prototype) hooks.

### `distinct()` semantics

`distinct()` exists but differs: `distinct()->get()` returns full documents, and `distinct()` combined with `paginate()` throws. Upstream Filament's `RelationshipJoiner::prepareQueryForNoConstraints()` applied `distinct()->select('keepers.*')` unconditionally, which emptied **every** BelongsToMany option list on MongoDB (`Select`, `CheckboxList`, `AttachAction`, `SelectFilter->relationship()`) and broke `TableSelect` with "Distinct queries cannot be used for pagination". **Fixed in the POC:** the select/distinct now only applies when a pivot join exists, which is a no-op on MongoDB. The POC also adds the `getOrders()` hook so a driver can expose its order clauses in Laravel's list shape; laravel-mongodb implements it.

### Raw-SQL query-builder surface

laravel-mongodb's query builder throws `BadMethodCallException` ("This method is not supported by MongoDB") for `whereColumn`, `groupByRaw`, `having*`, `orderByRaw`, `toSql` (use `toMql()`), `union` and `whereIntegerInRaw`, and has no compiler for `whereJsonContains`. SQL-string helpers (`join*`, `selectRaw`) have no MongoDB equivalent either (not individually verified here). Filament features that reach them are exactly the gaps above. `whereRaw()` exists but takes a Mongo filter document. **Alternative:** gate the components behind `MongoDbGaps::sqlOnly()`; use `whereRaw([...])` with Mongo filters for custom logic.

### Export and Import

In this demo export and import work on MongoDB **because the bookkeeping models** (`Filament\Actions\Exports\Models\Export`, `…\Imports\Import`, failed-row models) **stay on the default SQLite connection**; the record query half (`orderedChunkById`, `EloquentSerialize` of a MongoDB builder, aggregate export columns) pass in the test suite. If the bookkeeping models were moved to MongoDB, `lockForUpdate()`, `Expression('processed_rows + n')` arithmetic and the CSV chunking would need their own driver paths — not verified, and not required here. Demo: `AnimalExporter`/`AnimalImporter`, `tests/Feature/Filament/Animals/AnimalsTableGroupingTest.php` (export test, runs on both).

### Other Laravel-level notes

- `RefreshDatabase`/`DatabaseTransactions` do not work on MongoDB. The demo ships `Tests\Support\RefreshZooDatabase`: SQLite keeps per-test transactions, MongoDB collections are dropped once and emptied before every test.
- The `array` cast is deprecated on laravel-mongodb (serialises to a JSON string and breaks dot paths). `Animal::jsonColumnCasts()` applies it on SQL only and stores native BSON arrays/documents on MongoDB.
- The `decimal:2` cast stores `Decimal128` on MongoDB.
- Schema calls that cannot map (`$table->id()`, `string()`, `foreignId()`) run as no-ops in MongoDB migrations; `unique`/`index` create real indexes. Zoo migrations use `App\Support\Database\ZooMigration` to target the zoo connection.
- `_id` is an ObjectId exposed as a string `id`; route keys and string-compare handling follow from that (`DocumentModel`). Edit/view routes with ObjectId route keys work.

## Where the demo gates features

`app/Support/Database/MongoDbGaps.php`:

- `sqlOnly(array $components)` — removes components on MongoDB. No call sites at the moment: every case that needed it is now covered by the hooks or by a per-connection query.
- `supportedByDriverHooks()` — true on SQL, and on MongoDB once Filament exposes `is_database_driver_supported()`; used by `EnclosureForm` so `TableSelect::ignoreRelatedRecords()` turns on with the POC Filament.
- `enabledByDriverHooks(array $components)` — keeps components on SQL, and on MongoDB once Filament exposes the hooks; used for the table summarizers.
- `filamentHasDriverHooks()` — the feature detection itself.

## Test groups on a MongoDB run

| Group | Tests | Current state (2026-12-03) |
|---|---|---|
| `mongodb-hook` | 28 tags, see `grep -r "mongodb-hook" tests` | Run on MongoDB with the POC Filament; all pass |
| `mongodb-gap` | 3 tags, see `grep -r "mongodb-gap" tests` | Skipped on MongoDB with the reason |
| `tests/Feature/MongoDb/DriverHooksTest.php` | 15 | Prototype and hook tests, MongoDB only |

## Run the hooks POC

For Filament maintainers. Verified against `.env.example`, `config/database.php`, `config/zoo.php` and `phpunit.mongodb.xml`.

```bash
git clone https://github.com/paulinevos/filament-demo.git
cd filament-demo && git switch mongo

./setup.sh    # sets up both demos in one go; the steps below are the manual MongoDB-only route

# Filament comes from the VCS repository already registered in composer.json
# ("filament-hooks": https://github.com/paulinevos/filament, branch
# poc/unsupported-database-5x — a rebase of filamentphp/filament#20442 onto 5.x).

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
