# id: ADR-2026-12-27-ewt
# id: ADR-2026-12-27-735
# id: ADR-2026-12-27-j5p
# id: ADR-2026-12-27-gnn
# id: ADR-2026-12-27-j2b
# id: ADR-2026-12-27-kxf
# id: ADR-2026-12-28-gs8
# id: ADR-2026-12-28-nu4
# id: ADR-2026-12-27-4w8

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

@test "make help lists diagnosis-disable and diagnosis-remove" {
  make --no-print-directory help TOPIC=project >"$BATS_TEST_TMPDIR/help"
  grep -F 'diagnosis-disable' "$BATS_TEST_TMPDIR/help"
  grep -F 'diagnosis-remove' "$BATS_TEST_TMPDIR/help"
  grep -F 'Disable Secure Storage Diagnosis on the local pod' "$BATS_TEST_TMPDIR/help"
  grep -F 'Remove Secure Storage Diagnosis from the local pod' "$BATS_TEST_TMPDIR/help"
}

@test "make help lists the local App Store certificate, register, and sign targets" {
  make --no-print-directory help TOPIC=project >"$BATS_TEST_TMPDIR/help"
  grep -F 'diagnosis-certificate' "$BATS_TEST_TMPDIR/help"
  grep -F 'diagnosis-register' "$BATS_TEST_TMPDIR/help"
  grep -F 'diagnosis-sign' "$BATS_TEST_TMPDIR/help"
  grep -F 'Host: Create the App Store key and CSR in CERT_DIR' "$BATS_TEST_TMPDIR/help"
  grep -F 'Host: Print the App Store registration signature for the app id' "$BATS_TEST_TMPDIR/help"
  grep -F 'Host: Sign the diagnosis app and archive with the local pod occ' "$BATS_TEST_TMPDIR/help"
  grep -F 'CERT_DIR ?= $(HOME)/.nextcloud/certificates' Makefile
  grep -F 'openssl req -nodes -newkey rsa:4096' Makefile
  grep -F 'integrity:sign-app' Makefile
  grep -F 'Refusing to overwrite existing key' Makefile
  if grep -F 'secure_storage_diagnosis.key' Makefile; then
    return 1
  fi
}

@test "diagnosis-disable disables Secure Storage Diagnosis on the local pod" {
  grep -F 'diagnosis-disable: pod-status' Makefile
  grep -F 'php occ app:disable $(APP_ID)' Makefile
  grep -F 'php occ app:list --disabled | grep -F "$(APP_ID)"' Makefile
}

@test "diagnosis-remove removes Secure Storage Diagnosis from the local pod and keeps other Nextcloud data" {
  grep -F 'diagnosis-remove: pod-status' Makefile
  grep -F 'php occ app:disable $(APP_ID)' Makefile
  grep -F 'php occ app:remove $(APP_ID)' Makefile
  grep -F 'rm -rf /var/www/html/custom_apps/$(APP_ID)' Makefile
  if grep -E 'diagnosis-remove:.*pod-down' Makefile; then
    return 1
  fi
  if grep -F 'rm -rf /var/www/html/data' Makefile; then
    return 1
  fi
  if grep -F 'rm -rf /var/www/html/custom_apps"' Makefile; then
    return 1
  fi
}

@test "diagnosis-remove clears leftover installed_version even when the app folder is already gone" {
  grep -F 'php occ app:remove $(APP_ID) || true' Makefile
  grep -F 'php occ config:app:delete $(APP_ID) installed_version' Makefile
  grep -F 'php occ config:app:delete $(APP_ID) enabled' Makefile
  grep -F 'php occ config:app:get $(APP_ID) installed_version' Makefile
  grep -F 'Secure Storage Diagnosis installed_version is still present' Makefile
  grep -F 'Secure Storage Diagnosis admin install record is still enabled' Makefile
  grep -F 'php occ app:remove secure_storage_diagnosis' Makefile
  grep -F 'php occ config:app:delete secure_storage_diagnosis installed_version' Makefile
  grep -F 'php occ config:app:delete secure_storage_diagnosis enabled' Makefile
  grep -F 'php occ config:app:delete $(APP_ID) last_report' Makefile
  grep -F 'Secure Storage Diagnosis last_report is still present' Makefile
  grep -F 'php occ app:remove secure_storage_diagnosis' secure_storage_diagnosis/README.md
  grep -F 'php occ config:app:delete secure_storage_diagnosis installed_version' secure_storage_diagnosis/README.md
  grep -F 'php occ config:app:delete secure_storage_diagnosis enabled' secure_storage_diagnosis/README.md
  grep -F 'php occ config:app:delete secure_storage_diagnosis last_report' secure_storage_diagnosis/README.md
  grep -F 'OCA\SecureStorageDiagnosis\Migration\ClearLastReport' secure_storage_diagnosis/appinfo/info.xml
}

@test "the Secure Storage Diagnosis dashboard names system status, suitability, and test results" {
  grep -F 'System status' secure_storage_diagnosis/templates/admin.php
  grep -F 'Secure Storage suitability' secure_storage_diagnosis/templates/admin.php
  grep -F 'Test results' secure_storage_diagnosis/templates/admin.php
  grep -F 'HTTPS URL' secure_storage_diagnosis/templates/admin.php
  grep -F 'HTTPS check' secure_storage_diagnosis/templates/admin.php
  grep -F 'Scanner HTTPS URL' secure_storage_diagnosis/templates/admin.php
  grep -F 'Scanner HTTPS check' secure_storage_diagnosis/templates/admin.php
  grep -F 'File-id replace' secure_storage_diagnosis/templates/admin.php
}

@test "the suitability evaluation names met, limitation, and unknown and reports no storage-app pass" {
  grep -F 'The storage app is not built yet. This dashboard does not report a pass for it.' secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
  grep -F "'evaluation' => 'suitability'" secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
  grep -F "'pass' => null" secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
  grep -F "'met'" secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
  grep -F "'limitation'" secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
  grep -F "'unknown'" secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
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
  grep -F 'HTTP 2xx counts as readiness. HTTP 4xx counts as connectivity only. This is not a scan.' secure_storage_diagnosis/lib/Service/Dashboard.php
  grep -F 'Scanner HTTPS URL' secure_storage_diagnosis/templates/admin.php
}

@test "the suitability evaluation uses the file-id replace outcome and does not treat a probe as a scan" {
  grep -F 'replace_kept_file_id' secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
  grep -F 'This is not a scan verdict' secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
  grep -F 'A local Podman pass is not hosted acceptance.' secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
  grep -F 'A file-id replace result is not durability.' secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
}

@test "the suitability status labels use contrast-safe text colors" {
  grep -F '.secure-storage-diagnosis-status-met' secure_storage_diagnosis/css/admin.css
  grep -F 'color: #0f5c2e;' secure_storage_diagnosis/css/admin.css
  grep -F 'color: #6b3e00;' secure_storage_diagnosis/css/admin.css
  grep -F 'color: #8fd19e;' secure_storage_diagnosis/css/admin.css
  grep -F 'color: #f0c36a;' secure_storage_diagnosis/css/admin.css
  if grep -F 'color: var(--color-success' secure_storage_diagnosis/css/admin.css; then
    return 1
  fi
  if grep -F 'color: var(--color-warning' secure_storage_diagnosis/css/admin.css; then
    return 1
  fi
}

@test "the packaged manifest matches the official Nextcloud XSD" {
  sh ./scripts/check-manifest.sh
}

@test "Secure Storage Diagnosis ships App Store changelog, screenshots, and documentation URLs" {
  grep -E '^## 0\.4\.0' secure_storage_diagnosis/CHANGELOG.md
  grep -F 'GNU AFFERO GENERAL PUBLIC LICENSE' secure_storage_diagnosis/LICENSE
  grep -F '<admin>https://github.com/rbe/nextcloud-storage/blob/main/secure_storage_diagnosis/README.md</admin>' secure_storage_diagnosis/appinfo/info.xml
  grep -F '<website>https://github.com/rbe/nextcloud-storage</website>' secure_storage_diagnosis/appinfo/info.xml
  grep -F 'https://raw.githubusercontent.com/rbe/nextcloud-storage/main/secure_storage_diagnosis/img/screenshot-dashboard.png' secure_storage_diagnosis/appinfo/info.xml
  grep -F 'https://raw.githubusercontent.com/rbe/nextcloud-storage/main/secure_storage_diagnosis/img/screenshot-system-facts.png' secure_storage_diagnosis/appinfo/info.xml
  test -f secure_storage_diagnosis/img/screenshot-dashboard.png
  test -f secure_storage_diagnosis/img/screenshot-system-facts.png
}

@test "the diagnosis archive check requires CHANGELOG.md for the packaged version" {
  version=$(sed -n 's/.*<version>\(.*\)<\/version>.*/\1/p' secure_storage_diagnosis/appinfo/info.xml)
  mkdir -p "$BATS_TEST_TMPDIR/secure_storage_diagnosis/appinfo"
  cp secure_storage_diagnosis/appinfo/info.xml "$BATS_TEST_TMPDIR/secure_storage_diagnosis/appinfo/info.xml"
  cp secure_storage_diagnosis/LICENSE "$BATS_TEST_TMPDIR/secure_storage_diagnosis/LICENSE"
  tar -C "$BATS_TEST_TMPDIR" -czf "$BATS_TEST_TMPDIR/secure_storage_diagnosis-$version.tar.gz" secure_storage_diagnosis
  run sh ./scripts/check-manifest.sh "$BATS_TEST_TMPDIR/secure_storage_diagnosis-$version.tar.gz"
  [ "$status" -ne 0 ]
  printf '%s\n' "$output" | grep -F 'CHANGELOG.md'
}

@test "the diagnosis archive check rejects AppleDouble members" {
  version=$(sed -n 's/.*<version>\(.*\)<\/version>.*/\1/p' secure_storage_diagnosis/appinfo/info.xml)
  mkdir -p "$BATS_TEST_TMPDIR/secure_storage_diagnosis/appinfo"
  cp secure_storage_diagnosis/appinfo/info.xml "$BATS_TEST_TMPDIR/secure_storage_diagnosis/appinfo/info.xml"
  cp secure_storage_diagnosis/LICENSE "$BATS_TEST_TMPDIR/secure_storage_diagnosis/LICENSE"
  cp secure_storage_diagnosis/CHANGELOG.md "$BATS_TEST_TMPDIR/secure_storage_diagnosis/CHANGELOG.md"
  printf 'appledouble\n' >"$BATS_TEST_TMPDIR/secure_storage_diagnosis/appinfo/._info.xml"
  tar -C "$BATS_TEST_TMPDIR" -czf "$BATS_TEST_TMPDIR/secure_storage_diagnosis-$version.tar.gz" secure_storage_diagnosis
  run sh ./scripts/check-manifest.sh "$BATS_TEST_TMPDIR/secure_storage_diagnosis-$version.tar.gz"
  [ "$status" -ne 0 ]
  printf '%s\n' "$output" | grep -F 'AppleDouble ._ members'
}

@test "make build omits AppleDouble files from the diagnosis archive" {
  sidecar=secure_storage_diagnosis/appinfo/._info.xml
  rm -f "$sidecar"
  printf 'appledouble\n' >"$sidecar"
  make --no-print-directory build
  version=$(sed -n 's/.*<version>\(.*\)<\/version>.*/\1/p' secure_storage_diagnosis/appinfo/info.xml)
  tar -tzf "build/secure_storage_diagnosis-$version.tar.gz" >"$BATS_TEST_TMPDIR/list"
  rm -f "$sidecar"
  if grep -E '(^|/)\._' "$BATS_TEST_TMPDIR/list"; then
    return 1
  fi
  grep -F 'secure_storage_diagnosis/appinfo/info.xml' "$BATS_TEST_TMPDIR/list"
}

@test "php diagnosis tests execute E2EE, replace, and scanner readiness behaviour" {
  php tests/php/run.php
}

@test "integration is an executable packaging and diagnosis entry" {
  grep -F 'INTEGRATION_CMD = sh ./scripts/run-integration.sh' Makefile
  if grep -F 'INTEGRATION_CMD = true' Makefile; then
    return 1
  fi
}

@test "the scanner probe uses a bearer token and does not treat HTTP 4xx as readiness" {
  grep -F 'secure-storage-diagnosis-scanner-token' secure_storage_diagnosis/templates/admin.php
  grep -F 'type="password"' secure_storage_diagnosis/templates/admin.php
  grep -F 'SCANNER_TOKEN' Makefile
  grep -F 'HTTP 4xx counts as connectivity only' secure_storage_diagnosis/lib/Service/OutboundProbe.php
  grep -F 'Scanner URL host is not a public address.' secure_storage_diagnosis/lib/Service/OutboundProbe.php
  grep -F 'Scanner URL must not contain userinfo.' secure_storage_diagnosis/lib/Service/OutboundProbe.php
  if grep -F 'example-scanner-token' secure_storage_diagnosis/lib/Service/OutboundProbe.php; then
    return 1
  fi
}

@test "opening the diagnosis settings page does not walk user folders" {
  grep -F 'function readState()' secure_storage_diagnosis/lib/Service/E2eeProbe.php
  grep -F '$this->e2eeProbe->readState()' secure_storage_diagnosis/lib/Service/Dashboard.php
  grep -F 'Folder locations are collected when diagnosis runs, not when the settings page opens.' secure_storage_diagnosis/lib/Service/E2eeProbe.php
}

@test "the integration check looks for a scan phrase that the default OCC report contains" {
  grep -F "this is not a scan" scripts/run-integration.sh
  grep -F 'this is not a scan' secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php
  if grep -F 'This is not a scan verdict' scripts/run-integration.sh; then
    return 1
  fi
}

@test "the file-ID checkbox stays on the diagnosis form without Nextcloud off-screen styling" {
  grep -F 'id="secure-storage-diagnosis-probe"' secure_storage_diagnosis/templates/admin.php
  grep -F 'for="secure-storage-diagnosis-probe"' secure_storage_diagnosis/templates/admin.php
  if grep -F 'id="secure-storage-diagnosis-probe" class="checkbox"' secure_storage_diagnosis/templates/admin.php; then
    return 1
  fi
}

@test "Secure Storage Diagnosis 0.4.0 offers a JSON export beside the dashboard" {
  grep -F '<version>0.4.0</version>' secure_storage_diagnosis/appinfo/info.xml
  grep -F 'Download JSON' secure_storage_diagnosis/templates/admin.php
  grep -F 'secure-storage-diagnosis-export' secure_storage_diagnosis/templates/admin.php
  grep -F '/apps/secure_storage_diagnosis/export' secure_storage_diagnosis/js/admin.js
  grep -F '/export' secure_storage_diagnosis/appinfo/routes.php
  grep -F "diagnosis#export" secure_storage_diagnosis/appinfo/routes.php
  grep -F "secure-storage-diagnosis-report.json" secure_storage_diagnosis/lib/Service/ReportExport.php
  grep -F 'function export()' secure_storage_diagnosis/lib/Controller/DiagnosisController.php
  grep -F 'NoCSRFRequired' secure_storage_diagnosis/lib/Controller/DiagnosisController.php
}

@test "the JSON export drops scanner bearer tokens and other secrets" {
  grep -F 'withoutSecrets' secure_storage_diagnosis/lib/Service/ReportExport.php
  grep -F "'scannertoken'" secure_storage_diagnosis/lib/Service/ReportExport.php
  grep -F "'scanner_token'" secure_storage_diagnosis/lib/Service/ReportExport.php
  grep -F 'withoutSecrets' secure_storage_diagnosis/lib/Service/DiagnosisRunner.php
  if grep -F 'scannerToken' secure_storage_diagnosis/lib/Service/LastReport.php; then
    return 1
  fi
}

@test "the dashboard and JSON export include bounded system facts" {
  grep -F 'System facts' secure_storage_diagnosis/templates/admin.php
  grep -F 'PHP memory limit' secure_storage_diagnosis/templates/admin.php
  grep -F 'PHP max execution time' secure_storage_diagnosis/templates/admin.php
  grep -F 'PHP upload_max_filesize' secure_storage_diagnosis/templates/admin.php
  grep -F 'PHP post_max_size' secure_storage_diagnosis/templates/admin.php
  grep -F 'Background jobs' secure_storage_diagnosis/templates/admin.php
  grep -F 'Server-side encryption' secure_storage_diagnosis/templates/admin.php
  grep -F 'File locking' secure_storage_diagnosis/templates/admin.php
  grep -F 'Locking memcache' secure_storage_diagnosis/templates/admin.php
  grep -F 'custom_apps writable' secure_storage_diagnosis/templates/admin.php
  grep -F "'system_facts'" secure_storage_diagnosis/lib/Service/Dashboard.php
  grep -F "'system_facts'" secure_storage_diagnosis/lib/Service/DiagnosisRunner.php
  grep -F 'withCurrentSystemFacts' secure_storage_diagnosis/lib/Service/DiagnosisRunner.php
  grep -F 'memory_limit' secure_storage_diagnosis/lib/Service/SystemFacts.php
  grep -F 'backgroundjobs_mode' secure_storage_diagnosis/lib/Service/SystemFacts.php
  grep -F 'files_antivirus' secure_storage_diagnosis/lib/Service/SystemFacts.php
  grep -F 'were not measured' secure_storage_diagnosis/lib/Service/SystemFacts.php
  grep -F 'renderSystemFacts' secure_storage_diagnosis/js/admin.js
}

@test "the combined report keeps secrets out of OCC, the stored report, and the JSON export" {
  grep -F 'withoutSecrets' secure_storage_diagnosis/lib/Command/RunDiagnosisCommand.php
  grep -F "'dbpassword'" secure_storage_diagnosis/lib/Service/ReportExport.php
  grep -F "'datadirectory'" secure_storage_diagnosis/lib/Service/ReportExport.php
  if grep -F 'datadirectory' secure_storage_diagnosis/lib/Service/SystemFacts.php; then
    return 1
  fi
  if grep -F "getSystemValue('redis'" secure_storage_diagnosis/lib/Service/SystemFacts.php; then
    return 1
  fi
}

@test "the dashboard does not repeat the full test results under the run button" {
  grep -F 'secure-storage-diagnosis-status' secure_storage_diagnosis/templates/admin.php
  grep -F 'Diagnosis finished.' secure_storage_diagnosis/js/admin.js
  if grep -F 'secure-storage-diagnosis-test-list' secure_storage_diagnosis/templates/admin.php; then
    return 1
  fi
  if grep -F 'secure-storage-diagnosis-test-list' secure_storage_diagnosis/js/admin.js; then
    return 1
  fi
}

@test "make clean removes every Secure Storage Diagnosis archive and keeps gate artifacts" {
  version=$(sed -n 's/.*<version>\(.*\)<\/version>.*/\1/p' secure_storage_diagnosis/appinfo/info.xml)
  mkdir -p build/secure_storage_diagnosis build/coverage build/logs build/host-tools
  printf 'old\n' >build/secure_storage_diagnosis-0.0.0.tar.gz
  printf 'current\n' >"build/secure_storage_diagnosis-${version}.tar.gz"
  printf 'signed\n' >"build/secure_storage_diagnosis-${version}-signed.tar.gz"
  printf 'sig\n' >build/secure_storage_diagnosis.signature.b64
  printf 'keep\n' >build/gates.ok
  printf 'keep\n' >build/coverage/keep
  printf 'keep\n' >build/logs/keep
  printf 'keep\n' >build/host-tools/keep
  make --no-print-directory clean
  [ ! -e build/secure_storage_diagnosis-0.0.0.tar.gz ]
  [ ! -e "build/secure_storage_diagnosis-${version}.tar.gz" ]
  [ ! -e "build/secure_storage_diagnosis-${version}-signed.tar.gz" ]
  [ ! -e build/secure_storage_diagnosis.signature.b64 ]
  [ ! -e build/secure_storage_diagnosis ]
  [ -e build/gates.ok ]
  [ -e build/coverage/keep ]
  [ -e build/logs/keep ]
  [ -e build/host-tools/keep ]
}
