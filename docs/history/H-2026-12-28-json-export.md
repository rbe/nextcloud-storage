---
id: H-2026-12-28-json-export
title: JSON export beside the diagnosis dashboard
adrs: [ADR-2026-12-28-gs8, ADR-2026-12-27-gnn, ADR-2026-12-27-735, ADR-2026-12-27-ewt, ADR-2026-12-27-j5p]
skills: [r-plan, r-develop, r-record, r-shell, r-security, r-privacy, r-api-design]
roadmap: [W-2026-12-28-du7]
proposals: []
---

# JSON export beside the diagnosis dashboard

## Plan

The owner asked for a JSON export of the diagnosis report beside the visual dashboard, and for version 0.3.0 of Secure Storage Diagnosis. The storage app is not this slice.

Answers from the request: the visual dashboard stays. A JSON export of the same diagnosis report sits beside it. The app version becomes 0.3.0. Secrets such as scanner bearer tokens stay out of the export. Make stays the interface.

The result looks like this. Success: an administrator downloads `secure-storage-diagnosis-report.json` from the dashboard, and the file holds the diagnosis report. Empty case: before a run, the export holds the current dashboard snapshot and marks the checks as not run. Error case: a caller who is not an administrator cannot download the export.

Boundary: `secure_storage_diagnosis` owns the export. It reads the existing diagnosis report. It does not build the storage app.

security: admin download route; scanner bearer token stays out of the export.
privacy: the export holds the same instance facts the dashboard and OCC already show; the administrator asked for the download.
api-design: GET `/export` returns the JSON file with status 200; a caller who is not an administrator is refused; the body is the diagnosis report, not an error shape.

Declined: replacing the dashboard with a JSON dump, because [ADR-2026-12-27-gnn](../adr/ADR-2026-12-27-gnn.md) keeps the visual dashboard.

No PHP language skill is installed. The diagnosis app is already PHP, and this slice edits that app.

## Develop

Secure Storage Diagnosis is now version 0.3.0. The admin dashboard keeps the visual report and adds Download JSON beside Run diagnosis. GET `/apps/secure_storage_diagnosis/export` downloads `secure-storage-diagnosis-report.json`. The file is the diagnosis report that OCC prints. Before a run, the file holds the current dashboard snapshot and marks the checks as not run. A dashboard run and an OCC run store the last report. The export drops scanner bearer tokens and other secret fields. No PHP language skill is installed. `r-shell` covered the Makefile, the shell scripts, and the bats tests. PHP unit tests execute the export redaction and the stored report. `TOOLS=host make coverage` and `TOOLS=host make test-changed` passed.

## Review

`TOOLS=host make gates` passed: editorconfig, format, lint, test, integration, coverage. Default `make gates` failed because the bats image has no php, make, or xmllint. security: admin export route; scanner bearer token stays out of the export and the stored report. privacy: the export holds the same instance facts the dashboard and OCC already show; the administrator asked for the download. api-design: GET `/export` returns `secure-storage-diagnosis-report.json` with status 200; a caller who is not logged in receives 401. On the local pod the dashboard showed Nextcloud 34.0.6.2, PHP 8.5.13, and Download JSON beside Run diagnosis. After a run with scanner URL `https://example.com/` and a bearer token, the dashboard reported scanner readiness, and the downloaded JSON held the diagnosis report without the token. An unauthenticated export request was refused. This repository has no CI workflow. The storage app was not built. Nothing was published or merged.
