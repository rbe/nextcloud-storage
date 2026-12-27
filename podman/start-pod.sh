#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
POD_NAME="${POD_NAME:-nextcloud-local}"
CONTAINER_NAME="${CONTAINER_NAME:-nextcloud-local-app}"
IMAGE_NAME="${IMAGE_NAME:-localhost/nextcloud-storage-local:34.0.6}"
HOST_PORT="${HOST_PORT:-8081}"
ADMIN_USER="${NEXTCLOUD_ADMIN_USER:-admin}"
ADMIN_PASSWORD="${NEXTCLOUD_ADMIN_PASSWORD:-adminadmin}"

if ! command -v podman >/dev/null 2>&1; then
    echo "podman is required" >&2
    exit 1
fi

podman build \
    --file "$ROOT/podman/Containerfile" \
    --tag "$IMAGE_NAME" \
    "$ROOT"

if ! podman pod exists "$POD_NAME"; then
    podman pod create --name "$POD_NAME" --publish "${HOST_PORT}:80"
fi

if podman container exists "$CONTAINER_NAME"; then
    if [ "$(podman inspect --format '{{.State.Running}}' "$CONTAINER_NAME")" != "true" ]; then
        podman start "$CONTAINER_NAME"
    fi
else
    podman run --detach \
        --pod "$POD_NAME" \
        --name "$CONTAINER_NAME" \
        --env SQLITE_DATABASE=nextcloud \
        --env "NEXTCLOUD_ADMIN_USER=${ADMIN_USER}" \
        --env "NEXTCLOUD_ADMIN_PASSWORD=${ADMIN_PASSWORD}" \
        --env NEXTCLOUD_TRUSTED_DOMAINS=localhost \
        "$IMAGE_NAME"
fi

echo "Waiting for Nextcloud on http://127.0.0.1:${HOST_PORT}/status.php"
for _ in $(seq 1 90); do
    if curl --fail --silent --show-error "http://127.0.0.1:${HOST_PORT}/status.php" >/tmp/nextcloud-local-status.json 2>/dev/null; then
        php_version="$(podman exec "$CONTAINER_NAME" php -r 'echo PHP_VERSION;')"
        nc_version="$(podman exec "$CONTAINER_NAME" php -r 'include "/var/www/html/version.php"; echo $OC_VersionString;')"
        if [ "$php_version" != "8.5.13" ]; then
            echo "Expected PHP 8.5.13, got ${php_version}" >&2
            exit 1
        fi
        if [ "$nc_version" != "34.0.6" ]; then
            echo "Expected Nextcloud 34.0.6, got ${nc_version}" >&2
            exit 1
        fi
        echo "Nextcloud ${nc_version} on PHP ${php_version} is answering at http://127.0.0.1:${HOST_PORT}/"
        cat /tmp/nextcloud-local-status.json
        echo
        exit 0
    fi
    sleep 2
done

echo "Nextcloud did not answer on port ${HOST_PORT}" >&2
podman logs "$CONTAINER_NAME" >&2 || true
exit 1
