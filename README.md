# Filament cross-driver demo

A zoo app to demonstrate parity between Filament on SQLite and MongoDB, using Dan's proposed third-party driver hooks. It is a companion to the [Filament driver hooks PR](https://github.com/filamentphp/filament/pull/20442).

Read the instructions below to run both demos side by side in your browser. Every proposed hook is used in this demo, and features demonstrated are listed in [docs/demo-features.md](docs/demo-features.md). 
The [compatibility notes](docs/mongodb-compatibility-notes.md) explain some expectations for MongoDB users, mostly to do with modeling smells. For instance, pivot data and through relations are not supported on MongoDB, so users are expected and encouraged to adapt their models slightly for those cases.

| Branch | Database | Filament |
|---|---|---|
| `master` | SQLite | Stock `filament/filament` |
| `mongo` | SQLite for users and Filament tables, zoo data on SQLite or MongoDB (`ZOO_DB_CONNECTION`) | [`filamentphp/filament#20442`](https://github.com/filamentphp/filament/pull/20442) (driver hooks) rebased onto 5.x, from [`paulinevos/filament`](https://github.com/paulinevos/filament/tree/poc/unsupported-database-5x) |

This README is for the `mongo` branch. It uses `mongodb/laravel-mongodb` `5.x-dev`.

Start with the [compatibility notes](docs/mongodb-compatibility-notes.md) for what works on MongoDB, what does not, and what to use instead. [Demo features](docs/demo-features.md) lists every case the demo covers.

## Requirements

PHP 8.3+, Composer, Node, `mongod` on your `PATH`.

## Run both demos

```bash
./setup.sh
composer demo
```

| URL | Demo |
|---|---|
| `http://127.0.0.1:8000/admin` | SQLite (`master`) |
| `http://127.0.0.1:8001/admin` | MongoDB (`mongo`) |

Login: `test@example.com` / `password`.

`./setup.sh` does everything once: starts `mongod`, checks out `master` as a worktree in `worktrees/sqlite` (each demo runs from its own checkout, with its own `.env` and database), writes both `.env` files (with a fixed app key), installs dependencies, builds the frontend, and rebuilds and seeds both databases. Re-run it any time to reset the demo data.

`composer demo` serves both. Ctrl+C stops both.

| Option | Default | Description |
|---|---|---|
| `--sqlite-port` | `8000` | Port of the SQLite demo |
| `--mongo-port` | `8001` | Port of the MongoDB demo |

```bash
php artisan demo:serve --sqlite-port=9000 --mongo-port=9001
```

## Run only the MongoDB demo

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
mongod --dbpath storage/mongodb --port 27017 --bind_ip 127.0.0.1 --fork --logpath storage/logs/mongod.log
```

Set `ZOO_DB_CONNECTION=mongodb` in `.env`, then:

```bash
php artisan migrate --seed
php artisan serve
```

| Variable | Default | Description |
|---|---|---|
| `ZOO_DB_CONNECTION` | `sqlite` | Connection of the zoo models: `sqlite` or `mongodb` |
| `MONGODB_URI` | `mongodb://127.0.0.1:27017` | MongoDB connection string |
| `MONGODB_DATABASE` | `filament_demo` | MongoDB database |

## Tests

Build the frontend first (`npm install && npm run build`), otherwise the page tests fail on the missing Vite manifest.

```bash
vendor/bin/pest                                                          # zoo models on SQLite
vendor/bin/pest --configuration=phpunit.mongodb.xml                     # zoo models on MongoDB
vendor/bin/pest --configuration=phpunit.mongodb.xml --group=mongodb-hook   # driver-hook feature tests
vendor/bin/pest --configuration=phpunit.mongodb.xml tests/Feature/MongoDb   # hook prototypes
```

> [!NOTE]
> Run the suites one after the other. They share the `filament_demo_test` database on MongoDB. If a run hits the memory limit, add `-d memory_limit=1G` after `php`.

| Test group | Meaning on MongoDB |
|---|---|
| `mongodb-hook` | Needs a Filament driver hook ([hooks](docs/mongodb-compatibility-notes.md#status-overview)) |
| `mongodb-gap` | No MongoDB code path yet; skipped with the reason ([gaps](docs/mongodb-compatibility-notes.md#gaps-and-recommended-alternatives)) |
| `mongodb-bug` | Known laravel-mongodb defect |

See [test groups](docs/mongodb-compatibility-notes.md#test-groups-on-a-mongodb-run) for the current state of each group.

## Commands

| Command | Description |
|---|---|
| `composer demo` | Serve the SQLite and MongoDB demos side by side |
| `php artisan zoo:refresh-counters` | Recompute stored counters (health checks per species) |

## Docs

| Page | Contents |
|---|---|
| [`docs/mongodb-compatibility-notes.md`](docs/mongodb-compatibility-notes.md) | Limitations on MongoDB with the recommended alternative for each |
| [Run the hooks POC](docs/mongodb-compatibility-notes.md#run-the-hooks-poc) | Step-by-step for Filament maintainers |
| [Pivot data and through relations](docs/mongodb-compatibility-notes.md#sql-shaped-relationships-pivot-data-and-through-relations) | Why they differ on MongoDB, and the stored-counter pattern |
| [`docs/demo-features.md`](docs/demo-features.md) | Every Filament feature the demo covers, with files and tests |
| [`docs/filament-mongodb-compatibility.md`](docs/filament-mongodb-compatibility.md) | Research log |

## Related

| Link | Description |
|---|---|
| [`filamentphp/filament#20442`](https://github.com/filamentphp/filament/pull/20442) | The driver hooks PR this demo exercises |
| [`paulinevos/filament`](https://github.com/paulinevos/filament/tree/poc/unsupported-database-5x) | That PR rebased onto 5.x, installed by Composer |
| [`mongodb/laravel-mongodb`](https://github.com/mongodb/laravel-mongodb) | The MongoDB driver for Laravel (`5.x`) |
