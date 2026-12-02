# Filament cross-driver demo

A zoo app to demonstrate parity between Filament on SQLite and MongoDB, using Dan's proposed third-party driver hooks. It is a companion to the [Filament driver hooks PR](https://github.com/filamentphp/filament/pull/20442).

This branch is the SQLite demo, on stock Filament. The `mongo` branch runs the same zoo with its data on MongoDB, lists every feature the demo covers, and has the compatibility notes for MongoDB users. Its README explains how to run both demos side by side in your browser.

## Requirements

PHP 8.3+, Composer, Node.

## Run

```bash
composer setup
php artisan db:seed
composer dev
```

Open `http://127.0.0.1:8000/admin` and log in with `test@example.com` / `password`.

## Tests

```bash
vendor/bin/pest
```

> [!NOTE]
> If a run hits the memory limit, add `-d memory_limit=1G` after `php`.
