# Filament × mongodb/laravel-mongodb compatibility

Research snapshot, 2026-09-10. Versions inspected: `filament/filament` 5.7.8 (installed; 5.8.1 and
4.13.1 released 2026-09-08), `mongodb/laravel-mongodb` 5.11.0, `laravel/framework` 13.30.1.

## 1. What Filament is offering

Filament's maintainer opened [filamentphp/filament#20442](https://github.com/filamentphp/filament/pull/20442)
("feat: support unsupported database drivers", branch `feat/unsupported-database-compatibility`,
base `4.x`, open on 2026-09-10). Documentation for it lives in
`docs/09-advanced/07-database-compatibility.md` on that branch.

The gate is **not** a type check on our builder class. It is:

```php
// packages/support/src/helpers.php (PR)
function is_database_driver_supported(ConnectionInterface $connection): bool
{
    return method_exists($connection, 'getDriverName')
        && in_array($connection->getDriverName(), ['mariadb', 'mysql', 'pgsql', 'sqlite', 'sqlsrv'], true);
}
```

plus `method_exists($query, 'orderByRelation')` etc. `MongoDB\Laravel\Connection::getDriverName()`
returns `mongodb` (`src/Connection.php:351`), so the gate opens for us. The hooks must be **real
public methods** on the Eloquent builder / relation class. Macros and `__call()` are not detected.

### The five hooks

| Hook (exact signature) | Filament call sites | Replaces |
|---|---|---|
| `whereLike(string\|Expression $column, string $value, bool $caseSensitive = false, string $boolean = 'and', bool $not = false): static` (standard Laravel method, always called, `caseSensitive` always `false`) | new helper `Filament\Support\apply_search_constraint()` used by table column search, table extra search, resource global search, `Select`, `SelectColumn`, `AttachAction`, `AssociateAction`, `MorphToSelect\Type`, QueryBuilder `Contains/StartsWith/EndsWith/Equals` operators | `where(lower(col) collate …, 'like', lower(term))` |
| `orderByRelation(string $relation, string $column, string $direction = 'asc'): static` (`$relation` may be dot-nested) | `RelationshipOrderer::orderQuery()` → relationship column sort, `Group::orderQuery()` | correlated `ORDER BY (SELECT col … LIMIT 1)` |
| `orderByRelationAggregate(string $relation, string\|Expression $column, string $function, string $direction = 'asc', ?Closure $callback = null): static` (`$function` ∈ avg, count, exists, max, min, sum; `$column = '*'` for count/exists) | `InteractsWithTableQuery::applySort()` for columns using `counts()/avg()/sum()/min()/max()/exists()`, including `'rel as alias' => Closure` | `ORDER BY rel_count` alias produced by `withCount()` |
| `whereRelationAggregate(string $relation, string $column, string $function, string $operator, float $value, ?Closure $callback = null): static` (`$function` ∈ avg, max, min, sum) | QueryBuilder `NumberConstraint` on a relationship attribute (`CanAggregateRelationships::applyAggregateComparison`) | `whereRaw("(select cast(sum(col) as …) …) >= ?")` |
| `BelongsToMany::newUnattachedQuery(): Builder` | `RelationshipJoiner::getUnattachedQuery()` → `TableSelect`, `ModalTableSelect`, `AttachAction::tableSelect()` excluding attached records | `whereNotExists(select 1 from pivot …)` |

Side effects of the PR that matter to MongoDB: relationship-column search moves from
`whereRelation()` to `whereHas()` + closure; `RelationshipJoiner::prepareQueryForNoConstraints()`
looks for a `JoinClause` whose table equals `$relationship->getTable()`, and on MongoDB `joins` is
null so the pivot-join surgery is a no-op.

## 2. Every driver-specific or SQL-shaped code path in Filament 5.7.8

None of the hooks exist in 5.7.8. They arrive when #20442 merges into 4.x and is merged up to 5.x.

| # | Filament feature | Code path (`vendor/filament/…`) | SQL technique | PR hook? |
|---|---|---|---|---|
| 1 | Searching (all kinds) | `support/src/helpers.php:254-348`; callers `tables/src/Columns/Concerns/InteractsWithTableQuery.php:56-125`, `tables/src/Table/Concerns/CanSearchRecords.php:180-240`, `filament/src/Resources/Resource/Concerns/HasGlobalSearch.php:171-252`, `forms/src/Components/Select.php:1442+`, `tables/src/Columns/SelectColumn.php:792+`, `actions/src/AttachAction.php:242+`, `actions/src/AssociateAction.php:224+`, `forms/src/Components/MorphToSelect/Type.php:70+` | `lower()`, `::text`, `json_extract`, `collate`, `like` | Yes (`whereLike`) |
| 2 | Search on relationship column (`species.name`) | `InteractsWithTableQuery.php:103-119` | `whereRelation` → PR: `whereHas` | Yes; needs `whereHas` |
| 3 | Search/sort on JSON attribute (`traits.colour`) | `InteractsWithTableQuery.php:127-134` rewrites `.` to `->` | JSON path `->` | No hook, but the MongoDB grammar treats `->` as `.` (`src/Query/Grammar.php:62-64`), so it works |
| 4 | Sort by relationship column | `support/src/Services/RelationshipOrderer.php` (`whereColumn`, `join`, `limit(1)->toBase()`); callers `InteractsWithTableQuery.php:154`, `tables/src/Grouping/Group.php:362` | correlated subquery | Yes (`orderByRelation`) |
| 5 | Sort by relationship aggregate column | `InteractsWithTableQuery.php::applySort` → `orderBy('animals_count')` | order by hydrated alias | Yes (`orderByRelationAggregate`) |
| 6 | Display aggregate columns (`counts()`, `sum()`, …) and `ExportColumn` aggregates | `tables/src/Columns/Concerns/CanAggregateRelatedModels`, `actions/src/Exports/ExportColumn.php:125-140` → `withCount/withSum/…` | Laravel core subselect | No hook needed: laravel-mongodb 5.11 hydrates post-fetch (PHPLARA-225, merged 2026-08-13) |
| 7 | Filter by relationship aggregate (QueryBuilder `NumberConstraint`) | `query-builder/src/Constraints/NumberConstraint/Operators/Concerns/CanAggregateRelationships.php:46-95` (`selectRaw("cast(…)")`, `whereRaw("(toSql()) op ?")`) | raw correlated subquery | Yes (`whereRelationAggregate`) |
| 8 | `TableSelect` / `ModalTableSelect` / `AttachAction::tableSelect()` excluding attached | `forms/src/Components/TableSelect/Livewire/TableSelectLivewireComponent.php:96-133` | `whereNotExists`, `whereColumn`, pivot keys | Yes (`newUnattachedQuery`) |
| 9 | `AttachAction` select search excluding attached | `actions/src/AttachAction.php:242-299` | `whereDoesntHave(inverse)` | Search yes; `whereDoesntHave` works |
| 10 | Relationship options for `SelectFilter` / `Select` / `CheckboxList` (preload) | `support/src/Services/RelationshipJoiner.php:26-105` (JoinClause mutation, `distinct()->select('t.*')`, `orders`, `getGrammar()`) | join surgery | No hook; no-op on MongoDB (no joins). `distinct()` semantics differ, verify |
| 11 | `SelectFilter` apply on relationship | `tables/src/Filters/SelectFilter.php:188-239` | `whereHas`, `whereIn(key)`, `orWhereDoesntHave` | No hook; works |
| 12 | `TernaryFilter` on relationship / nullable | `tables/src/Filters/TernaryFilter.php:82-133` | `whereRelation`, `whereNull` | No hook; works |
| 13 | Grouping by column / date / relationship (display, collapse, bulk-select group) | `Group::orderQuery():350-368`, `Group::scopeQueryByKey():395-427`, `tables/src/Concerns/CanGroupRecords.php:64`, `tables/src/Concerns/HasBulkActions.php:175` | order subquery, `whereHas`, `whereDate` | Ordering yes; rest works |
| 14 | Grouped summaries | `Group::groupQuery():328-348` `groupBy()` / `groupByRaw("date(col)")`, called from `tables/resources/views/index.blade.php:213` | GROUP BY on derived table | **No**: `groupByRaw` throws at call on MongoDB |
| 15 | Column summaries (Sum, Average, Count, Range, Values; page and all) | `tables/src/Concerns/CanSummarizeRecords.php:85-200` (`connection->table($query->toBase(), alias)->selectRaw("sum(x) as …")`, `groups[0]`, `getGrammar()`, `leftJoinRelationship`), `tables/src/Columns/Summarizers/Summarizer.php:72-169`, `Sum.php:29-32`, `Average.php`, `Count.php:34-75`, `Range.php:26-28`, `Values.php:17` | derived-table subquery plus raw aggregates | **No**: largest uncovered area |
| 16 | Reorderable tables | `tables/src/Concerns/CanReorderRecords.php:28-77` (`update([col => Expression('case when … end')])`, `getQueryGrammar()->wrap`, `escape`, `newPivotQuery()`) | SQL `CASE` inside `UPDATE` | **No** |
| 17 | Pagination (default, simple, cursor, all) | `tables/src/Concerns/CanPaginateRecords.php:36-52` (`toBase()->getCountForPagination()`) | count / limit-offset / cursor | No hook; laravel-mongodb supports all three. `distinct()` + `paginate()` throws |
| 18 | Default key sort | `tables/src/Concerns/CanSortRecords.php:119-140` inspects `getQuery()->orders[…]['column']` | qualified key | Works, but MongoDB stores `orders` as `[col => 1\|-1]`, so the check never matches and an `_id` sort is always appended (harmless; report upstream). Same shape assumption in `actions/src/Exports/Jobs/PrepareCsvExport.php:192` and `RelationshipJoiner.php:70` |
| 19 | Bulk actions on selection | `HasBulkActions.php:108-384` (`toBase()->pluck(qualifiedKey)`, `lazyById`, `wherePivotIn/NotIn`, `invade()->hydratePivotRelation`) | key pluck / chunk / pivot | Works without pivot; pivot variants no |
| 20 | `BelongsToMany` relation manager with pivot columns | `tables/src/Table/Concerns/HasQuery.php:116-142` (`'pivot.*'` selects, `aliasedPivotColumns()`), `tables/src/Concerns/HasRecords.php:83-89,194-221` (`wherePivot`, `hydratePivotRelation`) | pivot table columns | **No**: MongoDB has no pivot documents (`withPivot` / `wherePivot` / `updateExistingPivot` are inert, `src/Relations/BelongsToMany.php:52,69,192`) |
| 21 | `Select` / `CheckboxList` / `TableSelect` / `ModalTableSelect` saving `BelongsToMany` | `forms/src/Components/Select.php:1424-1436`, `CheckboxList.php:317-329`, `TableSelect.php:316-328`, `ModalTableSelect.php:672-684` (`detach`, `sync(detaching: false)`, `syncWithPivotValues`) | pivot writes | No hook; array-based pivot supports attach/detach/sync; pivot values are dropped |
| 22 | `Repeater->relationship()` (HasMany) | `forms/src/Components/Repeater.php:1000-1255` | portable | Works |
| 23 | `MorphToSelect`, MorphTo columns | `forms/src/Components/MorphToSelect/Type.php` | search plus MorphTo | Search yes; MorphTo loading supported; MorphTo aggregates throw (`src/Helpers/QueriesRelationshipAggregates.php:305-310`) |
| 24 | QueryBuilder `DateConstraint` | `query-builder/src/Constraints/DateConstraint/Operators/*` | `whereDate/whereMonth/whereYear` | No hook; MongoDB implements all (`src/Query/Builder.php:1608-1679`) |
| 25 | QueryBuilder `RelationshipConstraint` | `query-builder/src/Constraints/RelationshipConstraint/Operators/*` (`has(rel, '>=', n)`, `doesntHave`, `whereHas(whereKey)`, `IsRelatedToOperator.php:78-83,287` `distinct()->pluck()`) | `has()` with count | No hook; MongoDB `addHybridHas` supports operators and counts (`src/Helpers/QueriesRelationships.php:106-131`) |
| 26 | QueryBuilder Boolean / Select / Number (plain) / `IsFilled` | `where`, `whereIn`, `whereNull` + `whereNot(col, '')` | portable | Works |
| 27 | Export | `PrepareCsvExport.php:71-227` (`EloquentSerialize`, `getGrammar()`, pgsql `orders` surgery, `distinct(qualifiedKey)`, `select([key])->orderedChunkById()`), `ExportCsv.php:103-125` (`lockForUpdate`, `Expression('processed_rows + n')`, `whereColumn`) | chunk-by-id, `FOR UPDATE`, raw arithmetic | **No**. In this demo the bookkeeping models stay on SQLite, so only the record-query half runs on MongoDB. `EloquentSerialize` of a MongoDB builder must be verified |
| 28 | Import | `actions/src/Imports/Jobs/ImportCsv.php:82-123`, `actions/src/Imports/ImportColumn.php:503` (`whereIn(getQualifiedRelatedKeyName())`), `DownloadImportFailureCsv.php:83` (`lazyById`) | as above | **No**; same caveat |
| 29 | `hasManyThrough` columns and relations | Laravel core | subquery joins | **No**: laravel-mongodb does not override `HasManyThrough`; throws at execution |
| 30 | JSON array filters (`whereJsonContains`) in custom `Filter::query()` | user code | JSON contains | **No**: no `compileWhereJsonContains` (`src/Query/Builder.php:1437`); use `where('tags', 'all', […])` |
| 31 | Tenancy and nested resources | `filament/src/Resources/Resource/Concerns/BelongsToTenant.php:40-64`, `BelongsToParent.php:46-66` | `whereKey`, `whereBelongsTo`, `whereHas` | Portable |
| 32 | Form `unique` / `exists` validation | `forms/src/Components/Concerns/CanBeValidated.php` | `exists()` plus presence verifier | Works (`src/Validation/DatabasePresenceVerifier`) |
| 33 | `filament:make-*` schema introspection | `support/src/Commands/Concerns/CanReadModelSchemas.php:215-265` | per-driver default parsing | CLI only; falls through |

Driver-conditional branches (`getDriverName() === 'pgsql'` and friends) exist only in
`helpers.php` (search), the four `TextConstraint` operators, `IsFilledOperator`,
`CanAggregateRelationships::getNumericCastType`, `PrepareCsvExport` (pgsql) and
`CanReadModelSchemas`. Everything else is unconditional SQL-shaped Eloquent usage.

## 3. What laravel-mongodb 5.11 supports (relevant subset)

| Laravel API | Status | Source (`vendor/mongodb/laravel-mongodb/src/…`) |
|---|---|---|
| `where` / `orWhere` / `whereNot` / `whereIn` / `whereNotIn` / `whereBetween` / `whereNull` / `whereNotNull` | yes | `Query/Builder.php:1288-1583` |
| `whereLike` / `whereNotLike` (`%`, `_`, escapes, `caseSensitive`, boolean, not) | yes, case-insensitive by default | `Query/Builder.php:1478-1501,1554` |
| `whereDate` / `whereMonth` / `whereDay` / `whereYear` / `whereTime` | yes | `Query/Builder.php:1608-1679` |
| `whereHas` / `whereDoesntHave` / `whereRelation` / `has(op, count)`, nested dot paths | yes, two queries (pluck keys, then `whereIn`) | `Helpers/QueriesRelationships.php:45-131` |
| `withCount` / `withSum` / `withAvg` / `withMin` / `withMax` / `withExists`, `loadCount` | yes, post-fetch hydration, one extra query per aggregate; not for `MorphTo`, `HasManyThrough`, cross-connection | `Helpers/QueriesRelationshipAggregates.php:55-335` |
| `orderBy('rel_count')` on an aggregate alias | no, `LogicException` | `Helpers/QueriesRelationshipAggregates.php:327-335` |
| `orderBy` on a relationship column | no, a dotted string sorts an embedded field, not a relation | `Query/Builder.php:671` |
| `whereColumn`, `whereExists`, `join*`, `selectRaw` (SQL), `groupByRaw`, `having*`, `orderByRaw`, `toSql`, `union`, `whereJsonContains` / `whereJsonLength` / `whereJsonContainsKey`, `whereFullText`, `inRandomOrder` | no, throw at call or at execution | `Query/Builder.php:1909-2065,1437` |
| `whereRaw(array $mongoFilter)` | partial, the argument is a Mongo filter | `Query/Builder.php:1703` |
| `groupBy` | yes, switches to an aggregation pipeline | `Query/Builder.php:308-430` |
| `distinct()` | yes, but `distinct()->get()` returns documents and `distinct()` + `paginate()` throws | `Query/Builder.php:654,1172` |
| `paginate` / `simplePaginate` / `cursorPaginate` / `chunkById` / `lazyById` / `cursor` | yes | `Query/Builder.php:1169`, `Eloquent/Builder.php:346` |
| `count` / `sum` / `avg` / `min` / `max` / `exists` / `pluck` | yes | `Query/Builder.php:571-654,977` |
| `BelongsToMany` | yes: ID arrays on both documents; `attach` / `detach` / `sync` work; `updateExistingPivot` is a no-op; `withPivot` / `wherePivot` / `withTimestamps` inert; `getTable()` is the related collection; no `newUnattachedQuery` | `Relations/BelongsToMany.php:52-336` |
| `MorphTo` / `MorphMany` / `MorphOne` / `MorphToMany` | yes (loading) | `Relations/*` |
| `HasManyThrough` / `HasOneThrough` | no | not overridden |
| `EmbedsOne` / `EmbedsMany` | yes (MongoDB only) | `Relations/Embeds*` |
| Key handling | storage `_id` ObjectId, exposed as `id` string; `getKeyName()` is `id`; `qualifyColumn()` returns the column unchanged; `->` aliased to `.` | `Query/Grammar.php:46-160`, `Eloquent/DocumentModel.php:83-129,627` |
| Migrations | `Schema::create` with `$table->id()` / `string()` / `foreignId()` runs as no-ops; `unique` / `index` / `sparse` / `expire` / `searchIndex` are real | `Schema/Blueprint.php:155-507` |
| `RefreshDatabase` / `DatabaseTransactions` | not supported; drop the database or truncate instead | package skill `transactions.md` |
| `array` cast | deprecated (stores a JSON string); use native BSON arrays or `AsBsonArray` | `Eloquent/DocumentModel.php:300-313` |
| `decimal:2` cast | stored as `Decimal128` | `Eloquent/DocumentModel.php:321-357` |
| `Connection::getDriverName()` | `mongodb` | `Connection.php:351` |

## 4. Verdicts per use case

| Verdict | Use cases |
|---|---|
| Works today | basic column search and sort; `SelectFilter` and `TernaryFilter` including relationship variants; QueryBuilder Boolean, Select, Date, plain Number, Relationship-count and Text operators (Text after the PR); grouping display, collapse and group bulk-select; pagination in all modes; default key sort; `Select->relationship` for BelongsTo and BelongsToMany without pivot values; `CheckboxList`; `Repeater->relationship`; `MorphToSelect`; Associate and Dissociate; Attach and Detach with the array pivot; aggregate display columns; embedded-document search and sort; unique validation; edit and view routes with ObjectId keys; global search (after the PR) |
| Needs a hook we must implement | relationship column sort (`orderByRelation`, including nested paths); aggregate column sort (`orderByRelationAggregate`, all six functions, aliases and callbacks); aggregate filter (`whereRelationAggregate`); unattached query for `TableSelect` and `AttachAction::tableSelect()` (`newUnattachedQuery`). `whereLike` already exists |
| No hook, hard gaps | column summaries; grouped summaries (including `groupByRaw("date()")`); reorderable tables; `BelongsToMany` pivot columns and pivot values; `hasManyThrough`; custom filters using `whereJsonContains`; Export and Import when the bookkeeping models share the MongoDB connection; `MorphTo` aggregates; `distinct()` semantics in relationship option loading |

## 5. How this demo exercises the use cases

The zoo domain models switch connection through `ZOO_DB_CONNECTION` (`sqlite` by default,
`mongodb` optional). Users, sessions and Filament's own tables stay on SQLite. The switch is a
runtime class alias (`App\Support\Database\ZooModelAlias`) that makes `App\Models\ZooModel` extend
either Laravel's or laravel-mongodb's `Model`; zoo migrations run on the zoo connection through
`App\Support\Database\ZooMigration`.

| Command | What it does |
|---|---|
| `php artisan test --compact` | Full suite on SQLite in memory |
| `mongod --dbpath storage/mongodb --port 27017 --bind_ip 127.0.0.1 --fork --logpath storage/logs/mongod.log` | Start the local MongoDB the second suite expects |
| `vendor/bin/pest --configuration=phpunit.mongodb.xml` | Same suite with zoo models on MongoDB (`MONGODB_URI`, database `filament_demo_test`) |
| `vendor/bin/pest --configuration=phpunit.mongodb.xml --group=mongodb-hook` | Only the tests waiting on Filament's driver hooks |
| `ZOO_DB_CONNECTION=mongodb php artisan migrate:fresh --seed` | Seed the demo on MongoDB for manual browsing at `/admin` |

Test groups on the MongoDB run:

| Group | Meaning | Tests |
|---|---|---|
| `mongodb-hook` | Passes on SQLite; on MongoDB skips until the installed Filament ships the hooks of PR #20442 (`orderByRelation`, `orderByRelationAggregate`, `whereRelationAggregate`, and the relationship joiner change) | 24 |
| `mongodb-gap` | No hook exists; skipped with the reason on MongoDB | 10 |
| `mongodb-bug` | laravel-mongodb defect found by the test-bed | 1 |
| (none, `tests/Feature/MongoDb`) | Prototype of the hooks themselves; MongoDB only | 13 |

Features that take the whole page down on MongoDB are left out there through
`App\Support\Database\MongoDbGaps::sqlOnly()`: column summaries, the has-many-through aggregate
column, and `TableSelect::ignoreRelatedRecords()`.

## 6. Observed results, 2026-09-10

| Run | Tests | Passed | Skipped | Failed |
|---|---|---|---|---|
| SQLite (`php artisan test`) | 113 | 99 | 14 (13 MongoDB-only prototype tests, 1 Fortify) | 0 |
| MongoDB (`phpunit.mongodb.xml`) | 113 | 77 | 36 (24 hook, 10 gap, 1 bug, 1 Fortify) | 0 |

What the MongoDB run showed beyond the static analysis:

1. **Column summaries break the whole table**, not just the summary row. `CanSummarizeRecords`
   wraps the table query as a derived table through `toSql()`, which laravel-mongodb rejects, so
   any table with a summarizer renders a 500 on MongoDB.
2. **Every BelongsToMany option list is empty on MongoDB today.** `RelationshipJoiner::prepareQueryForNoConstraints()`
   applies `distinct()->select('keepers.*')` unconditionally; on MongoDB that is a distinct on a
   non-existent nested field and returns nothing. `Select`, `CheckboxList`, `AttachAction` and
   `SelectFilter` with `->relationship()` all show no options, and `TableSelect` / `ModalTableSelect`
   fail with "Distinct queries cannot be used for pagination". PR #20442 fixes this as a side effect
   by only applying the select when a pivot join exists.
3. **`TableSelect::ignoreRelatedRecords()` throws at render time** (`whereColumn` is rejected at call
   time), which is what `newUnattachedQuery()` replaces.
4. **Relationship sorting and grouping by a relationship attribute throw** through the same
   `whereColumn` call in `RelationshipOrderer`; aggregate sorting throws a clear `LogicException`
   from laravel-mongodb. Both are covered by the hooks.
5. **Search already works on MongoDB without the `whereLike` hook.** Filament's default branch
   passes a plain column with `like`, and laravel-mongodb compiles `like` to a case-insensitive regex.
   The hook matters for the forced case-insensitive and collation paths.
6. **Export of MongoDB records works** through the SQLite bookkeeping models (`orderedChunkById`,
   `EloquentSerialize` and the aggregate export column all passed).
7. **Hybrid `unique` validation works**: the zoo models validate uniqueness on the MongoDB
   connection through laravel-mongodb's presence verifier.
8. **laravel-mongodb bug**: `Query\Grammar::prepareFieldsForQuery()` renames `traits->colour` to
   `traits.colour` by unsetting the old key and appending the new one, which moves that sort key to
   the end. With Filament's secondary default sort the requested sort is silently lost
   (`{"name":1,"_id":1,"traits.colour":1}` instead of `{"traits.colour":1,"name":1,"_id":1}`).
9. **laravel-mongodb**: a `counts()` column over a `hasManyThrough` relationship throws and takes
   the Species page down; the column is SQL-only in the demo.
10. **Filament shape assumption**: `CanSortRecords`, `PrepareCsvExport` and `RelationshipJoiner`
    read `$query->getQuery()->orders[…]['column']`; laravel-mongodb stores orders as
    `[column => 1|-1]`, so those checks never match. Harmless today (an `_id` sort is appended)
    but worth reporting upstream.

## 7. Prototype of the driver hooks

`app/Support/Database/MongoDb/` implements the hooks with the exact signatures from the PR, so
they can be ported to laravel-mongodb and are exercised by `tests/Feature/MongoDb/DriverHooksTest.php`.

| Class | Role |
|---|---|
| `ZooMongoQueryBuilder` | Query builder that carries `$lookup` / `$addFields` / `$match` stages and, when present, runs the query as an aggregation pipeline (also for the pagination count) |
| `RelationLookup` | One `$lookup` per relationship hop for `BelongsTo`, `HasOne`/`HasMany` and the array-pivot `BelongsToMany`; keys compared as strings because `_id` is an ObjectId while foreign keys are strings |
| `RelationAggregate` | Maps `count`/`exists`/`sum`/`avg`/`min`/`max` and the comparison operators to pipeline expressions |
| `ZooMongoBuilder` | `orderByRelation()`, `orderByRelationAggregate()`, `whereRelationAggregate()` |
| `ZooMongoBelongsToMany` | `newUnattachedQuery()` as a `whereNotIn` on the parent's related-key array |
| `App\Models\ZooModel` | Wires the builders and relationship in on MongoDB only |

Known limits of the prototype: `MorphTo` and through-relationships are not looked up, the related
constraint closure is compiled through the related query's own `find()` filter, and every hop costs
one `$lookup` per parent document.
