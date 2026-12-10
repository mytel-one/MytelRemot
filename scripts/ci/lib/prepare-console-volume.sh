# Runs inside the development image (see dev-container.sh): copy the console
# tree from /src into the /app volume and install the locked Composer
# dependencies. vendor/ is kept in the volume between runs, so this is quick
# after the first time.
# shellcheck shell=bash
set -euo pipefail

rsync -a --delete --exclude vendor --exclude .git --exclude node_modules --exclude .env /src/ /app/
cd /app

if ! composer install --quiet --no-interaction --no-progress --prefer-dist; then
    # Repeat without --quiet so the reason is visible.
    composer install --no-interaction --no-progress --prefer-dist
fi
