#!/bin/sh
# Executable integration checks for packaging and, when a disposable
# Nextcloud 34 pod is present, install and diagnosis. This is not hosted
# Storage Share acceptance.
set -eu

ROOT=$(CDPATH='' cd -- "$(dirname "$0")/.." && pwd)
cd "$ROOT"

APP_ID=secure_storage_diagnosis
VERSION=$(sed -n 's/.*<version>\(.*\)<\/version>.*/\1/p' "$APP_ID/appinfo/info.xml")
ARCHIVE="build/$APP_ID-$VERSION.tar.gz"
POD_NAME=${POD_NAME:-nextcloud-local}
CONTAINER_NAME=${CONTAINER_NAME:-nextcloud-local-app}
HOST_PORT=${HOST_PORT:-8081}

sh ./scripts/check-manifest.sh
make --no-print-directory build
sh ./scripts/check-manifest.sh "$ARCHIVE"

if ! command -v podman >/dev/null 2>&1; then
  printf '%s\n' "run-integration: packaging and XSD checks passed. Disposable Nextcloud 34 tests were not run because Podman is not available."
  exit 0
fi

if ! podman pod exists "$POD_NAME" || ! podman container exists "$CONTAINER_NAME"; then
  printf '%s\n' "run-integration: packaging and XSD checks passed. Disposable Nextcloud 34 tests were not run because the local pod is not created."
  exit 0
fi

if ! curl --fail --silent --show-error "http://127.0.0.1:$HOST_PORT/status.php" >/tmp/secure-storage-diagnosis-status.json; then
  printf '%s\n' "run-integration: local pod exists but Nextcloud did not answer on port $HOST_PORT" >&2
  exit 1
fi

if ! grep -Eq '"installed"[[:space:]]*:[[:space:]]*true' /tmp/secure-storage-diagnosis-status.json; then
  printf '%s\n' "run-integration: Nextcloud is not installed" >&2
  exit 1
fi
if grep -Eq '"maintenance"[[:space:]]*:[[:space:]]*true' /tmp/secure-storage-diagnosis-status.json; then
  printf '%s\n' "run-integration: Nextcloud is in maintenance mode" >&2
  exit 1
fi

make --no-print-directory diagnosis-install
report=$(podman exec -u www-data "$CONTAINER_NAME" php occ "$APP_ID:run" --user=admin)
printf '%s\n' "$report" | grep -F '"evaluation": "suitability"' >/dev/null
printf '%s\n' "$report" | grep -F 'this is not a scan' >/dev/null
printf '%s\n' "$report" | grep -F '"scan_complete"' >/dev/null
printf '%s\n' "$report" | grep -F '"system_facts"' >/dev/null
printf '%s\n' "$report" | grep -F '"memory_limit"' >/dev/null
printf '%s\n' "$report" | grep -F '"upload_max_filesize"' >/dev/null
if printf '%s\n' "$report" | grep -F 'scannerToken' >/dev/null; then
  printf '%s\n' "run-integration: OCC diagnosis report contains scannerToken" >&2
  exit 1
fi
if printf '%s\n' "$report" | grep -F 'dbpassword' >/dev/null; then
  printf '%s\n' "run-integration: OCC diagnosis report contains dbpassword" >&2
  exit 1
fi
if printf '%s\n' "$report" | grep -F '"datadirectory"' >/dev/null; then
  printf '%s\n' "run-integration: OCC diagnosis report contains datadirectory" >&2
  exit 1
fi

installed=$(podman exec -u www-data "$CONTAINER_NAME" php occ app:list)
printf '%s\n' "$installed" | grep -F "$APP_ID" >/dev/null

# Prove remove clears leftover installed_version after the app folder is gone.
podman exec "$CONTAINER_NAME" rm -rf /var/www/html/custom_apps/"$APP_ID"
if podman exec -u www-data "$CONTAINER_NAME" php occ app:list | grep -F "$APP_ID" >/dev/null; then
  printf '%s\n' "run-integration: app:list still lists $APP_ID after the folder was deleted" >&2
  exit 1
fi
leftover_version=$(podman exec -u www-data "$CONTAINER_NAME" php occ config:app:get "$APP_ID" installed_version)
if [ -z "$leftover_version" ]; then
  printf '%s\n' "run-integration: installed_version was already gone before remove" >&2
  exit 1
fi
make --no-print-directory diagnosis-remove
if podman exec -u www-data "$CONTAINER_NAME" php occ config:app:get "$APP_ID" installed_version >/dev/null 2>&1; then
  printf '%s\n' "run-integration: diagnosis-remove left installed_version in place" >&2
  exit 1
fi
if podman exec -u www-data "$CONTAINER_NAME" php occ config:app:get "$APP_ID" last_report >/dev/null 2>&1; then
  printf '%s\n' "run-integration: diagnosis-remove left last_report in place" >&2
  exit 1
fi
enabled_value=$(podman exec -u www-data "$CONTAINER_NAME" php occ config:app:get "$APP_ID" enabled 2>/dev/null || true)
if [ "$enabled_value" = "yes" ]; then
  printf '%s\n' "run-integration: diagnosis-remove left the admin install record enabled" >&2
  exit 1
fi
if podman exec "$CONTAINER_NAME" test -d /var/www/html/custom_apps/"$APP_ID"; then
  printf '%s\n' "run-integration: diagnosis-remove left the app folder in place" >&2
  exit 1
fi

printf '%s\n' "run-integration: packaging, XSD, install, OCC diagnosis, and leftover remove passed on the disposable local pod"
