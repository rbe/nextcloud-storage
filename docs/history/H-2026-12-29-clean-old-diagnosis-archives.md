---
id: H-2026-12-29-clean-old-diagnosis-archives
title: Make clean removes every diagnosis archive
adrs: [ADR-2026-12-27-ewt]
skills: [r-develop, r-record, r-shell, r-review, r-security, r-privacy, r-api-design]
roadmap: [W-2026-12-29-p5y]
proposals: []
---

# Make clean removes every diagnosis archive

## Plan

`r-plan` was not invoked. The owner named a Makefile defect with known expected behaviour: `make clean` must remove every Secure Storage Diagnosis archive in `build/` and the staging folder `build/secure_storage_diagnosis`. Make gate artifacts that are not diagnosis builds stay. The app version does not change.

## Develop

`make clean` now removes every `build/secure_storage_diagnosis-*.tar.gz` archive and the staging folder `build/secure_storage_diagnosis`. It leaves Make gate artifacts in `build/`. The help text and `README.md` state that behaviour. A bats test plants an older archive, runs `make clean`, and fails if that archive remains. The test failed on the code before the fix, because `make clean` then removed only the archive of the version in `info.xml`. [ADR-2026-12-27-ewt](../adr/ADR-2026-12-27-ewt.md) now states the clean rule. `r-shell` covered the Makefile recipe and the bats test. The app version did not change. `make coverage` and `make test-changed` ran. The coverage report has no line, because kcov does not trace the Makefile recipe or the bats file. `r-review` runs the gates.

## Review

The defect was in `Makefile` at the `clean` target. The recipe ran `rm -rf "$(BUILD_DIR)/$(APP_ID)" "$(ARCHIVE)"`. `ARCHIVE` is `build/secure_storage_diagnosis-$(VERSION).tar.gz`, and `VERSION` comes from the current `info.xml`. I ran `make build`, wrote `build/secure_storage_diagnosis-0.3.0.tar.gz`, and ran `make clean`. The current archive and the staging folder went, and `build/secure_storage_diagnosis-0.3.0.tar.gz` stayed. The same leftover appeared after the app moved from 0.3.0 to 0.4.0. The narrowed `clean` recipe predates that version change: Git shows that `clean` once removed all of `build/`, and a later commit limited it to the current archive and the staging folder. No earlier ADR stated that `clean` keeps old archives. [ADR-2026-12-27-ewt](../adr/ADR-2026-12-27-ewt.md) now requires `make clean` to remove every diagnosis archive and to leave Make gate artifacts.

security: no secret in the diff, no listener, and the recipe removes only diagnosis archives and the staging folder.
privacy: the change stores, logs, and shows no personal data.
api-design: not HTTP, not a module.

`TOOLS=host make gates` passed: editorconfig, format, lint, test, integration, coverage. Integration checked packaging and the file-id fixture. Disposable Nextcloud 34 pod tests were not run because the local pod is not created. This repository has no CI workflow. The method, the names, and the pattern hold: `clean` removes diagnosis builds and leaves gate artifacts. `README.md` describes `make clean`. `make links-check` passed. `build/coverage/diff.md` has no line. The storage app, diagnosis checks, and publishing were left alone. No finding waits.
