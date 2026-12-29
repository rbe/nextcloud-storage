---
id: H-2026-12-29-clear-leftover-app-version
title: Clear leftover Secure Storage Diagnosis install record on remove
adrs: [ADR-2026-12-27-ewt]
skills: [r-plan, r-develop, r-review, r-record, r-shell, r-security, r-privacy, r-api-design]
roadmap: [W-2026-12-29-79y]
proposals: []
---

# Clear leftover Secure Storage Diagnosis install record on remove

## Plan

The owner asked to add the leftover-install explanation and the OCC deletion commands to the Makefile. Even when `installed_version` was 0.4.0, `occ app:remove` said `App 'secure_storage_diagnosis' is not installed. Nothing to remove.`, and instance admin still showed 0.2.0.

Questions and answers:

- Slice: `make diagnosis-remove` clears leftover `installed_version` and `enabled` even when `occ app:remove` says the app is not installed, then fails if `installed_version` or the admin-visible install record is still present. Out of scope: diagnosis checks, combined report, `make clean`, the storage app, publishing, and Hetzner deploy.
- Result: after remove, `occ app:list` omits the app, the `custom_apps` folder is gone, `occ config:app:get secure_storage_diagnosis installed_version` fails, and `enabled` is not `yes`. Empty case: remove still succeeds when the app was never installed. Error case: remove exits 1 when `installed_version` or `enabled=yes` remains, or when admin still lists the app.
- Boundary: the Makefile owns local-pod remove. Nextcloud owns app config. The diagnosis plugin does not change. The slice repeats no plugin function.
- Pattern: `diagnosis-remove` runs `php occ app:remove secure_storage_diagnosis`. If that cannot run because the files are gone, it runs `php occ config:app:delete secure_storage_diagnosis installed_version` and `php occ config:app:delete secure_storage_diagnosis enabled`. A successful `app:remove` still leaves those keys, so remove deletes them after either path.

Cause found on the local pod, Nextcloud 34.0.6: I ran the leftover cases. Admin `OC_App::listAllApps` reads the version from `info.xml` through `AppManager::getAppVersion`. Enabled `occ app:list` reads `installed_version`. With leftover 0.2.0 files and `installed_version` 0.4.0, admin showed 0.2.0 and `occ app:list` showed 0.4.0. `occ app:remove` checks `AppManager::getAppPath`. If no app folder exists, it prints that the app is not installed and leaves `installed_version`. A successful `app:remove` also left `installed_version` 0.4.0, because `Installer::removeApp` deletes files and does not delete app config. After every copy of the files was gone, admin `listAllApps` omitted the app. The leftover 0.2.0 display needed leftover 0.2.0 files.

Declined: bump the diagnosis app version, because the leftover record is Nextcloud app config and Makefile cleanup clears it. Declined: delete files under `/var/www/html/apps`, because [ADR-2026-12-27-ewt](../adr/ADR-2026-12-27-ewt.md) keeps remove to `custom_apps`. If admin still lists the app after that, remove fails.

security: `diagnosis-remove` runs the named `php occ` commands on the local pod. No new listener. No secret.
privacy: no personal data is stored, logged, or exported.
api-design: not HTTP. not a module.

The choice that must hold is a sentence in [ADR-2026-12-27-ewt](../adr/ADR-2026-12-27-ewt.md). The Makefile already has the remove target, so `r-project-setup` adds no target. `r-shell` matches the Makefile and the bats tests.

## Develop

`make diagnosis-remove` now runs `php occ app:remove secure_storage_diagnosis` even when `occ app:list` omits the app. If that command cannot run because the files are gone, remove continues. It then runs `php occ config:app:delete secure_storage_diagnosis installed_version` and `php occ config:app:delete secure_storage_diagnosis enabled`. After remove it fails when `installed_version` is still present, when `enabled` is still `yes`, when `occ app:list` still lists the app, or when the `custom_apps` folder is still present. The Makefile recipe comments and `secure_storage_diagnosis/README.md` name the leftover-record cause and those OCC commands. `tests/repository.bats` checks those commands. `scripts/run-integration.sh` deletes the app folder, confirms leftover `installed_version`, runs `make diagnosis-remove`, and fails if the leftover record remains. The new bats assertions fail on `origin/main`. The diagnosis plugin and its version did not change. `r-shell` covered the Makefile, the bats tests, and `scripts/run-integration.sh`. `TOOLS=host make coverage` wrote `build/coverage/diff.md` with no traced Makefile lines. `TOOLS=host make test-changed` passed. `TOOLS=host make integration` ran the leftover remove on the local pod. `r-review` runs the gates.

## Review

`TOOLS=host make gates` passed: editorconfig, format, lint, test, integration, coverage. Integration proved leftover `installed_version` is cleared after the app folder is gone. `build/coverage/diff.md` has no traced Makefile lines. This repository has no CI workflow.

security: no secret in the diff. `diagnosis-remove` runs only the named `php occ` commands on the local pod. No new listener.
privacy: no personal data is stored, logged, or exported.
api-design: not HTTP. not a module.

The change matches [ADR-2026-12-27-ewt](../adr/ADR-2026-12-27-ewt.md). Tests name that ADR. The diagnosis plugin did not change. Remove still deletes only `custom_apps`. The storage-app ADRs with no test stay out of this slice. No finding waits.
