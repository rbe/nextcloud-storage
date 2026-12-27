#!/bin/sh
# Check the pinned Secure Storage Diagnosis and local Nextcloud facts.
set -eu

grep -F '<id>secure_storage_diagnosis</id>' secure_storage_diagnosis/appinfo/info.xml >/dev/null
grep -F '<nextcloud min-version="34" max-version="34"/>' secure_storage_diagnosis/appinfo/info.xml >/dev/null
grep -F 'This is not the storage app' secure_storage_diagnosis/appinfo/info.xml >/dev/null
grep -F 'FROM docker.io/library/nextcloud:34.0.6' podman/Containerfile >/dev/null
grep -F 'PHP 8.5.13' podman/Containerfile >/dev/null
grep -F 'BUILD_CMD' Makefile >/dev/null
grep -F 'secure_storage_diagnosis' Makefile >/dev/null
grep -F 'dist: build' Makefile >/dev/null
printf '%s\n' "check-repository: the pinned repository facts hold"
