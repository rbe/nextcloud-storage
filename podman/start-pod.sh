#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
POD_NAME="${POD_NAME:-nextcloud-local}"
CONTAINER_NAME="${CONTAINER_NAME:-nextcloud-local-app}"
IMAGE_NAME="${IMAGE_NAME:-localhost/nextcloud-storage-local:34.0.6}"
HOST_PORT="${HOST_PORT:-8081}"
ADMIN_USER="${NEXTCLOUD_ADMIN_USER:-admin}"
ADMIN_PASSWORD="${NEXTCLOUD_ADMIN_PASSWORD:-adminadmin}"
SKIP_BUILD="${SKIP_BUILD:-0}"

if ! command -v podman >/dev/null 2>&1; then
    echo "podman is required" >&2
    exit 1
fi

if [ "$SKIP_BUILD" != "1" ] || ! podman image exists "$IMAGE_NAME"; then
    "$ROOT/podman/build-image.sh"
fi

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

"$ROOT/podman/status-pod.sh"
