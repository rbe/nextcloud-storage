---
id: H-2026-12-28-combined-diagnosis-report
title: Combined diagnosis report with bounded system facts
adrs: [ADR-2026-12-28-nu4, ADR-2026-12-28-gs8, ADR-2026-12-27-gnn, ADR-2026-12-27-735, ADR-2026-12-27-j5p, ADR-2026-12-27-ewt]
skills: [r-plan, r-develop, r-record, r-shell, r-security, r-privacy, r-api-design]
roadmap: [W-2026-12-28-fhp]
proposals: []
---

# Combined diagnosis report with bounded system facts

## Plan

The owner asked to implement a combined report. A submitted diagnosis JSON should be enough, so the diagnosis app includes a bounded system-facts section and does not copy Nextcloud’s full support report.

Answers from the request: keep the visual dashboard and the existing JSON export. Add a bounded system-facts section that the dashboard shows and the JSON export includes. Collect facts this project already uses from the 23 Dec 2026 Nextcloud system report and [ADR-2026-12-27-j5p](../adr/ADR-2026-12-27-j5p.md), using public Nextcloud and PHP APIs only. Include PHP `memory_limit`, `max_execution_time`, `upload_max_filesize`, and `post_max_size`; cron or background-job mode if public APIs can show it; server-side encryption on or off; file locking and locking memcache if public APIs can show them; relevant enabled or disabled apps (`encryption`, `files_external`, official antivirus if present); and whether `custom_apps` is writable if a public API can show it. Keep secrets out of the dashboard, OCC output, stored last report, and JSON export. Do not dump passwords, tokens, Redis passwords, datadirectory secrets, or a full `config.php`. Do not claim the administration-overview upload limit or a proxy body limit were measured. Those stay on roadmap question [W-2026-12-27-pg9](../roadmap/W-2026-12-27-pg9.md). Update the README files so they describe the combined report as it is now. Bump the app version to 0.4.0. Add tests that prove the new facts appear and that secrets stay out.

The result is a dashboard system-facts section and the same facts in `secure-storage-diagnosis-report.json`. Before a run, the facts still appear because they do not need a diagnosis probe. A fact that a public API cannot read is unknown. An error reading one fact does not dump config or stop the rest of the report.

Out of scope: building the storage app, publishing, deploying to Hetzner, measuring proxy or administration-overview upload limits, and copying the full Nextcloud system report.

Boundary: `secure_storage_diagnosis` owns the system facts. It reads public Nextcloud and PHP APIs. The dashboard, OCC, the stored last report, and the JSON export read that section. The slice does not build the storage app.

security: admin settings and the existing diagnosis routes; no new listener; no secret in the report.
privacy: the section shows instance facts, not user file contents. Folder locations stay on the existing End-to-End Encryption check.
api-design: GET `/dashboard`, POST `/run`, and GET `/export` keep their routes. The dashboard snapshot and the export body gain `system_facts`. Not a module.

Declined: copying the full Nextcloud support report, because it dumps unused host detail and secrets.

No PHP language skill is installed. The diagnosis app is already PHP, and this slice edits that app.

## Develop

Secure Storage Diagnosis 0.4.0 keeps the dashboard and the JSON export and adds a bounded system-facts section. The dashboard shows PHP `memory_limit`, `max_execution_time`, `upload_max_filesize`, and `post_max_size` from `get_cfg_var`; background-job mode from `OCP\IConfig`; server-side encryption from `OCP\Encryption\IManager`; file locking and the locking memcache class from `OCP\IConfig`; the `encryption`, `files_external`, and `files_antivirus` app states; and whether `custom_apps` is writable. The JSON export, OCC output, and the stored last report include the same facts. Secrets stay out of those surfaces. The administration-overview upload limit and any proxy body limit stay unmeasured. The README files describe the combined report. No PHP language skill is installed. `r-shell` covered the Makefile and the bats tests. PHP unit tests execute the system-facts collector with stubs. `make coverage` and `make test-changed` passed. `r-review` runs the gates.

## Review

`TOOLS=host make gates` passed: editorconfig, format, lint, test, integration, coverage. Integration installed Secure Storage Diagnosis 0.4.0 on the local pod and ran OCC diagnosis, including `system_facts`. security: admin settings and the existing diagnosis routes; no secret in the diff; system facts do not read Redis, the data directory, or `config.php`. privacy: the section shows instance facts, not user file contents. api-design: GET `/dashboard`, POST `/run`, and GET `/export` keep their routes; the snapshot and export body include `system_facts`. On the local pod the dashboard showed PHP memory limit 512M, max execution time 3600, upload_max_filesize 512M, post_max_size 512M, background jobs ajax, server-side encryption off, file locking Yes, locking memcache Unknown, encryption app not installed, files_external not installed, official antivirus app not installed, and custom_apps writable. Download JSON saved `secure-storage-diagnosis-report.json` with the same system facts and without database passwords, the data directory, or a scanner token. An unauthenticated export request returned 401. The local pod has no `memcache.locking` value, so that fact is unknown there. This repository has no CI workflow. The storage app was not built. Nothing was published, merged, or released. [ADR-2026-12-27-4w8](../adr/ADR-2026-12-27-4w8.md), [ADR-2026-12-27-96v](../adr/ADR-2026-12-27-96v.md), and [ADR-2026-12-27-ydh](../adr/ADR-2026-12-27-ydh.md) stay without tests because the storage app is not built yet.
