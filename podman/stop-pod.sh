#!/usr/bin/env bash
set -euo pipefail

POD_NAME="${POD_NAME:-nextcloud-local}"

if podman pod exists "$POD_NAME"; then
    podman pod stop "$POD_NAME"
    podman pod rm "$POD_NAME"
fi
