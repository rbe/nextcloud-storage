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
grep -F 'System status' secure_storage_diagnosis/templates/admin.php >/dev/null
grep -F 'Secure Storage suitability' secure_storage_diagnosis/templates/admin.php >/dev/null
grep -F 'The storage app is not built yet. This dashboard does not report a pass for it.' secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php >/dev/null
grep -F "'https_check'" secure_storage_diagnosis/lib/Service/Dashboard.php >/dev/null
grep -F "'scanner_https_check'" secure_storage_diagnosis/lib/Service/Dashboard.php >/dev/null
grep -F 'Scanner HTTPS URL' secure_storage_diagnosis/templates/admin.php >/dev/null
grep -F 'File-id replace' secure_storage_diagnosis/templates/admin.php >/dev/null
grep -F '<version>0.4.0</version>' secure_storage_diagnosis/appinfo/info.xml >/dev/null
grep -Fx 'version: 0.4.0' apm.yml >/dev/null
grep -F 'Download JSON' secure_storage_diagnosis/templates/admin.php >/dev/null
grep -F 'System facts' secure_storage_diagnosis/templates/admin.php >/dev/null
grep -F '/export' secure_storage_diagnosis/appinfo/routes.php >/dev/null
sh ./scripts/check-manifest.sh
printf '%s\n' "check-repository: the pinned repository facts hold"
