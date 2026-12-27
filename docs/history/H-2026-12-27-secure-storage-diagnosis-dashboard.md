---
id: H-2026-12-27-secure-storage-diagnosis-dashboard
title: Secure Storage Diagnosis dashboard
adrs: [ADR-2026-12-27-gnn, ADR-2026-12-27-735, ADR-2026-12-27-ewt, ADR-2026-12-27-j5p]
skills: [r-plan, r-develop, r-record, r-shell, r-security, r-privacy, r-api-design]
roadmap: [W-2026-12-27-uwr]
proposals: []
---

# Secure Storage Diagnosis dashboard

## Plan

The owner asked for a Secure Storage Diagnosis dashboard. The rename of pull request 5 merged, so this slice uses updated `main` as the base. The display name stays Secure Storage Diagnosis. The app id is `secure_storage_diagnosis`.

Answers from the request: the dashboard shows system status, an evaluation for the storage app, and test results including the HTTPS URL. Existing diagnosis checks cover system status. The storage app is not built yet, so the evaluation says that and does not invent a pass. Test results include the URL the instance is reached at and the result of the HTTPS check. The optional scanner HTTPS URL test result stays distinct from the Nextcloud instance URL. Make stays the interface.

Boundary: `secure_storage_diagnosis` owns the dashboard. It reads Nextcloud public APIs and the existing probes. It does not build the storage app.

security: admin settings and the existing diagnosis routes; no new secret.
privacy: the dashboard shows instance facts already collected by the diagnosis checks; folder locations stay on the admin page.
api-design: GET `/dashboard` returns the snapshot; POST `/run` still runs the checks and now includes the dashboard.

Declined: inventing a storage-app pass, because the storage app is not built yet.

No PHP language skill is installed. The diagnosis app is already PHP, and this slice edits that app.

## Develop

The admin page of `secure_storage_diagnosis` is now a dashboard. It shows system status from the existing End-to-End Encryption and primary-storage checks, the storage app evaluation, and test results. The evaluation says the storage app is not built yet and reports no pass. Test results show the instance URL, the HTTPS check, and the optional scanner HTTPS URL as a separate result. `make diagnosis-run` runs the diagnosis on the local pod. `SCANNER_URL` passes the optional scanner URL. No PHP language skill is installed. `r-shell` covered the Makefile and the bats tests. `make coverage` and `make test-changed` passed.

## Review

`make gates` passed: editorconfig, format, lint, test, integration, coverage. security: admin settings and the diagnosis routes; no new secret. privacy: the dashboard shows instance facts already collected by the diagnosis checks. api-design: GET `/dashboard` returns the snapshot; POST `/run` still runs the checks. On the local pod the dashboard showed Nextcloud 34.0.6.2, PHP 8.5.13, storage app not built, instance URL `http://localhost:8081/`, HTTPS check reached, and after a scanner URL the scanner HTTPS check as a separate reached result. This repository has no CI workflow. The storage app was not built. Nothing was published or merged.
