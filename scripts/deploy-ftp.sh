#!/usr/bin/env bash
# Deploys ./build (see build-release.sh) to shared hosting over FTP, runs migrations, smoke-tests,
# and rolls back automatically if anything fails.
#
#   deploy-ftp.sh deploy     upload, swap, migrate, check
#   deploy-ftp.sh rollback   put the previous release back
#
# Server layout (all paths relative to the FTP login directory):
#   $FTP_APP_DIR         live app (holds .env and storage/ between releases)
#   $FTP_APP_DIR-next    release being uploaded
#   $FTP_APP_DIR-prev    previous release, kept for rollback
#   $FTP_WEB_DIR         web root (build/public goes here)
#
# vendor/ is about 95% of the upload. When its marker (vendor/.deploy-hash, a hash of composer.json and
# composer.lock) matches the live one, it is not uploaded: the live vendor/ is renamed into the new
# release at swap time, like storage/. Rollback hands it back. Otherwise it is uploaded to
# $FTP_APP_DIR-vendor first, which a cancelled or timed-out run resumes, and renamed in at swap time.
#
# Required env: FTP_HOST FTP_USER FTP_PASS FTP_APP_DIR FTP_WEB_DIR SITE_URL DEPLOY_TOKEN
# Optional env: FTP_CONNECTIONS=3 (max FTP connections, hosts often allow only 5), FTP_FORCE_TLS=1 (require explicit FTPS), FTP_INSECURE_TLS=1 (skip cert check)
set -euo pipefail

mode="${1:-deploy}"
for v in FTP_HOST FTP_USER FTP_PASS FTP_APP_DIR FTP_WEB_DIR SITE_URL DEPLOY_TOKEN; do
  : "${!v:?$v is not set}"
done
cd "$(dirname "$0")/.."

APP="${FTP_APP_DIR%/}"
NEXT="$APP-next"
PREV="$APP-prev"
SITE_URL="${SITE_URL%/}"

esc() { printf '%s' "$1" | sed 's/[\\"]/\\&/g'; }

# Runs lftp commands from stdin. Credentials go into the script, never onto the command line.
ftp() {
  {
    echo "set cmd:fail-exit yes"
    echo "set net:max-retries 3"
    echo "set net:timeout 30"
    echo "set net:reconnect-interval-base 5"
    # The host allows only 5 connections per login; stay well below it (mirror parallelism included).
    echo "set net:connection-limit ${FTP_CONNECTIONS:-3}"
    echo "set ftp:ssl-allow yes"
    [ "${FTP_FORCE_TLS:-0}" = 1 ] && echo "set ftp:ssl-force yes"
    [ "${FTP_INSECURE_TLS:-0}" = 1 ] && echo "set ssl:verify-certificate no"
    echo "open -u \"$(esc "$FTP_USER")\",\"$(esc "$FTP_PASS")\" \"$(esc "$FTP_HOST")\""
    cat
  } | lftp -f /dev/stdin
}

exists() { # exists <path>: is <path> present on the server? (lftp exits non-zero if not)
  ftp <<<"cls -1 -d \"$1\"" >/dev/null 2>&1
}

call_site() { # call_site <method> <path> -> HTTP body, fails on non-2xx
  local method="$1" path="$2" tries=3 i
  for ((i = 1; i <= tries; i++)); do
    if printf 'header = "Authorization: Bearer %s"\n' "$DEPLOY_TOKEN" |
      curl -fsS --max-time 120 -X "$method" -K - "$SITE_URL$path"; then
      return 0
    fi
    sleep 5
  done
  return 1
}

smoke_test() {
  echo "Smoke test: /up and /api/prayers"
  local i
  for ((i = 1; i <= 3; i++)); do
    if curl -fsS --max-time 30 "$SITE_URL/up" >/dev/null &&
      curl -fsS --max-time 30 -H 'Accept: application/json' "$SITE_URL/api/prayers" | python3 -c 'import json,sys; json.load(sys.stdin)'; then
      echo "Smoke test passed"
      return 0
    fi
    sleep 5
  done
  return 1
}

reused_vendor=0 # set to 1 when this run moves the live vendor/ into the new release

rollback() {
  echo "Rolling back to the previous release"
  if [ "$reused_vendor" = 1 ] && ! exists "$PREV" && exists "$APP" && exists "$NEXT"; then
    # The swap stopped before the live folder was renamed: hand back what was already moved into -next.
    local back="" item
    for item in .env vendor storage; do
      if exists "$NEXT/$item" && ! exists "$APP/$item"; then
        back+="mv \"$NEXT/$item\" \"$APP/$item\""$'\n'
      fi
    done
    back+="rm -r -f \"$NEXT\""$'\n'
    ftp <<<"$back"
    return 0
  fi
  exists "$PREV" || { echo "No previous release ($PREV) to roll back to" >&2; return 1; }
  local cmds=""
  if exists "$APP"; then
    # Normal case: the new release is live. Hand .env and storage back, then swap folders.
    exists "$APP/.env" && cmds+="mv \"$APP/.env\" \"$PREV/.env\""$'\n'
    # A release that reused the live vendor/ took it from the previous one.
    if ! exists "$PREV/vendor" && exists "$APP/vendor"; then
      cmds+="mv \"$APP/vendor\" \"$PREV/vendor\""$'\n'
    fi
    if exists "$APP/storage"; then
      cmds+="rm -r -f \"$PREV/storage\""$'\n'"mv \"$APP/storage\" \"$PREV/storage\""$'\n'
    fi
    cmds+="rm -r -f \"$APP-failed\""$'\n'"mv \"$APP\" \"$APP-failed\""$'\n'
  elif exists "$NEXT"; then
    # The swap stopped half way: the new release is still in -next and holds .env and storage.
    exists "$NEXT/.env" && cmds+="mv \"$NEXT/.env\" \"$PREV/.env\""$'\n'
    if ! exists "$PREV/vendor" && exists "$NEXT/vendor"; then
      cmds+="mv \"$NEXT/vendor\" \"$PREV/vendor\""$'\n'
    fi
    if exists "$NEXT/storage"; then
      cmds+="rm -r -f \"$PREV/storage\""$'\n'"mv \"$NEXT/storage\" \"$PREV/storage\""$'\n'
    fi
  fi
  cmds+="mv \"$PREV\" \"$APP\""$'\n'"rm -r -f \"$APP-failed\" \"$NEXT\""$'\n'
  ftp <<<"$cmds"
}

if [ "$mode" = rollback ]; then
  rollback
  smoke_test
  exit $?
fi

[ -d build/app ] && [ -d build/public ] || { echo "Run scripts/build-release.sh first" >&2; exit 1; }

echo "Checking the server (FTP_APP_DIR=$APP)"
# Fail early with the real reason (bad certificate, login, host) instead of a misleading ".env not found".
ftp <<<"cls -1 ." >/dev/null || {
  echo "Cannot list the FTP login directory; see the lftp error above (certificate? credentials? FTP_HOST?)." >&2
  echo "A 'certificate is NOT trusted' error means the host uses a self-signed cert: set the FTP_INSECURE_TLS=1 variable." >&2
  exit 1
}
exists "$APP/.env" || {
  echo "$APP/.env not found on the server. Create the folder and upload .env (with DEPLOY_TOKEN) once before the first deploy." >&2
  echo "--- diagnostics: what the CI login sees ---" >&2
  echo "Contents of the login directory:" >&2
  ftp <<<"cls -1 ." >&2 || true
  echo "Contents of $APP (empty or error = folder missing or wrong path):" >&2
  ftp <<<"cls -1 -a \"$APP\"" >&2 || true
  echo "Contents of $(dirname "$APP"):" >&2
  ftp <<<"cls -1 -a \"$(dirname "$APP")\"" >&2 || true
  echo "FTP_APP_DIR must be a folder (not the .env file) and is relative to the login directory above." >&2
  exit 1
}

local_hash=$(tr -d '[:space:]' <build/app/vendor/.deploy-hash)

# fetch_marker <remote file>: prints the trimmed content, or nothing if the file is missing.
# Only fetched if it exists: lftp's "cat" on a missing file can hang with cmd:fail-exit.
fetch_marker() {
  exists "$1" || return 0
  local dir
  dir=$(mktemp -d)
  ftp <<<"get -O \"$dir\" \"$1\"" >/dev/null 2>&1 && tr -d '[:space:]' <"$dir/$(basename "$1")" || true
  rm -rf "$dir"
}

STAGE="$APP-vendor" # vendor/ being uploaded; resumable across runs, moved into the release at swap time
staged_vendor=0
if [ -n "$local_hash" ] && [ "$(fetch_marker "$APP/vendor/.deploy-hash")" = "$local_hash" ] && exists "$APP/vendor/autoload.php"; then
  echo "vendor/ unchanged on the server: reusing it (not uploading it)"
  reused_vendor=1
else
  # .staging-hash says which vendor/ the folder is filling up with, .deploy-hash (uploaded last) says it is
  # complete. A run that was cancelled or timed out resumes where it stopped instead of starting over.
  if [ "$(fetch_marker "$STAGE/.staging-hash")" != "$local_hash" ]; then
    echo "vendor/ is new or changed: uploading it to $STAGE"
    ftp <<<"rm -r -f \"$STAGE\""
    ftp <<<"mkdir -p \"$STAGE\""$'\n'"put -O \"$STAGE\" build/app/vendor/.deploy-hash -o .staging-hash"
  elif [ "$(fetch_marker "$STAGE/.deploy-hash")" = "$local_hash" ]; then
    echo "vendor/ already uploaded to $STAGE by an earlier run"
  else
    echo "Resuming the vendor/ upload to $STAGE"
  fi
  if [ "$(fetch_marker "$STAGE/.deploy-hash")" != "$local_hash" ]; then
    # Same hash means same content, so files that already match by size are skipped.
    ftp <<EOF
mirror -R --ignore-time --parallel=2 --no-perms --verbose=1 --exclude-glob .deploy-hash build/app/vendor "$STAGE"
put -O "$STAGE" build/app/vendor/.deploy-hash
EOF
  fi
  staged_vendor=1
fi
# vendor/ never goes through the release upload: it is renamed into place at swap time.
rm -rf build/vendor-skipped
mv build/app/vendor build/vendor-skipped

echo "Uploading release to $NEXT (site stays live)"
ftp <<EOF
rm -r -f "$NEXT"
mirror -R --parallel=2 --no-perms --verbose=1 build/app "$NEXT"
chmod -R 775 "$NEXT/storage" "$NEXT/bootstrap/cache"
EOF

echo "Switching releases"
# The server app folder may hold only .env on the very first deploy, so build the swap from what exists.
swap=""
swap+="rm -r -f \"$PREV\""$'\n'
if exists "$APP/storage"; then
  swap+="rm -r -f \"$NEXT/storage\""$'\n'"mv \"$APP/storage\" \"$NEXT/storage\""$'\n'
fi
swap+="mkdir -p -f \"$NEXT/storage/app\""$'\n'
swap+="mkdir -p -f \"$NEXT/storage/logs\""$'\n'
swap+="mkdir -p -f \"$NEXT/storage/framework/cache/data\""$'\n'
swap+="mkdir -p -f \"$NEXT/storage/framework/sessions\""$'\n'
swap+="mkdir -p -f \"$NEXT/storage/framework/views\""$'\n'
swap+="chmod -R 775 \"$NEXT/storage\""$'\n'
swap+="mv \"$APP/.env\" \"$NEXT/.env\""$'\n'
# Last step before the folder rename keeps the window without a vendor/ as short as possible.
[ "$reused_vendor" = 1 ] && swap+="mv \"$APP/vendor\" \"$NEXT/vendor\""$'\n'
[ "$staged_vendor" = 1 ] && swap+="mv \"$STAGE\" \"$NEXT/vendor\""$'\n'
swap+="mv \"$APP\" \"$PREV\""$'\n'
swap+="mv \"$NEXT\" \"$APP\""$'\n'
# Web-root files last: index.php only changes on the first deploy, css and favicon can change.
swap+="mirror -R --no-perms build/public \"$FTP_WEB_DIR\""$'\n'
if ! ftp <<<"$swap"; then
  echo "Switching releases failed" >&2
  rollback || echo "Automatic rollback failed; restore your web-root backup." >&2
  exit 1
fi

echo "Running migrations"
if ! out=$(call_site POST /_deploy/migrate); then
  echo "Migration call failed" >&2
  rollback || true
  exit 1
fi
echo "$out"

if ! smoke_test; then
  echo "Smoke test failed" >&2
  rollback || true
  exit 1
fi

echo "Deployed. Previous release kept in $PREV for rollback."
