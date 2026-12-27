# id: ADR-2026-12-27-ewt
# id: ADR-2026-12-27-735
# id: ADR-2026-12-27-j5p
# id: ADR-2026-12-27-gnn

@test "the repository check script accepts the pinned Secure Storage Diagnosis facts" {
  bash ./scripts/check-repository.sh
}

@test "Secure Storage Diagnosis info.xml pins Nextcloud 34 and names the diagnosis app" {
  grep -F '<id>secure_storage_diagnosis</id>' secure_storage_diagnosis/appinfo/info.xml
  grep -F '<nextcloud min-version="34" max-version="34"/>' secure_storage_diagnosis/appinfo/info.xml
  grep -F 'This is not the storage app' secure_storage_diagnosis/appinfo/info.xml
}

@test "the local Nextcloud image is pinned to 34.0.6 and PHP 8.5.13" {
  grep -F 'FROM docker.io/library/nextcloud:34.0.6' podman/Containerfile
  grep -F 'PHP 8.5.13' podman/Containerfile
}

@test "the Makefile builds the Secure Storage Diagnosis archive through make build" {
  grep -F 'BUILD_CMD' Makefile
  grep -F 'secure_storage_diagnosis' Makefile
  grep -F 'dist: build' Makefile
}

@test "the Secure Storage Diagnosis dashboard names system status, storage app evaluation, and test results" {
  grep -F 'System status' secure_storage_diagnosis/templates/admin.php
  grep -F 'Storage app evaluation' secure_storage_diagnosis/templates/admin.php
  grep -F 'Test results' secure_storage_diagnosis/templates/admin.php
  grep -F 'HTTPS URL' secure_storage_diagnosis/templates/admin.php
  grep -F 'HTTPS check' secure_storage_diagnosis/templates/admin.php
  grep -F 'Scanner HTTPS URL' secure_storage_diagnosis/templates/admin.php
  grep -F 'Scanner HTTPS check' secure_storage_diagnosis/templates/admin.php
}

@test "the storage app evaluation says the storage app is not built yet and reports no pass" {
  grep -F 'The storage app is not built yet. This dashboard does not report a pass for it.' secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
  grep -F "'evaluation' => 'not_built'" secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
  grep -F "'pass' => null" secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
}

@test "the dashboard report includes the instance URL and the HTTPS check" {
  grep -F "'https_url'" secure_storage_diagnosis/lib/Service/Dashboard.php
  grep -F "'https_check'" secure_storage_diagnosis/lib/Service/Dashboard.php
  grep -F "'instance_url'" secure_storage_diagnosis/lib/Service/Dashboard.php
  grep -F '/dashboard' secure_storage_diagnosis/appinfo/routes.php
}

@test "the dashboard keeps the scanner HTTPS URL distinct from the instance URL" {
  grep -F "'scanner_https_url'" secure_storage_diagnosis/lib/Service/Dashboard.php
  grep -F "'scanner_https_check'" secure_storage_diagnosis/lib/Service/Dashboard.php
  grep -F 'This result is the optional scanner HTTPS URL. It is not the Nextcloud instance URL.' secure_storage_diagnosis/lib/Service/Dashboard.php
  grep -F 'Scanner HTTPS URL' secure_storage_diagnosis/templates/admin.php
}
