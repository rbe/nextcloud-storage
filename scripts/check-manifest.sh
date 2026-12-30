#!/bin/sh
# Validate Secure Storage Diagnosis info.xml against the official Nextcloud
# App Store schema, then check the installable archive layout.
set -eu

ROOT=$(CDPATH='' cd -- "$(dirname "$0")/.." && pwd)
APP_ID=secure_storage_diagnosis
INFO_XML="$ROOT/$APP_ID/appinfo/info.xml"
XSD="$ROOT/scripts/nextcloud-apps-info.xsd"
ARCHIVE=${1:-}

if [ ! -f "$INFO_XML" ]; then
  printf '%s\n' "check-manifest: missing $INFO_XML" >&2
  exit 1
fi
if [ ! -f "$XSD" ]; then
  printf '%s\n' "check-manifest: missing $XSD" >&2
  exit 1
fi
if ! command -v xmllint >/dev/null 2>&1; then
  printf '%s\n' "check-manifest: xmllint is required to validate info.xml against the Nextcloud XSD" >&2
  exit 1
fi

xmllint --noout --schema "$XSD" "$INFO_XML"

if [ ! -f "$ROOT/$APP_ID/CHANGELOG.md" ]; then
  printf '%s\n' "check-manifest: missing $ROOT/$APP_ID/CHANGELOG.md" >&2
  exit 1
fi
if [ ! -f "$ROOT/$APP_ID/LICENSE" ]; then
  printf '%s\n' "check-manifest: missing $ROOT/$APP_ID/LICENSE" >&2
  exit 1
fi

if [ -n "$ARCHIVE" ]; then
  if [ ! -f "$ARCHIVE" ]; then
    printf '%s\n' "check-manifest: missing archive $ARCHIVE" >&2
    exit 1
  fi
  tmpdir=$(mktemp -d)
  trap 'rm -rf "$tmpdir"' EXIT
  tar -tzf "$ARCHIVE" >"$tmpdir/list"
  top=$(awk -F/ 'NF { print $1 }' "$tmpdir/list" | sort -u)
  if [ "$top" != "$APP_ID" ]; then
    printf '%s\n' "check-manifest: archive must contain one top-level folder named $APP_ID" >&2
    printf '%s\n' "$top" >&2
    exit 1
  fi
  if awk -F/ '{ for (i = 1; i <= NF; i++) if ($i ~ /^\._/) found = 1 } END { exit found ? 0 : 1 }' "$tmpdir/list"; then
    printf '%s\n' "check-manifest: archive must not contain AppleDouble ._ members" >&2
    awk -F/ '{ for (i = 1; i <= NF; i++) if ($i ~ /^\._/) print }' "$tmpdir/list" >&2
    exit 1
  fi
  tar -C "$tmpdir" -xzf "$ARCHIVE"
  if [ ! -f "$tmpdir/$APP_ID/appinfo/info.xml" ]; then
    printf '%s\n' "check-manifest: packaged app is missing appinfo/info.xml" >&2
    exit 1
  fi
  if [ ! -f "$tmpdir/$APP_ID/LICENSE" ]; then
    printf '%s\n' "check-manifest: packaged app is missing LICENSE" >&2
    exit 1
  fi
  if [ ! -f "$tmpdir/$APP_ID/CHANGELOG.md" ]; then
    printf '%s\n' "check-manifest: packaged app is missing CHANGELOG.md" >&2
    exit 1
  fi
  version=$(sed -n 's/.*<version>\(.*\)<\/version>.*/\1/p' "$tmpdir/$APP_ID/appinfo/info.xml")
  if ! grep -F "## $version" "$tmpdir/$APP_ID/CHANGELOG.md" >/dev/null; then
    printf '%s\n' "check-manifest: CHANGELOG.md has no heading for version $version" >&2
    exit 1
  fi
  xmllint --noout --schema "$XSD" "$tmpdir/$APP_ID/appinfo/info.xml"
  grep -F "<id>$APP_ID</id>" "$tmpdir/$APP_ID/appinfo/info.xml" >/dev/null
fi

printf '%s\n' "check-manifest: info.xml matches the official Nextcloud XSD"
