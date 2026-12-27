---
id: H-2026-12-27-diagnosis-review-fixes
title: Fix diagnosis manifest, scan completeness, and gates
adrs: [ADR-2026-12-27-735, ADR-2026-12-27-gnn, ADR-2026-12-27-ewt, ADR-2026-12-27-j5p, ADR-2026-12-27-j2b, ADR-2026-12-27-kxf, ADR-2026-12-27-4w8]
skills: [r-develop, r-record, r-shell]
roadmap: []
proposals: []
---

# Fix diagnosis manifest, scan completeness, and gates

## Plan

`r-plan` was not invoked. The owner asked to fix review findings 2, 3, and 4 on current `main`, including the merged dashboard. Finding 1 stays with another worker, so this slice does not edit `FileIdProbe.php` or its dedicated tests. Product decisions stay unchanged.

The owner later answered two scanner questions. HTTP 2xx counts as scanner readiness. HTTP 4xx counts as connectivity only, not readiness. Diagnosis must authenticate to the scanner with a bearer token. The token is not logged or displayed. The probe still does not claim a scan.

## Develop

The diagnosis manifest now follows the official Nextcloud App Store element order, and `make build` validates the packaged `info.xml` against the vendored official XSD. End-to-End Encryption reports absent, disabled, or enabled, and an incomplete or failed folder scan is unknown. File-id suitability requires changed bytes as well as a retained id. Scanner HTTP failures do not prove readiness, and connectivity is not a scan. Dashboard and OCC wording match those results. `make integration` now builds and checks the archive, and it runs disposable Nextcloud 34 install and OCC diagnosis when Podman and the local pod are present. `make pod-status` checks installed and maintenance state. `make pod-restart` keeps container data. Local versus hosted limits are in the README files. After the owner answers, the scanner probe sends a bearer token, treats HTTP 2xx as readiness, and treats HTTP 4xx as connectivity only. The token is not written to the report. No PHP language skill is installed. `r-shell` covered the Makefile and the bats tests. PHP unit tests execute the diagnosis services with stubs. `FileIdProbe.php` was left for the other worker. `make coverage` and `make test-changed` ran.

## Review

`TOOLS=host make gates` passed: editorconfig, format, lint, test, integration, coverage. Integration validated the packaged manifest against the official Nextcloud XSD. Disposable Nextcloud 34 tests were not run because Podman is not available on this machine. This repository has no CI workflow. `FileIdProbe.php` was not edited. The storage app was not built. Nothing was published, merged, or released.
