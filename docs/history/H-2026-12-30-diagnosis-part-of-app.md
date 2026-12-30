---
id: H-2026-12-30-diagnosis-part-of-app
title: Record that Secure Storage Diagnosis is part of Secure Storage
adrs: [ADR-2026-12-27-735, ADR-2026-12-27-j5p]
skills: [r-develop, r-record, r-review, r-security, r-privacy, r-api-design]
roadmap: []
proposals: []
---

# Record that Secure Storage Diagnosis is part of Secure Storage

## Plan

`r-plan` was not invoked. The owner named [ADR-2026-12-27-735](../adr/ADR-2026-12-27-735.md) and decided that the diagnosis plugin is another part of the app, and that it is released and maintained going forward. This slice updates that ADR and the documents that would otherwise contradict the decision. It does not create a store account, a certificate, a signature, or a store upload. It does not install anything on the Hetzner share.

security: no listener, no secret.
privacy: no personal data.
api-design: not HTTP, not a module.

## Develop

[ADR-2026-12-27-735](../adr/ADR-2026-12-27-735.md) now says that Secure Storage Diagnosis is part of Secure Storage, and that it is released and maintained. The README files, the glossary, and [P-2026-12-27-v4n](../proposals/P-2026-12-27-v4n.md) match that rule. The app code, the store listing, and the Hetzner share were left unchanged. No language skill covered the Markdown files. `TOOLS=host make coverage` and `TOOLS=host make test-changed` ran. The coverage report had no line. `make test-changed` printed that no test covers the changed files.

## Review

`TOOLS=host make gates` passed: editorconfig, format, lint, test, integration, coverage. Integration validated the packaged manifest, built the archive, built the local Nextcloud image, and ran the disposable Nextcloud 34 file-id tests. The local pod was not created, so OCC diagnosis on that pod was not run. This repository has no CI workflow. security: no secret in the diff, no new listener, no new command. privacy: no personal data in the diff. api-design: not HTTP, not a module. [ADR-2026-12-27-735](../adr/ADR-2026-12-27-735.md) and [ADR-2026-12-27-j5p](../adr/ADR-2026-12-27-j5p.md) hold. `make links-check` passed. The coverage report had no line. Left alone: the app UI and `info.xml` still say that this is not the protocol storage app; the leftover history files on `main` keep the facts of earlier slices; no store account, certificate, signature, upload, or Hetzner install.
