# id: ADR-2026-12-27-ewt
# id: ADR-2026-12-27-735
# id: ADR-2026-12-27-j5p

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
