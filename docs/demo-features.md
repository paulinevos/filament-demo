# Demo features

Every Filament case this demo holds, what it demonstrates, where the code lives, and the test that covers it. Companion page: [MongoDB compatibility notes](mongodb-compatibility-notes.md); research log: [filament-mongodb-compatibility.md](filament-mongodb-compatibility.md).

## Branches and variants

- **`master`** is the plain SQLite variant: every feature below runs unconditionally on SQLite. It has none of the MongoDB plumbing (`app/Support/Database/`, `phpunit.mongodb.xml`, the test groups).
- **`mongo`** adds the hybrid engine: the zoo domain models switch connection through `ZOO_DB_CONNECTION` (`app/Support/Database/ZooModelAlias.php`), and each resource gates the SQL-only cases through `App\Support\Database\MongoDbGaps::sqlOnly()` / `supportedByDriverHooks()`. On this branch everything still runs on SQLite; on MongoDB the availability column below applies.

Test groups on a MongoDB run (`vendor/bin/pest --configuration=phpunit.mongodb.xml`):

| Group | Meaning |
|---|---|
| `mongodb-hook` | Passes on SQLite; on MongoDB it runs once Filament exposes the driver hooks of filamentphp/filament#20442. With the POC Filament installed these 24 tests run and currently expose 14 failures in the hook prototype. |
| `mongodb-gap` | No code path exists; skipped on MongoDB with the reason (16 tests). |
| `mongodb-bug` | A laravel-mongodb defect found by this test-bed (1 test). |
| `tests/Feature/MongoDb` | Prototype of the hooks themselves; MongoDB only. |

Pivot-data cases (pivot columns, pivot form values, `updateExistingPivot`) are deliberately **out of scope**: on MongoDB there is no place to store pivot values, so the cases exist only to document that limitation. See [compatibility notes](mongodb-compatibility-notes.md#belongs-to-many-pivot-data).

## Panel and dashboard

`app/Providers/Filament/AdminPanelProvider.php` — standard admin panel; the dashboard shows only Filament's default `AccountWidget` and `FilamentInfoWidget` (no custom widgets). Covered by `tests/Feature/DashboardTest.php`.

## Animals — `app/Filament/Resources/Animals/`

The deliberate kitchen sink: every query feature that differs between SQL and MongoDB.

| Case | Demonstrates | Test |
|---|---|---|
| `AnimalsTable` searchable columns on `name`, `species.name` | Own-column and relationship search, per-column individual search (`searchTableColumns`) | `tests/Feature/Filament/Animals/AnimalsTableSearchTest.php` |
| Search on `enclosure.zone.name` | Nested-relationship search | Same file |
| Search on `traits.colour` | Embedded-document attribute search (JSON path on SQL, dot path on MongoDB) | Same file |
| Global search on `name`, `species.name`, `enclosure.zone.name` | `getGloballySearchableAttributes()` across relations | Same file |
| Sort by `species.name`, `enclosure.zone.name` | Relationship and nested-relationship column sort (`orderByRelation` hook) | `AnimalsTableSortTest.php` (`mongodb-hook`) |
| Sort by `traits.colour` | Embedded attribute sort | Same file (`mongodb-bug` — laravel-mongodb grammar reorders the sort keys) |
| `health_checks_count`, `recent_checks_count` (aliased, constrained), `health_checks_max_weight_kg` | `counts()` with alias and closure, `max()`, all sortable (`orderByRelationAggregate` hook) | Same file (`mongodb-hook`) |
| `feedings_count`, `recent_feedings_count`, `feedings_max_portion_kg` | The same aggregates over an embedded relation (`EmbedsMany` on MongoDB, `hasMany` on SQL) | Same file (`mongodb-gap` for sorting/constrained aggregate on MongoDB; column state covered unconditionally) |
| Summarizers on `name`, `sex`, `weight_kg` | Count, Values, Sum, Average, Range | `AnimalsTableGroupingTest.php` (`mongodb-gap`) |
| Groups on `species.name`, `health_status`, `birth_date` (date), `enclosure.zone.name`, collapsible | Display grouping by relationship, enum, date, nested relationship; group ordering (`orderByRelation` hook) | Same file (`mongodb-hook`) |
| `reorderable('sort_order')` | Drag-and-drop reordering (SQL `CASE` update) | Same file (`mongodb-gap`) |
| Per-page option `all` plus 10/25/50 | Custom pagination options including "all" | Same file (runs on both) |
| `SelectFilter` on `species` relationship, searchable, preload, multiple | Relationship select filter | `AnimalsTableFilterTest.php` |
| `TernaryFilter` on `enclosure_id` nullable and on `is_hand_reared` | Ternary filters, relationship and boolean variants | Same file |
| `Filter::make('tags')` with `TagsInput` + `whereJsonContains` | Custom form filter with a JSON-contains query | Same file (`mongodb-gap`; no MongoDB compiler) |
| `QueryBuilder` with Text (own + relationship), Boolean, Date, Number (own), Number on `healthChecks.weight_kg` (relationship aggregate, `whereRelationAggregate` hook), RelationshipConstraint on `healthChecks`/`feedings`/`species` with `IsRelatedToOperator`, SelectConstraint on an enum | The whole query-builder surface | Same file (aggregate constraint is `mongodb-hook`) |
| `ImageColumn` with computed state, badge columns, `IconColumn` boolean, date/dateTime columns, `toggleable` | Column presentation | `AnimalsTableSearchTest.php` |
| `AnimalForm`: `Section` layout, `Select->relationship()` searchable/preload/live, enum selects, `KeyValue` for traits, `TagsInput`, `Repeater->relationship()` with `orderColumn('sort')` for health checks, `unique(ignoreRecord: true)` | Relationship repeater, nested writes, unique validation | `Animals/AnimalFormTest.php` |
| `NotesRelationManager` | Polymorphic (`MorphMany`) relation manager with create/edit/delete and `TernaryFilter` | Same file |
| `ListAnimals` header actions `ImportAction`/`ExportAction` | Import and export on the list page | `AnimalsTableGroupingTest.php` (export) |
| `AnimalExporter` with relationship columns, `counts()` aggregate column, `listAsJson()`; `AnimalImporter` with `relationship(resolveUsing:)`, `boolean()`, `array(',')` columns | Export/import column types, aggregate export column, CSV import | Export covered in `AnimalsTableGroupingTest.php`; importer exercised via `AnimalsTableGroupingTest` and seeding |
| Bulk delete | Bulk actions | `AnimalsTableGroupingTest.php` |

Files: `AnimalResource.php`, `Tables/AnimalsTable.php`, `Schemas/AnimalForm.php`, `RelationManagers/NotesRelationManager.php`, `Pages/*`, `app/Filament/Exports/AnimalExporter.php`, `app/Filament/Imports/AnimalImporter.php`.

Availability: every case runs on both branches on SQLite. On MongoDB: search, filters, grouping display, embedded-attribute search, aggregate column *display* work; relationship/aggregate *sorting* and the aggregate query-builder constraint need the driver hooks (passing on MongoDB with the POC Filament); summaries now run natively through the hooks; reorderable, the tags filter, and the constrained embedded aggregate are SQL-only.

## Species — `app/Filament/Resources/Species/`

| Case | Demonstrates | Test |
|---|---|---|
| `animals_count`, `animals_exists`, `animals_avg_weight_kg`, `animals_sum_weight_kg`, `animals_min_weight_kg`, `animals_max_weight_kg` — all sortable | Every relationship aggregate function (`counts`, `exists`, `avg`, `sum`, `min`, `max`) as a sortable column (`orderByRelationAggregate` hook) | `tests/Feature/Filament/SpeciesResourceTest.php` (`mongodb-hook`, data sets per function; column state covered unconditionally) |
| `health_checks_count`, a stored counter on `Species` kept by `HealthCheckObserver` and `AnimalObserver` | Sortable aggregate over a through relation without `counts()`: the MongoDB way, see compatibility notes | `tests/Feature/Filament/SpeciesResourceTest.php`, `tests/Feature/SpeciesHealthCheckCountTest.php` (both drivers) |
| `Average` summarizer on `average_lifespan_years` | Column summary | Same file (`mongodb-gap`) |
| QueryBuilder `NumberConstraint` on `animals.weight_kg` and `RelationshipConstraint` + `IsRelatedToOperator` on `animals` | Aggregate and relationship constraints | Covered by `AnimalsTableFilterTest.php` operators; table renders in `SpeciesResourceTest` |
| View page with `SpeciesInfolist`: `Section`, `ImageEntry`, badge entries, `RepeatableEntry` over animals | Infolist with nested repeatable entries | `SpeciesResourceTest.php` (view page test) |
| `AnimalsRelationManager` with `CreateAction` and `AssociateAction` (no dissociate — every animal needs a species) | HasMany relation manager, associate action with `preloadRecordSelect()` | Same file |
| Global search on `name`, `scientific_name` | Resource global search | Via `AnimalsTableSearchTest.php` global search test |

Availability: aggregate columns display on both connections; sorting by them needs the hooks (passing on MongoDB with the POC Filament); the health-checks column is a stored counter and works on both.

## Enclosures — `app/Filament/Resources/Enclosures/`

| Case | Demonstrates | Test |
|---|---|---|
| `keepers_count` (BelongsToMany count), `animals_count`, `animals_sum_weight_kg` — sortable | Counts over a BelongsToMany, sum over a HasMany (`orderByRelationAggregate` hook) | `tests/Feature/Filament/EnclosureResourceTest.php` (`mongodb-hook`) |
| Sort by `zone.name`; `SelectFilter` on `zone` relationship; `TernaryFilter` on `is_open` | Relationship sort and filters | Same file (`mongodb-hook`) |
| Groups on `zone.name` and `habitat_type`, collapsible | Grouping by relationship and enum | Table renders in the sort/filter test |
| Form tabs: `Select->relationship()` multiple, `CheckboxList->relationship()`, `TableSelect` with `tableConfiguration(KeepersTable::class)` and `ignoreRelatedRecords()` (gated by `MongoDbGaps::supportedByDriverHooks()`), `ModalTableSelect` | All four BelongsToMany form components, including the unattached-records query (`newUnattachedQuery` hook) | Same file (`mongodb-hook` for select/checkbox/table-select sync; `ignoreRelatedRecords` throws on MongoDB without the hook) |
| `KeepersRelationManager` with `pivot.role` / `pivot.assigned_at` columns, `AttachAction` with a pivot-field schema, a second `AttachAction` using `tableSelect()`, `DetachAction`, `DetachBulkAction`, `EditAction` on attached rows | BelongsToMany relation manager with pivot columns and pivot writes | Same file (`mongodb-gap` — pivot values have no storage on MongoDB) |
| `AnimalsRelationManager` limited to `AssociateAction` / `DissociateAction` / `DissociateBulkAction` | HasMany move-between-parents as a pure foreign-key update | Same file (runs on both) |
| View page with `EnclosureInfolist` | Infolist with placeholder entries | Page renders in resource tests |

## Keepers — `app/Filament/Resources/Keepers/`

| Case | Demonstrates | Test |
|---|---|---|
| Search keepers by `enclosures.name` (listWithLineBreaks) on a BelongsToMany inverse | Relationship search over an inverse many-to-many | `tests/Feature/Filament/KeeperResourceTest.php` (runs on both) |
| `enclosures_count` sortable | Aggregate sort over a BelongsToMany (`orderByRelationAggregate` hook) | Same file (`mongodb-hook`) |
| `CheckboxList->relationship()` syncing enclosures on the edit form | BelongsToMany checkbox sync | Same file (`mongodb-hook`) |
| `unique(ignoreRecord: true)` on email | Unique validation on MongoDB and SQL | Same file |
| `EnclosuresRelationManager` inverse side: `AttachAction`, `DetachAction`, `DetachBulkAction`, `pivot.role` column | Inverse BelongsToMany attach/detach | Rendered via `EnclosureResourceTest` |
| Global search on `name`, `email`, `enclosures.name` | Global search over a many-to-many | Via animal global search test |

## Notes — `app/Filament/Resources/Notes/`

| Case | Demonstrates | Test |
|---|---|---|
| `MorphToSelect` with three types (`Animal`, `Enclosure`, `Keeper`), searchable, preload | Polymorphic select with per-type title attributes | `tests/Feature/Filament/NoteResourceTest.php` (runs on both) |
| `noteable.name` column and `noteable_type` badge | MorphTo column display | Same file |
| `TernaryFilter` on `is_pinned` | Simple filter | Same file |

## Ticket types — `app/Filament/Resources/TicketTypes/`

| Case | Demonstrates | Test |
|---|---|---|
| `reorderable('sort_order')` with `defaultSort('sort_order')` | Reorderable table | `tests/Feature/Filament/TicketResourcesTest.php` (`mongodb-gap`) |
| `price` money column with `Sum`/`Average` money summarizers | Money column and summarizers | Same file (`mongodb-gap`) |
| `sales_count`, `sales_sum_quantity` sortable | BelongsToMany (HasMany) aggregates (`orderByRelationAggregate` hook) | Same file (`mongodb-hook`) |
| `TernaryFilter` on `is_active`, enum badge | Simple filter and enum badge | Renders in the list test |

## Ticket sales — `app/Filament/Resources/TicketSales/`

| Case | Demonstrates | Test |
|---|---|---|
| `paginationMode(PaginationMode::Cursor)` with a relationship column sort | Cursor pagination (`ticketType.name` sort uses `orderByRelation` hook) | `tests/Feature/Filament/TicketResourcesTest.php` (`mongodb-hook`) |
| Custom `Filter` with `DatePicker` + `whereDate`; `SelectFilter` on `ticketType` | Date filter and relationship filter | Same file (runs on both) |
| Groups on `visit_date` (date, collapsible) and `ticketType.name` | Date and relationship grouping (`orderByRelation` hook) | Same file (`mongodb-hook`) |
| Grouped `Sum` summary on `quantity` | Grouped summaries | Same file (`mongodb-gap`) |
| Custom `BulkAction('refund')` with `requiresConfirmation()`, `deselectRecordsAfterCompletion()`, updating via `whereKey($records->modelKeys())` | Custom bulk action through the table query | Same file (runs on both) |

## Vets — `app/Filament/Resources/Vets/`

| Case | Demonstrates | Test |
|---|---|---|
| `health_checks_total` computed state column | Per-record state via closure instead of an aggregate column | `tests/Feature/Filament/VetResourceTest.php` (runs on both) |
| `Filter` with `->has('healthChecks')` | Existence filter over a hybrid through relation (Vet is a SQL model with `HybridRelations`, `app/Models/Vet.php`) | Same file (runs on both drivers) |
| `withCount('healthChecks')` on the hybrid through relation throws | Documents the remaining through-relation existence-query restriction | Same file (asserts the `LogicException` on MongoDB) |

## Domain and seed data

| Case | Where | Test |
|---|---|---|
| `hasManyThrough` on a MongoDB model (`Zone::animals()`) | `app/Models/Zone.php` | `tests/Feature/ThroughRelationsTest.php` |
| Seeders as the single source of truth for the demo dataset (4 zones, 14 species, 10 enclosures, 6 keepers, 43 animals, health checks, feedings, 5 notes, 6 ticket types, 30 ticket sales), with an idempotent reset | `database/seeders/*`, `database/factories/*` | `tests/Feature/DemoDataSeederTest.php` |
| Keeper-assignment pivot roles in the seeder | `database/seeders/KeeperSeeder.php` | Same file (`mongodb-gap` — out of scope on MongoDB) |
| JSON column on SQL vs embedded document on MongoDB for `traits`/`tags` (`jsonColumnCasts()`), and `feedings()` switching between `hasMany` and `embedsMany` | `app/Models/ZooModel.php`, `app/Models/Animal.php` | Same file, `AnimalFormTest.php` |
| Gemini-generated species illustrations | `app/Console/Commands/GenerateAnimalImages.php` | Not covered by tests; images seeded by path |
