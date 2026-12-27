#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
IMAGE_NAME="${IMAGE_NAME:-localhost/nextcloud-storage-local:34.0.6}"

if ! command -v podman >/dev/null 2>&1; then
    echo "podman is required" >&2
    exit 1
fi

podman build \
    --file "$ROOT/podman/Containerfile" \
    --tag "$IMAGE_NAME" \
    "$ROOT"

echo "Built ${IMAGE_NAME}"
