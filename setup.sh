#!/usr/bin/env bash
# Sets up both zoo demos for local use. Safe to re-run: it rebuilds both databases.
set -euo pipefail

root="$(cd "$(dirname "$0")" && pwd)"
cd "$root"

mongodb_port=27017
# Local demo only, so the key is fixed instead of generated per checkout.
app_key="base64:+yf2wa3fKWLZ2xNOzCFvOS2++2Nas6Lb7EjXn1WNQpk="

sqlite_worktree() {
    git worktree list --porcelain | awk '/^worktree /{dir=substr($0,10)} /^branch refs\/heads\/master$/{print dir}'
}

set_env() {
    if grep -q "^$1=" .env; then
        sed -i.bak "s|^$1=.*|$1=$2|" .env && rm .env.bak
        return
    fi

    echo "$1=$2" >> .env
}

prepare() {
    echo "==> $1 (zoo data on $2)"
    cd "$1"

    [ -f .env ] || cp .env.example .env
    set_env APP_KEY "$app_key"
    set_env ZOO_DB_CONNECTION "$2"

    composer install --no-interaction --quiet
    npm install --no-audit --no-fund --silent
    npm run build --silent

    touch database/database.sqlite
    php artisan migrate:fresh --seed --force --no-interaction
    cd "$root"
}

start_mongod() {
    if (echo > "/dev/tcp/127.0.0.1/$mongodb_port") 2>/dev/null; then
        return
    fi

    mkdir -p storage/mongodb storage/logs
    mongod --dbpath storage/mongodb --port "$mongodb_port" --bind_ip 127.0.0.1 --fork --logpath storage/logs/mongod.log
}

sqlite_dir="$root/worktrees/sqlite"
existing="$(sqlite_worktree)"
if [ -z "$existing" ]; then
    git worktree add worktrees/sqlite master
elif [ "$existing" != "$sqlite_dir" ]; then
    mkdir -p worktrees
    git worktree move "$existing" "$sqlite_dir"
fi

start_mongod
prepare "$root" mongodb
prepare "$sqlite_dir" sqlite

echo
echo "Done. Run: composer demo"
echo "  SQLite   http://127.0.0.1:8000/admin"
echo "  MongoDB  http://127.0.0.1:8001/admin"
echo "  Login    test@example.com / password"
