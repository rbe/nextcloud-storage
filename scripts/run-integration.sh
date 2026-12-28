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

printf '%s\n' "run-integration: packaging, XSD, install, and OCC diagnosis passed on the disposable local pod"
