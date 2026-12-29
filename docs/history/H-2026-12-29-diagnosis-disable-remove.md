---
id: H-2026-12-29-diagnosis-disable-remove
title: Disable and remove Secure Storage Diagnosis on the local pod
adrs: [ADR-2026-12-27-ewt]
skills: [r-plan, r-develop, r-review, r-record, r-project-setup, r-shell, r-security, r-privacy, r-api-design]
roadmap: [W-2026-12-29-dpj]
proposals: []
---

# Disable and remove Secure Storage Diagnosis on the local pod

## Plan

The owner asked for `diagnosis-disable` and `diagnosis-remove` so an updated Secure Storage Diagnosis archive can be tested on the local pod. The slice is: add those two Makefile targets, list them in `make help`, describe them in the README that lists the local install targets, and prove them with tests. Out of scope: diagnosis checks, the combined report, the storage app, publishing, Hetzner deploy, and an app version bump.

Answers from the request: `make diagnosis-disable` disables `secure_storage_diagnosis` on the local pod. `make diagnosis-remove` removes the installed app so a later `make diagnosis-install` can put a new archive in place. Remove disables the app first if it is enabled. Remove does not delete unrelated Nextcloud data. The new targets match `diagnosis-install`, `diagnosis-enable`, and `diagnosis-run`: each waits for `pod-status`. The app version stays 0.4.0, because this change is repository tooling.

The owner did not name the empty case or the error case. The existing diagnosis targets answer both. If the pod is not ready, `pod-status` fails and the new targets do not run. If the app is not installed, `diagnosis-disable` fails because OCC cannot disable a missing app. If the app is already absent, `diagnosis-remove` succeeds, so a later install can proceed. If the app is already disabled, `diagnosis-disable` succeeds.

Boundary: the Makefile owns the local-pod OCC commands. The diagnosis app code is not changed. Tests read the Makefile and the help text. `r-project-setup` applies because the slice adds targets. The Makefile already holds the Make contract, so setup adds no contract target.

security: local pod OCC through Podman; no listener and no secret. The app id is the Makefile constant `secure_storage_diagnosis`.
privacy: no personal data is stored, shown, logged, or exported. Remove deletes only the diagnosis app.
api-design: not HTTP. not a module. The Make targets are the interface.

The choice that must hold is written in [ADR-2026-12-27-ewt](../adr/ADR-2026-12-27-ewt.md).

## Develop

`make diagnosis-disable` now disables Secure Storage Diagnosis on the local pod and checks that OCC lists the app as disabled. `make diagnosis-remove` waits for `pod-status`, disables the app if it is enabled, removes it with OCC, and deletes only `/var/www/html/custom_apps/secure_storage_diagnosis`. It then fails if the app is still listed or those files remain. If the app is already absent, remove succeeds. `make help` lists both targets. The diagnosis README now names install, enable, disable, remove, and run. The app version stays 0.4.0. `r-shell` covered the Makefile and the bats tests. The new tests failed on the Makefile of `main` and passed after the change. `make coverage` and `make test-changed` passed. The coverage diff has no line, because the tests read the Makefile and do not execute the Podman recipes. `r-review` runs the gates.

## Review

security: no secret in the diff. The recipes run OCC for `secure_storage_diagnosis` on the local pod. Input is the Makefile constant, not a caller value.
privacy: no personal data is stored, shown, logged, or exported. Remove deletes only the diagnosis app files.
api-design: not HTTP. not a module. The Make targets are the interface.

The change keeps [ADR-2026-12-27-ewt](../adr/ADR-2026-12-27-ewt.md): Make is the interface, and the new targets act only on the local pod. It keeps [ADR-2026-12-27-735](../adr/ADR-2026-12-27-735.md): Secure Storage Diagnosis stays a separate app. The storage-app ADRs are unchanged.

`TOOLS=host make gates` passed: editorconfig, format, lint, test, integration, coverage. Podman tool images could not run the diagnosis tests, because the bats image has no `make`, `php`, or `xmllint`. Integration built the local image and ran the file-id checks. Disposable install tests were not run by integration because the local pod was not created at that time. A later live run installed, disabled, removed, and reinstalled Secure Storage Diagnosis on the local pod. After remove, Nextcloud data and `config.php` were still present. This repository has no CI workflow.

The tests name [ADR-2026-12-27-ewt](../adr/ADR-2026-12-27-ewt.md). `make links-check` passed. The coverage diff has no line. [ADR-2026-12-27-4w8](../adr/ADR-2026-12-27-4w8.md), [ADR-2026-12-27-96v](../adr/ADR-2026-12-27-96v.md), and [ADR-2026-12-27-ydh](../adr/ADR-2026-12-27-ydh.md) have no test; they are storage-app rules that this change left alone.

No finding waits. The diagnosis checks, the combined report, the storage app, publishing, Hetzner deploy, and the app version were left alone. The check agents and the reviewer agent could not start, so this review ran those checks here.
