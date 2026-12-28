---
id: H-2026-12-28-macos-metadata-packaging
title: Keep macOS AppleDouble files out of the diagnosis archive
adrs: [ADR-2026-12-27-ewt]
skills: [r-develop, r-record, r-shell, r-review, r-security, r-privacy, r-api-design]
roadmap: [W-2026-12-28-e4g]
proposals: []
---

# Keep macOS AppleDouble files out of the diagnosis archive

## Plan

`r-plan` was not invoked. The owner asked to improve Make/build after the packaging inspection named the defect: macOS `._` AppleDouble members can enter the Secure Storage Diagnosis archive, and the current archive check accepts them.

## Develop

`make build` now sets `COPYFILE_DISABLE=1`, copies the app into `build/`, deletes `._*` sidecars from that staging tree, and packs the archive. `scripts/check-manifest.sh` fails when an archive member path has a component that starts with `._`. `.gitignore` ignores `._*` and `.DS_Store`. The README files state that the installable archive has no AppleDouble members. [ADR-2026-12-27-ewt](../adr/ADR-2026-12-27-ewt.md) now requires that archive rule. Two bats tests prove that the archive check rejects a `._` member and that `make build` omits a sidecar that exists in the source tree. Both tests failed on the code before the fix. `r-shell` covered the Makefile, the shell script, and the bats tests. `TOOLS=host make coverage` and `TOOLS=host make test-changed` passed. `r-review` runs the gates.

## Review

security: no listener, no secret. The build reads the app tree and writes the archive. The archive check rejects a member whose path has a `._` component.
privacy: the change stores, logs, and shows no personal data.
api-design: not HTTP. not a module.

`TOOLS=host make gates` passed: editorconfig, format, lint, test, integration, coverage. Integration packed the archive, validated `info.xml`, and ran the file-id container test. Disposable Nextcloud 34 pod install was not run because the local pod is not created. This repository has no CI workflow. The bats image has no `xmllint`, so the packaging tests ran on the host, as earlier slices did.

The tests name [ADR-2026-12-27-ewt](../adr/ADR-2026-12-27-ewt.md). `make links-check` passed. `build/coverage/diff.md` reports no covered lines in the diff. `make project-gaps` lists [ADR-2026-12-27-4w8](../adr/ADR-2026-12-27-4w8.md), [ADR-2026-12-27-96v](../adr/ADR-2026-12-27-96v.md), and [ADR-2026-12-27-ydh](../adr/ADR-2026-12-27-ydh.md) with no test. Those ADRs are the unbuilt storage app and were left alone.

No finding. Left alone: zip excludes, because delivery is a tar archive; cleanup after `diagnosis-install`, because that would not clean the delivered archive; packing inside a Linux image.
