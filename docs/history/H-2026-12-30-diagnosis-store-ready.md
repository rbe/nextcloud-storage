---
id: H-2026-12-30-diagnosis-store-ready
title: Make Secure Storage Diagnosis store-ready
adrs: [ADR-2026-12-27-735, ADR-2026-12-27-j5p, ADR-2026-12-27-ewt]
skills: [r-develop, r-record, r-shell, r-review, r-security, r-privacy, r-api-design]
roadmap: []
proposals: []
---

# Make Secure Storage Diagnosis store-ready

## Plan

`r-plan` was not invoked. The owner asked for an official App Store release path for Secure Storage Diagnosis 0.4.0, a readiness check, and any repository change that a store-ready archive needs. This slice does not create an App Store account, a certificate, a signature, or a store upload. [ADR-2026-12-27-735](../adr/ADR-2026-12-27-735.md) still holds: this repository does not publish the app.

## Develop

The diagnosis app now ships App Store metadata that the store reads from the archive and from `info.xml`: a Keep a Changelog `CHANGELOG.md` with a `0.4.0` heading, the full GNU AGPL-3.0 text in `LICENSE`, admin documentation and website URLs, and two HTTPS screenshot URLs. `scripts/check-manifest.sh` fails when the packaged archive has no `CHANGELOG.md` or no heading for the packaged version. `r-shell` covered the shell script and the bats tests. `make coverage` and `make test-changed` ran. The coverage report had no line. The version stays 0.4.0. The storage app was not built.

## Review

`TOOLS=host make gates` passed: editorconfig, format, lint, test, integration, coverage. Integration validated the packaged manifest, built the archive, and ran the disposable Nextcloud 34 file-id tests. The local pod was not created, so OCC diagnosis on that pod was not run. This repository has no CI workflow. security: no secret in the diff, no new listener, no new command. privacy: the screenshots are local Podman admin pages with no password, token, or user file content. api-design: not HTTP, not a module. [ADR-2026-12-27-735](../adr/ADR-2026-12-27-735.md), [ADR-2026-12-27-j5p](../adr/ADR-2026-12-27-j5p.md), and [ADR-2026-12-27-ewt](../adr/ADR-2026-12-27-ewt.md) hold. Nothing was published, signed, or uploaded to the App Store.
