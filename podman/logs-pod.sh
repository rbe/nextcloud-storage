#!/usr/bin/env bash
set -euo pipefail

CONTAINER_NAME="${CONTAINER_NAME:-nextcloud-local-app}"

if ! podman container exists "$CONTAINER_NAME"; then
    echo "Container ${CONTAINER_NAME} is not created" >&2
    exit 1
fi

podman logs "$CONTAINER_NAME"
