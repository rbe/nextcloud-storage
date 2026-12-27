---
id: H-2026-12-27-secure-storage-diagnosis-dashboard
title: Secure Storage Diagnosis dashboard
adrs: [ADR-2026-12-27-gnn, ADR-2026-12-27-735, ADR-2026-12-27-ewt, ADR-2026-12-27-j5p, ADR-2026-12-27-j2b, ADR-2026-12-27-kxf]
skills: [r-plan, r-develop, r-record, r-shell, r-security, r-privacy, r-api-design]
roadmap: [W-2026-12-27-uwr]
proposals: []
---

# Secure Storage Diagnosis dashboard

## Plan

The owner asked for a Secure Storage Diagnosis dashboard. The rename of pull request 5 merged, so this slice uses updated `main` as the base. The display name stays Secure Storage Diagnosis. The app id is `secure_storage_diagnosis`.

Answers from the request: the dashboard shows system status, a Secure Storage suitability evaluation, and test results including the HTTPS URL. Existing diagnosis checks cover system status. The evaluation names each requirement as met, limitation, or unknown, with the reason and the next step. The storage app is not built yet, so the evaluation does not invent a pass for it. A probe is not a scan, a durable write, or hosted support. Test results include the URL the instance is reached at, the HTTPS check, the file-id replace outcome, and the optional scanner HTTPS URL as a separate result. Make stays the interface.

Boundary: `secure_storage_diagnosis` owns the dashboard. It reads Nextcloud public APIs and the existing probes. It does not build the storage app.

security: admin settings and the existing diagnosis routes; no new secret.
privacy: the dashboard shows instance facts already collected by the diagnosis checks; folder locations stay on the admin page.
api-design: GET `/dashboard` returns the snapshot; POST `/run` still runs the checks and now includes the dashboard.

Declined: inventing a storage-app pass, because the storage app is not built yet.

No PHP language skill is installed. The diagnosis app is already PHP, and this slice edits that app.

## Develop

The admin page of `secure_storage_diagnosis` is now a dashboard. It shows system status from the existing End-to-End Encryption and primary-storage checks, a Secure Storage suitability evaluation, and test results. Each requirement is met, a limitation, or unknown, with the reason and the next step. The storage app is not built yet and the evaluation reports no pass for it. A probe is not a scan, a durable write, or hosted support. Test results show the instance URL, the HTTPS check, the file-id replace outcome, and the optional scanner HTTPS URL as a separate result. The run button keeps a short status and does not repeat the full test results. `make diagnosis-run` runs the diagnosis on the local pod. `SCANNER_URL` passes the optional scanner URL. No PHP language skill is installed. `r-shell` covered the Makefile and the bats tests. `make coverage` and `make test-changed` passed.

## Review

`make gates` passed: editorconfig, format, lint, test, integration, coverage. The Met, Limitation, and Unknown labels keep their text and meet 4.5:1 contrast on the light and dark requirement cards. security: admin settings and the diagnosis routes; no new secret. privacy: the dashboard shows instance facts already collected by the diagnosis checks. api-design: GET `/dashboard` returns the snapshot; POST `/run` still runs the checks. On the local pod the dashboard showed Nextcloud 34.0.6.2, PHP 8.5.13, local or home storage, and suitability rows with met, limitation, and unknown. Without a scanner URL the scanner row was unknown. With `https://example.com/` the scanner row was met and said the probe is not a scan. With `https://example.com:444/` the scanner row was a limitation. File-id replace kept the file id. Instance URL stayed `http://localhost:8081/`. This repository has no CI workflow. The storage app was not built. Nothing was published or merged.
