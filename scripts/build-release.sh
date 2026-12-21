#!/usr/bin/env bash
# Builds a production release into ./build:
#   build/app     the Laravel app with vendor/ (composer --no-dev), without tests/docs/CI files
#   build/public  the web-root files, with index.php pointed at the app directory
#
# Required env: APP_PATH_FROM_WEB  path from the web root to the app dir on the server, e.g. ../prayer-app
set -euo pipefail

: "${APP_PATH_FROM_WEB:?set APP_PATH_FROM_WEB, e.g. ../prayer-app}"

cd "$(dirname "$0")/.."
rm -rf build
mkdir -p build/app build/public

# Tracked and unignored files from the working tree (never .env, vendor, or local caches).
git ls-files -z --cached --others --exclude-standard | rsync -a --from0 --files-from=- ./ build/app/

( cd build/app && rm -rf tests .github .claude scripts public CLAUDE.md README.md phpunit.xml .editorconfig .gitattributes )

mkdir -p build/app/storage/app/public build/app/storage/framework/{cache/data,sessions,views} \
         build/app/storage/logs build/app/bootstrap/cache

composer install --working-dir=build/app --no-dev --optimize-autoloader --no-interaction --no-progress --prefer-dist

rsync -a public/ build/public/
# The web root and the app live in different folders on the server.
sed -i.bak "s#__DIR__\.'/\.\./#__DIR__.'/${APP_PATH_FROM_WEB}/#g" build/public/index.php
rm build/public/index.php.bak
grep -q "${APP_PATH_FROM_WEB}/vendor/autoload.php" build/public/index.php \
  || { echo "index.php path rewrite failed" >&2; exit 1; }

echo "Release built: $(du -sh build/app | cut -f1) app, $(find build/app -type f | wc -l | tr -d ' ') files"
