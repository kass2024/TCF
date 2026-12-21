#!/usr/bin/env bash
# Server-side deployment for reussir-tcf-tef-canada.
# Installed at /opt/reussir-tcf-tef-canada/deploy.sh
# Usage: ./deploy.sh [--seed] [--db /path/to/dump.sql]
set -euo pipefail

ROOT="/opt/reussir-tcf-tef-canada"
REPO="https://github.com/kass2024/TCF.git"
BRANCH="${DEPLOY_BRANCH:-project-function-analysis}"
PROJECT="reussir_tcf_tef_canada"
SEED=0
DB_DUMP=""

while [ $# -gt 0 ]; do
    case "$1" in
        --seed) SEED=1; shift ;;
        --db) DB_DUMP="${2:?dump file required}"; shift 2 ;;
        *) echo "Unknown option: $1" >&2; exit 2 ;;
    esac
done

cd "$ROOT"
umask 022
compose() { docker compose --project-name "$PROJECT" "$@"; }

# 0. Make the mounted persistent storage writable by the container user.
mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views storage/app/private
chown -R 33:33 storage
chmod -R u+rwX,g+rX storage

# 1. Pull the source from Git.
if [ ! -d source/.git ]; then
    git init -q source
fi
git -C source remote set-url origin "$REPO" 2>/dev/null || git -C source remote add origin "$REPO"
git -C source fetch --prune origin "$BRANCH"
git -C source symbolic-ref HEAD "refs/heads/$BRANCH"
git -C source update-ref "refs/heads/$BRANCH" "origin/$BRANCH"
git -C source reset --hard -q "origin/$BRANCH"
git -C source clean -fdq -e .env -e public/build
chmod -R u+rwX,go+rX source
SHA="$(git -C source rev-parse --short HEAD)"
echo "Source at $SHA ($BRANCH)"

# 2. Pin the image tag to the deployed commit.
sed -i -E "s#image: reussir-tcf-tef-canada:[A-Za-z0-9._-]+#image: reussir-tcf-tef-canada:${SHA}#g" compose.yml

# 3. Build the image and start the stack.
compose build app
compose up -d db
compose up -d app scheduler

# 4. Apply migrations (and optionally re-seed the seeded test bank).
compose exec -T app php artisan migrate --force
if [ "$SEED" = "1" ]; then
    compose exec -T app php artisan db:seed --class=TestBankSeeder --force
fi

# 5. Optionally restore a database dump (used for full local DB sync).
if [ -n "$DB_DUMP" ]; then
    [ -f "$DB_DUMP" ] || { echo "Dump not found: $DB_DUMP" >&2; exit 1; }
    set -a; . "$ROOT/db.env"; set +a
    compose exec -T -e MYSQL_PWD="$MARIADB_ROOT_PASSWORD" db \
        mysql -uroot --default-character-set=utf8mb4 "$MARIADB_DATABASE" < "$DB_DUMP"
    echo "Database restored from $DB_DUMP"
fi

# 6. Verify the stack is healthy.
compose ps
curl --fail --silent --show-error "http://127.0.0.1:8097/up" >/dev/null
echo "DEPLOYED $SHA"
