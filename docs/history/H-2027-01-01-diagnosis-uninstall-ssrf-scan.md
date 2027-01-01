---
id: H-2027-01-01-diagnosis-uninstall-ssrf-scan
title: Clear leftover diagnosis report, bound scanner URLs, and skip folder scan on settings open
adrs: [ADR-2026-12-27-gnn, ADR-2026-12-27-ewt, ADR-2026-12-27-kxf, ADR-2026-12-28-gs8]
skills: [r-develop, r-record, r-shell]
roadmap: []
proposals: []
---

# Clear leftover diagnosis report, bound scanner URLs, and skip folder scan on settings open

## Plan

`r-plan` was not invoked. The owner asked to fix review findings 2, 3, and 4 on current `main`. Finding 1 is already fixed: GitHub Issues are enabled. The owner asked that Secure Storage Diagnosis work only when its settings page is opened. The plugin does not register a Nextcloud home-dashboard widget. Opening the diagnosis settings page currently walks every user folder. That folder scan and the outbound probes belong to an explicit diagnosis run.

## Develop

Disable and remove now clear `last_report`. An uninstall repair step clears that stored report as well. Nextcloud runs uninstall repair steps on disable and on remove, so disable also clears the stored report. The scanner URL must be HTTPS on port 443, with no userinfo, at most 2048 characters, and a host that is not loopback, link-local, or private. The scanner probe does not follow redirects. Opening the diagnosis settings page reads End-to-End Encryption app state and does not walk user folders. Folder locations are collected when diagnosis runs. No PHP language skill is installed. `r-shell` covered the Makefile, the integration script, and the bats tests. `TOOLS=host make test` passed. `make coverage` and `make test-changed` did not run: Podman is not on PATH, and host mode has no `kcov`. `r-review` runs the gates.

## Review

Not invoked yet.
