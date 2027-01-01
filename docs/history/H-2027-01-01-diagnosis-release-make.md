---
id: H-2027-01-01-diagnosis-release-make
title: Add Make targets for the diagnosis certificate, registration signature, and release signing
adrs: [ADR-2026-12-27-ewt, ADR-2026-12-27-735]
skills: [r-develop, r-record, r-shell]
roadmap: []
proposals: []
---

# Add Make targets for the diagnosis certificate, registration signature, and release signing

## Plan

`r-plan` was not invoked. The owner asked to put the App Store certificate, registration signature, and release signing steps into the Makefile so those local steps can run with `make`. The repository still does not create an App Store account, submit the CSR, or upload a release.

## Develop

The Makefile now has `diagnosis-certificate`, `diagnosis-register`, and `diagnosis-sign`. The key and CSR stay under `CERT_DIR`, default `~/.nextcloud/certificates`. Certificate generation refuses to overwrite an existing key. Registration prints the app-id signature. Signing uses the local pod `occ`, writes a signed archive, and writes the archive signature. The targets do not submit the CSR, create a store account, or upload a release. `r-shell` covered the Makefile and the bats tests. `TOOLS=host make test` passed. `make coverage` and `make test-changed` did not run: Podman is not on PATH, and host mode has no `kcov`. `diagnosis-sign` was not run: the local pod is not created, and no App Store certificate is present. `r-review` runs the gates.

## Review

Not invoked yet.
