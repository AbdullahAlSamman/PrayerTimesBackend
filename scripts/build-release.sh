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

# Optimized autoloading is switched off in the build copy of composer.json (it is on in the source): it would write this app's own classes into vendor/composer/autoload_classmap.php,
# and deploy-ftp.sh reuses the server's vendor/ when it is unchanged, so vendor/ must depend only on
# composer.json and composer.lock. App classes load through PSR-4 instead.
composer config --working-dir=build/app optimize-autoloader false
composer install --working-dir=build/app --no-dev --no-interaction --no-progress --prefer-dist

# Marker deploy-ftp.sh compares with the live one to decide whether vendor/ must be uploaded again.
# Bump the version string to force a full vendor/ upload.
{ echo "vendor-v1"; cat composer.json composer.lock; } | shasum -a 256 | cut -d' ' -f1 > build/app/vendor/.deploy-hash

rsync -a public/ build/public/
# The web root and the app live in different folders on the server.
sed -i.bak "s#__DIR__\.'/\.\./#__DIR__.'/${APP_PATH_FROM_WEB}/#g" build/public/index.php
rm build/public/index.php.bak
grep -q "${APP_PATH_FROM_WEB}/vendor/autoload.php" build/public/index.php \
  || { echo "index.php path rewrite failed" >&2; exit 1; }

echo "Release built: $(du -sh build/app | cut -f1) app, $(find build/app -type f | wc -l | tr -d ' ') files"
